<?php
/* Copyright (C) 2026		SuperAdmin
 * Copyright (C) 2025       Frédéric France         <frederic.france@free.fr>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    dolimomo/lib/dolimomo.lib.php
 * \ingroup dolimomo
 * \brief   Library files with common functions for DoliMoMo
 */

/**
 * Prepare admin pages header
 *
 * @return array<array{string,string,string}>
 */
function dolimomoAdminPrepareHead()
{
	global $langs, $conf;

	// global $db;
	// $extrafields = new ExtraFields($db);
	// $extrafields->fetch_name_optionals_label('myobject');

	$langs->load("dolimomo@dolimomo");

	$h = 0;
	$head = array();

	$head[$h][0] = dolBuildUrl(dol_buildpath("/dolimomo/admin/setup.php", 1));
	$head[$h][1] = $langs->trans("Settings");
	$head[$h][2] = 'settings';
	$h++;

	/*
	$head[$h][0] = dolBuildUrl(dol_buildpath("/dolimomo/admin/myobject_extrafields.php", 1));
	$head[$h][1] = $langs->trans("ExtraFields");
	$nbExtrafields = (isset($extrafields->attributes['myobject']['label']) && is_countable($extrafields->attributes['myobject']['label'])) ? count($extrafields->attributes['myobject']['label']) : 0;
	if ($nbExtrafields > 0) {
		$head[$h][1] .= '<span class="badge marginleftonlyshort">' . $nbExtrafields . '</span>';
	}
	$head[$h][2] = 'myobject_extrafields';
	$h++;

	$head[$h][0] = dolBuildUrl(dol_buildpath("/dolimomo/admin/myobjectline_extrafields.php", 1));
	$head[$h][1] = $langs->trans("ExtraFieldsLines");
	$nbExtrafields = (isset($extrafields->attributes['myobjectline']['label']) && is_countable($extrafields->attributes['myobjectline']['label'])) ? count($extrafields->attributes['myobject']['label']) : 0;
	if ($nbExtrafields > 0) {
		$head[$h][1] .= '<span class="badge marginleftonlyshort">' . $nbExtrafields . '</span>';
	}
	$head[$h][2] = 'myobject_extrafieldsline';
	$h++;
	*/

	$head[$h][0] = dolBuildUrl(dol_buildpath("/dolimomo/admin/about.php", 1));
	$head[$h][1] = $langs->trans("About");
	$head[$h][2] = 'about';
	$h++;

	// Show more tabs from modules
	// Entries must be declared in modules descriptor with line
	//$this->tabs = array(
	//	'entity:+tabname:Title:@dolimomo:/dolimomo/mypage.php?id=__ID__'
	//); // to add new tab
	//$this->tabs = array(
	//	'entity:-tabname:Title:@dolimomo:/dolimomo/mypage.php?id=__ID__'
	//); // to remove a tab
	complete_head_from_modules($conf, $langs, null, $head, $h, 'dolimomo@dolimomo');

	complete_head_from_modules($conf, $langs, null, $head, $h, 'dolimomo@dolimomo', 'remove');

	return $head;
}

/**
 * Take a database lock so that only one request records a given transaction.
 * It is released at the latest when the database connection closes.
 *
 * @param DoliDB $db Database handler
 * @param string $transactionId FedaPay transaction ID
 * @return bool True if the lock is held
 */
function dolimomoLockTransaction($db, $transactionId)
{
	$resql = $db->query("SELECT GET_LOCK('".$db->escape('dolimomo_'.md5($transactionId))."', 10) as locked");

	return $resql && ($obj = $db->fetch_object($resql)) && (int) $obj->locked === 1;
}

/**
 * @param DoliDB $db Database handler
 * @param string $transactionId FedaPay transaction ID
 * @return int 1 if a payment already uses this transaction, 0 if not, -1 on error
 */
function dolimomoIsRecorded($db, $transactionId)
{
	$sql = 'SELECT rowid FROM '.MAIN_DB_PREFIX."paiement WHERE ext_payment_id = '".$db->escape($transactionId)."'";
	$resql = $db->query($sql);
	if (!$resql) {
		return -1;
	}

	return $db->num_rows($resql) > 0 ? 1 : 0;
}

/**
 * Record an approved and verified FedaPay transaction on its invoice (used by the webhook).
 *
 * @param DoliDB $db Database handler
 * @param object $payment Row of llx_dolimomo_payment
 * @param string $transactionId FedaPay transaction ID
 * @return string Empty string if nothing is left to do, otherwise the error
 */
function dolimomoRecordPayment($db, $payment, $transactionId)
{
	global $conf, $user;

	require_once DOL_DOCUMENT_ROOT.'/compta/facture/class/facture.class.php';
	require_once DOL_DOCUMENT_ROOT.'/compta/paiement/class/paiement.class.php';

	if (!dolimomoLockTransaction($db, $transactionId)) {
		return 'transaction is locked by another request';
	}
	$recorded = dolimomoIsRecorded($db, $transactionId);
	if ($recorded !== 0) {
		return $recorded > 0 ? '' : $db->lasterror();
	}

	$invoice = new Facture($db);
	if ($invoice->fetch((int) $payment->fk_facture) <= 0 || (int) $invoice->socid !== (int) $payment->fk_soc) {
		return 'invoice not found';
	}
	$balance = price2num($invoice->total_ttc - ($invoice->getSommePaiement() + $invoice->getSumCreditNotesUsed() + $invoice->getSumDepositsUsed()), 'MT');
	if ($invoice->status != Facture::STATUS_VALIDATED || $payment->amount > $balance || $payment->currency !== $conf->currency) {
		// Money was received but cannot be applied automatically: retrying would not help
		dol_syslog('DoliMoMo MANUAL CHECK NEEDED: transaction '.$transactionId.' is approved but invoice '.$invoice->ref.' cannot receive it', LOG_ERR);
		return '';
	}

	$bankAccountId = getDolGlobalInt('DOLIMOMO_BANK_ACCOUNT_FOR_PAYMENTS');
	if (isModEnabled('bank') && $bankAccountId <= 0) {
		return 'no bank account configured';
	}

	$db->begin();
	$paiement = new Paiement($db);
	$paiement->datepaye = dol_now();
	$paiement->amounts = array($invoice->id => (float) $payment->amount);
	$paiement->paiementid = dol_getIdFromCode($db, 'CB', 'c_paiement', 'code', 'id', 1);
	$paiement->note_public = 'FedaPay webhook';
	$paiement->ext_payment_id = $transactionId;
	$paiement->ext_payment_site = 'fedapay';
	if ($paiement->create($user, 1) < 0) {
		$db->rollback();
		return 'payment: '.$paiement->error;
	}
	if (isModEnabled('bank') && $paiement->addPaymentToBank($user, 'payment', '(CustomerInvoicePayment)', $bankAccountId, '', '') < 0) {
		$db->rollback();
		return 'bank entry: '.$paiement->error;
	}
	$db->commit();

	return '';
}
