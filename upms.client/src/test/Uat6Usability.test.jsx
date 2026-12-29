import {it,expect,vi} from 'vitest';
import {render,screen,fireEvent,waitFor} from '@testing-library/react';
import {StandaloneDocuments} from '../../management/src/StandaloneDocuments.jsx';
import {MoneyAccountSummary} from '../../management/src/Uat6Workspaces.jsx';
import {exportWorkbook} from '../../management/src/simpleV1Export.js';
vi.mock('../../management/src/simpleV1Export.js',()=>({exportWorkbook:vi.fn()}));
it.each(['BILL','QUOTATION'])('creates a %s from typed descriptions without item selection',async kind=>{
 let saved;
 const command=vi.fn(async(path,method,body)=>{saved=body;return{id:'created'};}),api=async path=>path.endsWith('/created')?{snapshot:{...saved,signatureSha256:'test',total:'36.75'}}:{records:[]};
 render(<StandaloneDocuments kind={kind} api={api} command={command} run={fn=>fn()} busy={false}/>);
 fireEvent.click(screen.getByRole('button',{name:kind==='BILL'?'New bill':'New quotation'}));
 expect(screen.queryByRole('combobox')).toBeNull();fireEvent.change(screen.getByLabelText('Recipient name'),{target:{value:'Manual recipient'}});
 fireEvent.change(screen.getByLabelText('Item description'),{target:{value:'Custom product without a master'}});fireEvent.change(screen.getByLabelText('Rate · PKR'),{target:{value:'12.25'}});
 if(kind==='BILL')fireEvent.change(screen.getByLabelText('Quantity'),{target:{value:'3'}});
 fireEvent.click(screen.getByRole('button',{name:kind==='BILL'?'Save bill':'Save quotation'}));await waitFor(()=>expect(command).toHaveBeenCalledOnce());
 expect(saved.lines[0].description).toBe('Custom product without a master');expect(saved.lines[0]).not.toHaveProperty('itemId');expect(saved.lines[0].rate).toBe('12.25');
});
it('shows and exports only verified in-hand balances in the two-column summary',async()=>{
 const accounts=[{id:'1',name:'Verified cash',verified:true},{id:'2',name:'Unverified bank',verified:false}],report={records:[{...accounts[0],closing:'100.01'},{...accounts[1],closing:null}],totals:{closing:'100.01'},coverage:'Verified holdings only.'};
 render(<MoneyAccountSummary accounts={accounts} api={async()=>report}/>);
 await screen.findByRole('cell',{name:'Verified cash'});expect(screen.getAllByRole('columnheader').map(h=>h.textContent)).toEqual(['Money account','In Hand-PKR']);
 expect(screen.queryByText('Unverified bank')).toBeNull();expect(screen.getByRole('option',{name:'All verified accounts'})).toBeTruthy();
 fireEvent.click(screen.getByRole('button',{name:'Export Excel'}));expect(exportWorkbook).toHaveBeenLastCalledWith('Account Summary',['Money account','In Hand-PKR'],[['Verified cash','100.01'],['Total in hand','100.01']],['Unique Plastic Industry','Verified holdings only.']);
});
it('explains an empty verified summary without inventing a zero balance',async()=>{
 render(<MoneyAccountSummary api={async()=>({records:[],totals:{closing:null},coverage:'Verified holdings only.'})}/>);
 await screen.findByText(/No verified accounts match/);expect(screen.queryByText('0.00')).toBeNull();expect(screen.queryByRole('rowheader',{name:'Total in hand'})).toBeNull();
});
