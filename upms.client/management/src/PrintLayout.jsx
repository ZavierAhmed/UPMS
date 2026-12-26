import logo from '../../src/assets/unique_plastic_logos_hd/unique_plastic.svg';
import {reportCompany as company} from './reportCompany.js';
export function PrintHeader({title,from,to,date,context,reference}){
 // Approved identity/contact snapshot from src/data/company.js (owner-confirmed W03.3 address).
 return <header hidden className="upms-print-header"><img src={logo} alt="Unique Plastic Industry"/><div><strong>{company.name}</strong><h1>{title.replace(/\s*·\s*(POSTED|DRAFT|CANCELLED)$/,'')}</h1><p>{company.address} · {company.whatsappLabel} · {company.email}</p><p>{company.website.replace(/^https?:\/\//,'' )}</p>{date?<p>Date: {date}</p>:(from||to)?<p>Period: {from||'Start'} — {to||'Present'}</p>:null}{context&&<p>{context}</p>}{reference&&<p>{reference.replace(/^\s*·\s*/,'')}</p>}</div></header>;
}
