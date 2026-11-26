import {cp,mkdtemp,readFile,writeFile} from 'node:fs/promises';
import {resolve} from 'node:path';
// The production build selects PHP SimpleV1. Retained Node integration tests
// must explicitly select their own existing Management entry in a private copy.
export async function legacyManagementAssets(){
 const root=await mkdtemp(resolve('tmp/php-runtime/legacy-browser-'));
 await cp(resolve('upms.client/dist/management'),root,{recursive:true});
 const file=resolve(root,'index.html');await writeFile(file,(await readFile(file,'utf8')).replace(/\sdata-upms-mode="simple-v1"/g,''));
 return root;
}
