import {useId,useMemo,useState} from 'react';

const entityLabel = r => r.code
  ? `${r.code} — ${r.description} — ${r.quality} — ${r.colour} — ${r.packing}`
  : `${r.name}${r.kind ? ' · '+r.kind : ''}`;

// V1 read endpoints return the complete authorized directory (no pagination).
// Selection and search text are intentionally independent.
export function SearchableEntitySelect({label,name,value,onChange,records,required=false,loading=false,disabledIds=[],onRejected,error,formatLabel=entityLabel,disabledReason,customValue,onCustom}) {
  const id=useId(),[query,setQuery]=useState(''),[open,setOpen]=useState(false),[index,setIndex]=useState(0);
  const selected=records.find(r=>String(r.id)===String(value));
  const matches=useMemo(()=>records.filter(r=>[r.code,r.description,r.quality,r.colour,r.packing,r.name,r.phone].join(' ').toLowerCase().includes(query.toLowerCase())),[records,query]);
  const options=onCustom&&query.trim()? [...matches,{id:'__custom__',custom:true,name:query.trim()}]:matches;
  const choose=r=>{if(r.custom){onCustom(r.name);setQuery('');setOpen(false);return;}if(disabledIds.map(String).includes(String(r.id))){onRejected?.(r);return;}onChange(String(r.id));setQuery('');setOpen(false);};
  return <div className="entity-select" data-entry-field={name}><label htmlFor={id}>{label}{required?' *':''}</label>
    <input type="hidden" name={name} value={value||''}/>
    <div className="entity-input"><input id={id} role="combobox" aria-invalid={Boolean(error)} aria-describedby={error?id+'-error':undefined} aria-autocomplete="list" aria-expanded={open} aria-controls={id+'-list'} aria-activedescendant={open&&options[index]?id+'-'+index:undefined} autoComplete="off" maxLength={onCustom?500:undefined} required={required&&!value&&!customValue} pattern={!value&&!customValue&&required?'(?!)':undefined} title={!value&&!customValue&&required?'Choose a result from the list':undefined} value={open?query:selected?formatLabel(selected):customValue||''} placeholder={selected?formatLabel(selected):'Type to search'} onFocus={()=>{setOpen(true);setQuery('');setIndex(0);}} onBlur={()=>setOpen(false)} onChange={e=>{setQuery(e.target.value);setOpen(true);setIndex(0);}} onKeyDown={e=>{if(e.key==='Escape'){setOpen(false);return;}if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();setOpen(true);setIndex(i=>Math.max(0,Math.min(options.length-1,i+(e.key==='ArrowDown'?1:-1))));}if(e.key==='Enter'&&open){e.preventDefault();if(options[index])choose(options[index]);}}}/>
    {(value||customValue)&&<button type="button" aria-label={'Clear '+label} onClick={()=>{onChange('');setQuery('');setOpen(false);}}>×</button>}</div>
    {open&&<ul id={id+'-list'} role="listbox" aria-label={label}>{loading?<li role="status">Loading…</li>:!options.length?<li role="status">No results</li>:options.map((r,i)=><li id={id+'-'+i} key={r.id} data-entity-id={r.id} role="option" aria-disabled={disabledIds.map(String).includes(String(r.id))} aria-selected={String(r.id)===String(value)} className={i===index?'highlighted':''} onMouseDown={e=>e.preventDefault()} onClick={()=>choose(r)}>{r.custom?'Use custom item: '+r.name:formatLabel(r)}{disabledIds.map(String).includes(String(r.id))?' · '+(disabledReason?.(r)||'Already included'):''}</li>)}</ul>}
    {error&&<span className="field-error" id={id+'-error'} role="alert">{error}</span>}
  </div>;
}
