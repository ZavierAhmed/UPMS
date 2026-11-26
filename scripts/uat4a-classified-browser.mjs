import puppeteer from 'puppeteer-core';
import assert from 'node:assert/strict';
import {readFile,writeFile,mkdir} from 'node:fs/promises';
import {resolve} from 'node:path';
import {createDatabase} from '../server/src/identity/database.js';
const dir='docs/uat4a-financial-acceptance/evidence/browser';await mkdir(dir,{recursive:true});
const env=JSON.parse(await readFile('tmp/php-runtime/uat4a-classification-private.json','utf8')),login=JSON.parse(await readFile('tmp/php-runtime/uat4a-classified-owner.json','utf8')),db=createDatabase(env);
const browser=await puppeteer.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--no-proxy-server']});
const results=[];
try{
 const page=await browser.newPage();await page.setViewport({width:1440,height:1000});page.setDefaultTimeout(30000);
 await page.goto('http://127.0.0.1:5271/management');await page.waitForSelector('input[name="username"]');await page.type('input[name="username"]',login.username);await page.type('input[name="password"]',login.password);await page.click('form button');await page.waitForFunction(()=>document.body.textContent.includes('Welcome,'));
 const customers=await db('customer_classified_journal').select('customer_id').groupBy('customer_id').havingRaw('COUNT(DISTINCT ledger_type)=2');assert.ok(customers.length);const customer=String(customers[0].customer_id);
 async function download(label,name){const cdp=await page.createCDPSession();await cdp.send('Browser.setDownloadBehavior',{behavior:'allowAndName',downloadPath:resolve('tmp/uat4a/downloads'),eventsEnabled:true});let guid;const done=new Promise((yes,no)=>{const timer=setTimeout(()=>no(Error('Download timeout '+name)),30000);cdp.on('Browser.downloadWillBegin',e=>{guid=e.guid;});cdp.on('Browser.downloadProgress',e=>{if(e.guid===guid&&e.state==='completed'){clearTimeout(timer);yes(guid);}});});await page.evaluate(label=>Array.from(document.querySelectorAll('button')).find(b=>b.textContent.trim()===label&&!b.disabled).click(),label);await writeFile(dir+'/'+name,await readFile(resolve('tmp/uat4a/downloads',await done)));await cdp.detach();}
 for(const type of ['GST','NON_GST']){
  const expected=(await db('customer_classified_journal').where({customer_id:customer,ledger_type:type}).orderBy('id','desc')).map(r=>String(r.document_id));
  const pages=await page.evaluate(async(customer,type)=>{const rows=[];let cursor;do{const r=await fetch('/api/v1/management/sales/customers/'+customer+'/ledger?'+new URLSearchParams({ledgerType:type,limit:'1',...(cursor?{cursor}:{})})).then(r=>r.json());if(!r.records)throw Error('Classified report denied');rows.push(...r.records);cursor=r.nextCursor;}while(cursor);return rows;},customer,type);
  assert.deepEqual(pages.map(r=>String(r.document_id)),expected);assert.equal(new Set(expected).size,expected.length);assert.ok(pages.every(r=>r.ledger_type===type&&r.description));
  await page.goto('http://127.0.0.1:5271/management/customer-ledgers?customer='+customer);await page.waitForSelector('.customer-ledger select');
  await page.waitForFunction(customer=>Array.from(document.querySelectorAll('.ledger-selection label:first-child select option')).some(o=>o.value===customer),{},customer);await page.select('.ledger-selection label:first-child select',customer);
  await page.waitForNetworkIdle({idleTime:300});const selection=await page.evaluateHandle(()=>Array.from(document.querySelectorAll('label')).find(l=>l.textContent.startsWith('Ledger view'))?.querySelector('select'));await selection.asElement().select(type);await selection.dispose();
  await page.waitForFunction(type=>document.body.textContent.includes('Classification: '+type),{},type);
  await page.waitForFunction(()=>Array.from(document.querySelectorAll('button')).some(b=>b.textContent.trim()==='Export Excel'));
  await download('Export Excel',type.toLowerCase()+'-ledger.xlsx');await download('Print / Save as PDF',type.toLowerCase()+'-ledger.pdf');await page.screenshot({path:dir+'/'+type.toLowerCase()+'-ledger.png',fullPage:true});
  results.push({classification:type,customer,transactions:expected.length,paginationLimit:1,noDuplicateRows:true,isolated:true,pdfDownloaded:true,excelDownloaded:true});
 }
 await writeFile(dir+'/classified-results.json',JSON.stringify({passed:true,results},null,2));console.log('GST/NON_GST posted pagination, PDFs and XLSX verified');
}finally{await browser.close();await db.destroy();}
