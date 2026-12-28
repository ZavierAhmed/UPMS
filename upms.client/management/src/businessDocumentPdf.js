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

export const hasDocumentValue=value=>value!==null&&value!==undefined&&String(value).trim()!=='';
export function businessDocumentColumns(snapshot){
 const bill=snapshot.kind==='BILL';
 const definitions=[{key:'number',title:'S. NO.',weight:14,align:'center'},{key:'description',title:'DESCRIPTION',weight:82},
  {key:'size',title:'SIZE',weight:26,optional:true,align:'center'},{key:'minimumQuantity',title:'MIN QTY',weight:28,optional:true,align:'center'},
  ...(bill?[{key:'quantity',title:'QUANTITY',weight:snapshot.version===2&&snapshot.gstIncluded?30:24,align:'right'}]:[]),{key:'rate',title:bill?'RATE':'UNIT PRICE',weight:30,align:'right'},
  ...(bill&&snapshot.version===2&&snapshot.gstIncluded?[{key:'gstRate',title:'GST (18%)',weight:30,align:'right'}]:[]),
  ...(bill?[{key:'amount',title:'AMOUNT',weight:34,align:'right'}]:[])];
 const columns=definitions.filter(c=>!c.optional||snapshot.lines.some(l=>hasDocumentValue(l[c.key]))),weight=columns.slice(1).reduce((n,c)=>n+c.weight,0);
 return columns.map((c,i)=>({...c,width:i===0?14:168*c.weight/weight}));
}

