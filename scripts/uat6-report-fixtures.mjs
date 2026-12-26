import assert from 'node:assert/strict';
import {readFile,writeFile} from 'node:fs/promises';
import {randomUUID} from 'node:crypto';
import {phpBridge} from './uath1-preview.mjs';
import {verifyUatEngine} from './php-7-5-engine-guard.mjs';
await verifyUatEngine();const fixture=JSON.parse(await readFile('tmp/php-runtime/uat6-current.json','utf8')),login=JSON.parse(await readFile(fixture.binding.directory+'/owner-login.json','utf8')),ids=JSON.parse(await readFile('tmp/uat6/evidence/ids-private.json','utf8'));
let cookies={},csrf='';
async function ok(method,path,body){const r=await phpBridge(fixture.envPath,{method,path:'/api/v1/management'+path,cookies,headers:method==='GET'?{}:{origin:'https://app.unique-plastic.test','x-csrf-token':csrf,'idempotency-key':randomUUID()},raw:method==='GET'?null:JSON.stringify(body)}),data=JSON.parse(r.raw);Object.assign(cookies,r.cookies);if(data.csrfToken)csrf=data.csrfToken;assert.ok([200,201].includes(r.status),path+' '+JSON.stringify(data));return data;}
await ok('GET','/session/csrf');await ok('POST','/session/login',login);delete login.password;const base='/simple-v1';
async function post(body){const draft=await ok('POST',base+'/documents',body);return await ok('POST',base+'/documents/'+draft.id+'/post',{version:1});}
const money=await ok('GET',base+'/money'),cash=money.accounts.find(a=>a.type==='CASH_HOLDER'&&a.balance==='100.00');assert.ok(cash);
const general=await ok('POST',base+'/expense-masters/categories',{name:'UAT6 Transport',employeeBased:false}),staff=await ok('POST',base+'/expense-masters/categories',{name:'UAT6 Staff Welfare',employeeBased:true}),employee=await ok('POST',base+'/expense-masters/employees',{name:'UAT6 Synthetic Employee',designation:'Synthetic acceptance'});
const expense={kind:'EXPENSE',date:'2026-01-15',moneyAccountId:cash.id,amount:'2.50',method:'CASH',description:'Synthetic delivery transport',payee:'Synthetic carrier',reference:'UAT6-EXPENSE-GENERAL',paymentStatus:'PAID',expensePurpose:'BUSINESS_EXPENSE',categoryId:general.id};
ids.generalExpense=(await post(expense)).id;ids.employeeExpense=(await post({...expense,categoryId:staff.id,employeeId:employee.id,businessExpenseConfirmed:true,reference:'UAT6-EXPENSE-EMPLOYEE',description:'Synthetic business welfare expense'})).id;
ids.vendorPayment=(await post({kind:'VENDOR_PAYMENT',date:'2026-01-15',partyId:ids.vendor,ledgerType:'NON_GST',moneyAccountId:cash.id,amount:'2.00',method:'CASH',reference:'UAT6-PDF-VENDOR-PAYMENT'})).id;
ids.nonStockPurchase=(await post({kind:'PURCHASE',date:'2026-01-15',partyId:ids.vendor,ledgerType:'NON_GST',nonStock:true,nonStockLines:[{description:'Synthetic packaging material',quantity:'2',rate:'3.00'}],paymentAmount:'0',reference:'UAT6-PDF-NONSTOCK'})).id;
const lines=[];for(let i=1;i<=18;i++){const item=await ok('POST',base+'/items',{description:'Synthetic overflow bottle '+i+' with retained detail',quality:'A',colour:'Orange',packing:'Box',sellingPrice:'1.00',active:true});await post({kind:'STOCK_OPENING',date:'2026-01-01',lines:[{itemId:item.id,quantity:'1',rate:'0'}]});lines.push({itemId:item.id,quantity:'1',rate:'1.00'});}
ids.longChallan=(await post({kind:'CHALLAN',date:'2026-01-15',partyId:ids.client,ledgerType:'GST',customChallanNumber:'UAT6-LONG-OVERFLOW',lines,remarks:'Synthetic long-document pagination acceptance.'})).id;
assert.equal((await ok('GET',base+'/reconciliation')).matched,true);await writeFile('tmp/uat6/evidence/ids-private.json',JSON.stringify(ids));console.log(JSON.stringify({passed:true,ids,productionContacted:false}));
