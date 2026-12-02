import {render,screen,fireEvent} from '@testing-library/react';
import {it,expect,vi} from 'vitest';
import {CustomerLedger} from '../../management/src/CustomerLedger.jsx';
it.each(['GST','NON_GST'])('renders all posted item names within one %s financial row',async ledgerType=>{
 history.replaceState({},'','/management/customer-ledgers');
 const api=vi.fn(async()=>({customer:{name:'Synthetic client'},ledgerType,state:'HISTORY',balance:{currency:'PKR',balance:'109500.00'},records:[{document_id:'1',business_date:'2026-11-09',official_number:'01',original_amount:'109500.00',outstanding:'108.00',description:'1 LTR MG (01)\nQty: 500 × Rs. 75.00\n700 ML SHELL (01)\nQty: 1,000 × Rs. 72.00'}]}));
 render(<CustomerLedger api={api} user={{permissions:[]}} initialCustomers={[{id:'1',name:'Synthetic client'}]}/>);
 fireEvent.change(screen.getByLabelText('Customer ledger'),{target:{value:'1'}});
 fireEvent.change(screen.getByLabelText('Ledger view'),{target:{value:ledgerType}});
 const description=await screen.findByText(/1 LTR MG \(01\)/);
 expect(description.textContent).toBe('1 LTR MG (01)\nQty: 500 × Rs. 75.00\n700 ML SHELL (01)\nQty: 1,000 × Rs. 72.00');
 const row=description.closest('tr');expect(row.cells[4].textContent).toBe('109,500.00');expect(row.cells[6].textContent).toBe('108.00');
 expect(row.parentElement.rows).toHaveLength(1);
});
