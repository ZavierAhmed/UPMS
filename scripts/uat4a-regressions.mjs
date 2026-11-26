// Existing acceptance suites, isolated output/pointers; never production credentials.
import {readFile,writeFile,mkdir,unlink} from 'node:fs/promises';
import {spawn} from 'node:child_process';
import {resolve} from 'node:path';
import {verifyUatEngine} from './php-7-5-engine-guard.mjs';
await verifyUatEngine();
const root='docs/uat4a-financial-acceptance/evidence';await mkdir(root,{recursive:true});
const engine=JSON.parse(await readFile('tmp/php-runtime/php2-engine.json','utf8'));
const env={...process.env,UPMS_PRODUCTION_PROFILE:'',PHP_TEST_ADMIN_PORT:'3330',PHP_TEST_ADMIN_USER:'php2_test_admin',PHP_TEST_ADMIN_PASSWORD:engine.password};
async function run(name,exe,args,cwd=process.cwd()){
 const result=await new Promise((resolve,reject)=>{const p=spawn(exe,args,{cwd,env,windowsHide:true});let output='';p.stdout.on('data',b=>output+=b);p.stderr.on('data',b=>output+=b);p.on('error',reject);p.on('close',code=>resolve({name,code,output}));});
 await writeFile(root+'/'+name+'.log',result.output);console.log(name+': '+result.code);if(result.code)throw Error(name+' failed; inspect isolated evidence');
}
if(process.argv.includes('--financial')){
 const target='scripts/.uat4a-financial-run.mjs';
 const code=(await readFile('scripts/p4-financial-regressions.mjs','utf8')).replaceAll('docs/phase-4/evidence/financial',root+'/financial').replaceAll('p4-','uat4a-');
 await writeFile(target,code);try{await run('financial-regressions',process.execPath,[target]);}finally{await unlink(target);}
}else{
 const old=await readFile('upms.php/.env.testing').catch(e=>e.code==='ENOENT'?null:Promise.reject(e));
 try{
  await run('php-contract-fixtures',process.execPath,['scripts/php-migration-fixtures.mjs']);
  await run('php-reconciliation-contracts',process.execPath,['scripts/php-reconciliation-contracts.mjs']);
  await run('php-full-suite',resolve('tmp/php-runtime/bin/php.exe'),['vendor/bin/phpunit','--log-junit',resolve(root+'/php-junit.xml')],resolve('upms.php'));
 }finally{if(old)await writeFile('upms.php/.env.testing',old);else await unlink('upms.php/.env.testing').catch(()=>{});}
}
