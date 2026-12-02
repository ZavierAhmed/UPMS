import {jsPDF} from 'jspdf';
import {autoTable} from 'jspdf-autotable';

// Export only report content, never the application shell or browser print metadata.
export async function createReportPdf(root=document.querySelector('main')) {
 if(!root)throw Error('No report is open.');
 const frame=document.createElement('iframe');
 frame.title='Preparing report PDF';
 frame.className='report-export-frame';
 let printStyleUrl;
 document.body.append(frame);
 try {
  const target=frame.contentDocument;
  target.open();target.write('<!doctype html><html><head></head><body></body></html>');target.close();
  const loads=[];
  for(const node of document.head.querySelectorAll('style,link[rel="stylesheet"]')) {
   const copy=node.cloneNode(true);
   if(copy.tagName==='LINK')loads.push(new Promise((resolve,reject)=>{copy.onload=resolve;copy.onerror=()=>reject(Error('Report styles could not load.'));}));
   target.head.append(copy);
  }
  const shell=target.createElement('div');shell.className='simple-v1 management';shell.append(root.cloneNode(true));target.body.append(shell);
  await Promise.all(loads);
  // Activate the existing print stylesheet in the isolated report document.
  const printRules=[];
  function rules(list){for(const rule of list){if(rule.media?.mediaText.includes('print'))printRules.push(rule.cssText.replace(/@media[^{]+\{/, '@media all {'));else if(rule.cssRules)rules(rule.cssRules);}}
  for(const sheet of target.styleSheets)rules(sheet.cssRules);
  for(const style of target.querySelectorAll('style[media="print"]'))style.media='all';
  const style=target.createElement('link');style.rel='stylesheet';
  printStyleUrl=URL.createObjectURL(new Blob([printRules.join('\n')+'\n.demo-banner,.testing-banner,.environment-banner,nav,button,input,select,textarea,dialog,.no-print{display:none!important}'],{type:'text/css'}));
  style.href=printStyleUrl;
  await new Promise((resolve,reject)=>{style.onload=resolve;style.onerror=()=>reject(Error('Report print styles could not load.'));target.head.append(style);});
  const main=target.querySelector('main');
  const portrait=!!main.querySelector('.v1-challan');
  const doc=new jsPDF({orientation:portrait?'portrait':'landscape',format:main.querySelector('.paper-A3')?'a3':'a4'});
  const width=doc.internal.pageSize.getWidth(),height=doc.internal.pageSize.getHeight();
  let y=14;
  const visible=node=>frame.contentWindow.getComputedStyle(node).display!=='none';
  const text=node=>{
   if(node.nodeType===3)return node.textContent;
   if(node.nodeType!==1||!visible(node))return '';
   if(node.tagName==='BR')return '\n';
   if(node.tagName==='SMALL')return '\n'+Array.from(node.childNodes).map(text).join('')+'\n';
   if(node.classList.contains('labor-signatures'))return Array.from(node.children).map(text).join(' · ');
   return Array.from(node.childNodes).map(text).join('')+(['P','DIV','DT','DD','SMALL','H1','H2','H3','H4','H5','H6','LI'].includes(node.tagName)?'\n':'');
  };
  function paragraph(value,size=9,x=14){
   const lines=doc.setFontSize(size).splitTextToSize(value.trim(),width-x-14);
   for(const line of lines){if(y+5>height-14){doc.addPage();y=14;}doc.text(line,x,y);y+=size*.45;}
   y+=2;
  }
  async function walk(node){
   if(node.nodeType!==1||!visible(node)||['SCRIPT','STYLE','LINK','CAPTION','COLGROUP'].includes(node.tagName))return;
   if(node.classList.contains('upms-print-header')){
    if(y+40>height-14){doc.addPage();y=14;}
    const start=y,img=node.querySelector('img');
    if(img){await img.decode();const canvas=target.createElement('canvas');canvas.width=240;canvas.height=240;canvas.getContext('2d').drawImage(img,0,0,240,240);doc.addImage(canvas.toDataURL('image/png'),'PNG',14,start,20,20);}
    for(const child of node.querySelectorAll('strong,h1,p'))paragraph(text(child),child.tagName==='H1'?13:9,42);
    y=Math.max(y,start+23);doc.setDrawColor(217,120,32).line(14,y,width-14,y);y+=6;return;
   }
   if(node.tagName==='DL'){
    const pairs=Array.from(node.querySelectorAll('dt')).filter(visible).map(dt=>[text(dt).trim(),text(dt.nextElementSibling).trim()]);
    if(pairs.length){autoTable(doc,{body:pairs,startY:y,margin:14,theme:'plain',styles:{fontSize:9,cellPadding:1.5},columnStyles:{0:{fontStyle:'bold'}}});y=doc.lastAutoTable.finalY+4;}return;
   }
   if(node.tagName==='IMG'){
    await node.decode();const canvas=target.createElement('canvas');canvas.width=240;canvas.height=240;
    const ctx=canvas.getContext('2d');ctx.drawImage(node,0,0,240,240);
    if(y+22>height-14){doc.addPage();y=14;}doc.addImage(canvas.toDataURL('image/png'),'PNG',14,y,20,20);y+=23;return;
   }
   if(node.tagName==='TABLE'){
    const row=r=>Array.from(r.cells).filter(visible).map(cell=>({content:text(cell).trim(),colSpan:cell.colSpan,rowSpan:cell.rowSpan}));
    const head=Array.from(node.tHead?.rows||[]).filter(visible).map(row);
    const body=Array.from(node.tBodies).flatMap(b=>Array.from(b.rows)).filter(visible).map(row);
    const foot=Array.from(node.tFoot?.rows||[]).filter(visible).map(row);
    autoTable(doc,{head,body,foot,startY:y,margin:14,styles:{fontSize:9,cellPadding:2,overflow:'linebreak'},headStyles:{fillColor:[47,49,52]},rowPageBreak:'avoid',showHead:'everyPage',showFoot:'lastPage'});
    y=doc.lastAutoTable.finalY+5;return;
   }
   if(/^H[1-6]$/.test(node.tagName)||['P','DT','DD','STRONG','SPAN'].includes(node.tagName)) {const value=text(node);if(value.trim())paragraph(value,/^H/.test(node.tagName)?12:9);return;}
   for(const child of node.childNodes){if(child.nodeType===3){if(child.textContent.trim())paragraph(child.textContent);}else await walk(child);}
  }
  await walk(main);
  const pages=doc.getNumberOfPages();
  for(let page=1;page<=pages;page++){doc.setPage(page);doc.setFontSize(8).text('Page '+page+' of '+pages,width-14,height-7,{align:'right'});}
  return doc;
 }finally{frame.remove();if(printStyleUrl)URL.revokeObjectURL(printStyleUrl);}
}

export async function printReport(){
 try{const doc=await createReportPdf();doc.save('UPMS-report.pdf');}
 catch(error){window.alert('PDF could not be generated: '+error.message);}
}
