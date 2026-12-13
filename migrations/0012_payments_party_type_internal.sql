ALTER TABLE payments DROP CONSTRAINT chk_payments_party_type;
ALTER TABLE payments ADD CONSTRAINT chk_payments_party_type CHECK (party_type in ('customer','supplier','internal'));
