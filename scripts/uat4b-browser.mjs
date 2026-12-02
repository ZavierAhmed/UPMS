import puppeteer from 'puppeteer-core';
import {readFile,writeFile,mkdir} from 'node:fs/promises';
import {resolve} from 'node:path';
import assert from 'node:assert/strict';
const root='docs/uat4b-operational-improvements/evidence/browser';await mkdir(root,{recursive:true});await mkdir('tmp/uat4b/downloads',{recursive:true});
const f=JSON.parse(await readFile('tmp/php-runtime/uat4b-current.json','utf8')),ids=JSON.parse(await readFile(resolve(f.binding.directory,'ids.json'),'utf8')),session=JSON.parse(await readFile(resolve(f.binding.directory,'session.json'),'utf8'));
const browser=await puppeteer.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--no-proxy-server']});
const results=process.argv.includes('--resume')?JSON.parse(await readFile(root+'/results.json','utf8')).results:[];
try{
 const page=await browser.newPage();page.setDefaultTimeout(60000);await page.setViewport({width:1440,height:1000});await page.setCookie({name:'upms_uat4b',value:session.cookies['__Host-upms-php'],url:'http://127.0.0.1:5272',httpOnly:true});
 page.on('dialog',d=>{console.log('Unexpected report dialog: '+d.type());void d.accept();});
 const button=async label=>{await page.waitForFunction(label=>Array.from(document.querySelectorAll('button')).some(b=>b.textContent.trim()===label&&!b.disabled),{},label);await page.evaluate(label=>Array.from(document.querySelectorAll('button')).find(b=>b.textContent.trim()===label&&!b.disabled).click(),label);};
 async function download(label,name){const cdp=await page.createCDPSession();await cdp.send('Browser.setDownloadBehavior',{behavior:'allowAndName',downloadPath:resolve('tmp/uat4b/downloads'),eventsEnabled:true});const completed=new Promise((done,fail)=>{let guid;const timer=setTimeout(()=>fail(Error('Download timed out: '+name)),30000);cdp.on('Browser.downloadWillBegin',e=>{guid=e.guid;});cdp.on('Browser.downloadProgress',e=>{if(e.guid===guid&&e.state==='completed'){clearTimeout(timer);done(guid);}if(e.guid===guid&&e.state==='canceled'){clearTimeout(timer);fail(Error('Download canceled'));}});});await button(label);const guid=await completed;await writeFile(root+'/'+name,await readFile(resolve('tmp/uat4b/downloads',guid)));await cdp.detach();}

 if(process.argv.includes('--exports-only')){
  assert.equal(JSON.parse(await readFile(root+'/results.json','utf8')).actualUiNonStockSaveAndPost,true);
  await page.goto('http://127.0.0.1:5272/management');const id=await page.evaluate(async()=>{const r=await fetch('/api/v1/management/simple-v1/documents').then(r=>r.json());return r.records.find(d=>d.status==='POSTED'&&d.payload.reference?.startsWith('UAT4B-UI-')).id;});
  await page.goto('http://127.0.0.1:5272/management/documents/'+id);await page.waitForSelector('[data-document-status="POSTED"]');
 }else{
 await page.goto('http://127.0.0.1:5272/management/stock-in/new?kind=PURCHASE&nonStock=1');await page.waitForSelector('.line-row');
 assert.equal(await page.$eval('select[name="stockSource"]',e=>e.value),'NON_STOCK');
 await page.type('input[role="combobox"]','UAT4B Non-stock Vendor');await page.waitForSelector('[role="option"]');await page.click('[role="option"]');
 await page.type('input[name="reference"]','UAT4B-UI-'+Date.now());
 await page.type('.line-row label:nth-child(1) input','Maintenance supplies');await page.type('.line-row label:nth-child(2) input','2');await page.type('.line-row label:nth-child(3) input','100.00');
 assert.ok(await page.evaluate(()=>document.body.textContent.includes('Total purchase · PKR: 200.00')));
 assert.equal(await page.$eval('form.v1-form',e=>e.checkValidity()),true);await button('Save draft');await page.waitForSelector('[data-document-status="DRAFT"]');await button('Finalize entry');await page.waitForSelector('[data-document-status="POSTED"]');
 }
 assert.ok(await page.evaluate(()=>document.body.textContent.includes('Purchasing (Without Stock)')&&document.body.textContent.includes('Maintenance supplies')));await download('Print','non-stock-purchase.pdf');await page.screenshot({path:root+'/non-stock-purchase.png',fullPage:true});
 await page.goto('http://127.0.0.1:5272/management/ledgers?party='+ids.client);await page.waitForSelector('.party-ledger-report table');await page.waitForFunction(()=>document.body.textContent.includes('Qty: 1,000 × Rs. 72.00'));
 await download('Print','customer-ledger.pdf');await download('Export Excel','customer-ledger.xlsx');await page.screenshot({path:root+'/customer-ledger.png',fullPage:true});
 await page.goto('http://127.0.0.1:5272/management/reports?report=hafta');await page.waitForSelector('.hafta-output table');await page.waitForFunction(()=>document.body.textContent.includes('Qty: 500 × Rs. 75.00'));await download('Print / Save as PDF','weekly.pdf');
 await writeFile(root+'/results.json',JSON.stringify({passed:true,actualUiNonStockSaveAndPost:true,liveTotal:true,ledgerQuantityRate:true,actualPrintActions:3,actualExcelActions:1},null,2));console.log('Actual form save/post, ledger, weekly PDF and Excel passed');
}finally{await browser.close();}
