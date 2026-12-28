import {it,expect,vi} from 'vitest';
import {render,screen,fireEvent,cleanup} from '@testing-library/react';
import {StandaloneDocuments,StandaloneDocumentView} from '../../management/src/StandaloneDocuments.jsx';
it('updates the Bill preview when GST is toggled, using rounded unit rates',async()=>{
 render(<StandaloneDocuments kind="BILL" api={async()=>({records:[]})} command={vi.fn()} items={[]} run={vi.fn()} busy={false}/>);
 fireEvent.click(screen.getByRole('button',{name:'New bill'}));
 fireEvent.change(screen.getByLabelText('Quantity'),{target:{value:'3'}});fireEvent.change(screen.getByLabelText('Rate · PKR'),{target:{value:'12.25'}});
 expect(screen.getByText('Line amount: 36.75')).toBeTruthy();expect(screen.getByText('Total · PKR: 36.75')).toBeTruthy();
 fireEvent.click(screen.getByLabelText('Including GST'));
 expect(screen.getByText('Line amount: 43.38')).toBeTruthy();expect(screen.getByText('Total · PKR: 43.38')).toBeTruthy();
 fireEvent.click(screen.getByLabelText('Including GST'));expect(screen.getByText('Total · PKR: 36.75')).toBeTruthy();cleanup();
});
it('renders saved inclusive Bill rates while leaving legacy Bills and quotations alone',()=>{
 const snapshot={kind:'BILL',version:2,date:'2026-12-28',reference:'B-TEST',recipient:'Sample',gstIncluded:true,gstLabel:'Including GST',signatureSha256:'sample',lines:[{description:'Bottle',quantity:'3',rate:'12.25',gstRate:'14.46',amount:'43.38'}],total:'43.38'};
 const {rerender}=render(<StandaloneDocumentView snapshot={snapshot}/>);expect(screen.getByRole('columnheader',{name:'GST (18%) · PKR'})).toBeTruthy();expect(screen.getByText('14.46')).toBeTruthy();
 rerender(<StandaloneDocumentView snapshot={{...snapshot,version:1}}/>);expect(screen.queryByText('14.46')).toBeNull();
 rerender(<StandaloneDocumentView snapshot={{...snapshot,kind:'QUOTATION'}}/>);expect(screen.queryByText('14.46')).toBeNull();cleanup();
});
