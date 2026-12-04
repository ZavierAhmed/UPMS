// Staging-only wrapper around the existing reviewed P4 deployment architecture.
import {readFile,writeFile,mkdir} from 'node:fs/promises';
import {execFileSync} from 'node:child_process';
import {resolve} from 'node:path';
const action=process.argv.find(v=>v.startsWith('--action='))?.slice(9);
if(!['backup','prepare','switch','verify','rollback'].includes(action))throw Error('EXPLICIT_STAGING_ACTION_REQUIRED');
const receipt=JSON.parse(await readFile('tmp/uat5a/package.json','utf8').catch(e=>{if(e.code!=='ENOENT')throw e;return readFile('docs/uat5a/package.json','utf8');})),source=receipt.sourceCommit;
if(!/^[a-f0-9]{40}$/.test(source)||!/^[a-f0-9]{64}$/.test(receipt.sha256))throw Error('VERIFIED_PACKAGE_REQUIRED');
const ssh='C:/Windows/System32/OpenSSH/ssh.exe',scp='C:/Windows/System32/OpenSSH/scp.exe',home='/home/tsn6az96j3v7',target='tsn6az96j3v7@unique-plastic.com',key=process.env.USERPROFILE+'/.ssh/upms_godaddy';
const args=['-T','-i',key,'-o','BatchMode=yes','-o','StrictHostKeyChecking=yes','-o','ConnectTimeout=15',target];
const run=(input,command='/opt/alt/php83/usr/bin/php')=>execFileSync(ssh,[...args,command],{input,encoding:'utf8',timeout:60000,windowsHide:true,stdio:['pipe','pipe','inherit']});
const meta=JSON.parse(run(`<?php $h='${home}';$s5=$h.'/upms-private/uat5a/latest.json';$s=json_decode(file_get_contents(is_file($s5)?$s5:$h.'/upms-private/uat5/latest.json'),true);$old=is_file($s5)?$s['oldRelease']:$s['release'];$ht=file_get_contents($h.'/public_html/dashboard/.htaccess');preg_match_all('~^SetEnv UPMS_PRIVATE_BACKEND (/home/tsn6az96j3v7/upms-releases/[a-zA-Z0-9_./-]+/private/backend)\\s*$~m',$ht,$m);if(count($m[1])!==1)exit(1);$env=file_get_contents($m[1][0].'/.env');preg_match_all('/^UPMS_PRODUCTION_PROFILE=(.*)$/m',$env,$p);if(count($p[1])!==1||trim($p[1][0])!==$h.'/upms-private/p43/stage43/runtime.json')exit(1);$f=$h.'/upms-private/p43/stage43/runtime.json';$c=json_decode(file_get_contents($f),true);if(($c['schema']??'')!=='upms_stage_43'||($c['user']??'')!=='upms_r43')exit(1);echo json_encode(['old'=>$old,'live'=>dirname($m[1][0],2),'routingSha256'=>hash('sha256',$ht),'oldRoutingSha256'=>is_file($s5)?$s['oldRoutingSha256']:hash('sha256',$ht),'hasBackup'=>is_file($s5),'stateSource'=>is_file($s5)?$s['source']:null,'schema'=>$c['schema'],'expiry'=>$c['hostedStagingUatExpiresUtc'],'profileSha256'=>hash_file('sha256',$f)]);`));
if(!/^\/home\/tsn6az96j3v7\/upms-releases\/[a-zA-Z0-9_/-]+$/.test(meta.old)||meta.old.includes('..')||meta.schema!=='upms_stage_43')throw Error('STAGING_PATH_REJECTED');
if(action==='prepare'&&meta.stateSource!==source){
 const previous=process.argv.find(v=>v.startsWith('--advance-from='))?.slice(15);
 if(!/^[a-f0-9]{40}$/.test(previous||'')||previous!==meta.stateSource)throw Error('EXPLICIT_PREVIOUS_RELEASE_REQUIRED');
 execFileSync('git',['merge-base','--is-ancestor',previous,source]);
 run(`<?php umask(0077);$f='${home}/upms-private/uat5a/latest.json';$s=json_decode(file_get_contents($f),true,64,JSON_THROW_ON_ERROR);if(($s['source']??'')!=='${previous}'||!($s['switched']??false)||hash_file('sha256',$s['web'].'/.htaccess')!==$s['routingSha256'])exit(1);$s['previousSource']=$s['source'];$s['source']='${source}';$s['switchFromRelease']=$s['release'];$s['oldRoutingSha256']=$s['routingSha256'];$s['rollbackWebHashes']=$s['rollbackWebHashes']??$s['webHashes'];$s['webHashes']=[];foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($s['web'],FilesystemIterator::SKIP_DOTS)) as $x){if($x->isLink())exit(1);if($x->isFile())$s['webHashes'][substr($x->getPathname(),strlen($s['web'])+1)]=hash_file('sha256',$x->getPathname());}ksort($s['webHashes']);$s['readinessPassed']=false;$bytes=json_encode($s,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);if(file_put_contents($f.'.advance',$bytes)!==strlen($bytes)||!chmod($f.'.advance',0600)||!rename($f.'.advance',$f))exit(1);`);
 meta.oldRoutingSha256=meta.routingSha256;meta.stateSource=source;
}
if(action==='backup'&&meta.old!==meta.live)throw Error('ACTIVE_STAGING_RELEASE_CHANGED');
if(action==='backup'&&meta.hasBackup)throw Error('EXISTING_BACKUP_REVIEW_REQUIRED');
if(action!=='backup'&&!meta.hasBackup)throw Error('VERIFIED_STAGING_BACKUP_REQUIRED');
let main=await readFile('deployment/uat4d/staging.php','utf8'),helper=await readFile('deployment/uat4d/release.php','utf8');
main=main.replace(/const U4_OLD='[^']+';/,`const U4_OLD='${meta.old}';`).replace(/const U4_SOURCE='[a-f0-9]{40}';/,`const U4_SOURCE='${source}';`).replaceAll('/upms-private/uat4d','/upms-private/uat5a').replaceAll('5020ab8776e3ca089de1231e368211327bd7596ef795414fa8f418468a993875',meta.oldRoutingSha256).replaceAll('upms-releases/p44/stage-uat-c0751b83c1ca',meta.old.slice(home.length+1));
helper=helper.replaceAll('/upms-private/uat4d','/upms-private/uat5a').replaceAll('/upms-releases/uat4d/','/upms-releases/uat5a/');
await mkdir('tmp/uat5a',{recursive:true});await writeFile('tmp/uat5a/staging-rendered.php',main);await writeFile('tmp/uat5a/release.php',helper);
if(action==='prepare')execFileSync(scp,['-i',key,'-o','BatchMode=yes','-o','StrictHostKeyChecking=yes',resolve('tmp/uat5a/release.zip'),resolve('tmp/uat5a/release.php'),target+':'+home+'/upms-private/uat5a/'],{stdio:'inherit',windowsHide:true,timeout:60000});
const result=JSON.parse(run(main,`UAT4D_ACTION=${action} UAT4D_RELEASE_HELPER=${home}/upms-private/uat5a/release.php UAT4D_ARCHIVE_SHA256=${receipt.sha256} /opt/alt/php83/usr/bin/php`));
if(!result.passed)throw Error('STAGING_ACTION_FAILED_'+(result.code||action));
if(action==='backup')await writeFile('tmp/uat5a/binding-before.json',JSON.stringify(meta,null,2));
if(action==='verify'){const before=JSON.parse(await readFile('tmp/uat5a/binding-before.json','utf8'));if(meta.expiry!==before.expiry||meta.profileSha256!==before.profileSha256)throw Error('STAGING_AUTHORIZATION_CHANGED');result.authorizationUnchanged=true;}
await writeFile('tmp/uat5a/'+action+'.json',JSON.stringify(result,null,2));console.log(JSON.stringify(result));
