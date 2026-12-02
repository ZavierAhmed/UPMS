// Staging-only package: same deterministic ZIP/vendor-proof mechanism as P4; no public site.
import {readFile,writeFile,readdir,lstat,mkdir} from 'node:fs/promises';
import {execFileSync} from 'node:child_process';
import {createHash} from 'node:crypto';
import {deterministicZip} from './lib/deterministic-zip.mjs';
const source='bfd7520bd4a5a336839be5b6988c62cf8caf15ea';
execFileSync('git',['merge-base','--is-ancestor',source,'HEAD']);
execFileSync('git',['diff','--quiet',source,'--','upms.php','upms.client']);
execFileSync(process.execPath,['node_modules/vite/bin/vite.js','build','--config','vite.management.config.js'],{cwd:'upms.client',stdio:'inherit',windowsHide:true});
const hash=b=>createHash('sha256').update(b).digest('hex');
const proof=JSON.parse(await readFile('tmp/phase-4/vendor-proof.json','utf8'));
if(!proof.passed||proof.sourceLockSha256!==hash(await readFile('upms.php/composer.lock')))throw Error('VENDOR_LOCK_REJECTED');
const installed=JSON.parse(await readFile('tmp/phase-4/vendor-stage/vendor/composer/installed.json','utf8'));
if(installed.dev!==false)throw Error('PRODUCTION_VENDOR_REQUIRED');
const files=new Map();
async function tree(root,dest,filter=()=>true){for(const n of (await readdir(root)).sort()){const path=root+'/'+n,to=dest+'/'+n,s=await lstat(path);if(s.isSymbolicLink())throw Error('SYMLINK_REJECTED');if(s.isDirectory())await tree(path,to,filter);else if(filter(to)){const b=await readFile(path);if(to.startsWith('private/backend/vendor/')&&proof.files[to.slice('private/backend/vendor/'.length)]!==hash(b))throw Error('VENDOR_HASH_REJECTED');files.set(to,b);}}}
for(const dir of ['app','bootstrap','config','routes','resources'])await tree('upms.php/'+dir,'private/backend/'+dir,n=>!n.startsWith('private/backend/bootstrap/cache/')&&!/\.(?:env|log|key|sqlite|pem|pfx)$/i.test(n));
for(const n of ['artisan','composer.json','composer.lock'])files.set('private/backend/'+n,await readFile('upms.php/'+n));
const adapter=JSON.parse(await readFile('deployment/uat4d/hosted-stage-authorization.json','utf8'));
const adapterPath='private/backend/app/Upms/CumulativeProduction.php';
let authorization=files.get(adapterPath).toString().replaceAll('\r\n','\n');
if(hash(Buffer.from(authorization))!==adapter.baseSha256)throw Error('AUTHORIZATION_BASE_CHANGED');
for(const [before,after] of adapter.edits){if(authorization.split(before).length!==2)throw Error('STAGING_ADAPTER_AMBIGUOUS');authorization=authorization.replace(before,after);}
if(hash(Buffer.from(authorization))!==adapter.hostedSha256)throw Error('EXISTING_STAGING_ADAPTER_CHANGED');
files.set(adapterPath,Buffer.from(authorization));
await tree('tmp/phase-4/vendor-stage/vendor','private/backend/vendor',n=>!n.endsWith('.bat')&&!/(^|\/)\.git(?:\/|$)/.test(n));
await tree('upms.client/dist/management','management',n=>/\.(html|js|css|svg)$/.test(n));
let html=files.get('management/index.html').toString();html=html.replace('</head>','<link rel="stylesheet" href="/management/assets/uat4d-staging.css"></head>').replace('<body>','<body><aside class="uat4d-banner testing-banner no-print">CLIENT TESTING ENVIRONMENT — Data entered here is not production data.</aside>');files.set('management/index.html',Buffer.from(html));
files.set('management/assets/uat4d-staging.css',Buffer.from('.uat4d-banner{padding:12px 20px;background:#ffda99;color:#242326;text-align:center;font:600 14px/1.5 Arial,sans-serif}body:has(.uat4d-banner) .management .sidebar{top:45px}body:has(.uat4d-banner) .management .mobile-toggle{top:76px}@media(max-width:550px){.uat4d-banner{min-height:66px}}@media print{.uat4d-banner{display:none!important}}'));
for(const [to,from] of [['management/gateway.php','deployment/phase-4/gateway.php'],['management/.htaccess','deployment/phase-4/management.htaccess']])files.set(to,Buffer.from((await readFile(from)).toString().replace("style-src 'self';","style-src 'self' blob:;")));
for(const required of ['private/backend/resources/money-account-create.sql','private/backend/app/Upms/NonStockPurchase.php','private/backend/app/Upms/MoneyAccountCreation.php'])if(!files.has(required))throw Error('CUMULATIVE_COMPONENT_MISSING');
for(const n of files.keys())if(/(^|\/)(node_modules|tests|tmp|\.git)(\/|$)|(^|\/)\.env$/.test(n))throw Error('PACKAGE_EXCLUSION_FAILED');
const manifest={kind:'management-staging',sourceCommit:source,stagingOnly:true,database:'upms_stage_43',creationEnabled:false,hostedAuthorizationSha256:adapter.hostedSha256,files:Object.fromEntries([...files].map(([n,b])=>[n,hash(b)]))};files.set('RELEASE.json',Buffer.from(JSON.stringify(manifest,null,2)+'\n'));
await mkdir('tmp/uat4d',{recursive:true});const zip=deterministicZip(files);await writeFile('tmp/uat4d/release.zip',zip);const receipt={sourceCommit:source,sha256:hash(zip),manifestSha256:hash(files.get('RELEASE.json')),files:files.size,bytes:zip.length};await writeFile('tmp/uat4d/package.json',JSON.stringify(receipt,null,2));console.log(JSON.stringify(receipt));
