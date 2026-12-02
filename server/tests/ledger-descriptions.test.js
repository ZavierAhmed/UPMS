import test from 'node:test';
import assert from 'node:assert/strict';
import {challanLedgerDescription} from '../src/sales/ledger-descriptions.js';
test('classified ledger keeps all immutable item names and exact numeric custom identity in one description',()=>{
 const lines=[{description:'Original bottle'},{description:'Second bottle'},{description:'Original bottle'}],before=JSON.stringify(lines);
 assert.equal(challanLedgerDescription('01',lines,'Recorded'), 'Original bottle (01)\nSecond bottle (01)\nOriginal bottle (01)');
 assert.equal(JSON.stringify(lines),before);
 assert.equal(challanLedgerDescription('DC-2026-0056',[{description:'Original bottle'}],'Recorded'),'Original bottle (DC-2026-0056)');
});
test('classified ledger keeps recorded fallback if any historical line is missing',()=>{
 for(const lines of [[],[{}],[{description:'Known'},{}]])assert.equal(challanLedgerDescription('01',lines,'Recorded (01)'),'Recorded (01)');
});

test('formats immutable quantity and rate per item, preserving custom references',()=>{
 assert.equal(challanLedgerDescription('01',[{description:'1 LTR MG',quantity:'500',rate:'75.000000'},{description:'700 ML SHELL',quantity:'1000.000000',rate:'72.00'}],'Recorded'),'1 LTR MG (01)\nQty: 500 × Rs. 75.00\n700 ML SHELL (01)\nQty: 1,000 × Rs. 72.00');
});
