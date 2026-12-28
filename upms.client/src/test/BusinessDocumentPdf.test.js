import {it,expect} from 'vitest';
import {createBusinessDocumentPdf,businessDocumentFilename,businessDate,quotationIntroduction,businessDocumentColumns,hasDocumentValue} from '../../management/src/businessDocumentPdf.js';
import {billUnitRate} from '../../management/src/billGst.js';
const quote={kind:'QUOTATION',date:'2026-12-27',recipient:'Ahmed Autos',address:'Karachi',introduction:quotationIntroduction,gstIncluded:false,gstLabel:'Excluding GST',lines:[{description:'Bottle',rate:'12.25',size:'500 ml',minimumQuantity:'1,000 pcs'}]};
it('shows the saved GST-inclusive rate only on new checked Bills and preserves archived values',()=>{
 const s={...quote,kind:'BILL',version:2,gstIncluded:true,lines:[{description:'Bottle',quantity:'3',rate:'12.25',gstRate:'14.46',amount:'43.38'}],total:'143.39',additionalEntries:[{description:'Previous balance',amount:'100.01'}]},before=JSON.stringify(s);
 expect(businessDocumentColumns(s).map(c=>c.key)).toContain('gstRate');expect(businessDocumentColumns(s).reduce((n,c)=>n+c.width,0)).toBeCloseTo(182,8);
 const pdf=createBusinessDocumentPdf(s).output();for(const text of ['GST \\(18%\\)','14.46','43.38','143.39','100.01'])expect(pdf).toContain(text);expect(JSON.stringify(s)).toBe(before);
 for(const other of [{...s,version:1},{...s,gstIncluded:false},{...s,kind:'QUOTATION'}])expect(businessDocumentColumns(other).map(c=>c.key)).not.toContain('gstRate');
});
it('previews the same exact rounded inclusive unit rate as the server',()=>{
 for(const [rate,included]of [[0n,0n],[1n,1n],[3n,4n],[25n,30n],[1225n,1446n],[10000n,11800n]]){expect(billUnitRate(rate,true)).toBe(included);expect(billUnitRate(rate,false)).toBe(rate);}
 expect(billUnitRate(1225n,true)*3n+10001n).toBe(14339n);
});
it('uses portrait A4, dedicated business headings, DD-MM-YYYY and recipient filenames',()=>{
 const doc=createBusinessDocumentPdf(quote),pdf=doc.output();
 expect(doc.internal.pageSize.getWidth()).toBeCloseTo(210,0);expect(doc.internal.pageSize.getHeight()).toBeCloseTo(297,0);
 for(const value of ['UNIQUE PLASTIC INDUSTRY','QUOTATION','27-12-2026','SIZE','MIN QTY','UNIT PRICE','500 ml','1,000 pcs','EXCLUSIVE OF G.S.T.','THANK YOU FOR YOUR BUSINESS!','Authorized By'])expect(pdf).toContain(value);
 expect(businessDocumentFilename(quote)).toBe('Ahmed Autos Quotation.pdf');expect(businessDate(quote.date)).toBe('27-12-2026');
});
it('reprints legacy quotation data without inventing size or minimum quantity',()=>{
 const legacy={...quote,lines:[{description:'Original bottle',rate:'9.99'}]},before=JSON.stringify(legacy);const doc=createBusinessDocumentPdf(legacy);
 expect(doc.output()).toContain('Original bottle');expect(doc.output()).toContain('9.99');expect(JSON.stringify(legacy)).toBe(before);
});
it('paginates a long bill without changing prices, quantities or previous balances',()=>{
 const bill={...quote,kind:'BILL',lines:Array.from({length:48},(_,i)=>({description:'Bottle design '+(i+1),quantity:'3',rate:'12.25',amount:'36.75'})),additionalEntries:[{description:'Previous balance',amount:'100.01'}],total:'1864.01'},before=JSON.stringify(bill),doc=createBusinessDocumentPdf(bill);
 expect(doc.getNumberOfPages()).toBeGreaterThan(2);const finalPage=doc.internal.pages.at(-1).join('\n'),finalText=[...finalPage.matchAll(/\((.*?)\) Tj/g)].map(m=>m[1]).join(' ');for(const closing of ['THANK YOU FOR YOUR BUSINESS!','IF YOU HAVE ANY QUERIES REGARDING THIS BILL, FEEL FREE TO CONTACT.'])expect(finalText).toContain(closing);expect(finalText).not.toContain('THIS QUOTATION');expect(doc.output().match(/THANK YOU FOR YOUR BUSINESS!/g)).toHaveLength(1);for(const value of ['Bottle design 48','Previous balance','100.01','1864.01'])expect(doc.output()).toContain(value);expect(JSON.stringify(bill)).toBe(before);expect(businessDocumentFilename(bill)).toBe('Ahmed Autos Bill.pdf');
});
it('keeps GST as wording only and sanitizes filenames without changing the recipient',()=>{
 const included={...quote,gstIncluded:true,gstLabel:'Including GST'},pdf=createBusinessDocumentPdf(included).output();expect(pdf).toContain('INCLUSIVE OF G.S.T.');expect(included.lines).toBe(quote.lines);
 expect(businessDocumentFilename({...quote,recipient:'../Ahmed / Autos:*'})).toBe('Ahmed Autos Quotation.pdf');
});
it('hides each entirely blank optional column and redistributes its width for either document',()=>{
 for(const kind of ['BILL','QUOTATION']){
  const s={...quote,kind,lines:[{description:'Original bottle',quantity:'1',rate:'0.00',amount:'0.00',size:' ',minimumQuantity:''}],total:'0.00'};
  const columns=businessDocumentColumns(s),keys=columns.map(c=>c.key);
  expect(keys).not.toContain('size');expect(keys).not.toContain('minimumQuantity');expect(keys).toContain('rate');
  expect(columns.reduce((n,c)=>n+c.width,0)).toBeCloseTo(182,8);expect(columns.find(c=>c.key==='description').width).toBeGreaterThan(75);
  const pdf=createBusinessDocumentPdf(s).output();expect(pdf).not.toContain('(SIZE)');expect(pdf).not.toContain('(MIN QTY)');expect(pdf).toContain('0.00');
 }
});
it('retains partially populated columns, including numeric and textual zero',()=>{
 expect(hasDocumentValue(0)).toBe(true);expect(hasDocumentValue('0')).toBe(true);expect(hasDocumentValue('  ')).toBe(false);
 for(const kind of ['BILL','QUOTATION']){
  const s={...quote,kind,lines:[{description:'A',size:'500 ml',minimumQuantity:''},{description:'B',size:'',minimumQuantity:0}]};
  const keys=businessDocumentColumns(s).map(c=>c.key);expect(keys).toContain('size');expect(keys).toContain('minimumQuantity');
  s.lines[1].minimumQuantity=' ';expect(businessDocumentColumns(s).map(c=>c.key)).not.toContain('minimumQuantity');
 }
});
it('prints only the GST note sentence for both document kinds and leaves saved labels intact',()=>{
 for(const kind of ['BILL','QUOTATION'])for(const gstIncluded of [true,false]){
  const s={...quote,kind,gstIncluded,gstLabel:gstIncluded?'Including GST':'Excluding GST',total:'12.25'},before=JSON.stringify(s),pdf=createBusinessDocumentPdf(s).output();
  expect(pdf).toContain('NOTE:');expect(pdf).toContain(gstIncluded?'INCLUSIVE OF G.S.T.':'EXCLUSIVE OF G.S.T.');expect(pdf).not.toContain('Including GST');expect(pdf).not.toContain('Excluding GST');expect(JSON.stringify(s)).toBe(before);
 }
});
