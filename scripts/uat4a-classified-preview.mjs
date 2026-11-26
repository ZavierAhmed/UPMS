import {readFile,writeFile,copyFile} from 'node:fs/promises';
import {randomBytes} from 'node:crypto';
import {createApp} from '../server/src/app.js';
import {loadConfig} from '../server/src/config/index.js';
import {identityConfig} from '../server/src/identity/config.js';
import {createDatabase} from '../server/src/identity/database.js';
import {createIdentityService} from '../server/src/identity/service.js';
import {legacyManagementAssets} from '../server/tests/mysql/legacy-management-assets.js';
const path='tmp/php-runtime/uat4a-classification-private.json';
try{await readFile(path);}catch{await copyFile('tmp/php-runtime/uat4a-classified-private.json',path);}
const env=JSON.parse(await readFile(path,'utf8')),db=createDatabase(env),service=createIdentityService(db);
const loginPath='tmp/php-runtime/uat4a-classified-owner.json';let login;
try{login=JSON.parse(await readFile(loginPath,'utf8'));}catch{
 const row=await db('sessions as s').join('user_roles as r','r.user_id','s.user_id').where({'r.role_code':'administrator','s.revoked':false}).orderBy('s.idle_expires','desc').select('s.*').first();
 if(!row)throw Error('An existing authorized synthetic administrator session is required');
 const session={...JSON.parse(row.data),recordHash:row.token_hash};login={username:'uat4a-reviewer',password:randomBytes(24).toString('hex')};
 await service.create(session,{...login,displayName:'UAT4A Synthetic Reviewer',roles:['administrator'],reason:'Isolated owner acceptance account'});await writeFile(loginPath,JSON.stringify(login));
}
const root=await legacyManagementAssets();
const htmlPath=root+'/index.html';await writeFile(htmlPath,(await readFile(htmlPath,'utf8')).replace('<body>','<body><aside class="testing-banner no-print">UPMS CLIENT TESTING — DATA ENTERED HERE IS NOT PRODUCTION DATA</aside>'));
const management={...identityConfig({MANAGEMENT_ENABLED:'true',MANAGEMENT_LOCAL_HTTP:'true',MANAGEMENT_ORIGIN:'http://127.0.0.1:5271',SESSION_SECRET:randomBytes(40).toString('hex')}),root};
createApp({config:loadConfig({NODE_ENV:'testing',ALLOWED_HOSTS:'127.0.0.1',INQUIRY_MODE:'Disabled'}),management,identityDatabase:db}).listen(5271,'127.0.0.1',()=>console.log('Guarded retained classified application: http://127.0.0.1:5271/management'));
