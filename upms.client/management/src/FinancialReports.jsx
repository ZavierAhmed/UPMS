import {isValidElement,useEffect,useRef,useState} from 'react';
import {ActionButton,ActionToolbar} from './ActionUI.jsx';
import {BusinessTable,Present} from './ManagementUI.jsx';
import {SummaryCards} from './DocumentDetailLayout.jsx';
import {PrintHeader} from './PrintLayout.jsx';
import {printReport} from './reportPdf.js';
import {exportWorkbook} from './simpleV1Export.js';
import './financial-reports.css';

const today=()=>new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Karachi',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());
const read=(defaults)=>{const p=new URLSearchParams(location.search);return Object.fromEntries(Object.entries(defaults).map(([k,v])=>[k,p.get(k)??v]));};
const updateUrl=(report,f)=>history.replaceState(history.state,'',location.pathname+'?'+new URLSearchParams({report,...f}));
function useReport(api,endpoint,filters){
 const apiRef=useRef(api);useEffect(()=>{apiRef.current=api;},[api]);
 const query=new URLSearchParams(filters).toString(),key=endpoint+'?'+query;
 const [result,setResult]=useState({key:'',data:null,error:''});
 useEffect(()=>{let live=true;const controller=new AbortController();apiRef.current('/simple-v1/'+key,'GET',undefined,controller.signal).then(data=>{if(live)setResult({key,data,error:''});}).catch(e=>{if(live&&e.name!=='AbortError')setResult({key,data:null,error:e.message});});return()=>{live=false;controller.abort();};},[key]);
 return result.key===key?result:{data:null,error:''};
}
function ReportTable({columns,rows,totals,caption}){const hidden=i=>isValidElement(columns[i])&&columns[i].props.className?.includes('no-print')?'no-print':undefined;return <div className="table-wrap"><BusinessTable><caption>{caption}</caption><thead><tr>{columns.map((c,i)=><th key={i} className={hidden(i)}>{c}</th>)}</tr></thead><tbody>{rows.length?rows.map((row,i)=><tr key={i}>{row.map((cell,j)=><td key={j} className={hidden(j)}>{cell}</td>)}</tr>):<tr><td colSpan={columns.length}>No matching records.</td></tr>}</tbody>{totals&&<tfoot><tr>{totals.map((cell,i)=><td key={i} className={hidden(i)} data-label={i===0?'Summary':typeof columns[i]==='string'?columns[i]:''}><Present>{cell}</Present></td>)}</tr></tfoot>}</BusinessTable></div>;}
function ExportActions({title,columns,rows,metadata,disabled}){return <ActionToolbar className="no-print"><ActionButton disabled={disabled} onClick={()=>printReport()}>PDF</ActionButton><ActionButton disabled={disabled} onClick={()=>exportWorkbook(title,columns,rows,metadata)}>Excel</ActionButton><ActionButton disabled={disabled} onClick={()=>printReport()}>Print</ActionButton><small>Print uses the clean PDF export.</small></ActionToolbar>;}
function Field({label,children}){return <label>{label}{children}</label>;}
const sellingTotal=s=>s.availableItems===s.missingSellingPrices&&(s.availableItems>0||s.unverifiedStockItems>0)?'Unavailable':s.estimatedSellingValue;
const className=c=>c==='UNCLASSIFIED'?'Unclassified':c;

