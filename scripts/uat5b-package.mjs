// Reuse the verified UAT-4D management packager; only source identity/output/banner change.
import {readFile,mkdir,writeFile} from 'node:fs/promises';
import {execFileSync} from 'node:child_process';
import {resolve} from 'node:path';
import {pathToFileURL} from 'node:url';
const source=process.argv.find(v=>v.startsWith('--source='))?.slice(9);
if(!/^[a-f0-9]{40}$/.test(source||''))throw Error('EXPLICIT_APPLICATION_COMMIT_REQUIRED');
let code=await readFile('scripts/uat4d-package.mjs','utf8');
code=code.replace(/const source='[a-f0-9]{40}';/,`const source='${source}';`).replace("'./lib/deterministic-zip.mjs'",JSON.stringify(pathToFileURL(resolve('scripts/lib/deterministic-zip.mjs')).href)).replaceAll('tmp/uat4d','tmp/uat5b').replaceAll('uat4d-staging.css','uat5b-staging.css').replaceAll('uat4d-banner','uat5b-banner');
// The new migrated target uses its own pinned migration authorization; never reuse stage-43 evidence.
const begin=code.indexOf("const adapter=JSON.parse"),end=code.indexOf("await tree('tmp/phase-4/vendor-stage/vendor'");
if(begin<0||end<=begin)throw Error('PACKAGE_TEMPLATE_CHANGED');
code=code.slice(0,begin)+"const adapterPath='private/backend/app/Upms/CumulativeProduction.php';\nconst adapter={hostedSha256:hash(files.get(adapterPath))};\n"+code.slice(end);
code=code.replace("database:'upms_stage_43',creationEnabled:false","database:'upms_stage_5',creationEnabled:true");
await mkdir('tmp/uat5b',{recursive:true});await writeFile('tmp/uat5b/package-rendered.mjs',code);
execFileSync(process.execPath,['tmp/uat5b/package-rendered.mjs'],{stdio:'inherit',windowsHide:true});
