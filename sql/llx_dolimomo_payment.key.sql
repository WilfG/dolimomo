ALTER TABLE llx_dolimomo_payment ADD UNIQUE INDEX uk_dolimomo_payment_tx(entity, is_live, transaction_id);
ALTER TABLE llx_dolimomo_payment ADD INDEX idx_dolimomo_payment_invoice(entity, fk_facture);