import {render,screen,fireEvent,within} from '@testing-library/react';
import {useState} from 'react';
import {it,expect,vi} from 'vitest';
import {NonStockLines} from '../../management/src/NonStockLines.jsx';
const items=[{id:'1',code:'B-1',description:'Bottle',quality:'A',colour:'White',packing:'12'},{id:'2',code:'B-2',description:'Bottle',quality:'B',colour:'Blue',packing:'24',verified:false}];
function Form({initial=[{description:'Machine spare parts',quantity:'2',rate:'7500.00'}],changed=()=>{}}){const [lines,setLines]=useState(initial);return <><NonStockLines items={items} lines={lines} onChange={next=>{setLines(next);changed(next);}}/><output data-testid="payload">{JSON.stringify(lines)}</output></>;}
it('keeps exact amounts, manual pricing, and independent add/remove rows',()=>{
 render(<Form/>);
 expect(screen.getByText('15000.00')).toBeTruthy();
 expect(screen.getByLabelText('Unit purchase price 1').checkValidity()).toBe(true);
 expect(screen.getByRole('button',{name:'Remove item 1'}).disabled).toBe(true);
 fireEvent.click(screen.getByRole('button',{name:'Add item'}));
 fireEvent.change(screen.getByLabelText('Unit purchase price 1'),{target:{value:'8000.00'}});
 expect(screen.getByText('16000.00')).toBeTruthy();
 fireEvent.click(screen.getByRole('button',{name:'Remove item 2'}));
 expect(screen.getAllByRole('combobox')).toHaveLength(1);
});
it('searches variants, selects unverified inventory as a description only, and accepts a custom item',()=>{
 const changed=vi.fn();render(<Form changed={changed}/>);
 const select=screen.getByRole('combobox');fireEvent.focus(select);fireEvent.change(select,{target:{value:'Bottle'}});
 expect(screen.getByRole('option',{name:'B-1 — Bottle — A — White — 12'})).toBeTruthy();
 fireEvent.click(screen.getByRole('option',{name:'B-2 — Bottle — B — Blue — 24'}));
 expect(changed.mock.lastCall[0]).toEqual([{description:'Bottle',quantity:'2',rate:'7500.00'}]);
 fireEvent.click(screen.getByRole('button',{name:'Add item'}));
 const second=screen.getAllByRole('combobox')[1];fireEvent.focus(second);fireEvent.change(second,{target:{value:'Custom spare part'}});
 fireEvent.click(screen.getByRole('option',{name:'Use custom item: Custom spare part'}));
 expect(JSON.parse(screen.getByTestId('payload').textContent)[1].description).toBe('Custom spare part');
 expect(JSON.parse(screen.getByTestId('payload').textContent)[0].description).toBe('Bottle');
 fireEvent.blur(second);expect(second.value).toBe('Custom spare part');expect(second.checkValidity()).toBe(true);
});
it('reopens historical/custom descriptions without requiring inventory records',()=>{
 render(<Form initial={[{description:'Historical custom repair',quantity:'1',rate:'25.00'}]}/>);
 expect(screen.getByRole('combobox').value).toBe('Historical custom repair');
 expect(screen.getByRole('combobox').checkValidity()).toBe(true);
 fireEvent.focus(screen.getByRole('combobox'));fireEvent.change(screen.getByRole('combobox'),{target:{value:'New custom'}});
 fireEvent.keyDown(screen.getByRole('combobox'),{key:'Enter'});
 expect(within(screen.getByTestId('payload')).getByText(/New custom/)).toBeTruthy();
});
