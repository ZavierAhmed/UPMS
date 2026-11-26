import {readFile,readdir,writeFile} from 'node:fs/promises';
import {pathToFileURL} from 'node:url';
import assert from 'node:assert/strict';
const {getDocument}=await import(pathToFileURL(process.argv[2]).href);
const dir='docs/uat4-report-ledger-improvements/evidence',results=[];
for(const file of (await readdir(dir)).filter(f=>f.endsWith('.pdf'))){
 const pdf=await getDocument({data:new Uint8Array(await readFile(dir+'/'+file)),useSystemFonts:true}).promise;
 const pages=[];
 for(let page=1;page<=pdf.numPages;page++){
  const p=await pdf.getPage(page),content=await p.getTextContent(),text=content.items.map(i=>i.str).join('\n');
  assert.ok(text.trim().length>30,file+' blank page');
  for(const forbidden of [/CLIENT TESTING/i,/Staff Management/i,/https?:\/\//i,/\/management\//i,/Open navigation/i,/Sign out/i])assert.ok(!forbidden.test(text),file+' forbidden metadata '+forbidden);
  assert.ok(text.includes('Page '+page+' of '+pdf.numPages),file+' application numbering');
  pages.push({page,characters:text.length});
  if(page===1)assert.ok(text.includes('Unique Plastic Industry'),file+' company identity');
  if(file==='customer-ledger.pdf'){for(const expected of ['1 LTR MG (01)','700 ML SHELL (01)','109,500.00','108,500.00'])assert.ok(text.includes(expected),file+' missing '+expected);}
 }
 results.push({file,pages:pdf.numPages,passed:true,pageChecks:pages});await pdf.destroy();
}
await writeFile(dir+'/pdf-content-results.json',JSON.stringify({passed:true,results},null,2));
console.log(results.length+' generated PDFs passed text, identity, metadata and nonblank-page checks');
