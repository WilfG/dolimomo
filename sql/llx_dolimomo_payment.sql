CREATE TABLE llx_dolimomo_payment
(
	rowid integer AUTO_INCREMENT PRIMARY KEY,
	entity integer NOT NULL DEFAULT 1,
	fk_facture integer NOT NULL,
	fk_soc integer NOT NULL,
	transaction_id varchar(64) NOT NULL,
	is_live integer NOT NULL DEFAULT 0,
	amount double NOT NULL,
	currency varchar(3) NOT NULL,
	status varchar(16) NOT NULL DEFAULT 'pending',
	datec datetime NOT NULL,
	tms timestamp
) ENGINE = innodb;