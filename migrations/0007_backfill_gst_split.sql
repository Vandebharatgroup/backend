-- Sales created before migration 0006 have gst set but cgst/sgst/igst left
-- at their column default of 0, since the ALTER TABLE didn't backfill them.
-- Best-effort backfill using each sale's customer's *current* state (we have
-- no historical snapshot of what it was at the time of sale).
UPDATE sales s
JOIN customers c ON c.id = s.customer_id
JOIN settings st ON st.id = 1
SET
  s.igst = CASE WHEN c.state IS NOT NULL AND TRIM(c.state) <> '' AND LOWER(TRIM(c.state)) <> LOWER(TRIM(st.state)) THEN s.gst ELSE 0 END,
  s.cgst = CASE WHEN c.state IS NOT NULL AND TRIM(c.state) <> '' AND LOWER(TRIM(c.state)) <> LOWER(TRIM(st.state)) THEN 0 ELSE ROUND(s.gst / 2, 2) END,
  s.sgst = CASE WHEN c.state IS NOT NULL AND TRIM(c.state) <> '' AND LOWER(TRIM(c.state)) <> LOWER(TRIM(st.state)) THEN 0 ELSE ROUND(s.gst / 2, 2) END
WHERE s.cgst = 0 AND s.sgst = 0 AND s.igst = 0 AND s.gst <> 0;
