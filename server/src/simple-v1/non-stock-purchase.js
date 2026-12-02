import {cents,integer,money,fail} from './exact.js';
import {discount} from './entry.js';
export const isNonStock=p=>p.kind==='PURCHASE'&&p.nonStock===true;
export function prepareNonStock(p){
 if(!isNonStock(p)){if(p.nonStock||p.nonStockLines!==undefined||p.paymentAmount!==undefined)fail('NON_STOCK_PURCHASE_ONLY',400);return p;}
 if(p.lines.length||!p.nonStockLines?.length)fail('NON_STOCK_LINES_REQUIRED',400);
 const lines=p.nonStockLines.map(l=>{if(typeof l.description!=='string'||!l.description.trim()||l.description.length>500||l.itemId)fail('NON_STOCK_DESCRIPTION_REQUIRED',400);const quantity=integer(l.quantity),rate=cents(l.rate);return {...l,quantity:String(quantity),rate:money(rate),amount:money(quantity*rate)};}),purchaseSummary=discount(lines.reduce((n,l)=>n+cents(l.amount),0n),p.discountMode,p.discountValue),paid=cents(p.paymentAmount??'0',{zero:true});
 if(paid>cents(purchaseSummary.total))fail('PAYMENT_EXCEEDS_PURCHASE',400);
 return {...p,nonStockLines:lines,purchaseSummary,paymentAmount:money(paid),paidImmediately:paid>0n};
}
export const nonStockDescription=p=>p.nonStockLines.map(l=>`${l.description} (${p.reference})\nQty: ${l.quantity} × Rs. ${l.rate}`).join('\n');