export function StockReportView({api,items=[]}){
 const [filters,setFilters]=useState(()=>read({q:'',item:'',quality:'',colour:'',available:'1',sort:'name'}));
 const change=next=>{const f={...filters,...next};setFilters(f);updateUrl('stock',f);};
 const {data,error}=useReport(api,'stock-report',filters),s=data?.summary;
 const columns=['Item / bottle type / size','Quality','Colour','Packing','Available quantity','Selling price per unit · PKR','Stock value · PKR'];
 const rows=data?.records.map(r=>[r.description+' · '+r.code+(r.active?'':' · Inactive'),r.quality,r.colour,r.packing,r.quantity??'Opening unverified',r.sellingRate??'Price not set',r.sellingValue??'Unavailable'])||[];
 const totals=s?[s.missingSellingPrices?'Total priced stock value':'Total stock value','','','',s.availableQuantity,'',sellingTotal(s)]:null;
 const context=[filters.q&&'Search: '+filters.q,filters.item&&'Item: '+(items.find(i=>String(i.id)===filters.item)?.description||filters.item),filters.quality&&'Quality: '+filters.quality,filters.colour&&'Colour: '+filters.colour,filters.available==='1'?'Available stock only':'Including zero-stock / unverified items'].filter(Boolean).join(' · ');
 return <section className="financial-report stock-valuation-report"><PrintHeader title="Stock Report / Valuation" context={context} reference={'Current stock · '+today()}/><h2 className="no-print">Stock Report / Valuation</h2>
  <div className="financial-report-filters no-print"><Field label="Item search"><input value={filters.q} onChange={e=>change({q:e.target.value})}/></Field><Field label="Item / category"><select value={filters.item} onChange={e=>change({item:e.target.value})}><option value="">All items</option>{items.map(i=><option key={i.id} value={i.id}>{i.code} — {i.description} · {i.quality} · {i.colour} · {i.packing}</option>)}</select></Field>
  {['quality','colour'].map(k=><Field key={k} label={k==='quality'?'Quality':'Colour'}><select value={filters[k]} onChange={e=>change({[k]:e.target.value})}><option value="">All {k==='quality'?'qualities':'colours'}</option>{[...new Set(items.map(i=>i[k]).filter(Boolean))].sort().map(v=><option key={v}>{v}</option>)}</select></Field>)}
  <Field label="Sort stock"><select value={filters.sort} onChange={e=>change({sort:e.target.value})}>{[['name','Item name'],['quantity-desc','Quantity: high to low'],['quantity-asc','Quantity: low to high'],['price-desc','Selling price: high to low'],['price-asc','Selling price: low to high'],['value-desc','Stock value: high to low'],['value-asc','Stock value: low to high']].map(([v,l])=><option key={v} value={v}>{l}</option>)}</select></Field>
  <label className="report-check"><input type="checkbox" checked={filters.available==='0'} onChange={e=>change({available:e.target.checked?'0':'1'})}/>Include zero-stock items and unverified openings</label></div>
  {error&&<p role="alert">{error}</p>}{!data&&!error&&<p role="status">Loading stock report…</p>}
  {s&&<><SummaryCards facts={[["Available stock items",s.availableItems],['Total available quantity',s.availableQuantity],[s.missingSellingPrices?'Total priced stock value · PKR':'Total stock value · PKR',sellingTotal(s)],...(s.missingSellingPrices?[['Items without selling prices',s.missingSellingPrices]]:[])]}/>
  <p className="report-coverage">{data.valuationMethod} {s.missingSellingPrices>0?`${s.missingSellingPrices} available item${s.missingSellingPrices===1?' has':'s have'} no selling price. Total covers priced items only.`:''} {s.unverifiedStockItems>0?`${s.unverifiedStockItems} items have unverified quantities and are excluded from available totals.`:''}</p><p>{data.identityNote}</p>
  {data.records.some(r=>r.verified&&BigInt(r.quantity)>0n&&r.sellingRate===null)&&<p className="no-print">Set missing prices using the existing item editor: {data.records.filter(r=>r.verified&&BigInt(r.quantity)>0n&&r.sellingRate===null).map(r=><a key={r.id} href={'/management/items/'+encodeURIComponent(r.id)+'/edit'}>{r.description} · {r.code} </a>)}</p>}
  <ExportActions title="Stock Report" columns={columns} rows={[...rows,totals]} metadata={['Unique Plastic Industry','Stock Report / Valuation',context,data.valuationMethod,s.missingSellingPrices?`Total priced stock value: priced items only; ${s.missingSellingPrices} available items without selling prices`:'Total covers verified available stock with selling prices',`${s.unverifiedStockItems} quantities unverified and excluded from available totals`]}/>
  <ReportTable caption="Current stock · PKR values; quantities in bottles" columns={columns} rows={rows} totals={totals}/></>}
 </section>;
}

