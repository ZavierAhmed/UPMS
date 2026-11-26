import {readFile,writeFile} from 'node:fs/promises';
import {resolve} from 'node:path';
import {randomUUID} from 'node:crypto';
import assert from 'node:assert/strict';
import {phpBridge} from './uath1-preview.mjs';
const f=JSON.parse(await readFile('tmp/php-runtime/uat4a-current.json','utf8')),ids=JSON.parse(await readFile(resolve(f.binding.directory,'ids.json'),'utf8')),s=JSON.parse(await readFile(resolve(f.binding.directory,'session.json'),'utf8'));
if(ids.longClient)throw Error('Long-content fixture already exists; preserve it');
const date=new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Karachi',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());
async function call(method,path,body){const r=await phpBridge(f.envPath,{method,path:'/api/v1/management/simple-v1'+path,cookies:s.cookies,headers:method==='GET'?{}:{origin:'https://app.unique-plastic.test','x-csrf-token':s.csrf,'idempotency-key':randomUUID()},raw:body?JSON.stringify(body):null});assert.ok([200,201].includes(r.status),path+' '+r.raw);return JSON.parse(r.raw);}
async function post(body){const d=await call('POST','/documents',{date,...body});return call('POST','/documents/'+d.id+'/post',{version:1});}
const item=await call('POST','/items',{description:('LONG HISTORICAL MANUFACTURED PACKAGING '+('Bottle description '.repeat(8))).slice(0,195),sellingPrice:'1.00'}),client=await call('POST','/parties',{kind:'CLIENT',name:'UAT4A Long Statement Client'});
await post({kind:'STOCK_OPENING',lines:[{itemId:item.id,quantity:'100',rate:'0'}]});await post({kind:'CLIENT_OPENING',partyId:client.id,amount:'100.00',direction:'OWED_TO_COMPANY'});
const documents=[];for(let i=0;i<25;i++){documents.push((await post({kind:'CHALLAN',partyId:client.id,lines:[{itemId:item.id,quantity:'1',rate:'1.00'}]})).id);}
const ledger=await call('GET','/ledgers/'+client.id);assert.equal(ledger.records.length,26);assert.equal(ledger.closing,'125.00');
ids.longClient=client.id;ids.longItem=item.id;await writeFile(resolve(f.binding.directory,'ids.json'),JSON.stringify(ids));await writeFile('docs/uat4a-financial-acceptance/evidence/long-posted.json',JSON.stringify({passed:true,customerId:client.id,postedChallans:documents.length,ledgerRows:ledger.records.length,closing:'125.00',stock:'75',clonedDomRows:false},null,2));console.log('25 actual long-description challans posted through PHP');
