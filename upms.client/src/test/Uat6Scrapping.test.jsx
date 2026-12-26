import {render,screen,fireEvent,waitFor} from '@testing-library/react';
import {it,expect,vi} from 'vitest';
import {StockScrapping} from '../../management/src/Uat6Workspaces.jsx';
it('edits every retained scrap line using the current draft version',async()=>{
 history.replaceState({},'', '/management/stock-scrapping/new?draft=9');
 const command=vi.fn(async()=>({id:'9'})),go=vi.fn();
 const data={items:[{id:'1',code:'A',description:'Bottle A',active:true,verified:true,quantity:'30'},{id:'2',code:'B',description:'Bottle B',active:true,verified:true,quantity:'20'}],docs:[{id:'9',kind:'STOCK_SCRAP',status:'DRAFT',version:3,date:'2026-12-20',payload:{reason:'Broken bottles',remarks:'Original remarks',lines:[{itemId:'1',quantity:'2'},{itemId:'2',quantity:'3'}]}}]};
 render(<StockScrapping data={data} command={command} run={fn=>fn()} busy={false} go={go}/>);
 expect(screen.getByLabelText('Scrapping date').value).toBe('2026-12-20');
 expect(screen.getByLabelText('Quantity to scrap 2').value).toBe('3');
 fireEvent.change(screen.getByLabelText('Quantity to scrap 1'),{target:{value:'4'}});
 fireEvent.click(screen.getByRole('button',{name:'Save changes to scrap draft'}));
 await waitFor(()=>expect(go).toHaveBeenCalledWith('/management/documents/9'));
 expect(command).toHaveBeenCalledWith('/documents/9','PATCH',expect.objectContaining({version:3,reason:'Broken bottles',lines:[{itemId:'1',quantity:'4',rate:'0'},{itemId:'2',quantity:'3',rate:'0'}]}));
});