// Dedicated business documents; no report-template or financial calculation changes.
export function createBusinessDocumentPdf(s,{logo,signature,signatureRatio=1215/569}={}){
 const bill=s.kind==='BILL',title=bill?'BILL':'QUOTATION',doc=new jsPDF({orientation:'portrait',format:'a4'});
 const left=14,right=196,contentWidth=182,bodyBottom=226;
 const charcoal=[43,46,49],orange=[211,112,48],muted=[99,104,109],warm=[249,247,243],rule=[218,219,218];
 const columns=businessDocumentColumns(s);let y=61;
 function page(){
  if(logo){doc.saveGraphicsState();doc.setGState(new doc.GState({opacity:.035}));doc.addImage(logo,'PNG',45,88,120,120);doc.restoreGraphicsState();doc.addImage(logo,'PNG',left,15,24,24);}
  doc.setTextColor(...muted).setFont('helvetica','bold').setFontSize(9).text('Date: '+businessDate(s.date),right,11,{align:'right'});
  doc.setTextColor(...charcoal).setFontSize(17).text('UNIQUE PLASTIC INDUSTRY',105,27,{align:'center'});
  const headingWidth=doc.getTextWidth('UNIQUE PLASTIC INDUSTRY');doc.setDrawColor(...orange).setLineWidth(.6).line(105-headingWidth/2,30,105+headingWidth/2,30);
  doc.setFontSize(24).text(title,105,46,{align:'center'});
  doc.setDrawColor(...rule).setLineWidth(.25).line(left,53,right,53);doc.setDrawColor(...orange).setLineWidth(1).line(left,53,left+17,53);
  doc.setFont('helvetica','normal').setFontSize(11).setTextColor(...charcoal);
 }
 doc.internal.events.subscribe('addPage',page);page();
 function next(){doc.addPage();y=62;}
 function paragraph(value,{size=10.5,bold=false,center=false,gap=3}={}){
  if(!hasDocumentValue(value))return;
  doc.setFont('helvetica',bold?'bold':'normal').setFontSize(size);
  const lines=doc.splitTextToSize(String(value),contentWidth),lineHeight=size*.43;
  for(const line of lines){if(y+lineHeight>bodyBottom)next();doc.setTextColor(...charcoal).setFont('helvetica',bold?'bold':'normal').setFontSize(size);doc.text(line,center?105:left,y,{align:center?'center':'left'});y+=lineHeight;}
  y+=gap;
 }
 const recipientLines=doc.setFont('helvetica','bold').setFontSize(13.5).splitTextToSize(s.recipient,168),addressLines=hasDocumentValue(s.address)?doc.setFontSize(10).splitTextToSize(s.address,168):[];
 const cardHeight=Math.max(22,13+recipientLines.length*5.7+addressLines.length*4.3);
 if(cardHeight<80){
  doc.setFillColor(...warm).roundedRect(left,y,contentWidth,cardHeight,1.5,1.5,'F');doc.setFillColor(...orange).rect(left,y,1,cardHeight,'F');
  doc.setTextColor(...muted).setFont('helvetica','bold').setFontSize(8).text(bill?'BILL TO':'PREPARED FOR',left+6,y+6);
  let cy=y+13;doc.setTextColor(...charcoal).setFontSize(13.5);for(const line of recipientLines){doc.text(line,left+6,cy);cy+=5.7;}
  doc.setFontSize(10);for(const line of addressLines){doc.text(line,left+6,cy);cy+=4.3;}y+=cardHeight+7;
 }else{paragraph('To: '+s.recipient,{size:13.5,bold:true});paragraph(s.address,{size:10,bold:true,gap:6});}
 if(!bill)paragraph(s.introduction,{size:10.5,gap:5});
 const body=s.lines.map((line,i)=>columns.map(c=>c.key==='number'?String(i+1):String(line[c.key]??'')));
 if(bill)for(const entry of s.additionalEntries||[])body.push(columns.map(c=>c.key==='description'?entry.description:c.key==='amount'?entry.amount:''));
 if(y+23>bodyBottom)next();
 const columnStyles=Object.fromEntries(columns.map((c,i)=>[i,{cellWidth:c.width,halign:c.align||'left'}]));
 // Reserve the closing section on the final table page, not on every continuation.
 const textHeight=value=>hasDocumentValue(value)?doc.setFont('helvetica','normal').setFontSize(10.5).splitTextToSize(String(value),contentWidth).length*10.5*.43+3:0;
 const tailHeight=6+(bill?29:0)+20.5+textHeight(s.remarks)+textHeight(s.notes)+(bill?0:23);
 const tailReserve=tailHeight<=90?41+tailHeight:0;
 autoTable(doc,{head:[columns.map(c=>c.title)],body,...(tailReserve?{foot:[[{content:'',colSpan:columns.length,styles:{minCellHeight:tailReserve,cellPadding:0,lineWidth:0,fillColor:false}}]],footStyles:{cellPadding:0,lineWidth:0,fillColor:false},showFoot:'lastPage'}:{}),startY:y,margin:{left,right:14,top:62,bottom:30},tableWidth:contentWidth,theme:'grid',
  styles:{font:'helvetica',fontSize:10.5,textColor:charcoal,lineColor:rule,lineWidth:.15,cellPadding:2.8,minCellHeight:s.lines.length<=4?(bill?13:12):10.5,overflow:'linebreak',valign:'middle'},
  headStyles:{fillColor:charcoal,textColor:255,fontStyle:'bold',halign:'center',fontSize:9,cellPadding:{top:3,bottom:3,left:1,right:1},minCellHeight:10},alternateRowStyles:{fillColor:warm},columnStyles,rowPageBreak:'avoid',showHead:'everyPage',
  didParseCell:({section,row,cell})=>{if(bill&&section==='body'&&row.index>=s.lines.length){cell.styles.fillColor=[244,239,232];cell.styles.fontStyle='bold';}},
  didDrawCell:({section,cell})=>{if(section==='head'){doc.setDrawColor(...orange).setLineWidth(.65).line(cell.x,cell.y+cell.height,cell.x+cell.width,cell.y+cell.height);}}
 });
 y=doc.lastAutoTable.finalY-(tailReserve?(doc.lastAutoTable.foot[0]?.height||tailReserve):0)+6;
 if(bill){
  if(y+26>bodyBottom)next();doc.setFillColor(...charcoal).roundedRect(left,y,contentWidth,23,1.5,1.5,'F');doc.setDrawColor(...orange).setLineWidth(.7).line(left+5,y+2,right-5,y+2);
  doc.setFont('helvetica','bold').setFontSize(10).setTextColor(255).text('TOTAL AMOUNT · PKR',left+6,y+14);const totalText=String(s.total??'');doc.setFontSize(25);const totalWidth=doc.getTextWidth(totalText);doc.setFontSize(totalWidth>110?25*110/totalWidth:25).text(totalText,right-6,y+16,{align:'right'});y+=29;
 }
 // One GST note for both document types; saved labels remain in history only.
 doc.setFont('helvetica','bold').setFontSize(10.5);
 const gstLines=doc.splitTextToSize('ALL THE RATES MENTIONED ABOVE ARE '+(s.gstIncluded?'INCLUSIVE':'EXCLUSIVE')+' OF G.S.T.',170),noteHeight=12+gstLines.length*4.5;
 if(y+noteHeight>bodyBottom)next();doc.setFillColor(...warm).roundedRect(left,y,contentWidth,noteHeight,1.5,1.5,'F');doc.setDrawColor(...orange).setLineWidth(.7).line(left,y+3,left,y+noteHeight-3);
 doc.setTextColor(...orange).setFontSize(9).text('NOTE:',left+5,y+6);doc.setDrawColor(...orange).setLineWidth(.2).line(left+5,y+7,left+15,y+7);
 doc.setTextColor(...charcoal).setFontSize(10.5);gstLines.forEach((line,i)=>doc.text(line,left+5,y+12+i*4.5));y+=noteHeight+4;
 paragraph(s.remarks);paragraph(s.notes);
 if(!bill){if(y+23>bodyBottom)next();y+=3;paragraph('THANK YOU FOR YOUR BUSINESS!',{size:11.5,bold:true,center:true,gap:4});paragraph('IF YOU HAVE ANY QUERIES REGARDING THIS QUOTATION, FEEL FREE TO CONTACT.',{size:9.5,bold:true,center:true});}
 if(bill){
  // Center the Bill closing above its smaller signature in the reserved final-page space.
  doc.setTextColor(...charcoal).setFont('helvetica','bold').setFontSize(10.5).text('THANK YOU FOR YOUR BUSINESS!',105,233,{align:'center'});
  doc.setFontSize(9).text('IF YOU HAVE ANY QUERIES REGARDING THIS BILL, FEEL FREE TO CONTACT.',105,240,{align:'center'});
 }
 const signatureWidth=bill?28:43,signatureHeight=signatureWidth/signatureRatio,signatureTop=bill?245:235,signatureX=right-signatureWidth-4;
 if(signature)doc.addImage(signature,'PNG',signatureX,signatureTop,signatureWidth,signatureHeight);
 doc.setDrawColor(...rule).setLineWidth(.25).line(signatureX,258,right-4,258);doc.setTextColor(...charcoal).setFont('helvetica','bold').setFontSize(10.5).text('Authorized By',signatureX+signatureWidth/2,264,{align:'center'});
 const pages=doc.getNumberOfPages();
 for(let p=1;p<=pages;p++){doc.setPage(p);doc.setDrawColor(...rule).setLineWidth(.2).line(left,272,right,272);doc.setDrawColor(...orange).setLineWidth(.6).line(94,272,116,272);doc.setTextColor(...muted).setFont('helvetica','normal').setFontSize(8.5);doc.text(company.address,105,278,{align:'center'});doc.text(company.phones.map(p=>p.label).join('  |  ')+'  |  '+company.email,105,283,{align:'center'});doc.setTextColor(...charcoal).setFont('helvetica','bold').setFontSize(9).text(company.website.replace(/^https?:\/\//,''),105,288,{align:'center'});doc.setTextColor(...muted).setFont('helvetica','normal').setFontSize(8).text('Page '+p+' of '+pages,right,294,{align:'right'});}
 return doc;
}
async function imageData(url){const image=new Image();image.src=url;await image.decode();const canvas=document.createElement('canvas');canvas.width=image.naturalWidth||600;canvas.height=image.naturalHeight||600;canvas.getContext('2d').drawImage(image,0,0);return{data:canvas.toDataURL('image/png'),ratio:canvas.width/canvas.height};}
export async function printBusinessDocument(snapshot){
 try{const [logo,signature]=await Promise.all([imageData(logoUrl),imageData('/api/v1/management/simple-v1/uat6/signature/'+snapshot.signatureSha256)]);createBusinessDocumentPdf(snapshot,{logo:logo.data,signature:signature.data,signatureRatio:signature.ratio}).save(businessDocumentFilename(snapshot));}
 catch(error){window.alert('PDF could not be generated: '+error.message);}
}
