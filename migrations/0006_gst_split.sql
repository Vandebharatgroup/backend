-- Real CGST/SGST vs IGST split per Indian GST rules: tax is CGST+SGST (split
-- evenly) when the customer's billing state matches the business's home
-- state, or IGST (the full amount, not split) when it's an inter-state sale.
ALTER TABLE settings ADD COLUMN state VARCHAR(255) NOT NULL DEFAULT 'Rajasthan';
ALTER TABLE sales ADD COLUMN cgst DECIMAL(12,2) NOT NULL DEFAULT 0;
ALTER TABLE sales ADD COLUMN sgst DECIMAL(12,2) NOT NULL DEFAULT 0;
ALTER TABLE sales ADD COLUMN igst DECIMAL(12,2) NOT NULL DEFAULT 0;
