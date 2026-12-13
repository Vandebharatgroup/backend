-- Repairs created before GST support existed had no GST applied, so their
-- entire final_cost was the taxable value - backfill subtotal to match.
UPDATE repairs SET subtotal = final_cost WHERE subtotal = 0 AND final_cost <> 0;
