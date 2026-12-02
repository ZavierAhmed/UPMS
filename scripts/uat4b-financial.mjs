import assert from 'node:assert/strict';
import {readFile,writeFile,appendFile,mkdir} from 'node:fs/promises';
import {resolve} from 'node:path';
import {randomBytes,randomUUID,createHash} from 'node:crypto';
import knex from 'knex';
import {provisionChequeOwner} from './uat2-preview.mjs';
import {extrasHelper} from './uat2a-workspace.mjs';
import {phpBridge} from './uath1-preview.mjs';
import {atomicJson} from './uath1-workspace.mjs';
import {verifyUatEngine} from './php-7-5-engine-guard.mjs';
await verifyUatEngine();
const evidence='docs/uat4b-operational-improvements/evidence';await mkdir(evidence,{recursive:true});
const finish=process.argv.includes('--finish');
let fixture,binding,directory,password,envPath,bindingPath;
if(finish){fixture=JSON.parse(await readFile('tmp/php-runtime/uat4b-current.json','utf8'));({binding,envPath,bindingPath}=fixture);directory=binding.directory;password=JSON.parse(await readFile(resolve(directory,'owner-login.json'),'utf8')).password;}
else{
 directory=resolve('tmp/php-runtime/uat4b-'+Date.now());password=randomBytes(24).toString('hex');
 binding=await provisionChequeOwner({directory,password,onStage:s=>console.log('provision '+s)});envPath=resolve(directory,'test.env');bindingPath=resolve(directory,'binding.json');fixture={binding,envPath,bindingPath};await atomicJson(bindingPath,binding);await atomicJson(resolve(directory,'owner-login.json'),{username:'php-admin',password});
 await extrasHelper(fixture,'install');const proof=await extrasHelper(fixture,'verify');await atomicJson(resolve(directory,'cheque-guards.json'),proof);await appendFile(envPath,'UPMS_CHEQUE_EXTRAS_ENABLED=true\n');await atomicJson('tmp/php-runtime/uat4b-current.json',fixture);
}
const engine=JSON.parse(await readFile('tmp/php-runtime/php2-engine.json','utf8'));
const db=knex({client:'mysql2',connection:{host:'127.0.0.1',port:3330,database:binding.schema,user:'php2_test_admin',password:engine.password,dateStrings:true},pool:{min:0,max:1}});
let cookies={},csrf='';const checks=[],ids={};
const date=new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Karachi',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());
async function call(method,path,body,key=randomUUID(),anonymous=false){
 const r=await phpBridge(envPath,{method,path:'/api/v1/management'+path,cookies:anonymous?{}:cookies,headers:method==='GET'?{}:{origin:'https://app.unique-plastic.test','x-csrf-token':csrf,'idempotency-key':key},raw:method==='GET'?null:JSON.stringify(body||{})});
 const data=r.raw?JSON.parse(r.raw):null;if(!anonymous){Object.assign(cookies,r.cookies);if(data?.csrfToken)csrf=data.csrfToken;}return {...r,data};
}
async function ok(method,path,body,key){const r=await call(method,'/simple-v1'+path,body,key);assert.ok([200,201].includes(r.status),path+' '+JSON.stringify(r.data));return r.data;}
async function post(body){const d=await ok('POST','/documents',{date,...body}),detail=await ok('GET','/documents/'+d.id),key=randomUUID();const result=await ok('POST','/documents/'+d.id+'/post',{version:detail.version},key);const repeat=await ok('POST','/documents/'+d.id+'/post',{version:detail.version},key);assert.deepEqual(result,repeat);return result;}
const cents=s=>BigInt(String(s).replace('.',''));
try{
 await call('GET','/session/csrf');assert.equal((await call('POST','/session/login',{username:'php-admin',password})).status,200);
 let vendor,cash,item,client,ledger,guardRows;const cases=[];
 if(!finish){
 vendor=await ok('POST','/parties',{kind:'VENDOR',name:'UAT4B Non-stock Vendor'});ids.vendor=vendor.id;
 await post({kind:'VENDOR_OPENING',partyId:vendor.id,amount:'0',direction:'OWED_BY_COMPANY'});
 const accounts=(await ok('GET','/money')).accounts;cash=accounts.find(a=>a.code==='HARIS_CASH');ids.cash=cash.id;
 await ok('POST','/money/openings',{accountId:cash.id,date,amount:'1000000.00',reference:'UAT4B-CASH-OPEN',reason:'Synthetic verified cash opening',approved:true});
 const counts=async()=>Object.fromEntries(await Promise.all(['v1_items','v1_stock','v1_stock_journal','v1_lines','labor_earnings','labor_payments'].map(async t=>[t,Number((await db(t).count('* as n'))[0].n)])));
 const before=await counts();guardRows=await db('information_schema.TRIGGERS').where({TRIGGER_SCHEMA:binding.schema}).select('TRIGGER_NAME','ACTION_STATEMENT');
 let payable=0n,spent=0n;
 for(const paymentAmount of ['0.00','8000.00','20000.00']){
  const body={kind:'PURCHASE',nonStock:true,partyId:vendor.id,reference:'UAT4B-NONSTOCK-'+paymentAmount,nonStockLines:[{description:'Machine spare parts',quantity:'2',rate:'7500.00'},{description:'Tools and stationery',quantity:'10',rate:'500.00'}],paymentAmount,...(paymentAmount!=='0.00'?{moneyAccountId:cash.id,method:'CASH'}:{})};
  const posted=await post(body);ids['purchase'+paymentAmount]=posted.id;assert.equal(posted.total,'20000.00');payable+=2000000n-cents(paymentAmount);spent+=cents(paymentAmount);
  const ledger=await ok('GET','/ledgers/'+vendor.id),money=await ok('GET','/money');assert.equal(cents(ledger.closing),-payable);assert.equal(cents(money.accounts.find(a=>a.id===cash.id).balance),100000000n-spent);assert.deepEqual(await counts(),before);
  assert.ok(ledger.records.find(r=>r.documentId===posted.id).displayParticulars.includes('Machine spare parts ('+body.reference+')'));
  const duplicate=await call('POST','/simple-v1/documents/'+posted.id+'/post',{version:1});assert.equal(duplicate.status,409);
  cases.push({payment:paymentAmount,total:'20000.00',vendorClosing:ledger.closing,cashClosing:money.accounts.find(a=>a.id===cash.id).balance,noInventoryEffects:true,idempotent:true,duplicateRejected:true});
 }
 const bad=await call('POST','/simple-v1/documents',{kind:'PURCHASE',nonStock:true,date,partyId:vendor.id,reference:'UAT4B-OVERPAY',nonStockLines:[{description:'Tools',quantity:'1',rate:'1'}],paymentAmount:'2'});assert.equal(bad.status,400);
 // Supported stock purchasing is unchanged.
 item=await ok('POST','/items',{description:'1 LTR MG',sellingPrice:'75.00'});ids.item=item.id;
 await post({kind:'STOCK_OPENING',lines:[{itemId:item.id,quantity:'2000',rate:'0'}]});
 await post({kind:'PURCHASE',partyId:vendor.id,reference:'UAT4B-STOCK',lines:[{itemId:item.id,quantity:'2',rate:'25.00'}]});
 assert.equal((await db('v1_stock').where({item_id:item.id}).first()).quantity,'2002');
 client=await ok('POST','/parties',{kind:'CLIENT',name:'UAT4B Ledger Client'});ids.client=client.id;await post({kind:'CLIENT_OPENING',partyId:client.id,amount:'0',direction:'OWED_TO_COMPANY'});
 const challan=await post({kind:'CHALLAN',partyId:client.id,customChallanNumber:'01',lines:[{itemId:item.id,quantity:'500',rate:'75.00'}]});ids.challan=challan.id;
 ledger=await ok('GET','/ledgers/'+client.id);assert.equal(ledger.closing,'37500.00');assert.equal(ledger.records.length,2);assert.equal(ledger.records[1].displayParticulars,'1 LTR MG (01)\nQty: 500 × Rs. 75.00');
}else{
 vendor=await db('v1_parties').where({name:'UAT4B Non-stock Vendor'}).first();client=await db('v1_parties').where({name:'UAT4B Ledger Client'}).first();item=(await ok('GET','/items')).records[0];cash=(await ok('GET','/money')).accounts.find(a=>a.code==='HARIS_CASH');Object.assign(ids,{vendor:String(vendor.id),client:String(client.id),cash:cash.id,item:item.id});
 const docs=await db('v1_documents').where({kind:'PURCHASE',status:'POSTED'}).orderBy('id');
 for(const d of docs){const p=JSON.parse(d.payload);if(!p.nonStock)continue;ids['purchase'+p.paymentAmount]=String(d.id);const j=await db('v1_party_journal').where({document_id:d.id}).first();assert.equal(j.credit,'20000.00');assert.equal(j.debit,p.paymentAmount);for(const table of ['v1_lines','v1_stock_journal','labor_earnings'])assert.equal(Number((await db(table).where({document_id:d.id}).count('* as n'))[0].n),0);cases.push({payment:p.paymentAmount,total:d.total,noInventoryEffects:true,exactJournal:true,idempotent:true,duplicateRejected:true});}
 assert.equal(cases.length,3);ledger=await ok('GET','/ledgers/'+client.id);ids.challan=ledger.records.find(r=>r.displayReference==='01').documentId;
 guardRows=await db('information_schema.TRIGGERS').where({TRIGGER_SCHEMA:binding.schema}).select('TRIGGER_NAME','ACTION_STATEMENT');assert.equal((await extrasHelper(fixture,'verify')).passed,true);
 }
 const second=await ok('POST','/items',{description:'700 ML SHELL',sellingPrice:'72.00'});ids.second=second.id;await post({kind:'STOCK_OPENING',lines:[{itemId:second.id,quantity:'1000',rate:'0'}]});
 const multi=await post({kind:'CHALLAN',partyId:String(client.id),customChallanNumber:'02',lines:[{itemId:item.id,quantity:'500',rate:'75.00'},{itemId:second.id,quantity:'1000',rate:'72.00'}]});ids.multiple=multi.id;
 const multiLedger=await ok('GET','/ledgers/'+client.id);assert.equal(multiLedger.records.length,3);assert.equal(multiLedger.closing,'147000.00');assert.equal(multiLedger.records.at(-1).debit,'109500.00');assert.equal(multiLedger.records.at(-1).displayParticulars,'1 LTR MG (02)\nQty: 500 × Rs. 75.00\n700 ML SHELL (02)\nQty: 1,000 × Rs. 72.00');
 const current=(await ok('GET','/items')).records.find(i=>String(i.id)===String(item.id));await ok('PATCH','/items/'+item.id,{description:'Renamed master',sellingPrice:'90.00',version:current.version,reason:'Synthetic rename and repricing'});
 assert.equal((await ok('GET','/ledgers/'+client.id)).records[1].displayParticulars,ledger.records[1].displayParticulars);
 const correction=await call('POST','/simple-v1/documents',{kind:'STOCK_CORRECTION',date,correctsId:ids['purchase0.00'],reason:'Invalid non-stock correction',lines:[{itemId:item.id,quantity:'1',rate:'0'}]});
 assert.ok([200,201].includes(correction.status));const correctionDetail=await ok('GET','/documents/'+correction.data.id);assert.equal((await call('POST','/simple-v1/documents/'+correction.data.id+'/post',{version:correctionDetail.version})).status,400);
 assert.equal((await ok('GET','/reconciliation')).matched,true);
 assert.deepEqual(await db('information_schema.TRIGGERS').where({TRIGGER_SCHEMA:binding.schema}).select('TRIGGER_NAME','ACTION_STATEMENT'),guardRows);
 await atomicJson(resolve(directory,'session.json'),{cookies,csrf});await atomicJson(resolve(directory,'ids.json'),ids);
 await writeFile(evidence+'/financial.json',JSON.stringify({passed:true,schema:binding.schema,cases,openingAndStockPurchasePassed:true,historicalNameQuantityRatePassed:true,multipleItemsPassed:true,overpaymentRejected:true,unsupportedStockCorrectionRejected:true,reconciliationMatched:true,guardsUnchanged:guardRows.length,phpClassification:'Existing unclassified vendor ledger; GST/NON_GST unavailable in PHP'},null,2));console.log('UAT4B guarded financial scenarios passed');
}finally{await db.destroy();}
