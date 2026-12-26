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
  const challan=!!main.querySelector('.v1-challan');
  const portrait=challan||!!main.querySelector('.standalone-document');
  const doc=new jsPDF({orientation:portrait?'portrait':'landscape',format:main.querySelector('.paper-A3')?'a3':'a4'});
  const width=doc.internal.pageSize.getWidth(),height=doc.internal.pageSize.getHeight();
  let y=14;
  let copyLabel=challan?'Client Copy':'';
  const logo=main.querySelector('.upms-print-header img');let watermark;
  if(logo){await logo.decode();const canvas=target.createElement('canvas');canvas.width=600;canvas.height=600;canvas.getContext('2d').drawImage(logo,0,0,600,600);watermark=canvas.toDataURL('image/png');}
  function decoratePage(){
   if(watermark){doc.saveGraphicsState();doc.setGState(new doc.GState({opacity:.035}));const size=portrait?120:130;doc.addImage(watermark,'PNG',(width-size)/2,(height-size)/2,size,size);doc.restoreGraphicsState();}
   if(copyLabel)doc.setFontSize(8).setTextColor(70).text(copyLabel,width-14,8,{align:'right'});
   doc.setTextColor(20);
  }
  doc.internal.events.subscribe('addPage',decoratePage);decoratePage();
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
   if(portrait)size=Math.max(8,size-1);
   const lines=doc.setFontSize(size).splitTextToSize(value.trim(),width-x-14);
   for(const line of lines){if(y+5>height-14){doc.addPage();y=14;}doc.text(line,x,y);y+=size*.45;}
   y+=challan?.4:portrait?1:2;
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
    if(pairs.length){const ledger=node.closest('.party-ledger-report');autoTable(doc,{...(ledger?{head:[pairs.map(p=>p[0])],body:[pairs.map(p=>p[1])]}:{body:pairs}),startY:y,margin:14,theme:'plain',styles:{fontSize:portrait?8:9,cellPadding:ledger?1:portrait?1:1.5},...(ledger?{headStyles:{fontStyle:'bold'},bodyStyles:{fontSize:11}}:{columnStyles:{0:{fontStyle:'bold'}}})});y=doc.lastAutoTable.finalY+4;}return;
   }
   if(node.tagName==='IMG'){
    await node.decode();const canvas=target.createElement('canvas');canvas.width=node.naturalWidth;canvas.height=node.naturalHeight;
    const ctx=canvas.getContext('2d');ctx.drawImage(node,0,0);
    const w=node.hasAttribute('data-authorized-signature')?45:20,h=w*node.naturalHeight/node.naturalWidth;
    if(y+h+5>height-14){doc.addPage();y=14;}doc.addImage(canvas.toDataURL('image/png'),'PNG',14,y,w,h);y+=h+3;return;
   }
   if(node.classList.contains('v1-signatures')){
    if(y+28>height-14){doc.addPage();y=14;}y+=19;doc.setDrawColor(100).setLineWidth(.2);
    for(const [label,x] of [['Receiver Signature',14],['Authorized Signature',width/2+7]]){doc.line(x,y,x+width/2-28,y);doc.setFontSize(9).text(label,x,y+5);}y+=11;return;
   }
   if(node.tagName==='TABLE'){
    const row=r=>Array.from(r.cells).filter(visible).map(cell=>({content:text(cell).trim(),colSpan:cell.colSpan,rowSpan:cell.rowSpan}));
    const head=Array.from(node.tHead?.rows||[]).filter(visible).map(row);
    const body=Array.from(node.tBodies).flatMap(b=>Array.from(b.rows)).filter(visible).map(row);
    const foot=Array.from(node.tFoot?.rows||[]).filter(visible).map(row);
    const ledger=node.closest('.party-ledger-report');
    autoTable(doc,{head,body,foot,startY:y,margin:14,styles:{fontSize:portrait?8:9,cellPadding:challan?1:portrait?1.2:2,overflow:'linebreak'},...(ledger?{columnStyles:{0:{cellWidth:22},1:{cellWidth:43},2:{cellWidth:66},3:{cellWidth:18,halign:'right'},4:{cellWidth:23,halign:'right'},5:{cellWidth:24,halign:'right'},6:{cellWidth:24,halign:'right'},7:{cellWidth:24,halign:'right'},8:{cellWidth:25,halign:'right'}}}:{}),headStyles:{fillColor:[47,49,52]},footStyles:{fillColor:[47,49,52]},rowPageBreak:'avoid',showHead:'everyPage',showFoot:'lastPage'});
    y=doc.lastAutoTable.finalY+5;return;
   }
   if(/^H[1-6]$/.test(node.tagName)||['P','DT','DD','STRONG','SPAN'].includes(node.tagName)) {const value=text(node);if(value.trim())paragraph(value,/^H/.test(node.tagName)?12:9);return;}
   for(const child of node.childNodes){if(child.nodeType===3){if(child.textContent.trim())paragraph(child.textContent);}else await walk(child);}
  }
  await walk(main);
  if(challan){
   copyLabel='Company Copy';
   // Small challans share A4. Long challans receive a complete, readable second copy
   // on subsequent pages; tables repeat their headings and never shrink their text.
   if(doc.getNumberOfPages()===1&&y<=height/2-12){doc.setLineDashPattern([2,2],0).setDrawColor(150).line(14,height/2,width-14,height/2);doc.setLineDashPattern([],0);doc.setFontSize(7).text('Cut here',width/2,height/2-2,{align:'center'});doc.setFontSize(8).text(copyLabel,width-14,height/2+7,{align:'right'});y=height/2+13;}
   else{doc.addPage();y=14;}
   await walk(main);
  }
  const pages=doc.getNumberOfPages();
  for(let page=1;page<=pages;page++){doc.setPage(page);doc.setFontSize(8).text('Page '+page+' of '+pages,width-14,height-7,{align:'right'});}
  return doc;
 }finally{frame.remove();if(printStyleUrl)URL.revokeObjectURL(printStyleUrl);}
}

export async function printReport(){
 try{const doc=await createReportPdf();doc.save('UPMS-report.pdf');}
 catch(error){window.alert('PDF could not be generated: '+error.message);}
}
