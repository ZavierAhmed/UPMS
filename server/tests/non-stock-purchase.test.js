import test from 'node:test';
import assert from 'node:assert/strict';
import {prepareNonStock} from '../src/simple-v1/non-stock-purchase.js';
const purchase=paymentAmount=>({kind:'PURCHASE',nonStock:true,lines:[],nonStockLines:[{description:'Machine spare parts',quantity:'2',rate:'7500.00'},{description:'Tools',quantity:'10',rate:'500.00'}],discountMode:'NONE',discountValue:'0',paymentAmount});
for(const paid of ['0.00','8000.00','20000.00'])test('non-stock exact totals and payment '+paid,()=>{
 const input=purchase(paid),before=structuredClone(input),p=prepareNonStock(input);assert.deepEqual(input,before);assert.equal(p.purchaseSummary.total,'20000.00');assert.equal(p.paymentAmount,paid);assert.deepEqual(p.lines,[]);assert.equal(p.paidImmediately,paid!=='0.00');
});
test('non-stock rejects overpayment, inventory references and wrong document kind',()=>{
 assert.throws(()=>prepareNonStock(purchase('20000.01')));
 assert.throws(()=>prepareNonStock({...purchase('0'),lines:[{itemId:'1'}]}));
 assert.throws(()=>prepareNonStock({...purchase('0'),kind:'PRODUCTION'}));
});
test('non-stock discount preserves document level semantics',()=>{
 const p=prepareNonStock({...purchase('8000'),discountMode:'FIXED',discountValue:'100.00'});assert.equal(p.purchaseSummary.subtotal,'20000.00');assert.equal(p.purchaseSummary.total,'19900.00');assert.equal(p.nonStockLines[0].amount,'15000.00');
});
