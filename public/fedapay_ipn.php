<?php

if (!defined('NOLOGIN')) {
	define('NOLOGIN', 1);
}
if (!defined('NOCSRFCHECK')) {
	define('NOCSRFCHECK', 1);
}
if (!defined('NOIPCHECK')) {
	define('NOIPCHECK', 1);
}
if (!defined('NOBROWSERNOTIF')) {
	define('NOBROWSERNOTIF', 1);
}

require '../../../main.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
dol_include_once('/dolimomo/class/fedapay.class.php');
dol_include_once('/dolimomo/lib/dolimomo.lib.php');

global $db, $conf;

if (!isModEnabled('dolimomo')) {
	httponly_accessforbidden('DoliMoMo is disabled', 404);
}

$environment = isset($_GET['dolimomo_env']) && is_scalar($_GET['dolimomo_env']) ? (string) $_GET['dolimomo_env'] : '';
$live = ($environment === 'live' ? true : ($environment === 'test' ? false : getDolGlobalBool('DOLIMOMO_FEDAPAY_LIVE')));
$webhookSecret = getDolGlobalString($live ? 'DOLIMOMO_FEDAPAY_LIVE_WEBHOOK_KEY' : 'DOLIMOMO_FEDAPAY_TEST_WEBHOOK_KEY');
if ($webhookSecret === '') {
	httponly_accessforbidden('FedaPay webhook secret is not configured', 503);
}

$payload = file_get_contents('php://input');
$signatureHeader = empty($_SERVER['HTTP_X_FEDAPAY_SIGNATURE']) ? '' : $_SERVER['HTTP_X_FEDAPAY_SIGNATURE'];
$fedapay = new DoliMoMoFedaPay($db, $live);
if (!$fedapay->verifyWebhookSignature($payload, $signatureHeader, $webhookSecret)) {
	dol_syslog('DoliMoMo rejected an invalid or expired FedaPay webhook signature', LOG_WARNING);
	http_response_code(400);
	exit('Invalid signature');
}

$event = json_decode($payload, true);
if (!is_array($event)) {
	http_response_code(400);
	exit('Invalid payload');
}

$eventName = isset($event['name']) ? (string) $event['name'] : (isset($event['type']) ? (string) $event['type'] : '');
$transactionId = '';
foreach (array(
	$event['data']['object']['id'] ?? '',
	$event['data']['transaction']['id'] ?? '',
	$event['data']['id'] ?? '',
	$event['transaction']['id'] ?? '',
) as $candidate) {
	if (is_scalar($candidate) && preg_match('/^[a-zA-Z0-9_-]+$/', (string) $candidate)) {
		$transactionId = (string) $candidate;
		break;
	}
}

if (strpos($eventName, 'transaction.') !== 0 || $transactionId === '') {
	http_response_code(400);
	exit('Unsupported event');
}

$isLive = $live ? 1 : 0;
$sql = 'SELECT rowid, fk_facture, fk_soc, amount, currency FROM '.MAIN_DB_PREFIX.'dolimomo_payment';
$sql .= ' WHERE entity = '.((int) $conf->entity).' AND is_live = '.$isLive;
$sql .= ' AND transaction_id = \''.$db->escape($transactionId).'\'';
$resql = $db->query($sql);
if (!$resql || !($payment = $db->fetch_object($resql))) {
	dol_syslog('DoliMoMo received FedaPay webhook for unknown transaction '.$transactionId, LOG_WARNING);
	http_response_code(200);
	exit('Ignored');
}

$transaction = $fedapay->fetchTransaction($transactionId, $live);
if ($transaction === false) {
	dol_syslog('DoliMoMo could not verify FedaPay transaction '.$transactionId.': '.$fedapay->error, LOG_ERR);
	http_response_code(503);
	exit('Transaction verification unavailable');
}

$transactionCurrency = $fedapay->getTransactionCurrency($transaction, $payment->currency);
$transactionStatus = isset($transaction['status']) ? strtolower((string) $transaction['status']) : '';
if ((float) ($transaction['amount'] ?? 0) !== (float) $payment->amount || $transactionCurrency !== strtoupper($payment->currency)) {
	dol_syslog('DoliMoMo rejected FedaPay transaction amount/currency mismatch for '.$transactionId, LOG_ERR);
	http_response_code(400);
	exit('Transaction mismatch');
}

if (!in_array($transactionStatus, array('pending', 'approved', 'declined', 'canceled', 'refunded', 'transferred'), true)) {
	http_response_code(400);
	exit('Unknown transaction status');
}

$sql = 'UPDATE '.MAIN_DB_PREFIX.'dolimomo_payment';
$sql .= ' SET status = \''.$db->escape($transactionStatus).'\'';
$sql .= ' WHERE rowid = '.((int) $payment->rowid).' AND entity = '.((int) $conf->entity);
if (!$db->query($sql)) {
	dol_syslog('DoliMoMo failed to update FedaPay transaction '.$transactionId.': '.$db->lasterror(), LOG_ERR);
	http_response_code(500);
	exit('Unable to persist event');
}

if ($transactionStatus === 'approved') {
	$error = dolimomoRecordPayment($db, $payment, $transactionId);
	if ($error !== '') {
		dol_syslog('DoliMoMo could not record FedaPay transaction '.$transactionId.': '.$error, LOG_ERR);
		http_response_code(500); // FedaPay will send the event again
		exit('Unable to record payment');
	}
}

http_response_code(200);
print 'OK';