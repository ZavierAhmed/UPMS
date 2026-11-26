import puppeteer from 'puppeteer-core';
import {mkdir,writeFile} from 'node:fs/promises';
import assert from 'node:assert/strict';
const dir='docs/uat4-report-ledger-improvements/evidence';await mkdir(dir,{recursive:true});
const browser=await puppeteer.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--no-proxy-server']});
const cases=[['delivery-challan','/documents/1','.v1-challan'],['customer-ledger','/ledgers?party=1','.party-ledger-report table'],['vendor-ledger','/ledgers?party=2','.party-ledger-report table'],['customer-receipt','/documents/2','.payment-detail'],['vendor-payment','/documents/3','.payment-detail'],['expense-document','/documents/4','.document-detail'],['purchase-document','/documents/5','.document-detail'],['adjustment','/documents/6','.document-detail'],['production-stock-in','/documents/7','.production-labor-summary'],['sales-return-document','/documents/8','.document-detail'],['refund-document','/documents/9','.financial-refunds'],['stock-opening','/documents/10','.document-detail'],['employee-payment','/employee-hafta?payment=1','.payment-detail'],...['stock','movements','sales','purchases','returns','clientPayments','vendorPayments','hafta'].map(r=>[r,'/reports?report='+r,'main table']),['company-transactions','/company-transactions','main table'],['expense-category','/expense-reports?group=category','main table'],['expense-employee','/expense-reports?group=employee','main table'],['money-account','/money-accounts?view=statement&account=71','main table'],['cheque-register','/cheques','main table'],['cheque-acknowledgment','/cheques?id=1','.cheque-facts'],['employee-hafta','/employee-hafta','main table']];
const results=[];
try{
 const page=await browser.newPage();page.setDefaultTimeout(12000);await page.setViewport({width:1440,height:1000});
 for(const [name,path,selector]of cases){
  const errors=[];page.removeAllListeners('pageerror');page.on('pageerror',e=>errors.push(e.message));
  try{
   await page.goto('http://127.0.0.1:5266/management'+path);await page.waitForSelector(selector);await page.waitForNetworkIdle({idleTime:150});
   assert.equal(await page.$eval('.testing-banner',e=>getComputedStyle(e).display!=='none'),true);
   if(['delivery-challan','customer-ledger'].includes(name)){
    await page.screenshot({path:dir+'/'+name+'-after.png',fullPage:true});
    await page.emulateMediaType('print');await page.screenshot({path:dir+'/'+name+'-print-preview.png',fullPage:true});await page.emulateMediaType('screen');
    const saved=await page.evaluate(name=>{const node=document.querySelector(name==='customer-ledger'?'.party-ledger-report tbody tr td:nth-child(2)':'.v1-challan-total');const saved=node.innerHTML;if(name==='customer-ledger')node.textContent='Delivery Challan DC-2026-0056';else node.hidden=true;return saved;},name);
    await page.screenshot({path:dir+'/'+name+'-before-reconstruction.png',fullPage:true});
    await page.evaluate((name,saved)=>{const node=document.querySelector(name==='customer-ledger'?'.party-ledger-report tbody tr td:nth-child(2)':'.v1-challan-total');node.innerHTML=saved;node.hidden=false;},name,saved);
   }
   const pdf=await page.evaluate(async()=>{const {createReportPdf}=await import('/management/src/reportPdf.js');const doc=await createReportPdf();return {base64:doc.output('datauristring').split(',')[1],pages:doc.getNumberOfPages()};});
   await writeFile(dir+'/'+name+'.pdf',Buffer.from(pdf.base64,'base64'));
   if(name==='customer-ledger'){
    const xlsx=await page.evaluate(async()=>{const {workbook}=await import('/management/src/simpleV1Export.js');const r=await fetch('/api/v1/management/simple-v1/ledgers/1').then(r=>r.json());const blob=workbook(['Date','Description','Reference','Debit','Credit','Balance'],r.records.map(r=>[r.date,r.displayParticulars||r.particulars,r.displayReference||r.reference,r.debit,r.credit,r.balance]));return Array.from(new Uint8Array(await blob.arrayBuffer()));});
    await writeFile(dir+'/customer-ledger.xlsx',Buffer.from(xlsx));
   }
   results.push({name,path,passed:true,pages:pdf.pages,errors});console.log(name+': '+pdf.pages+' pages');
  }catch(e){results.push({name,path,passed:false,error:e.message,errors});console.log(name+': FAILED '+e.message.slice(0,160));}
 }
 // Stress the real ledger layout without adding financial transactions to a database.
 await page.goto('http://127.0.0.1:5266/management/ledgers?party=1');await page.waitForSelector('.party-ledger-report table');
 await page.evaluate(()=>{const body=document.querySelector('main tbody'),source=body.firstElementChild;for(let i=0;i<100;i++){const row=source.cloneNode(true);row.children[1].textContent=('Long historical item description '.repeat(8))+' (01)\n700 ML SHELL (01)';body.append(row);}});
 const stress=await page.evaluate(async()=>{const {createReportPdf}=await import('/management/src/reportPdf.js');const doc=await createReportPdf();return {base64:doc.output('datauristring').split(',')[1],pages:doc.getNumberOfPages()};});
 assert.ok(stress.pages>1);await writeFile(dir+'/ledger-multipage.pdf',Buffer.from(stress.base64,'base64'));results.push({name:'ledger-multipage',passed:true,pages:stress.pages,layoutOnly:true});
 await page.setViewport({width:390,height:844});await page.goto('http://127.0.0.1:5266/management/ledgers?party=1');await page.waitForSelector('.party-ledger-report table');await page.screenshot({path:dir+'/customer-ledger-mobile.png',fullPage:true});results.push({name:'mobile-ledger',passed:await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1)});
}finally{await browser.close();await writeFile(dir+'/browser-results.json',JSON.stringify({syntheticOnly:true,productionContacted:false,results},null,2));}
assert.ok(results.every(r=>r.passed),'Some acceptance checks failed; see browser-results.json');
