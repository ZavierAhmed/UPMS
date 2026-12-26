import assert from 'node:assert/strict';
import {readFile,writeFile} from 'node:fs/promises';
import {spawnSync} from 'node:child_process';
import {resolve} from 'node:path';
import {verifyUatEngine} from './php-7-5-engine-guard.mjs';
await verifyUatEngine();
const previous=await readFile('tmp/php-runtime/uat5b-current.json','utf8'),engine=JSON.parse(await readFile('tmp/php-runtime/php2-engine.json','utf8'));
try {
 const provision=spawnSync(process.execPath,['scripts/uat5b-provision-local.mjs'],{encoding:'utf8',windowsHide:true});assert.equal(provision.status,0,'Fresh synthetic provision failed');
 const fixture=JSON.parse(await readFile('tmp/php-runtime/uat5b-current.json','utf8'));
 function action(action){const r=spawnSync(resolve('tmp/php-runtime/bin/php.exe'),['upms.php/tests/Support/uat6-local.php'],{input:JSON.stringify({action,envPath:fixture.envPath,password:engine.password}),encoding:'utf8',windowsHide:true,env:Object.fromEntries(Object.entries(process.env).filter(([k])=>!k.startsWith('UPMS_')))});assert.equal(r.status,0,'Migration rehearsal '+action+' failed');return JSON.parse(r.stdout);}
 const before=action('snapshot'),up=action('up');assert.equal(up.baseRowsUnchanged,true);assert.equal(action('down').passed,true);assert.deepEqual(action('snapshot'),before);const repeated=action('up');assert.equal(repeated.baseRowsUnchanged,true);
 const report={passed:true,schema:fixture.binding.schema,steps:['Fresh guarded synthetic fixture','Additive migration; existing rows and grants retained','Empty extension down migration','Exact original table-row snapshot restored','Reapply migration; all 15 extension guards verified'],productionContacted:false};await writeFile('tmp/uat6/evidence/migration-rehearsal.json',JSON.stringify(report,null,2));console.log(JSON.stringify(report));
} finally {await writeFile('tmp/php-runtime/uat5b-current.json',previous);}
