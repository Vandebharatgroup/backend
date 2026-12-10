-- Allows a sale line item to exist without a real product record, so staff
-- can bill a one-off item that was never added to inventory (e.g. a special
-- order part) without first having to create a product for it.
ALTER TABLE sale_items MODIFY COLUMN product_id CHAR(36) NULL;