export function OutstandingBalancesView({api,onNavigate}){
 const defaults=()=>({from:'',to:today(),kind:'',direction:'',q:'',hideZero:'1',classification:''});
 const [filters,setFilters]=useState(()=>read(defaults()));
 const change=next=>{const f={...filters,...next};setFilters(f);updateUrl('outstanding',f);};
 const {data,error}=useReport(api,'outstanding',filters),s=data?.summary;
 const range=mode=>{const end=today(),d=new Date(end+'T00:00:00Z');let from='';if(mode==='today')from=end;if(mode==='week'){d.setUTCDate(d.getUTCDate()-((d.getUTCDay()+6)%7));from=d.toISOString().slice(0,10);}if(mode==='month')from=end.slice(0,8)+'01';change({from,to:end});};
 const context=[filters.kind||'All parties',filters.direction||'All balance directions',filters.classification?className(filters.classification):'All supported classifications',filters.q&&'Search: '+filters.q,filters.hideZero==='1'?'Zero balances hidden':'Including zero balances'].filter(Boolean).join(' · ');
 const columns=['Party name','Party type','Ledger classification','Opening balance · PKR','Period debit · PKR','Period credit · PKR','Closing debit · PKR','Closing credit · PKR','Outstanding amount · PKR','Balance status','Opening verification'];
 const rows=data?.records.map(r=>[r.name,r.kind==='CLIENT'?'Client':'Vendor',className(r.classification),r.opening,r.debit,r.credit,r.closingDebit,r.closingCredit,r.outstanding,r.status==='Settled'&&!r.verified?'No recorded balance — unverified':r.status,r.verified?'Verified':'Unverified — incomplete'])||[];
 const totals=s?['Gross outstanding totals','','','',s.debit,s.credit,s.receivable,s.payable,s.grossOutstanding,'','']:null;
 const open=r=>{const back='/management/reports?'+new URLSearchParams({report:'outstanding',...filters});onNavigate('/management/ledgers?'+new URLSearchParams({party:r.id,from:filters.from,to:filters.to||today(),...(r.classification!=='UNCLASSIFIED'?{classification:r.classification}:{}),outstandingReturn:back}));};
 return <section className="financial-report outstanding-balances-report"><PrintHeader title="Outstanding Balances" from={filters.from} to={filters.to||today()} context={context}/><h2 className="no-print">Outstanding Balances</h2>
  <div className="financial-report-filters no-print"><Field label="From date"><input type="date" value={filters.from} onChange={e=>change({from:e.target.value})}/></Field><Field label="To date"><input type="date" value={filters.to} onChange={e=>change({to:e.target.value})}/></Field><Field label="Party type"><select value={filters.kind} onChange={e=>change({kind:e.target.value})}><option value="">All parties</option><option value="CLIENT">Clients only</option><option value="VENDOR">Vendors only</option></select></Field><Field label="Balance direction"><select value={filters.direction} onChange={e=>change({direction:e.target.value})}><option value="">All balances</option><option>Receivable</option><option>Payable</option></select></Field><Field label="Party name search"><input value={filters.q} onChange={e=>change({q:e.target.value})}/></Field><Field label="Ledger classification"><select value={filters.classification} onChange={e=>change({classification:e.target.value})}><option value="">All supported classifications</option>{(data?.classifications||['UNCLASSIFIED']).map(v=><option key={v} value={v}>{className(v)}</option>)}</select></Field><label className="report-check"><input type="checkbox" checked={filters.hideZero==='1'} onChange={e=>change({hideZero:e.target.checked?'1':'0'})}/>Hide zero balances</label></div>
  <ActionToolbar className="no-print">{[['today','Today'],['week','This week'],['month','This month'],['all','All time']].map(([v,l])=><ActionButton key={v} onClick={()=>range(v)}>{l}</ActionButton>)}<ActionButton onClick={()=>{const f=defaults();setFilters(f);updateUrl('outstanding',f);}}>Reset filters</ActionButton></ActionToolbar>
  {error&&<p role="alert">{error}</p>}{!data&&!error&&<p role="status">Loading outstanding balances…</p>}
  {s&&<><SummaryCards facts={[[s.complete?'Total receivable · PKR':'Recorded receivable · incomplete coverage · PKR',s.receivable],[s.complete?'Total payable · PKR':'Recorded payable · incomplete coverage · PKR',s.payable],['Net outstanding position · PKR',s.net],['Parties with outstanding balances',s.parties]]}/><p className="report-coverage">{data.coverage} {!s.complete?`${s.unverifiedParties} parties have unverified opening coverage, including any hidden zero balances. Totals are recorded balances, not complete verified obligations.`:''}</p><p>{data.classificationNote}</p>
  <ExportActions title="Outstanding Balances" columns={columns} rows={[...rows,totals,...[['Total receivable',s.receivable],['Total payable',s.payable],['Net outstanding position',s.net]].map(([label,value])=>[label,'','','','','','','',value,'',''])]} metadata={['Unique Plastic Industry','Outstanding Balances',`Period: ${filters.from||'All history'} through ${filters.to||today()} (inclusive)`,context,data.coverage,data.classificationNote,`Receivable ${s.receivable} PKR; payable ${s.payable} PKR; net ${s.net} PKR; ${s.unverifiedParties} unverified openings`]}/>
  <ReportTable caption="Outstanding Balances · PKR" columns={[...columns,<span className="no-print" key="action">Ledger</span>]} rows={rows.map((r,i)=>[<button className="report-party-link" key="name" onClick={()=>open(data.records[i])}>{r[0]}</button>,...r.slice(1),<ActionButton className="no-print" key="view" onClick={()=>open(data.records[i])}>View Ledger</ActionButton>])} totals={[...totals,'']}/></>}
 </section>;
}
