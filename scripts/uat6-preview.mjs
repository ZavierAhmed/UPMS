import {readFile} from 'node:fs/promises';
import {createServer} from 'node:http';
import {resolve} from 'node:path';
import {employeePreview} from './uath1-preview.mjs';
const fixture=JSON.parse(await readFile('tmp/php-runtime/uat6-current.json','utf8'));
const port=Number(process.argv.find(a=>a.startsWith('--port='))?.slice(7)||5216);if(![5216,5217].includes(port))throw Error('ISOLATED_PREVIEW_PORT_REJECTED');
const {handler}=await employeePreview(resolve(fixture.binding.directory,'binding.json'),{port,cookieName:'upms_uat6_local_'+port});
createServer((req,res)=>handler(req,res).catch(()=>{if(!res.headersSent)res.writeHead(503);res.end('Isolated UAT-6 unavailable; existing data preserved.');})).listen(port,'127.0.0.1',()=>console.log('Synthetic UAT-6 preview: http://127.0.0.1:'+port+'/management'));
