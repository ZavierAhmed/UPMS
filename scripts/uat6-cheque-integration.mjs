import assert from 'node:assert/strict';
import {readFile,writeFile} from 'node:fs/promises';
import {randomUUID} from 'node:crypto';
import {phpBridge} from './uath1-preview.mjs';
import {verifyUatEngine} from './php-7-5-engine-guard.mjs';
await verifyUatEngine();
const fixture=JSON.parse(await readFile('tmp/php-runtime/uat6-current.json','utf8')),login=JSON.parse(await readFile(fixture.binding.directory+'/owner-login.json','utf8')),ids=JSON.parse(await readFile('tmp/uat6/evidence/ids-private.json','utf8'));
let cookies={},csrf='';const checks=[];
async function call(method,path,body,key=randomUUID()) {const r=await phpBridge(fixture.envPath,{method,path:'/api/v1/management'+path,cookies,headers:method==='GET'?{}:{origin:'https://app.unique-plastic.test','x-csrf-token':csrf,'idempotency-key':key},raw:method==='GET'?null:JSON.stringify(body)});const data=JSON.parse(r.raw);Object.assign(cookies,r.cookies);if(data.csrfToken)csrf=data.csrfToken;return {...r,data};}
async function ok(method,path,body,key){const r=await call(method,path.startsWith('/session')?path:'/simple-v1'+path,body,key);assert.ok([200,201].includes(r.status),path+' '+JSON.stringify(r.data));return r.data;}
const record=name=>checks.push({name,passed:true});
try {
await ok('GET','/session/csrf');await ok('POST','/session/login',login);delete login.password;
const accounts=await ok('GET','/money'),bank=accounts.accounts.find(a=>a.type==='BANK');assert.ok(bank);
await ok('POST','/money/openings',{date:'2026-01-01',reason:'Isolated verified opening',approved:true,accountId:bank.id,amount:'100.00',reference:'UAT6-CHEQUE-OPEN'});
const issuer=await ok('POST','/cheque-banks',{name:'UAT6 Synthetic Issuer',code:'UAT6ISSUER'});
const source=await ok('POST','/cheques',{clientId:ids.client,issuingBankId:issuer.id,drawerName:'Synthetic drawer',drawerAccount:'UAT6DRAWER0001',number:'60001',chequeDate:'2026-01-06',receivedDate:'2026-01-06',amount:'10.00'});
const balance=async()=>({client:(await ok('GET','/party-balance/'+ids.client+'?ledgerType=GST')).balance,vendor:(await ok('GET','/party-balance/'+ids.vendor+'?ledgerType=NON_GST')).balance,money:(await ok('GET','/money')).accounts.find(a=>a.id===bank.id).balance});
const initial=await balance(),input={mode:'FORWARDED',vendorId:ids.vendor,clientChequeId:source.id,date:'2026-01-06',ledgerType:'NON_GST',clientLedgerType:'GST',reason:'Forward received cheque to vendor'},forward=await ok('POST','/uat6/vendor-cheques',input);
assert.deepEqual(await balance(),initial);record('Forwarded cheque remains pending with no settlements or bank movement');
let rejected=await call('POST','/simple-v1/uat6/vendor-cheques',input);assert.equal(rejected.status,409);record('Duplicate forwarding is rejected');
const control={date:'2026-01-06',reason:'Confirmed synthetic bank clearance',evidence:'Synthetic bank confirms full instrument clearance',approved:true,selfApprovalReason:'Isolated administrator acceptance of synthetic clearance'};
const key=randomUUID(),cleared=await ok('POST','/uat6/vendor-cheques/'+forward.id+'/cleared',control,key);assert.deepEqual(await ok('POST','/uat6/vendor-cheques/'+forward.id+'/cleared',control,key),cleared);
assert.deepEqual(await balance(),{client:'62.00',vendor:'-15.00',money:'100.00'});record('Confirmed forwarded clearance settles both parties without bank movement; replay is idempotent');
await ok('POST','/uat6/vendor-cheques/'+forward.id+'/returned',{...control,reason:'Confirmed returned forwarded cheque'});assert.deepEqual(await balance(),initial);record('Return after forwarded clearance reverses both linked settlements');
const issued=await ok('POST','/uat6/vendor-cheques',{mode:'ISSUED',vendorId:ids.vendor,date:'2026-01-06',ledgerType:'NON_GST',reason:'Issue synthetic vendor cheque',bankAccountId:bank.id,number:'70001',chequeDate:'2026-01-06',amount:'10.00'});
assert.deepEqual(await balance(),initial);await ok('POST','/uat6/vendor-cheques/'+issued.id+'/cleared',control);assert.deepEqual(await balance(),{client:'72.00',vendor:'-15.00',money:'90.00'});record('Issued cheque affects vendor payable and bank only after clearance');
const vendorBefore=(await ok('GET','/parties?kind=VENDOR')).records.find(v=>v.id===ids.vendor);await ok('PATCH','/parties/'+ids.vendor,{kind:'VENDOR',name:vendorBefore.name,address:vendorBefore.address,active:false,version:vendorBefore.version,reason:'Synthetic inactive-party return acceptance'});
await ok('POST','/uat6/vendor-cheques/'+issued.id+'/returned',control);assert.deepEqual(await balance(),initial);assert.equal((await ok('GET','/parties?kind=VENDOR')).records.find(v=>v.id===ids.vendor).active,0);record('Returned cleared company cheque restores vendor payable and bank without reactivating an inactive vendor');
await ok('PATCH','/parties/'+ids.vendor,{kind:'VENDOR',name:vendorBefore.name,address:vendorBefore.address,active:true,version:vendorBefore.version+1,reason:'Restore synthetic vendor availability after return acceptance'});
const pendingInput={mode:'ISSUED',vendorId:ids.vendor,date:'2026-01-06',ledgerType:'NON_GST',reason:'Pending return acceptance',bankAccountId:bank.id,number:'70002',chequeDate:'2026-01-06',amount:'10.00'},pending=await ok('POST','/uat6/vendor-cheques',pendingInput);
await ok('POST','/uat6/vendor-cheques/'+pending.id+'/returned',control);assert.deepEqual(await balance(),initial);record('Return before clearance changes no party or bank balance');
rejected=await call('POST','/simple-v1/uat6/vendor-cheques',pendingInput);assert.equal(rejected.status,409);record('Company bank and cheque number cannot be reused');
rejected=await call('POST','/simple-v1/uat6/vendor-cheques/'+forward.id+'/returned',control);assert.equal(rejected.status,409);record('Duplicate return cannot repeat a reversal');
assert.equal((await ok('GET','/reconciliation')).matched,true);record('Inventory, financial, command receipt and cheque audit reconciliation matches');
await writeFile('tmp/uat6/evidence/cheques.json',JSON.stringify({passed:true,checks,productionContacted:false},null,2));console.log(JSON.stringify({passed:true,checks}));
}catch(error){await writeFile('tmp/uat6/evidence/cheques-failure.json',JSON.stringify({passed:false,checks,message:error.message},null,2));throw error;}
