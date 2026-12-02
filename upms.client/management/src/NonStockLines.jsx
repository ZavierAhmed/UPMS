import {useState} from 'react';
import {cents} from './moneyDocument.js';
import {SearchableEntitySelect} from './SearchableEntitySelect.jsx';
const money=n=>String(n/100n)+'.'+String(n%100n).padStart(2,'0');
export function NonStockLines({lines,onChange,items=[]}){
 const edit=(i,k,v)=>onChange(lines.map((l,j)=>j===i?{...l,[k]:v}:l));
 return <fieldset className="non-stock-items"><legend>Purchasing (Without Stock) items</legend>
  <p>These purchases are recorded in the vendor ledger without increasing inventory stock.</p>
  {lines.map((l,i)=><div key={i} className="non-stock-row">
   <NonStockItemSelection label={'Item selection '+(i+1)} items={items} description={l.description||''} onChange={description=>edit(i,'description',description)}/>
   <label>Quantity {i+1}<input required inputMode="numeric" pattern="[1-9][0-9]*" value={l.quantity} onChange={e=>edit(i,'quantity',e.target.value)}/></label>
   <label>Unit purchase price {i+1}<input required inputMode="decimal" pattern="[0-9]+([.][0-9]{1,2})?" value={l.rate} onChange={e=>edit(i,'rate',e.target.value)}/></label>
   <div className="non-stock-line-amount">Line amount · PKR: <output>{/^[0-9]+$/.test(l.quantity)&&cents(l.rate)!==null?money(BigInt(l.quantity)*cents(l.rate)):'—'}</output></div>
   <button type="button" className="remove-line" aria-label={'Remove item '+(i+1)} disabled={lines.length===1} onClick={()=>onChange(lines.filter((_,j)=>j!==i))}>×</button>
  </div>)}
  <button className="non-stock-add" type="button" disabled={lines.length>=100} onClick={()=>onChange([...lines,{description:'',quantity:'',rate:''}])}>Add item</button>
 </fieldset>;
}

function NonStockItemSelection({label,items,description,onChange}){
 const [selectedId,setSelectedId]=useState('');
 const selected=items.find(r=>String(r.id)===selectedId&&r.description===description);
 return <SearchableEntitySelect label={label} required records={items} value={selected?selectedId:''} customValue={description} onCustom={text=>{setSelectedId('');onChange(text);}} onChange={id=>{setSelectedId(id);onChange(items.find(r=>String(r.id)===id)?.description||'');}}/>;
}
