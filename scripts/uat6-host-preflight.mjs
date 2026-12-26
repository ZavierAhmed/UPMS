import {readFile,writeFile} from 'node:fs/promises';
import {execFileSync} from 'node:child_process';
const source=await readFile('scripts/uat6-host-preflight.php','utf8');
let output;try{output=execFileSync('C:/Windows/System32/OpenSSH/ssh.exe',['-T','-i',process.env.USERPROFILE+'/.ssh/upms_godaddy','-o','BatchMode=yes','-o','StrictHostKeyChecking=yes','-o','ConnectTimeout=15','tsn6az96j3v7@unique-plastic.com','/opt/alt/php83/usr/bin/php'],{input:source,encoding:'utf8',timeout:60000,windowsHide:true,stdio:['pipe','pipe','inherit']});}catch(e){if(e.stdout)await writeFile('tmp/uat6/evidence/host-preflight-failure.json',e.stdout);throw Error('STAGING_PREFLIGHT_FAILED');}
const result=JSON.parse(output);await writeFile('tmp/uat6/evidence/host-preflight.json',JSON.stringify(result,null,2));console.log(JSON.stringify(result));if(!result.passed)throw Error('STAGING_PREFLIGHT_FAILED');
