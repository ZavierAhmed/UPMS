import assert from 'node:assert/strict';
import {readFile,writeFile} from 'node:fs/promises';
import {spawnSync} from 'node:child_process';
import {resolve} from 'node:path';
import {randomUUID} from 'node:crypto';
import mysql from 'mysql2/promise';
import {phpBridge} from './uath1-preview.mjs';
import {verifyUatEngine} from './php-7-5-engine-guard.mjs';
await verifyUatEngine();const fixture=JSON.parse(await readFile('tmp/php-runtime/uat6-current.json','utf8')),engine=JSON.parse(await readFile('tmp/php-runtime/php2-engine.json','utf8')),owner=JSON.parse(await readFile(fixture.binding.directory+'/owner-login.json','utf8')),ids=JSON.parse(await readFile('tmp/uat6/evidence/ids-private.json','utf8'));
const db=await mysql.createConnection({host:'127.0.0.1',port:3330,database:fixture.binding.schema,user:'php2_test_admin',password:engine.password,dateStrings:true});
let cookies={},csrf='';const checks=[];
async function call(method,path,body,key=randomUUID()){const r=await phpBridge(fixture.envPath,{method,path:'/api/v1/management'+path,cookies,headers:method==='GET'?{}:{origin:'https://app.unique-plastic.test','x-csrf-token':csrf,'idempotency-key':key},raw:method==='GET'?null:JSON.stringify(body)});const data=JSON.parse(r.raw);Object.assign(cookies,r.cookies);if(data.csrfToken)csrf=data.csrfToken;return{...r,data};}
async function ok(method,path,body){const r=await call(method,path,body);assert.ok([200,201].includes(r.status),path+' '+JSON.stringify(r.data));return r.data;}
async function login(credentials){cookies={};csrf='';await ok('GET','/session/csrf');await ok('POST','/session/login',credentials);}
const base='/simple-v1',record=name=>checks.push({name,passed:true});
try {
 const username='uat6-inv-'+Date.now(),password='Uat6-local-inventory-acceptance-only',hash=spawnSync(resolve('tmp/php-runtime/bin/php.exe'),['-r','echo password_hash(stream_get_contents(STDIN),PASSWORD_ARGON2ID,["memory_cost"=>19456,"time_cost"=>2,"threads"=>1]);'],{input:password,encoding:'utf8',windowsHide:true});assert.equal(hash.status,0);
 const [insert]=await db.execute('INSERT INTO users(login_key,display_name,password_hash,enabled,authorization_version,created_at,updated_at) VALUES(?,?,?,1,1,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6))',[username,'Synthetic inventory operator',hash.stdout]);await db.execute('INSERT INTO user_roles(user_id,role_code) VALUES(?,?)',[insert.insertId,'inventory']);
 await login({username,password});
 const draft=await ok('POST',base+'/documents',{kind:'STOCK_SCRAP',date:'2026-01-02',reason:'Authorized backdated inventory entry',lines:[{itemId:ids.one,quantity:'1',rate:'0'}]});await ok('POST',base+'/documents/'+draft.id+'/post',{version:1});
 const [rows]=await db.execute('SELECT actor_id,date,created_at FROM v1_documents WHERE id=?',[draft.id]);assert.equal(String(rows[0].actor_id),String(insert.insertId));assert.equal(rows[0].date,'2026-01-02');assert.ok(rows[0].created_at.startsWith('2026-12-'));record('Inventory operator can post a permitted backdated transaction with separate actor and UTC creation time');
 let r=await call('POST',base+'/documents',{kind:'STOCK_CORRECTION',date:'2026-01-02',reason:'Unauthorized correction probe',lines:[{itemId:ids.one,quantity:'1',rate:'0'}]});assert.equal(r.status,403);r=await call('GET',base+'/money');assert.equal(r.status,403);record('Backdating grants no correction or money-account privileges');
 await login(owner);delete owner.password;const bank=(await ok('GET',base+'/money')).accounts.find(a=>a.type==='BANK');
 const source=(date,amount,reference)=>({date,accountId:bank.id,direction:'OUT',amount,reference,reason:'Synthetic chronological money acceptance',approved:true});
 if(!(await db.execute('SELECT id FROM money_batches WHERE source_ref=?',['UAT6-FUTURE-DEBIT']))[0].length)await ok('POST',base+'/money/sources',source('2026-01-10','90.00','UAT6-FUTURE-DEBIT'));
 r=await call('POST',base+'/money/sources',source('2026-01-08','10.01','UAT6-INVALID-BACKDATE'));assert.equal(r.status,409);assert.equal(r.data.error.code,'MONEY_HISTORICAL_NEGATIVE');await ok('POST',base+'/money/sources',source('2026-01-08','10.00','UAT6-VALID-BACKDATE'));assert.equal((await ok('GET',base+'/money')).accounts.find(a=>a.id===bank.id).balance,'0.00');record('Backdated money checks every later balance and preserves exact zero boundary');
 assert.equal((await ok('GET',base+'/reconciliation')).matched,true);record('All reconciliation remains matched after non-admin and backdated entries');
 await writeFile('tmp/uat6/evidence/role-date.json',JSON.stringify({passed:true,checks,productionContacted:false},null,2));console.log(JSON.stringify({passed:true,checks}));
}catch(error){await writeFile('tmp/uat6/evidence/role-date-failure.json',JSON.stringify({passed:false,checks,message:error.message},null,2));throw error;}finally{await db.end();}
