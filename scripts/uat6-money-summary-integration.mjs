import assert from 'node:assert/strict';
import {readFile,writeFile} from 'node:fs/promises';
import {randomUUID} from 'node:crypto';
import {phpBridge} from './uath1-preview.mjs';
import {verifyUatEngine} from './php-7-5-engine-guard.mjs';
await verifyUatEngine();const fixture=JSON.parse(await readFile('tmp/php-runtime/uat6-current.json','utf8')),login=JSON.parse(await readFile(fixture.binding.directory+'/owner-login.json','utf8'));
let cookies={},csrf='';const checks=[];
async function ok(method,path,body){const r=await phpBridge(fixture.envPath,{method,path:'/api/v1/management'+path,cookies,headers:method==='GET'?{}:{origin:'https://app.unique-plastic.test','x-csrf-token':csrf,'idempotency-key':randomUUID()},raw:method==='GET'?null:JSON.stringify(body)}),data=JSON.parse(r.raw);Object.assign(cookies,r.cookies);if(data.csrfToken)csrf=data.csrfToken;assert.ok([200,201].includes(r.status),path+' '+JSON.stringify(data));return data;}
try{
 await ok('GET','/session/csrf');await ok('POST','/session/login',login);delete login.password;
 const base='/simple-v1',money=await ok('GET',base+'/money'),bank=money.accounts.find(a=>a.type==='BANK'),cash=money.accounts.find(a=>a.type==='CASH_HOLDER');
 const initial=await ok('GET',base+'/money-summary');assert.deepEqual(initial.records.map(a=>a.id).sort(),money.accounts.filter(a=>a.verified).map(a=>a.id).sort());assert.ok(initial.records.every(a=>a.verified));if(!initial.records.length)assert.equal(initial.totals.closing,null);checks.push('Unverified accounts are excluded from summary rows and totals; an empty summary does not imply zero');
 for(const a of money.accounts.filter(a=>!a.verified))await ok('POST',base+'/money/openings',{date:'2026-01-01',reason:'Synthetic summary opening acceptance',approved:true,accountId:a.id,amount:a.id===cash.id?'100.00':'0.00',reference:'UAT6-SUMMARY-OPEN-'+a.id});
 const transfer=await ok('POST',base+'/money/transfers',{date:'2026-01-11',reason:'Synthetic internal transfer',approved:true,fromAccountId:cash.id,toAccountId:bank.id,amount:'40.00',reference:'UAT6-INTERNAL-TRANSFER'});
 await ok('POST',base+'/money/reversals',{date:'2026-01-12',reason:'Synthetic transfer reversal',approved:true,batchId:transfer.id});
 const report=await ok('GET',base+'/money-summary?from=2026-01-11&to=2026-01-12');assert.equal(report.verified,true);assert.equal(report.totals.externalIncoming,'0.00');assert.equal(report.totals.externalOutgoing,'0.00');assert.equal(report.totals.opening,report.totals.closing);assert.equal(report.records.find(a=>a.id===bank.id).incoming,'40.00');assert.equal(report.records.find(a=>a.id===bank.id).outgoing,'40.00');checks.push('Internal transfer and its reversal appear per account but are excluded from external totals');
 const filtered=await ok('GET',base+'/money-summary?accountId='+bank.id+'&from=2026-01-11&to=2026-01-11');assert.equal(filtered.records.length,1);assert.equal(filtered.records[0].opening,'0.00');assert.equal(filtered.records[0].closing,'40.00');checks.push('Date and account filters retain exact opening, flows and closing');
 assert.equal((await ok('GET',base+'/reconciliation')).matched,true);checks.push('Financial and cheque reconciliation remains matched');
 await writeFile('tmp/uat6/evidence/money-summary.json',JSON.stringify({passed:true,checks,productionContacted:false},null,2));console.log(JSON.stringify({passed:true,checks}));
}catch(error){await writeFile('tmp/uat6/evidence/money-summary-failure.json',JSON.stringify({passed:false,checks,message:error.message},null,2));throw error;}
