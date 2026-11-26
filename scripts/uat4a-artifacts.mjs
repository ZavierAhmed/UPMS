import {readFile,readdir,writeFile} from 'node:fs/promises';
import {pathToFileURL} from 'node:url';
import assert from 'node:assert/strict';
const {getDocument,OPS}=await import(pathToFileURL(process.argv[2]).href);
const root='docs/uat4a-financial-acceptance/evidence/browser',results=[];
for(const name of (await readdir(root)).filter(f=>f.endsWith('.pdf'))){
 const pdf=await getDocument({data:new Uint8Array(await readFile(root+'/'+name)),useSystemFonts:true}).promise;let full='';
 for(let n=1;n<=pdf.numPages;n++){
  const page=await pdf.getPage(n),content=await page.getTextContent(),text=content.items.map(i=>i.str).join('\n');full+=text;
  assert.ok(text.trim().length>30,name+' blank page');
  for(const forbidden of [/CLIENT TESTING/i,/Staff Management/i,/https?:\/\//i,/\/management\//i,/View Details/i,/Open navigation/i,/Sign out/i,/Administrator ledger diagnostics/i,/"actor_id"/i])assert.ok(!forbidden.test(text),name+' unwanted metadata '+forbidden);
  assert.ok(text.includes('Page '+n+' of '+pdf.numPages));
  if(n===1){assert.ok(text.includes('Unique Plastic Industry'),name+' identity');const ops=await page.getOperatorList();assert.ok(ops.fnArray.some(op=>[OPS.paintImageXObject,OPS.paintInlineImageXObject].includes(op)),name+' logo');}
 }
 if(name==='customer-ledger.pdf'){for(const text of ['1 LTR MG (01)','1 LTR MG (02)','700 ML SHELL (02)','109,500.00','120,315.00'])assert.ok(full.includes(text),'Posted PHP ledger missing '+text);assert.ok(!full.includes('RENAMED CURRENT MASTER'));}
 if(name==='posted-multipage.pdf'){assert.ok(pdf.numPages>1);assert.ok(full.includes('LONG HISTORICAL MANUFACTURED PACKAGING'));}
 results.push({file:name,pages:pdf.numPages,passed:true,logo:true,identity:true,noBrowserMetadata:true,noBlankPages:true});await pdf.destroy();
}
await writeFile(root+'/pdf-checks.json',JSON.stringify({passed:true,files:results.length,pages:results.reduce((n,r)=>n+r.pages,0),results},null,2));console.log(results.length+' real downloaded PDFs passed content, logo and page checks');
