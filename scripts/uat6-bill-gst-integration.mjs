import assert from 'node:assert/strict';
import {readFile,writeFile,mkdir} from 'node:fs/promises';
import {randomUUID,createHash} from 'node:crypto';
import mysql from 'mysql2/promise';
import {phpBridge} from './uath1-preview.mjs';
import {verifyUatEngine} from './php-7-5-engine-guard.mjs';
await verifyUatEngine();
const f=JSON.parse(await readFile('tmp/php-runtime/uat6-current.json','utf8')),engine=JSON.parse(await readFile('tmp/php-runtime/php2-engine.json','utf8')),login=JSON.parse(await readFile(f.binding.directory+'/owner-login.json','utf8'));
assert.match(f.binding.schema,/^upms_test_php_money_[0-9]+$/);
const db=await mysql.createConnection({host:'127.0.0.1',port:3330,database:f.binding.schema,user:'php2_test_admin',password:engine.password,dateStrings:true,supportBigNumbers:true,bigNumberStrings:true});
const tables=['v1_items','v1_stock','v1_documents','v1_lines','v1_stock_journal','v1_party_journal','money_batches','money_movements'];
async function hashes(){const out={};for(const t of tables)out[t]=createHash('sha256').update(JSON.stringify((await db.query('SELECT * FROM `'+t+'` ORDER BY 1'))[0])).digest('hex');return out;}
let cookies={},csrf='';
async function request(method,path,body,key=randomUUID(),token=csrf){const r=await phpBridge(f.envPath,{method,path:'/api/v1/management'+path,cookies,headers:method==='GET'?{}:{origin:'https://app.unique-plastic.test','x-csrf-token':token,'idempotency-key':key},raw:method==='GET'?null:JSON.stringify(body)});const data=JSON.parse(r.raw);Object.assign(cookies,r.cookies);if(data.csrfToken)csrf=data.csrfToken;return {...r,data};}
async function ok(method,path,body,key){const r=await request(method,path,body,key);assert.ok([200,201].includes(r.status),path+' '+JSON.stringify(r.data));return r.data;}
try{
 const before=await hashes(),[history]=await db.query('SELECT id,snapshot_hash,snapshot FROM uat6_documents ORDER BY id');
 await ok('GET','/session/csrf');await ok('POST','/session/login',login);delete login.password;
 const [[item]]=await db.query('SELECT id FROM v1_items WHERE active=1 ORDER BY id LIMIT 1'),base='/simple-v1/uat6/documents',samples=[];
 for(const mode of ['checked','unchecked','full','long','quotation-checked','quotation-unchecked']){
  const quotation=mode.startsWith('quotation'),gstIncluded=mode!=='unchecked'&&mode!=='quotation-unchecked',full=mode==='full'||mode==='long';
  const input={kind:quotation?'QUOTATION':'BILL',date:'2026-12-28',recipient:'Ahmed Autos GST '+mode,address:'Plot 24, Industrial Area\nKarachi, Pakistan',gstIncluded,introduction:quotation?'Our product prices are listed below.':'',lines:Array.from({length:mode==='long'?42:3},(_,i)=>({itemId:String(item.id),description:(i===0?'Heavy duty lubricant bottle':'Plastic bottle design '+(i+1))+(mode==='long'?' - retained custom description for pagination verification':''),rate:['100.00','12.25','0.00'][i%3],...(quotation?{}:{quantity:'3'}),...(full?{size:['250 ml','500 ml','1 litre'][i%3],minimumQuantity:i===0?'0':'1,000 pcs'}:{})})),...(!quotation?{additionalEntries:[{description:'Previous balance',amount:'100.01'}]}:{})};
  const key=randomUUID(),created=await ok('POST',base,input,key);assert.deepEqual(await ok('POST',base,input,key),created);const saved=(await ok('GET',base+'/'+created.id)).snapshot;
  assert.equal(saved.lines[0].rate,'100.00');assert.equal(saved.lines[1].rate,'12.25');
  if(quotation){assert.equal(saved.version,1);assert.equal(saved.total,null);assert.ok(!('gstRate'in saved.lines[0]));}
  else{assert.equal(saved.version,2);assert.equal(saved.additionalEntries[0].amount,'100.01');let sum=10001n;
   for(const l of saved.lines){const cents=BigInt(l.rate.replace('.','')),effective=gstIncluded?(cents*118n+50n)/100n:cents;assert.equal(BigInt(l.amount.replace('.','')),effective*3n);sum+=effective*3n;if(gstIncluded)assert.equal(BigInt(l.gstRate.replace('.','')),effective);else assert.ok(!('gstRate'in l));}
   assert.equal(BigInt(saved.total.replace('.','')),sum);if(gstIncluded){assert.equal(saved.lines[0].gstRate,'118.00');assert.equal(saved.lines[1].gstRate,'14.46');assert.equal(saved.lines[2].gstRate,'0.00');}
  }
  samples.push({mode,id:created.id,reference:created.reference,snapshot:saved});
 }
 const input={kind:'BILL',date:'2026-12-28',recipient:'Rejected probe',address:'',gstIncluded:true,lines:[{itemId:String(item.id),description:'Bottle',quantity:'1',rate:'100.00',gstRate:'0.00'}]};
 assert.equal((await request('POST',base,input)).status,400);delete input.lines[0].gstRate;
 assert.equal((await request('POST',base,input,randomUUID(),'invalid')).status,403);
 for(const old of history){const [[current]]=await db.query('SELECT snapshot_hash,snapshot FROM uat6_documents WHERE id=?',[old.id]);assert.equal(current.snapshot_hash,old.snapshot_hash);assert.equal(current.snapshot,old.snapshot);}
 assert.deepEqual(await hashes(),before);assert.equal((await ok('GET','/simple-v1/reconciliation')).matched,true);
 await mkdir('tmp/uat6/bill-gst',{recursive:true});await writeFile('tmp/uat6/bill-gst/samples-private.json',JSON.stringify(samples,null,2));
 const proof={passed:true,samples:samples.map(({mode,id,reference})=>({mode,id,reference})),existingSnapshotsUnchanged:history.length,protectedTablesUnchanged:tables,idempotency:true,csrfRejected:true,clientCalculatedRateRejected:true,reconciliationMatched:true,productionContacted:false};await writeFile('tmp/uat6/evidence/bill-gst-integration.json',JSON.stringify(proof,null,2));console.log(JSON.stringify(proof));
}finally{await db.end();}
