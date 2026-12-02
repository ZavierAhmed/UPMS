import {render,screen,fireEvent} from '@testing-library/react';
import {it,expect,vi} from 'vitest';
import {NonStockLines} from '../../management/src/NonStockLines.jsx';
it('shows exact free-text purchase amounts and never requires inventory fields',()=>{
 const onChange=vi.fn();render(<NonStockLines lines={[{description:'Machine spare parts',quantity:'2',rate:'7500.00'}]} onChange={onChange}/>);
 expect(screen.getByText('Line amount · PKR: 15000.00')).toBeTruthy();
 expect(screen.queryByRole('combobox')).toBeNull();expect(screen.getByLabelText('Unit purchase price 1').checkValidity()).toBe(true);
 fireEvent.click(screen.getByRole('button',{name:'Add item'}));expect(onChange.mock.calls[0][0]).toHaveLength(2);
 fireEvent.change(screen.getByLabelText('Unit purchase price 1'),{target:{value:'8000.00'}});expect(onChange.mock.calls[1][0][0].rate).toBe('8000.00');
 expect(screen.getByRole('button',{name:'Remove item 1'}).disabled).toBe(true);
});
