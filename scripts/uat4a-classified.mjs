import assert from 'node:assert/strict';
import {readFile,writeFile} from 'node:fs/promises';
import {randomBytes} from 'node:crypto';
import {spawn} from 'node:child_process';
import knex from 'knex';
import {createDatabase} from '../server/src/identity/database.js';
import {migrate} from '../server/src/identity/migrations.js';
import {runtimePrivileges} from '../server/src/identity/grants.js';
import {verifyUatEngine} from './php-7-5-engine-guard.mjs';
await verifyUatEngine();
const e=JSON.parse(await readFile('tmp/php-runtime/php2-engine.json','utf8'));
const admin=knex({client:'mysql2',connection:{host:'127.0.0.1',port:3330,user:'php2_test_admin',password:e.password},pool:{min:0,max:1}});
try{
 const scope=process.argv.includes('--receipts')?'receipts':'classification';
 let schema;for(let i=1;i<=8;i++){const name='upms_test_p27c_'+scope+'_20261023_0'+i;const [rows]=await admin.raw('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?',[name]);if(!rows.length){schema=name;break;}}
 assert.ok(schema,'All existing approved classification targets are occupied; preserve them');
 const run='u4a'+schema.slice(-2),user='upms_runtime_test_p27c'+(scope==='receipts'?'e':'c')+run,password=randomBytes(24).toString('hex');
 const [users]=await admin.raw('SELECT User FROM mysql.user WHERE User=?',[user]);assert.equal(users.length,0);
 await admin.raw('CREATE DATABASE ?? CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',[schema]);
 const base={...process.env,NODE_ENV:'testing',DB_HOST:'127.0.0.1',DB_PORT:'3330',DB_NAME:schema,DB_CONFIRM_NAME:schema,DB_ALLOW_MARIADB_COMPATIBILITY:'true',DB_USER:'php2_test_admin',DB_PASSWORD:e.password,IDENTITY_DB_PURPOSE:'operator'};
 const migration=createDatabase(base);try{await migrate(migration,base);}finally{await migration.destroy();}
 await admin.raw('CREATE USER ??@? IDENTIFIED BY ?',[user,'localhost',password]);
 for(const [table,rights]of Object.entries(runtimePrivileges))await admin.raw('GRANT '+rights.join(',')+' ON ??.?? TO ??@?',[schema,table,user,'localhost']);
 const env={...base,DB_USER:user,DB_PASSWORD:password,IDENTITY_DB_PURPOSE:'runtime',UPMS_P25A_SCOPE:scope,UPMS_P25_RUN:run,UPMS_P27C_RUN:run,UPMS_P25_OWNER_USER:'php2_test_admin',UPMS_P25_OWNER_PASSWORD:e.password};
 await writeFile('tmp/php-runtime/uat4a-'+scope+'-private.json',JSON.stringify(env));
 const result=await new Promise((done,fail)=>{const p=spawn(process.execPath,['--test','server/tests/mysql/sales.integration.js'],{env,windowsHide:true});let out='';p.stdout.on('data',b=>out+=b);p.stderr.on('data',b=>out+=b);p.on('error',fail);p.on('close',code=>done({code,out}));});
 await writeFile('docs/uat4a-financial-acceptance/evidence/'+scope+'-integration.log',result.out);
 const [[counts]]=await admin.raw('SELECT (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=?) tables,(SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=?) guards',[schema,schema]);
 await writeFile('docs/uat4a-financial-acceptance/evidence/'+scope+'-environment.json',JSON.stringify({schema,port:3330,engine:'10.11.19-MariaDB',...counts,exitCode:result.code},null,2));
 console.log(JSON.stringify({schema,...counts,exitCode:result.code}));if(result.code)process.exitCode=1;
}finally{await admin.destroy();}
