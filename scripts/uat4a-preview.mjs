import {readFile} from 'node:fs/promises';
import {createServer} from 'node:http';
import {employeePreview} from './uath1-preview.mjs';
const f=JSON.parse(await readFile('tmp/php-runtime/uat4a-current.json','utf8'));
const app=await employeePreview(f.bindingPath,{port:5270,cookieName:'upms_uat4a'});
createServer((req,res)=>{
 const end=res.end.bind(res);res.end=(data,...args)=>{if(data&&String(res.getHeader('Content-Type')).startsWith('text/html'))data=Buffer.from(data.toString().replace('<body>','<body><aside class="testing-banner no-print" style="padding:12px;background:#ffda99">UPMS CLIENT TESTING — DATA ENTERED HERE IS NOT PRODUCTION DATA</aside>'));return end(data,...args);};
 app.handler(req,res).catch(()=>{if(!res.headersSent)res.writeHead(503);res.end('Isolated UAT-4A unavailable; no reset performed.');});
}).listen(5270,'127.0.0.1',()=>console.log('Guarded PHP acceptance: http://127.0.0.1:5270/management'));
