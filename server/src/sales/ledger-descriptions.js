// Immutable posted line evidence only; missing details retain safe historical names.
export function challanLedgerDescription(number,lines,fallback){
 if(!lines.length||lines.some(l=>typeof l.description!=='string'||!l.description.trim()))return fallback;
 return lines.map(l=>{
  let text=`${l.description} (${number})`;
  if(/^\d+(?:\.\d+)?$/.test(String(l.quantity??''))&&/^\d+(?:\.\d{1,6})?$/.test(String(l.rate??''))){
   const [whole,fraction]=String(l.quantity).split('.'),q=whole.replace(/\B(?=(\d{3})+(?!\d))/g,',')+(fraction&&fraction.replace(/0+$/,'')?'.'+fraction.replace(/0+$/,''):''),[major,minor='']=String(l.rate).split('.');
   const rate=(BigInt(major)*1000000n+BigInt(minor.padEnd(6,'0'))+5000n)/10000n;
   text+=`\nQty: ${q} × Rs. ${rate/100n}.${String(rate%100n).padStart(2,'0')}`;
  }
  return text;
 }).join('\n');
}
