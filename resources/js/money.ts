const format = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' });

export const price = (cents: number) => format.format(cents / 100);
