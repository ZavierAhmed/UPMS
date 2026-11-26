import {readFile,writeFile} from 'node:fs/promises';
import {resolve} from 'node:path';
import {randomUUID} from 'node:crypto';
import assert from 'node:assert/strict';
import {phpBridge} from './uath1-preview.mjs';
const f=JSON.parse(await readFile('tmp/php-runtime/uat4a-current.json','utf8')),ids=JSON.parse(await readFile(resolve(f.binding.directory,'ids.json'),'utf8')),s=JSON.parse(await readFile(resolve(f.binding.directory,'session.json'),'utf8'));
async function call(method,path,body){const r=await phpBridge(f.envPath,{method,path:'/api/v1/management/simple-v1'+path,cookies:s.cookies,headers:method==='GET'?{}:{origin:'https://app.unique-plastic.test','x-csrf-token':s.csrf,'idempotency-key':randomUUID()},raw:body?JSON.stringify(body):null});return {...r,data:JSON.parse(r.raw)};}
const item=(await call('GET','/items')).data.records.find(i=>String(i.id)===String(ids.item));
const r=await call('PATCH','/items/'+item.id,{description:'RENAMED CURRENT MASTER',version:item.version,reason:'UAT4A supported historical snapshot acceptance'});assert.equal(r.status,200);
const ledger=(await call('GET','/ledgers/'+ids.client)).data;assert.equal(ledger.records.find(r=>r.documentId===String(ids.single)).displayParticulars,'1 LTR MG (01)');
await writeFile('docs/uat4a-financial-acceptance/evidence/historical-rename.json',JSON.stringify({passed:true,renameHttpStatus:r.status,originalName:'1 LTR MG',currentMasterName:'RENAMED CURRENT MASTER',historicalLedgerDescription:'1 LTR MG (01)',ledgerClosing:ledger.closing},null,2));console.log('Supported master rename preserves actual posted historical description');
