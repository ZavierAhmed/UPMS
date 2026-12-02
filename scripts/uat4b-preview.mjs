import {readFile} from 'node:fs/promises';
import {createServer} from 'node:http';
import {employeePreview} from './uath1-preview.mjs';
const f=JSON.parse(await readFile('tmp/php-runtime/uat4b-current.json','utf8'));
const app=await employeePreview(f.bindingPath,{port:5272,cookieName:'upms_uat4b'});
createServer((req,res)=>{
 const end=res.end.bind(res);res.end=(data,...args)=>{if(data&&String(res.getHeader('Content-Type')).startsWith('text/html'))data=Buffer.from(data.toString().replace('<body>','<body><aside class="testing-banner no-print" style="padding:12px;background:#ffda99">UPMS CLIENT TESTING — DATA ENTERED HERE IS NOT PRODUCTION DATA</aside>'));return end(data,...args);};
 app.handler(req,res).catch(()=>{if(!res.headersSent)res.writeHead(503);res.end('Isolated UAT-4B unavailable; no reset performed.');});
}).listen(5272,'127.0.0.1',()=>console.log('Guarded PHP acceptance: http://127.0.0.1:5272/management'));
