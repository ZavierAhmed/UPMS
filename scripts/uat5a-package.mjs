// Reuse the verified UAT-4D management packager; only source identity/output/banner change.
import {readFile,mkdir,writeFile} from 'node:fs/promises';
import {execFileSync} from 'node:child_process';
import {resolve} from 'node:path';
import {pathToFileURL} from 'node:url';
const source=process.argv.find(v=>v.startsWith('--source='))?.slice(9);
if(!/^[a-f0-9]{40}$/.test(source||''))throw Error('EXPLICIT_APPLICATION_COMMIT_REQUIRED');
let code=await readFile('scripts/uat4d-package.mjs','utf8');
code=code.replace(/const source='[a-f0-9]{40}';/,`const source='${source}';`).replace("'./lib/deterministic-zip.mjs'",JSON.stringify(pathToFileURL(resolve('scripts/lib/deterministic-zip.mjs')).href)).replaceAll('tmp/uat4d','tmp/uat5a').replaceAll('uat4d-staging.css','uat5a-staging.css').replaceAll('uat4d-banner','uat5a-banner');
await mkdir('tmp/uat5a',{recursive:true});await writeFile('tmp/uat5a/package-rendered.mjs',code);
execFileSync(process.execPath,['tmp/uat5a/package-rendered.mjs'],{stdio:'inherit',windowsHide:true});
