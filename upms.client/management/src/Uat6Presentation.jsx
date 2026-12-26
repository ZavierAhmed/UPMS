import {useEffect,useRef,useState} from 'react';

export function PartyOutstanding({api,partyId,ledgerType=''}){
 const [balance,setBalance]=useState(null),[error,setError]=useState(''),call=useRef(api);useEffect(()=>{call.current=api;},[api]);
 useEffect(()=>{let live=true;Promise.resolve().then(()=>{if(live){setBalance(null);setError('');}});if(partyId)call.current('/simple-v1/party-balance/'+partyId+'?'+new URLSearchParams({ledgerType})).then(r=>{if(live)setBalance(r);}).catch(e=>{if(live)setError(e.message);});return()=>{live=false;};},[partyId,ledgerType]);
 if(!partyId)return null;
 return <aside className="notice no-print" aria-live="polite">{error||(!balance?'Loading outstanding balance…':<><strong>{balance.label}: PKR {balance.balance.replace(/^-/,'')}</strong><p>{balance.ledgerType==='ALL'?'All recorded ledger classes':balance.ledgerType} · {balance.verified?'Authoritative current journal balance':'Opening unverified; review opening coverage before relying on this balance.'}</p></>)}</aside>;
}

export function ExpensePrintSummary({detail,accounts=[]}){
 const p=detail.payload,category=p.categorySnapshot?.name||p.expenseCategorySnapshot?.name||p.category,employee=p.employeeSnapshot?.name||p.expenseEmployeeSnapshot?.name,account=detail.moneyMovement?.accountName||accounts.find(a=>String(a.id)===p.moneyAccountId)?.name;
 const facts=[['Date',detail.date],['Category',category],...(employee?[['Employee',employee]]:[]),['Description',p.description],['Amount · PKR',detail.status==='POSTED'?detail.total:p.amount],['Payment method',p.method?.replaceAll('_',' ')],...(account?[['Paying account',account]]:[]),...(p.remarks?[['Remarks',p.remarks]]:[])];
 return <section className="expense-print-summary"><h2>Expense details</h2><dl>{facts.map(([label,value])=><div key={label}><dt>{label}</dt><dd>{value||'—'}</dd></div>)}</dl></section>;
}
