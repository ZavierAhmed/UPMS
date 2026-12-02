import {readFile,writeFile} from 'node:fs/promises';
import assert from 'node:assert/strict';
import {createDatabase} from '../server/src/identity/database.js';
import {ledgerPage} from '../server/src/sales/ledgers.js';
import {verifyUatEngine} from './php-7-5-engine-guard.mjs';
await verifyUatEngine();const db=createDatabase(JSON.parse(await readFile('tmp/php-runtime/uat4a-classification-private.json','utf8'))),results=[];
try{
 const before=JSON.stringify(await db('customer_classified_journal').orderBy('id'));
 for(const ledgerType of ['GST','NON_GST']){
  const r=await ledgerPage(db,'1',{ledgerType,limit:100});assert.ok(r.records.length);assert.ok(r.records.every(t=>t.ledger_type===ledgerType&&t.description.includes('Qty: ')&&t.description.includes(' × Rs. ')));assert.equal(new Set(r.records.map(r=>r.document_id)).size,r.records.length);results.push({ledgerType,transactions:r.records.length,balance:r.balance.balance,postedQuantityAndRate:true});
 }
 assert.equal(JSON.stringify(await db('customer_classified_journal').orderBy('id')),before);await writeFile('docs/uat4b-operational-improvements/evidence/classified.json',JSON.stringify({passed:true,journalUnchanged:true,results},null,2));console.log('Existing guarded GST/NON_GST posted line descriptions verified');
}finally{await db.destroy();}
