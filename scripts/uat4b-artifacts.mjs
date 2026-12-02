import {readFile,readdir,writeFile} from 'node:fs/promises';
import {pathToFileURL} from 'node:url';
import assert from 'node:assert/strict';
const {getDocument,OPS}=await import(pathToFileURL(process.argv[2]).href);
const root='docs/uat4b-operational-improvements/evidence/browser',results=[];
for(const name of (await readdir(root)).filter(f=>f.endsWith('.pdf'))){
 const pdf=await getDocument({data:new Uint8Array(await readFile(root+'/'+name)),useSystemFonts:true}).promise;let full='';
 for(let n=1;n<=pdf.numPages;n++){
  const page=await pdf.getPage(n),content=await page.getTextContent(),text=content.items.map(i=>i.str).join('\n');full+=text;
  assert.ok(text.trim().length>30,name+' blank page');
  for(const forbidden of [/CLIENT TESTING/i,/Staff Management/i,/https?:\/\//i,/\/management\//i,/View Details/i,/Open navigation/i,/Sign out/i,/Administrator ledger diagnostics/i,/"actor_id"/i])assert.ok(!forbidden.test(text),name+' unwanted metadata '+forbidden);
  assert.ok(text.includes('Page '+n+' of '+pdf.numPages));
  if(n===1){assert.ok(text.includes('Unique Plastic Industry'),name+' identity');const ops=await page.getOperatorList();assert.ok(ops.fnArray.some(op=>[OPS.paintImageXObject,OPS.paintInlineImageXObject].includes(op)),name+' logo');}
 }
 if(name==='customer-ledger.pdf'){for(const expected of ['Qty: 500 × Rs. 75.00','Qty: 1,000 × Rs. 72.00','109,500.00','147,000.00'])assert.ok(full.includes(expected),expected);assert.ok(!full.includes('Renamed master'));}
 if(name==='non-stock-purchase.pdf'){assert.ok(full.includes('Purchasing (Without Stock)'));assert.ok(full.includes('Maintenance supplies'));}
 if(name==='weekly.pdf')assert.ok(full.includes('Qty: 500 × Rs. 75.00'));
 results.push({file:name,pages:pdf.numPages,passed:true,logo:true,identity:true,noBrowserMetadata:true,noBlankPages:true});await pdf.destroy();
}
await writeFile(root+'/pdf-checks.json',JSON.stringify({passed:true,files:results.length,pages:results.reduce((n,r)=>n+r.pages,0),results},null,2));console.log(results.length+' real downloaded PDFs passed content, logo and page checks');
