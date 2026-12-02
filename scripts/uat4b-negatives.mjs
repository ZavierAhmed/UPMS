import assert from 'node:assert/strict';
import {readFile,writeFile} from 'node:fs/promises';import {resolve} from 'node:path';import {randomUUID} from 'node:crypto';import knex from 'knex';import {parseEnv} from 'node:util';import {phpBridge} from './uath1-preview.mjs';import {verifyUatEngine} from './php-7-5-engine-guard.mjs';
await verifyUatEngine();const fixture=JSON.parse(await readFile('tmp/php-runtime/uat4b-current.json','utf8')),{binding,envPath}=fixture,directory=binding.directory,password=JSON.parse(await readFile(resolve(directory,'owner-login.json'),'utf8')).password,evidence='docs/uat4b-operational-improvements/evidence';
const engine=JSON.parse(await readFile('tmp/php-runtime/php2-engine.json','utf8'));
const db=knex({client:'mysql2',connection:{host:'127.0.0.1',port:3330,database:binding.schema,user:'php2_test_admin',password:engine.password,dateStrings:true},pool:{min:0,max:1}});
let cookies={},csrf='';const checks=[],ids=JSON.parse(await readFile(resolve(directory,'ids.json'),'utf8'));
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
 const money=await ok('GET','/money'),unverified=money.accounts.find(a=>a.type==='CASH_HOLDER'&&!a.verified);
 const counts=async()=>Object.fromEntries(await Promise.all(['v1_party_journal','v1_stock_journal','v1_lines','money_batches','money_movements','labor_earnings'].map(async t=>[t,Number((await db(t).count('* as n'))[0].n)])));
 for(const [tag,account,amount]of [['INSUFFICIENT',ids.cash,'2000000.00'],['UNVERIFIED',unverified.id,'20000.00']]){
  const draft=await ok('POST','/documents',{kind:'PURCHASE',nonStock:true,date,partyId:ids.vendor,reference:'UAT4B-'+tag+'-'+Date.now(),nonStockLines:[{description:'Tools',quantity:'1',rate:amount}],paymentAmount:amount,moneyAccountId:account,method:'CASH'}),d=await ok('GET','/documents/'+draft.id),before=await counts(),result=await call('POST','/simple-v1/documents/'+draft.id+'/post',{version:d.version});
  assert.equal(result.status,409);assert.deepEqual(await counts(),before);checks.push({test:tag,status:result.status,allFinancialAndStockEffectsRolledBack:true});
 }
 const returned=await call('POST','/simple-v1/documents',{kind:'CHALLAN_RETURN',date,originalId:ids['purchase0.00'],reason:'Non stock cannot return inventory',lines:[]});assert.ok([400,409].includes(returned.status));checks.push({test:'NON_STOCK_INVENTORY_RETURN',status:returned.status});
 const runtime=parseEnv(await readFile(envPath,'utf8')),restricted=knex({client:'mysql2',connection:{host:'127.0.0.1',port:3330,database:binding.schema,user:runtime.UPMS_DB_USERNAME,password:runtime.UPMS_DB_PASSWORD},pool:{min:0,max:1}});
 try{await assert.rejects(restricted('money_accounts').insert({code:'UAT4B_UNAUTHORIZED',name:'Forbidden runtime account',type:'CASH_HOLDER'}));}finally{await restricted.destroy();}checks.push({test:'PROTECTED_ACCOUNT_CREATION',rejected:true,applicationCreationAvailable:false});
 const noStockBefore=await db('v1_stock_journal').count('* as n');
 const discounted=await post({kind:'PURCHASE',nonStock:true,partyId:ids.vendor,reference:'UAT4B-DISCOUNT-'+Date.now(),nonStockLines:[{description:'Tools',quantity:'2',rate:'10000'}],discountMode:'FIXED',discountValue:'100',paymentAmount:'0'});assert.equal(discounted.total,'19900.00');assert.deepEqual(await db('v1_stock_journal').count('* as n'),noStockBefore);checks.push({test:'DOCUMENT_DISCOUNT',subtotal:'20000.00',discount:'100.00',total:discounted.total,noStockEffect:true});
 const postedPurchases=await db('v1_documents').where({kind:'PURCHASE',status:'POSTED'}),expectedPurchase=postedPurchases.reduce((n,d)=>n+cents(d.total),0n),expectedPayments=postedPurchases.reduce((n,d)=>{const p=JSON.parse(d.payload);return n+(p.nonStock?cents(p.paymentAmount):p.paidImmediately?cents(d.total):0n);},0n),register=await ok('GET','/register');
 assert.equal(cents(register.totals.purchases),expectedPurchase);assert.equal(cents(register.totals.vendorPayments),expectedPayments);checks.push({test:'REGISTER_TOTALS',purchases:register.totals.purchases,vendorPayments:register.totals.vendorPayments,independentExactSqlComparison:true});
 assert.equal((await ok('GET','/reconciliation')).matched,true);await writeFile(evidence+'/negatives.json',JSON.stringify({passed:true,checks},null,2));console.log('Atomic rollback, unverified account, inventory return and account guards passed');
}finally{await db.destroy();}
