// Posted sales_lines.description is historical evidence; never join mutable item names.
export function challanLedgerDescription(number,lines,fallback){
 if(!lines.length||lines.some(l=>typeof l.description!=='string'||!l.description.trim()))return fallback;
 return lines.map(l=>`${l.description} (${number})`).join('\n');
}
