import {execFileSync,spawn} from 'node:child_process';
import {mkdir,writeFile,readFile,access} from 'node:fs/promises';
import {resolve} from 'node:path';
import {randomBytes} from 'node:crypto';
import net from 'node:net';
import mysql from 'mysql2/promise';
const root=resolve('tmp/php-runtime'),data=resolve(root,'uat5b-engine');
if(await access(data).then(()=>true,()=>false))throw Error('FRESH_TEST_ENGINE_REQUIRED');
const occupied=await new Promise(done=>{const c=net.createConnection({host:'127.0.0.1',port:3330});c.once('connect',()=>{c.destroy();done(true);});c.once('error',()=>done(false));});
if(occupied)throw Error('EXISTING_ENGINE_MUST_NOT_BE_REPLACED');
const bin='C:/Users/zasah/source/repos/UPMS/tmp/production-readiness/remote-mariadb/mariadb-10.11.19-winx64/bin';
await mkdir(data,{recursive:true});execFileSync(bin+'/mariadb-install-db.exe',['--datadir='+data,'--port=3330','--skip-networking=0'],{windowsHide:true,stdio:'pipe',timeout:60000});
const child=spawn(bin+'/mariadbd.exe',['--no-defaults','--datadir='+data,'--port=3330','--bind-address=127.0.0.1','--server-id=606','--innodb-buffer-pool-size=64M','--log-error='+data+'/server.err'],{detached:true,windowsHide:true,stdio:'ignore'});child.unref();
let db;for(let i=0;i<60;i++){try{db=await mysql.createConnection({host:'127.0.0.1',port:3330,user:'root'});break;}catch{await new Promise(r=>setTimeout(r,250));}}
if(!db)throw Error('ISOLATED_ENGINE_START_FAILED');
for(const row of (await db.query('SHOW GRANTS FOR PUBLIC'))[0]){
 const grant=Object.values(row)[0],scope=grant.match(/ ON (.+) TO PUBLIC$/)?.[1];
 if(scope&&!['`test`.*','`test\\_%`.*'].includes(scope))throw Error('UNEXPECTED_PUBLIC_GRANT');
 if(scope)await db.query('REVOKE ALL PRIVILEGES ON '+scope+' FROM PUBLIC');
}
const password=randomBytes(32).toString('hex'),rootPassword=randomBytes(32).toString('hex');
await db.query('CREATE USER ?@? IDENTIFIED BY ?',['php2_test_admin','localhost',password]);await db.query('GRANT ALL PRIVILEGES ON *.* TO ?@? WITH GRANT OPTION',['php2_test_admin','localhost']);await db.query('ALTER USER ?@? IDENTIFIED BY ?',['root','localhost',rootPassword]);await db.end();
await writeFile(root+'/php2-engine.json',JSON.stringify({port:3330,data,password}),{mode:0o600});await writeFile(root+'/uat6-root-private.json',JSON.stringify({rootPassword}),{mode:0o600});
for(const name of ['owner-uat-binding.json','uath1-owner-binding.json']){const original=JSON.parse(await readFile('C:/Users/zasah/source/repos/UPMS/tmp/php-runtime/'+name,'utf8'));await writeFile(root+'/'+name,JSON.stringify({schema:original.schema}),{mode:0o600});}
console.log(JSON.stringify({isolated:true,version:'10.11.19',port:3330,pid:child.pid,productionContacted:false}));
