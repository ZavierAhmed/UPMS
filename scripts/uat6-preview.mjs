import {readFile} from 'node:fs/promises';
import {createServer} from 'node:http';
import {resolve} from 'node:path';
import {employeePreview} from './uath1-preview.mjs';
const fixture=JSON.parse(await readFile('tmp/php-runtime/uat6-current.json','utf8'));
const {handler}=await employeePreview(resolve(fixture.binding.directory,'binding.json'),{port:5216,cookieName:'upms_uat6_local'});
createServer((req,res)=>handler(req,res).catch(()=>{if(!res.headersSent)res.writeHead(503);res.end('Isolated UAT-6 unavailable; existing data preserved.');})).listen(5216,'127.0.0.1',()=>console.log('Synthetic UAT-6 preview: http://127.0.0.1:5216/management'));
