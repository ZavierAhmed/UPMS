import assert from 'node:assert/strict';
import {readFile,writeFile} from 'node:fs/promises';
import {spawn} from 'node:child_process';
import {resolve} from 'node:path';
import {createHash,randomUUID} from 'node:crypto';
import {parseEnv} from 'node:util';
import knex from 'knex';
import {phpBridge} from './uath1-preview.mjs';
import {verifyUatEngine} from './php-7-5-engine-guard.mjs';
await verifyUatEngine();
const root='docs/uat4a-financial-acceptance/evidence',fixture=JSON.parse(await readFile('tmp/php-runtime/uat4a-current.json','utf8')),ids=JSON.parse(await readFile(resolve(fixture.binding.directory,'ids.json'),'utf8'));
const e=JSON.parse(await readFile('tmp/php-runtime/php2-engine.json','utf8')),config=parseEnv(await readFile(fixture.envPath,'utf8'));
const connection={host:'127.0.0.1',port:3330,user:'php2_test_admin',password:e.password,dateStrings:true};
const db=knex({client:'mysql2',connection:{...connection,database:fixture.binding.schema},pool:{min:0,max:1}});
const runtime=knex({client:'mysql2',connection:{...connection,database:fixture.binding.schema,user:config.UPMS_DB_USERNAME,password:config.UPMS_DB_PASSWORD},pool:{min:0,max:1}});
const partyIds=(await db('v1_parties').pluck('id')).map(String);
const hash=rows=>createHash('sha256').update(JSON.stringify(rows.map(r=>JSON.stringify(r)).sort())).digest('hex');
async function inventory(d){const tables=await d('information_schema.TABLES').where({TABLE_SCHEMA:d.client.config.connection.database,TABLE_TYPE:'BASE TABLE'}).pluck('TABLE_NAME'),result={};for(const t of tables)result[t]={rows:await d(t).count({n:'*'}).first().then(r=>Number(r.n)),hash:hash(await d(t))};return result;}
async function probe(extra={}){return new Promise((done,fail)=>{const p=spawn(resolve('tmp/php-runtime/bin/php.exe'),['upms.php/tests/Support/uat4a-report-probe.php'],{windowsHide:true,env:Object.fromEntries(Object.entries(process.env).filter(([k])=>!k.startsWith('UPMS_')))});let out='',err='';p.stdout.on('data',b=>out+=b);p.stderr.on('data',b=>err+=b);p.on('error',fail);p.on('close',code=>{if(code)return fail(Error('UAT4A_PROBE_FAILED '+err.replace(/password[^\n]*/gi,'[redacted]').slice(-900)));try{done(JSON.parse(out));}catch{void writeFile(resolve(fixture.binding.directory,'probe-invalid.txt'),out+'\n'+err).then(()=>fail(Error('Probe response invalid; private diagnostics saved')));}});p.stdin.end(JSON.stringify({envPath:fixture.envPath,parties:partyIds,...extra}));});}
try{
 const before=await inventory(db),baseline=await probe({baseline:true}),current=await probe();const comparisons=[];
 for(const id of partyIds){
  const original=structuredClone(baseline[id]),actual=structuredClone(current[id]);for(const report of [original,actual])for(const r of report.records)delete r.displayParticulars;
  assert.deepEqual(actual,original);comparisons.push({measure:'Entire original ledger response except added displayParticulars',partyId:id,passed:true,transactions:actual.records.length});
  let balance=0n,debit=0n,credit=0n;const j=await db('v1_party_journal as j').join('v1_documents as d','d.id','j.document_id').where('j.party_id',id).select('j.*','d.date').orderBy('d.date').orderBy('j.id');
  for(let i=0;i<j.length;i++){debit+=BigInt(j[i].debit.replace('.',''));credit+=BigInt(j[i].credit.replace('.',''));balance=debit-credit;assert.equal(BigInt(current[id].records[i].balance.replace('.','')),balance);comparisons.push({measure:'Independent running balance',partyId:id,documentId:String(j[i].document_id),passed:true});}
  assert.equal(BigInt(current[id].debit.replace('.','')),debit);assert.equal(BigInt(current[id].credit.replace('.','')),credit);comparisons.push({measure:'Independent debit, credit, closing and transaction count',partyId:id,passed:true});
 }
 assert.deepEqual(await inventory(db),before);
 const negatives=[];for(const [table,sql,args]of [['v1_documents','UPDATE v1_documents SET total=total+1 WHERE id=?',[ids.single]],['v1_lines','UPDATE v1_lines SET snapshot=? WHERE document_id=?',['{}',ids.single]],['v1_party_journal','DELETE FROM v1_party_journal WHERE document_id=?',[ids.single]],['money_movements','DELETE FROM money_movements',[]],['labor_earnings','DELETE FROM labor_earnings',[]]]){let rejected=false;const tx=await runtime.transaction();try{await tx.raw(sql,args);}catch{rejected=true;}finally{await tx.rollback();}assert.ok(rejected,table+' accepted direct write');negatives.push({table,rejected});}
 const cacheTx=await runtime.transaction();try{await cacheTx('v1_stock').where({item_id:ids.item}).increment('quantity',1);const cache=await cacheTx('v1_stock').where({item_id:ids.item}).first(),journal=await cacheTx('v1_stock_journal').where({item_id:ids.item});assert.notEqual(BigInt(cache.quantity),journal.reduce((n,r)=>n+BigInt(r.delta),0n));negatives.push({test:'Mutable derived stock cache drift detected against immutable journal; transaction rolled back',rejected:false,driftDetected:true});}finally{await cacheTx.rollback();}
 assert.deepEqual(await inventory(db),before);
 const session=JSON.parse(await readFile(resolve(fixture.binding.directory,'session.json'),'utf8'));
 const duplicate=await phpBridge(fixture.envPath,{method:'POST',path:'/api/v1/management/simple-v1/documents/'+ids.single+'/post',cookies:session.cookies,headers:{origin:'https://app.unique-plastic.test','x-csrf-token':session.csrf,'idempotency-key':randomUUID()},raw:JSON.stringify({version:1})});assert.equal(duplicate.status,409);negatives.push({test:'Different-key duplicate posting',rejected:true});
 const guards=await db('information_schema.TRIGGERS').where({TRIGGER_SCHEMA:fixture.binding.schema}).select('TRIGGER_NAME','ACTION_STATEMENT').orderBy('TRIGGER_NAME');
 const recovery=await probe({action:'recovery',adminPassword:e.password});assert.equal(recovery.result.passed,true);
 const restored=knex({client:'mysql2',connection:{...connection,database:recovery.target},pool:{min:0,max:1}});
 try{
  const after=await inventory(restored);assert.deepEqual(Object.keys(after).sort(),Object.keys(before).sort());
  const important=['v1_documents','v1_lines','v1_party_journal','v1_stock','v1_stock_journal','money_accounts','money_batches','money_movements','labor_earnings','labor_payments','labor_openings'];
  for(const t of important){assert.deepEqual(after[t],before[t]);comparisons.push({measure:'Restored exact table rows/hash',table:t,passed:true});}
  for(const t of Object.keys(before))assert.equal(after[t].rows,before[t].rows,t+' restored row count');
  const restoredGuards=await restored('information_schema.TRIGGERS').where({TRIGGER_SCHEMA:recovery.target}).select('TRIGGER_NAME','ACTION_STATEMENT').orderBy('TRIGGER_NAME');assert.deepEqual(restoredGuards,guards);
  const restoreEnv=recovery.readerEnv;
  assert.deepEqual(await probe({envPath:restoreEnv}),current);
  await writeFile(root+'/reconciliation-recovery.json',JSON.stringify({passed:true,baselineCommit:'847b038835ebab3451622deb0e2673340a37e624',baselineSourceSha256:createHash('sha256').update(await readFile('tmp/php-runtime/uat4a-baseline/SimpleV1.php')).digest('hex'),method:'Separate PHP processes execute original and current read projections against the same immutable guarded dataset, then an independently restored database; table hashes prove reads did not change business data',comparisons,comparisonCount:comparisons.length,sourceSchema:fixture.binding.schema,restoredSchema:recovery.target,sourceTables:Object.keys(before).length,restoredTables:Object.keys(after).length,sourceGuards:guards.length,restoredGuards:restoredGuards.length,rowCounts:Object.fromEntries(Object.entries(before).map(([t,r])=>[t,{source:r.rows,restored:after[t].rows}])),guardDefinitionsIdentical:true,negativeProtection:negatives,recovery:recovery.result,archiveNegativeTests:recovery.negativeTests,restoredDescriptionsAndBalancesIdentical:true,productionContacted:false},null,2));
  console.log(JSON.stringify({passed:true,comparisons:comparisons.length,tables:Object.keys(after).length,guards:restoredGuards.length,negativeTests:negatives.length+Object.keys(recovery.negativeTests).length}));
 }finally{await restored.destroy();}
}finally{await runtime.destroy();await db.destroy();}
