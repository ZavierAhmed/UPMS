// Integer minor units, half-up to two decimals before multiplying by quantity.
export const billUnitRate=(rateMinor,gstIncluded)=>gstIncluded?(rateMinor*118n+50n)/100n:rateMinor;
