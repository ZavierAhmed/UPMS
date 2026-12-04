import {createHash} from 'node:crypto';
import {spawnSync} from 'node:child_process';
import assert from 'node:assert/strict';
import {readFile,writeFile} from 'node:fs/promises';import {resolve} from 'node:path';import {randomUUID} from 'node:crypto';import knex from 'knex';import {parseEnv} from 'node:util';import {phpBridge} from './uath1-preview.mjs';import {verifyUatEngine} from './php-7-5-engine-guard.mjs';
await verifyUatEngine();const fixture=JSON.parse(await readFile('tmp/php-runtime/uat5b-current.json','utf8')),{binding,envPath}=fixture,directory=binding.directory,password=JSON.parse(await readFile(resolve(directory,'owner-login.json'),'utf8')).password,evidence='tmp/uat5b/local';
const engine=JSON.parse(await readFile('tmp/php-runtime/php2-engine.json','utf8'));
const db=knex({client:'mysql2',connection:{host:'127.0.0.1',port:3330,database:binding.schema,user:'php2_test_admin',password:engine.password,dateStrings:true},pool:{min:0,max:1}});
let cookies={},csrf='';const checks=[],ids={};
const date=new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Karachi',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());
async function call(method,path,body,key=randomUUID(),anonymous=false){
 const r=await phpBridge(envPath,{method,path:'/api/v1/management'+path,cookies:anonymous?{}:cookies,headers:method==='GET'?{}:{origin:'https://app.unique-plastic.test','x-csrf-token':csrf,'idempotency-key':key},raw:method==='GET'?null:JSON.stringify(body||{})});
 const data=r.raw?JSON.parse(r.raw):null;if(!anonymous){Object.assign(cookies,r.cookies);if(data?.csrfToken)csrf=data.csrfToken;}return {...r,data};
}
async function ok(method,path,body,key){const r=await call(method,'/simple-v1'+path,body,key);assert.ok([200,201].includes(r.status),path+' '+JSON.stringify(r.data));return r.data;}
async function post(body){if(process.argv.includes('--continue')&&body.reference){const old=(await ok('GET','/documents')).records.find(d=>d.status==='POSTED'&&d.kind===body.kind&&d.payload.reference===body.reference);if(old)return old;}const d=await ok('POST','/documents',{date,...body}),detail=await ok('GET','/documents/'+d.id),key=randomUUID();const result=await ok('POST','/documents/'+d.id+'/post',{version:detail.version},key);const repeat=await ok('POST','/documents/'+d.id+'/post',{version:detail.version},key);assert.deepEqual(result,repeat);return result;}

try{
 await call('GET','/session/csrf');const login=await call('POST','/session/login',{username:'php-admin',password});assert.equal(login.status,200);
 const sessionHash=createHash('sha256').update(cookies['__Host-upms-php']).digest('hex'),actor=login.data.user.id,config=parseEnv(await readFile(envPath,'utf8'));
 const runtime=knex({client:'mysql2',connection:{host:'127.0.0.1',port:3330,database:binding.schema,user:config.UPMS_DB_USERNAME,password:config.UPMS_DB_PASSWORD},pool:{min:0,max:1}});
 const check=(test,result={})=>checks.push({test,passed:true,...result});
 try{
 const key=randomUUID(),accountId=String(BigInt((await db('money_accounts').max('id as n').first()).n)+1n),code='AC_'+key.replaceAll('-','').toUpperCase(),stamp=new Date().toISOString().replace('T',' ').replace('Z','000');const evidenceBody={id:accountId,code,name:'Forged SQL identity',type:'BANK',key,actor,createdAt:stamp,target:'0'.repeat(64),signature:'0'.repeat(64)};
 await runtime.transaction(async t=>{await t('v1_audit').insert({actor_id:actor,action:'money.account.created',reference:'MA-CREATE:'+accountId,reason:JSON.stringify(evidenceBody),created_at:stamp});await t('money_accounts').insert({id:accountId,code,name:evidenceBody.name,type:'BANK'});});
 try{assert.equal((await call('GET','/simple-v1/money')).status,503);const denied=await call('POST','/simple-v1/money/openings',{accountId,date,amount:'0',reference:'Forged opening denied',reason:'Isolated forgery probe',approved:true});assert.equal(denied.status,503);}finally{await db('money_accounts').where({id:accountId}).delete();await db('v1_audit').where({reference:'MA-CREATE:'+accountId}).delete();}check('Residual direct SQL forgery is possible but invalid signature blocks readiness and financial eligibility');
 const original=(await db('money_accounts').orderBy('id').first());await db('money_accounts').where({id:original.id}).update({name:'Tampered baseline'});try{assert.equal((await call('GET','/simple-v1/money')).status,503);}finally{await db('money_accounts').where({id:original.id}).update({name:original.name});}check('Unexpected original account identity modification detected');
 const created=(await db('v1_audit').where({action:'money.account.created'}).first());await db('v1_audit').where({id:created.id}).delete();try{assert.equal((await call('GET','/simple-v1/money')).status,503);}finally{await db('v1_audit').insert(created);}check('Missing creation audit fails closed');
 const csrfDenied=await phpBridge(envPath,{method:'POST',path:'/api/v1/management/simple-v1/money/accounts',cookies,headers:{origin:'https://app.unique-plastic.test','x-csrf-token':'invalid','idempotency-key':randomUUID()},raw:JSON.stringify({name:'CSRF denied',type:'BANK'})});assert.equal(csrfDenied.status,403);check('CSRF enforced');
 const beforeKey=randomUUID(),newBody={name:'Replay conflict '+Date.now(),type:'BANK'};await ok('POST','/money/accounts',newBody,beforeKey);assert.equal((await call('POST','/simple-v1/money/accounts',{...newBody,name:newBody.name+' changed'},beforeKey)).status,409);check('Idempotency payload conflict rejected');
 const client=(await ok('GET','/parties?kind=CLIENT')).records.find(p=>p.name==='UAT4C Client'),ledger=await ok('GET','/ledgers/'+client.id),out=await ok('GET','/outstanding?hideZero=0');assert.equal(out.records.find(r=>r.id===client.id).closing,ledger.closing);const stock=await ok('GET','/stock-report');assert.equal(stock.valuationMethod,'Stock value is calculated using current selling prices.');check('Customer ledger, Outstanding Balances and selling-price stock report small regression');
 assert.equal((await ok('GET','/money')).reconciliation.matched,true);check('Readiness and reconciliation pass in a new PHP process after legitimate creation');await writeFile(evidence+'/additional-security.json',JSON.stringify({passed:true,checks,checksCount:checks.length},null,2));console.log(checks.length+' additional guarded security/report groups passed');
 }finally{await runtime.destroy();}
}finally{await db.destroy();}
