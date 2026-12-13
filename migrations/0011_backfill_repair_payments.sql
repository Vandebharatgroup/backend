-- Repairs never logged their initial advance payment into the shared
-- `payments` ledger (unlike Sales/Purchases), so DashboardService's cash/bank
-- balance calc never saw that money. This backfills one entry per repair for
-- whatever part of its current advance_payment isn't already represented by
-- payments rows (due payments recorded later via Payments & Dues already are).
INSERT INTO payments (id, type, party_type, party_id, party_name, amount, method, date, ref_type, ref_id, created_at)
SELECT
    UUID(),
    'payment_in',
    'customer',
    r.customer_id,
    r.customer_name,
    (r.advance_payment - COALESCE(pay.total, 0)),
    COALESCE(r.payment_method, 'Cash'),
    r.received_date,
    'repair',
    r.id,
    NOW()
FROM repairs r
LEFT JOIN (
    SELECT ref_id, SUM(amount) AS total FROM payments WHERE ref_type = 'repair' GROUP BY ref_id
) pay ON pay.ref_id = r.id
WHERE (r.advance_payment - COALESCE(pay.total, 0)) > 0;
