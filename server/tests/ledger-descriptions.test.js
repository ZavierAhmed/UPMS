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
