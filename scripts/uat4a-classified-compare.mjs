import assert from 'node:assert/strict';
import {readFile,writeFile,unlink} from 'node:fs/promises';
import {execFileSync} from 'node:child_process';
import {createHash} from 'node:crypto';
import {pathToFileURL} from 'node:url';
import {resolve} from 'node:path';
import {createDatabase} from '../server/src/identity/database.js';
import {ledgerPage} from '../server/src/sales/ledgers.js';
const file='server/src/sales/.uat4a-baseline-ledgers.mjs',source=execFileSync('git',['show','847b038835ebab3451622deb0e2673340a37e624:server/src/sales/ledgers.js']);
await writeFile(file,source);const original=await import(pathToFileURL(resolve(file)).href),comparisons=[];
const cents=s=>BigInt(String(s).replace('.',''));
try{
 for(const scope of ['classification','receipts']){
  const env=JSON.parse(await readFile('tmp/php-runtime/uat4a-'+scope+'-private.json','utf8')),db=createDatabase(env);
  try{
   const tables=(await db('information_schema.TABLES').where({TABLE_SCHEMA:env.DB_NAME,TABLE_TYPE:'BASE TABLE'}).pluck('TABLE_NAME')).filter(t=>/^(?:business_|sales_|customer_|vendor_|inventory_|purchase_|money_|expense_)/.test(t));
   async function hashes(){const h={};for(const t of tables)h[t]=createHash('sha256').update(JSON.stringify((await db(t)).map(r=>JSON.stringify(r)).sort())).digest('hex');return h;}
   const before=await hashes(),customers=await db('customer_classified_journal').distinct('customer_id');
   for(const {customer_id:id}of customers)for(const type of ['GST','NON_GST']){
    const f={ledgerType:type,limit:100},a=await db.transaction(t=>original.ledgerPage(t,id,f)),b=await db.transaction(t=>ledgerPage(t,id,f));
    const normalized=structuredClone(b);for(const row of normalized.records){delete row.description;delete row.display_number;}assert.deepEqual(normalized,a);
    comparisons.push({schema:env.DB_NAME,customer:String(id),classification:type,measure:'Entire baseline/current ledger, receipt and allocation response',passed:true});
    const j=await db('customer_classified_journal').where({customer_id:id,ledger_type:type}),balance=await db('customer_ledger_balances').where({customer_id:id,ledger_type:type}).first();
    if(!balance){assert.equal(j.length,0);continue;}
    const issued=j.reduce((n,r)=>n+cents(r.delta),0n);assert.equal(cents(balance.balance),issued);assert.equal(j.length,b.records.length);
    const credits=(await db('customer_credit_journal').where({customer_id:id,ledger_type:type})).reduce((n,r)=>n+cents(r.total_credit),0n),posts=await db('customer_receipt_posts').where({customer_id:id,ledger_type:type}),postIds=posts.map(r=>r.document_id);
    const reversals=postIds.length?await db('cheque_credit_reversals').whereIn('receipt_id',postIds):[];
    const received=posts.reduce((n,r)=>n+cents(r.amount),0n)-reversals.reduce((n,r)=>n+cents(r.amount),0n);
    assert.equal(cents(b.position.netPosition),issued-credits-received);assert.equal(cents(b.position.received),received);
    const allocations=await db('customer_receipt_allocations').where({customer_id:id,ledger_type:type}),allocationReversals=postIds.length?await db('cheque_allocation_reversals').whereIn('receipt_id',postIds):[];
    assert.equal(cents(b.position.applied),allocations.reduce((n,r)=>n+cents(r.amount),0n)-allocationReversals.reduce((n,r)=>n+cents(r.amount),0n));
    assert.ok(b.records.every(r=>r.ledger_type===type&&(type!=='NON_GST'||cents(r.gst_amount)===0n)));
    comparisons.push({schema:env.DB_NAME,customer:String(id),classification:type,measure:'Independent SQL journal count/balance, effective receipts, allocations, net position and NON_GST tax isolation',passed:true});
   }
   assert.deepEqual(await hashes(),before);comparisons.push({schema:env.DB_NAME,measure:'All '+tables.length+' financial/business table hashes unchanged by baseline/current reports',passed:true});
  }finally{await db.destroy();}
 }
 await writeFile('docs/uat4a-financial-acceptance/evidence/classified-comparisons.json',JSON.stringify({passed:true,baselineCommit:'847b038835ebab3451622deb0e2673340a37e624',baselineSourceSha256:createHash('sha256').update(source).digest('hex'),comparisonCount:comparisons.length,comparisons},null,2));console.log(comparisons.length+' exact classified and allocation comparison groups passed');
}finally{await unlink(file);}
