import {createHash} from 'node:crypto';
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
 await call('GET','/session/csrf');const login=await call('POST','/session/login',{username:'php-admin',password});assert.equal(login.status,200);
 const before=await ok('GET','/money'),key=randomUUID(),body={name:process.argv.includes('--lock-check')?'UAT4C Lock Check '+Date.now():'UAT4C New Cash',type:'CASH_HOLDER'},created=await ok('POST','/money/accounts',body,key);assert.equal(created.openingVerified,false);assert.deepEqual(await ok('POST','/money/accounts',body,key),created);ids.cash=created.id;
 const after=await ok('GET','/money'),account=after.accounts.find(a=>a.id===created.id);assert.equal(account.verified,false);assert.equal(account.balance,null);assert.equal(account.calculatedBalance,'0.00');assert.deepEqual(after.batches,before.batches);assert.deepEqual(after.accounts.filter(a=>a.id!==created.id),before.accounts);
 if(process.argv.includes('--lock-check')){
  const session=createHash('sha256').update(cookies['__Host-upms-php']).digest('hex'),actor=login.data.user.id,c=parseEnv(await readFile(envPath,'utf8'));await call('POST','/session/logout',{});
  const runtime=knex({client:'mysql2',connection:{host:'127.0.0.1',port:3330,database:binding.schema,user:c.UPMS_DB_USERNAME,password:c.UPMS_DB_PASSWORD},pool:{min:0,max:1}});
  try{await assert.rejects(runtime.transaction(async t=>{await t('identity_guard').where({id:1}).forUpdate().first();await t.raw('CALL upms_create_money_account(?,?,?,?,?)',[randomUUID(),actor,session,'Revoked session denied','BANK']);}),e=>e.sqlMessage==='ACCOUNT_ADMIN_REQUIRED');}finally{await runtime.destroy();}
  await writeFile(evidence+'/session-lock-check.json',JSON.stringify({passed:true,authenticatedCreation:true,idempotent:true,noMovements:true,revokedSessionRejected:true},null,2));
 }else{
 await writeFile(resolve(directory,'session.json'),JSON.stringify({cookies,csrf}));await writeFile(resolve(directory,'ids.json'),JSON.stringify(ids));await writeFile(evidence+'/creation-smoke.json',JSON.stringify({passed:true,account,originalAccountsUnchanged:true,noMovements:true,idempotent:true},null,2));console.log('Controlled creation, readiness and idempotent replay passed');
 }
}finally{await db.destroy();}
