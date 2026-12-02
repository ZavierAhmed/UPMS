import assert from 'node:assert/strict';
import {readFile,writeFile} from 'node:fs/promises';import {resolve} from 'node:path';import {randomUUID} from 'node:crypto';import knex from 'knex';import {parseEnv} from 'node:util';import {phpBridge} from './uath1-preview.mjs';import {verifyUatEngine} from './php-7-5-engine-guard.mjs';
await verifyUatEngine();const fixture=JSON.parse(await readFile('tmp/php-runtime/uat4c-current.json','utf8')),{binding,envPath}=fixture,directory=binding.directory,password=JSON.parse(await readFile(resolve(directory,'owner-login.json'),'utf8')).password,evidence='docs/uat4c-money-account-creation/evidence';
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

try{
 await call('GET','/session/csrf');assert.equal((await call('POST','/session/login',{username:'php-admin',password})).status,200);const report=await ok('GET','/money'),old=report.accounts.filter(a=>!a.code.startsWith('AC_'));assert.equal(old.length,4);assert.ok(old.every(a=>!a.verified&&a.balance===null&&a.calculatedBalance==='0.00'));const oldIds=old.map(a=>a.id);assert.equal(Number((await db('money_movements').whereIn('account_id',oldIds).count('* as n'))[0].n),0);
 const ready=await phpBridge(envPath,{method:'GET',path:'/readyz'});assert.equal(ready.status,200);await writeFile(evidence+'/final-readiness.json',JSON.stringify({passed:true,readyHttp:ready.status,originalProvisionedAccounts:old.length,originalBalancesUnchanged:true,noOriginalAccountMovements:true,allAccountsReconcile:report.reconciliation.matched},null,2));console.log('All four original accounts unchanged; final readiness passed');
}finally{await db.destroy();}
