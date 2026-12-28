import {jsPDF} from 'jspdf';
import {autoTable} from 'jspdf-autotable';
import logoUrl from '../../src/assets/unique_plastic_logos_hd/unique_plastic.svg';
import {reportCompany as company} from './reportCompany.js';

export const quotationIntroduction='WITH ALL DUE RESPECT UNIQUE PLASTIC INDUSTRIES WOULD LIKE TO STEER YOUR ATTENTION TOWARDS OUR PRODUCT PRICES OF THE GOODS THAT WE MANUFACTURE. YOU WILL FIND THE PRICING TABLE BELOW WELL EXPLANATORY.';
export function businessDocumentFilename(snapshot){
 const recipient=String(snapshot.recipient||'Recipient').replace(/[<>:"/\\|?*]/g,' ').split('').map(c=>c.charCodeAt(0)<32?' ':c).join('').replace(/\s+/g,' ').replace(/^[. ]+|[. ]+$/g,'').slice(0,120).trim()||'Recipient';
 return recipient+' '+(snapshot.kind==='BILL'?'Bill':'Quotation')+'.pdf';
}
export function businessDate(value){return /^\d{4}-\d{2}-\d{2}$/.test(value)?value.slice(8)+'-'+value.slice(5,7)+'-'+value.slice(0,4):String(value||'');}

// Dedicated business-document renderer. The generic report templates are untouched.
export function createBusinessDocumentPdf(s,{logo,signature,signatureRatio=1215/569}={}){
 const bill=s.kind==='BILL',title=bill?'BILL':'QUOTATION',doc=new jsPDF({orientation:'portrait',format:'a4'});
 const left=14,right=196,contentWidth=182,bodyBottom=224;
 let y=57;
 function page(){
  if(logo){doc.saveGraphicsState();doc.setGState(new doc.GState({opacity:.035}));doc.addImage(logo,'PNG',45,88,120,120);doc.restoreGraphicsState();doc.addImage(logo,'PNG',left,16,24,24);}
  doc.setTextColor(0).setFont('helvetica','bold').setFontSize(10).text('Date: '+businessDate(s.date),right,12,{align:'right'});
  doc.setFontSize(18);const heading='UNIQUE PLASTIC INDUSTRY',center=105;
  doc.text(heading,center,28,{align:'center'});const w=doc.getTextWidth(heading);doc.setDrawColor(0).setLineWidth(.45).line(center-w/2,30,center+w/2,30);
  doc.setFontSize(20).text(title,105,43,{align:'center'});doc.setLineWidth(.2).line(left,48,right,48);
  doc.setFont('helvetica','normal').setFontSize(11);
 }
 doc.internal.events.subscribe('addPage',page);page();
 function next(){doc.addPage();y=57;}
 function paragraph(value,{size=11,bold=false,center=false,gap=3,underline=false}={}){
  if(!String(value||'').trim())return;
  doc.setFont('helvetica',bold?'bold':'normal').setFontSize(size);
  const lines=doc.splitTextToSize(String(value),contentWidth),lineHeight=size*.43;
  for(const line of lines){if(y+lineHeight>bodyBottom)next();doc.setFont('helvetica',bold?'bold':'normal').setFontSize(size);doc.text(line,center?105:left,y,{align:center?'center':'left'});if(underline){const w=doc.getTextWidth(line),x=center?105-w/2:left;doc.setLineWidth(.25).line(x,y+1,x+w,y+1);}y+=lineHeight;}
  y+=gap;
 }
 paragraph('To: '+s.recipient,{size:12,bold:true});paragraph(s.address,{size:11,bold:true,gap:5});
 if(!bill)paragraph(s.introduction,{size:11,gap:6});
 const head=bill?['S. NO.','DESCRIPTION','QUANTITY','RATE','AMOUNT']:['S. NO.','DESCRIPTION','SIZE','MIN QTY','UNIT PRICE'];
 const body=s.lines.map((l,i)=>bill?[String(i+1),l.description,l.quantity,l.rate,l.amount]:[String(i+1),l.description,l.size??'',l.minimumQuantity??'',l.rate]);
 if(bill)for(const entry of s.additionalEntries||[])body.push(['',entry.description,'','',entry.amount]);
 if(y+22>bodyBottom)next();
 autoTable(doc,{head:[head],body,...(bill?{foot:[[{content:'TOTAL · PKR',colSpan:4,styles:{halign:'right'}},s.total]]}:{}),startY:y,margin:{left,right:14,top:57,bottom:73},tableWidth:contentWidth,theme:'grid',styles:{font:'helvetica',fontSize:11,textColor:0,lineColor:0,lineWidth:.2,cellPadding:2.8,minCellHeight:10,overflow:'linebreak',valign:'middle'},headStyles:{fillColor:0,textColor:255,fontStyle:'bold',halign:'center',fontSize:10},footStyles:{fillColor:255,textColor:0,fontStyle:'bold',fontSize:13,minCellHeight:12},columnStyles:bill?{0:{cellWidth:18,halign:'center'},1:{cellWidth:78},2:{cellWidth:25,halign:'right'},3:{cellWidth:29,halign:'right'},4:{cellWidth:32,halign:'right'}}:{0:{cellWidth:18,halign:'center'},1:{cellWidth:76},2:{cellWidth:27,halign:'center'},3:{cellWidth:27,halign:'center'},4:{cellWidth:34,halign:'right'}},rowPageBreak:'avoid',showHead:'everyPage',showFoot:'lastPage'});
 y=doc.lastAutoTable.finalY+8;
 if(!bill){if(y+28>bodyBottom)next();paragraph('NOTE:',{bold:true,underline:true});paragraph('ALL THE RATES MENTIONED ABOVE ARE '+(s.gstIncluded?'INCLUSIVE':'EXCLUSIVE')+' OF G.S.T.',{bold:true,size:11});}
 paragraph(s.gstLabel|| (s.gstIncluded?'Including GST':'Excluding GST'),{bold:true});paragraph(s.remarks);paragraph(s.notes);
 if(!bill){if(y+25>bodyBottom)next();y+=4;paragraph('THANK YOU FOR YOUR BUSINESS!',{size:12,bold:true,center:true,gap:4});paragraph('IF YOU HAVE ANY QUERIES REGARDING THIS QUOTATION, FEEL FREE TO CONTACT.',{size:10.5,bold:true,center:true});}
 // The content flow always stops above this reserved final-page signature area.
 const signatureWidth=45,signatureHeight=signatureWidth/signatureRatio,signatureTop=235;
 if(signature)doc.addImage(signature,'PNG',left+4,signatureTop,signatureWidth,signatureHeight);
 doc.setFont('helvetica','bold').setFontSize(12).text('Authorized By',left+26.5,signatureTop+signatureHeight+7,{align:'center'});
 const pages=doc.getNumberOfPages();
 for(let p=1;p<=pages;p++){doc.setPage(p);doc.setDrawColor(0).setLineWidth(.2).line(left,271,right,271);doc.setFont('helvetica','normal').setFontSize(8.5);doc.text(company.address,105,277,{align:'center'});doc.text(company.phones.map(p=>p.label).join('  |  ')+'  |  '+company.email,105,282,{align:'center'});doc.setFont('helvetica','bold').setFontSize(9).text(company.website.replace(/^https?:\/\//,''),105,287,{align:'center'});doc.setFont('helvetica','normal').setFontSize(8).text('Page '+p+' of '+pages,right,293,{align:'right'});}
 return doc;
}
async function imageData(url){const image=new Image();image.src=url;await image.decode();const canvas=document.createElement('canvas');canvas.width=image.naturalWidth||600;canvas.height=image.naturalHeight||600;canvas.getContext('2d').drawImage(image,0,0);return{data:canvas.toDataURL('image/png'),ratio:canvas.width/canvas.height};}
export async function printBusinessDocument(snapshot){
 try{const [logo,signature]=await Promise.all([imageData(logoUrl),imageData('/api/v1/management/simple-v1/uat6/signature/'+snapshot.signatureSha256)]);createBusinessDocumentPdf(snapshot,{logo:logo.data,signature:signature.data,signatureRatio:signature.ratio}).save(businessDocumentFilename(snapshot));}
 catch(error){window.alert('PDF could not be generated: '+error.message);}
}
