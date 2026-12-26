import {readFile,writeFile} from 'node:fs/promises';
import {spawnSync} from 'node:child_process';
import {resolve} from 'node:path';
import {verifyUatEngine} from './php-7-5-engine-guard.mjs';
await verifyUatEngine();const fixture=JSON.parse(await readFile('tmp/php-runtime/uat6-current.json','utf8')),engine=JSON.parse(await readFile('tmp/php-runtime/php2-engine.json','utf8'));
const r=spawnSync(resolve('tmp/php-runtime/bin/php.exe'),['upms.php/tests/Support/uat6-local.php'],{input:JSON.stringify({action:'backup-restore',envPath:fixture.envPath,password:engine.password}),encoding:'utf8',windowsHide:true,env:Object.fromEntries(Object.entries(process.env).filter(([k])=>!k.startsWith('UPMS_')))});
if(r.status!==0){await writeFile('tmp/uat6/evidence/backup-error-private.txt',r.stderr+r.stdout);throw Error('UAT6_BACKUP_REHEARSAL_FAILED');}const result=JSON.parse(r.stdout);await writeFile('tmp/uat6/evidence/backup-rehearsal.json',JSON.stringify(result,null,2));console.log(JSON.stringify(result));
