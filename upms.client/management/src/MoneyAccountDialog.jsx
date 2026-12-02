import {useEffect,useRef,useState} from 'react';
import {ActionButton} from './ActionUI.jsx';
import './expense-masters.css';
export function MoneyAccountDialog({api,onCreated,onCancel}){
 const dialog=useRef(null),focus=useRef(document.activeElement),pending=useRef(false),keys=useRef(new Map());
 const [name,setName]=useState(''),[type,setType]=useState('CASH_HOLDER'),[busy,setBusy]=useState(false),[error,setError]=useState('');
 useEffect(()=>{const d=dialog.current,previous=focus.current;if(d.showModal)d.showModal();else d.setAttribute('open','');return()=>{if(d.open&&d.close)d.close();if(previous?.isConnected)previous.focus();};},[]);
 async function save(e){e.preventDefault();e.stopPropagation();if(pending.current)return;if(!name.trim()){setError('Enter an account name.');return;}pending.current=true;setBusy(true);setError('');
  const body={name:name.trim(),type},signature=JSON.stringify(body);if(!keys.current.has(signature))keys.current.set(signature,crypto.randomUUID());
  try{const result=await api('/simple-v1/money/accounts','POST',body,undefined,keys.current.get(signature));await onCreated(result);}catch(e){setError(e.message);}finally{pending.current=false;setBusy(false);}
 }
 return <dialog ref={dialog} className="expense-master-dialog" aria-labelledby="money-account-create-title" onCancel={e=>{e.preventDefault();if(!busy)onCancel();}}><h2 id="money-account-create-title">Add Money Account</h2><p>Creates an account without moving money. Verify its opening separately, including an explicit zero opening when appropriate.</p>{error&&<p role="alert">{error}</p>}<form onSubmit={save}><fieldset disabled={busy}><label>Account Name<input autoFocus required maxLength={150} value={name} onChange={e=>setName(e.target.value)}/></label><label>Account Type<select value={type} onChange={e=>setType(e.target.value)}><option value="CASH_HOLDER">Cash / Cash Holder</option><option value="BANK">Bank</option><option value="CHEQUE_CUSTODY">Cheque custody · not spendable</option></select></label></fieldset><footer><ActionButton type="button" disabled={busy} onClick={onCancel}>Cancel</ActionButton><ActionButton type="submit" disabled={busy}>Save</ActionButton></footer></form></dialog>;
}
