import {it,expect} from 'vitest';
import {workbook} from '../../management/src/simpleV1Export.js';

it('keeps multiline item descriptions in one wrapped row, dates formatted and money numeric',async()=>{
 const file=workbook(['Date','Particulars','Reference','Debit','Credit','Balance'],[['2026-11-09','1 LTR MG (01)\nQty: 500 × Rs. 75.00\n700 ML SHELL (01)\nQty: 1,000 × Rs. 72.00','01','109500.00','0.00','109500.00']]);
 const bytes=await new Promise((resolve,reject)=>{const reader=new FileReader();reader.onload=()=>resolve(reader.result);reader.onerror=reject;reader.readAsArrayBuffer(file);});
 const xml=new TextDecoder().decode(bytes);
 expect(xml).toContain('wrapText="1"');
 expect(xml).toContain('formatCode="yyyy-mm-dd"');
 expect(xml).toContain('<c s="2"><v>');
 expect(xml).toContain('1 LTR MG (01)\nQty: 500 × Rs. 75.00\n700 ML SHELL (01)\nQty: 1,000 × Rs. 72.00');
 expect(xml).toContain('<c><v>109500.00</v></c>');
 expect(xml.match(/<row r=/g)).toHaveLength(2);
 expect(xml).toContain('>01</t>');
});
