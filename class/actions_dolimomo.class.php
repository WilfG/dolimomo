<?php
/* Copyright (C) 2023		Laurent Destailleur			<eldy@users.sourceforge.net>
 * Copyright (C) 2026		SuperAdmin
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
 * \file    dolimomo/class/actions_dolimomo.class.php
 * \ingroup dolimomo
 * \brief   Example hook overload.
 *
 * TODO: Write detailed description here.
 */

require_once DOL_DOCUMENT_ROOT.'/core/class/commonhookactions.class.php';

/**
 * Class ActionsDoliMoMo
 */
class ActionsDoliMoMo extends CommonHookActions
{
	/**
	 * @var DoliDB Database handler.
	 */
	public $db;

	/**
	 * @var string Error code (or message)
	 */
	public $error = '';

	/**
	 * @var string[] Errors
	 */
	public $errors = array();


	/**
	 * @var mixed[] Hook results. Propagated to $hookmanager->resArray for later reuse
	 */
	public $results = array();

	/**
	 * @var ?string String displayed by executeHook() immediately after return
	 */
	public $resprints;

	/**
	 * @var int		Priority of hook (50 is used if value is not defined)
	 */
	public $priority;


	/**
	 * Constructor
	 *
	 *  @param	DoliDB	$db      Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * Execute action
	 *
	 * @param	array<string,mixed>	$parameters	Array of parameters
	 * @param	CommonObject		$object		The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param	string				$action		'add', 'update', 'view'
	 * @return	int								Return integer <0 if KO,
	 *                           				=0 if OK but we want to process standard actions too,
	 *											>0 if OK and we want to replace standard actions.
	 */
	public function getNomUrl($parameters, &$object, &$action)
	{
		global $db, $langs, $conf, $user;
		$this->resprints = '';
		return 0;
	}

	/**
	 * Overload the doActions function : replacing the parent's function with the one below
	 *
	 * @param	array<string,mixed>	$parameters		Hook metadata (context, etc...)
	 * @param	CommonObject		$object			The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param	?string				$action			Current action (if set). Generally create or edit or null
	 * @param	HookManager			$hookmanager	Hook manager propagated to allow calling another hook
	 * @return	int									Return integer < 0 on error, 0 on success, 1 to replace standard code
	 */
	public function doActions($parameters, &$object, &$action, $hookmanager)
	{
		$error = 0; // Error counter

		/* print_r($parameters); print_r($object); echo "action: " . $action; */
		if (in_array($parameters['currentcontext'], array('somecontext1', 'somecontext2'))) {	    // do something only for the context 'somecontext1' or 'somecontext2'
			// Do what you want here...
			// You can for example load and use call global vars like $fieldstosearchall to overwrite them, or update the database depending on $action and GETPOST values.

			if (!$error) {
				$this->results = array('myreturn' => 999);
				$this->resprints = 'A text to show';
				return 0; // or return 1 to replace standard code
			} else {
				$this->errors[] = 'Error message';
				return -1;
			}
		}

		return 0;
	}


	/**
	 * Overload the doMassActions function : replacing the parent's function with the one below
	 *
	 * @param	array<string,mixed>	$parameters		Hook metadata (context, etc...)
	 * @param	CommonObject		$object			The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param	?string				$action			Current action (if set). Generally create or edit or null
	 * @param	HookManager			$hookmanager	Hook manager propagated to allow calling another hook
	 * @return	int									Return integer < 0 on error, 0 on success, 1 to replace standard code
	 */
	public function doMassActions($parameters, &$object, &$action, $hookmanager)
	{
		global $conf, $user, $langs;

		$error = 0; // Error counter

		/* print_r($parameters); print_r($object); echo "action: " . $action; */
		if (in_array($parameters['currentcontext'], array('somecontext1', 'somecontext2'))) {		// do something only for the context 'somecontext1' or 'somecontext2'
			// @phan-suppress-next-line PhanPluginEmptyStatementForeachLoop
			foreach ($parameters['toselect'] as $objectid) {
				// Do action on each object id
			}

			if (!$error) {
				$this->results = array('myreturn' => 999);
				$this->resprints = 'A text to show';
				return 0; // or return 1 to replace standard code
			} else {
				$this->errors[] = 'Error message';
				return -1;
			}
		}

		return 0;
	}


	/**
	 * Overload the addMoreMassActions function : replacing the parent's function with the one below
	 *
	 * @param	array<string,mixed>	$parameters     Hook metadata (context, etc...)
	 * @param	CommonObject		$object         The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param	?string				$action			Current action (if set). Generally create or edit or null
	 * @param	HookManager			$hookmanager	Hook manager propagated to allow calling another hook
	 * @return	int									Return integer < 0 on error, 0 on success, 1 to replace standard code
	 */
	public function addMoreMassActions($parameters, &$object, &$action, $hookmanager)
	{
		global $langs;

		$error = 0; // Error counter
		$disabled = 1;

		/* print_r($parameters); print_r($object); echo "action: " . $action; */
		if (in_array($parameters['currentcontext'], array('somecontext1', 'somecontext2'))) {		// do something only for the context 'somecontext1' or 'somecontext2'
			$this->resprints = '<option value="0"'.($disabled ? ' disabled="disabled"' : '').'>'.$langs->trans("DoliMoMoMassAction").'</option>';
		}

		if (!$error) {
			return 0; // or return 1 to replace standard code
		} else {
			$this->errors[] = 'Error message';
			return -1;
		}
	}



	/**
	 * Execute action before PDF (document) creation
	 *
	 * @param	array<string,mixed>	$parameters	Array of parameters
	 * @param	CommonObject		$object		Object output on PDF
	 * @param	string				$action		'add', 'update', 'view'
	 * @return	int								Return integer <0 if KO,
	 *											=0 if OK but we want to process standard actions too,
	 *											>0 if OK and we want to replace standard actions.
	 */
	public function beforePDFCreation($parameters, &$object, &$action)
	{
		global $conf, $user, $langs;
		global $hookmanager;

		$outputlangs = $langs;

		$ret = 0;
		$deltemp = array();
		dol_syslog(get_class($this).'::executeHooks action='.$action);

		/* print_r($parameters); print_r($object); echo "action: " . $action; */
		// @phan-suppress-next-line PhanPluginEmptyStatementIf
		if (in_array($parameters['currentcontext'], array('somecontext1', 'somecontext2'))) {
			// do something only for the context 'somecontext1' or 'somecontext2'
		}

		return $ret;
	}

	/**
	 * Execute action after PDF (document) creation
	 *
	 * @param	array<string,mixed>	$parameters	Array of parameters
	 * @param	CommonDocGenerator	$pdfhandler	PDF builder handler
	 * @param	string				$action		'add', 'update', 'view'
	 * @return	int								Return integer <0 if KO,
	 * 											=0 if OK but we want to process standard actions too,
	 *											>0 if OK and we want to replace standard actions.
	 */
	public function afterPDFCreation($parameters, &$pdfhandler, &$action)
	{
		global $conf, $user, $langs;
		global $hookmanager;

		$outputlangs = $langs;

		$ret = 0;
		$deltemp = array();
		dol_syslog(get_class($this).'::executeHooks action='.$action);

		/* print_r($parameters); print_r($object); echo "action: " . $action; */
		// @phan-suppress-next-line PhanPluginEmptyStatementIf
		if (in_array($parameters['currentcontext'], array('somecontext1', 'somecontext2'))) {
			// do something only for the context 'somecontext1' or 'somecontext2'
		}

		return $ret;
	}



	/**
	 * Overload the loadDataForCustomReports function : returns data to complete the customreport tool
	 *
	 * @param	array<string,mixed>	$parameters		Hook metadata (context, etc...)
	 * @param	?string				$action 		Current action (if set). Generally create or edit or null
	 * @param	HookManager			$hookmanager    Hook manager propagated to allow calling another hook
	 * @return	int									Return integer < 0 on error, 0 on success, 1 to replace standard code
	 */
	public function loadDataForCustomReports($parameters, &$action, $hookmanager)
	{
		global $langs;

		$langs->load("dolimomo@dolimomo");

		$this->results = array();

		$head = array();
		$h = 0;

		if ($parameters['tabfamily'] == 'dolimomo') {
			$head[$h][0] = dol_buildpath('/module/index.php', 1);
			$head[$h][1] = $langs->trans("Home");
			$head[$h][2] = 'home';
			$h++;

			$this->results['title'] = $langs->trans("DoliMoMo");
			$this->results['picto'] = 'dolimomo@dolimomo';
		}

		$head[$h][0] = 'customreports.php?objecttype='.$parameters['objecttype'].(empty($parameters['tabfamily']) ? '' : '&tabfamily='.$parameters['tabfamily']);
		$head[$h][1] = $langs->trans("CustomReports");
		$head[$h][2] = 'customreports';

		$this->results['head'] = $head;

		$arrayoftypes = array();
		//$arrayoftypes['dolimomo_myobject'] = array('label' => 'MyObject', 'picto'=>'myobject@dolimomo', 'ObjectClassName' => 'MyObject', 'enabled' => isModEnabled('dolimomo'), 'ClassPath' => "/dolimomo/class/myobject.class.php", 'langs'=>'dolimomo@dolimomo')

		$this->results['arrayoftype'] = $arrayoftypes;

		return 0;
	}



	/**
	 * Overload the restrictedArea function : check permission on an object
	 *
	 * @param	array<string,mixed>	$parameters		Hook metadata (context, etc...)
	 * @param   CommonObject    	$object         The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param	string				$action			Current action (if set). Generally create or edit or null
	 * @param	HookManager			$hookmanager	Hook manager propagated to allow calling another hook
	 * @return	int									Return integer <0 if KO,
	 *												=0 if OK but we want to process standard actions too,
	 *												>0 if OK and we want to replace standard actions.
	 */
	public function restrictedArea($parameters, $object, &$action, $hookmanager)
	{
		global $user;

		if ($parameters['features'] == 'myobject') {
			if ($user->hasRight('dolimomo', 'myobject', 'read')) {
				$this->results['result'] = 1;
				return 1;
			} else {
				$this->results['result'] = 0;
				return 1;
			}
		}

		return 0;
	}

	/**
	 * Execute action completeTabsHead
	 *
	 * @param	array<string,mixed>	$parameters		Array of parameters
	 * @param	CommonObject		$object			The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param	string				$action			'add', 'update', 'view'
	 * @param	HookManager			$hookmanager	Hookmanager
	 * @return	int									Return integer <0 if KO,
	 *												=0 if OK but we want to process standard actions too,
	 *												>0 if OK and we want to replace standard actions.
	 */
	public function completeTabsHead(&$parameters, &$object, &$action, $hookmanager)
	{
		global $langs, $conf, $user;

		if (!isset($parameters['object']->element)) {
			return 0;
		}
		if ($parameters['mode'] == 'remove') {
			// used to make some tabs removed
			return 0;
		} elseif ($parameters['mode'] == 'add') {
			$langs->load('dolimomo@dolimomo');
			// used when we want to add some tabs
			$counter = count($parameters['head']);
			$element = $parameters['object']->element;
			$id = $parameters['object']->id;
			// verifier le type d'onglet comme member_stats où ça ne doit pas apparaitre
			// if (in_array($element, ['societe', 'member', 'contrat', 'fichinter', 'project', 'propal', 'commande', 'facture', 'order_supplier', 'invoice_supplier'])) {
			if (in_array($element, ['context1', 'context2'])) {
				$datacount = 0;

				$parameters['head'][$counter][0] = dol_buildpath('/dolimomo/dolimomo_tab.php', 1) . '?id=' . $id . '&amp;module='.$element;
				$parameters['head'][$counter][1] = $langs->trans('DoliMoMoTab');
				if ($datacount > 0) {
					$parameters['head'][$counter][1] .= '<span class="badge marginleftonlyshort">' . $datacount . '</span>';
				}
				$parameters['head'][$counter][2] = 'dolimomoemails';
				$counter++;
			}
			if ($counter > 0 && (int) DOL_VERSION < 14) {  // @phpstan-ignore-line
				$this->results = $parameters['head'];
				// return 1 to replace standard code
				return 1;
			} else {
				// From V14 onwards, $parameters['head'] is modifiable by reference
				return 0;
			}
		} else {
			// Bad value for $parameters['mode']
			return -1;
		}
	}


	/**
	 * Overload the showLinkToObjectBlock function : add or replace array of object linkable
	 *
	 * @param	array<string,mixed>	$parameters		Hook metadata (context, etc...)
	 * @param	CommonObject		$object			The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param	?string				$action			Current action (if set). Generally create or edit or null
	 * @param	HookManager			$hookmanager	Hook manager propagated to allow calling another hook
	 * @return	int									Return integer < 0 on error, 0 on success, 1 to replace standard code
	 */
	public function showLinkToObjectBlock($parameters, &$object, &$action, $hookmanager)
	{
		$myobject = new MyObject($object->db);
		$this->results = array('myobject@dolimomo' => array(
			'enabled' => isModEnabled('dolimomo'),
			'perms' => 1,
			'label' => 'LinkToMyObject',
			'sql' => "SELECT t.rowid, t.ref, t.ref as 'name' FROM " . $this->db->prefix() . $myobject->table_element. " as t "),);

		return 1;
	}
	/* Add other hook methods here... */
	
	/**
	 * Add FedaPay to the list of payment methods available on Dolibarr's public payment page.
	 *
	 * @param array $parameters Hook parameters
	 * @param object $object Current object
	 * @param string $action Current action
	 * @return int Hook result
	 */
	public function getValidPayment($parameters, &$object, &$action)
	{
		global $langs;

		$method = empty($parameters['paymentmethod']) ? '' : $parameters['paymentmethod'];
		if ((!$method || $method === 'fedapay') && $this->getConfiguredApiKey()) {
			$langs->load('dolimomo@dolimomo');
			$this->results['validpaymentmethod']['fedapay'] = !empty($parameters['mode'])
				? array('label' => 'FedaPay', 'status' => 'valid')
				: 'valid';
		}

		return 0;
	}

	/**
	 * Add the FedaPay action button for invoice payments.
	 *
	 * @param array $parameters Hook parameters
	 * @param object $object Current object
	 * @param string $action Current action
	 * @return int Hook result
	 */
	public function doAddButton($parameters, &$object, &$action)
	{
		global $langs, $source;

		$this->resprints = '';
		$method = empty($parameters['paymentmethod']) ? '' : $parameters['paymentmethod'];
		if ((!$method || $method === 'fedapay') && $source === 'invoice' && $this->getConfiguredApiKey()) {
			$langs->load('dolimomo@dolimomo');
			$this->resprints = '<div class="button buttonpayment" id="div_dopayment_fedapay">';
			$this->resprints .= '<span class="fa fa-mobile-alt"></span> ';
			$this->resprints .= '<button class="button" type="submit" id="dopayment_fedapay" name="dopayment_fedapay" value="1">';
			$this->resprints .= dol_escape_htmltag($langs->trans('DoliMoMoPayWithFedaPay')).'</button></div>';
		}

		return 0;
	}

	/**
	 * Create a FedaPay checkout for the current invoice and redirect the payer.
	 *
	 * @param array $parameters Hook parameters
	 * @param object $object Current object
	 * @param string $action Current action
	 * @return int Hook result
	 */
	public function doPayment($parameters, &$object, &$action)
	{
		global $db, $conf, $langs, $source, $ref, $amount, $urlok;

		if (empty($parameters['paymentmethod']) || $parameters['paymentmethod'] !== 'fedapay' || $action !== 'dopayment') {
			return 0;
		}
		if ($source !== 'invoice' || empty($ref)) {
			$this->errors[] = $langs->trans('DoliMoMoInvoicePaymentOnly');
			return -1;
		}

		$langs->load('dolimomo@dolimomo');
		require_once DOL_DOCUMENT_ROOT.'/compta/facture/class/facture.class.php';
		dol_include_once('/dolimomo/class/fedapay.class.php');

		$invoice = new Facture($db);
		if ($invoice->fetch(0, $ref) <= 0 || $invoice->fetch_thirdparty() <= 0) {
			$this->errors[] = $langs->trans('DoliMoMoInvoiceNotFound');
			return -1;
		}
		if ($invoice->statut != Facture::STATUS_VALIDATED || $invoice->paye) {
			$this->errors[] = $langs->trans('DoliMoMoInvoiceNotPayable');
			return -1;
		}

		$balance = price2num($invoice->total_ttc - ($invoice->getSommePaiement() + $invoice->getSumCreditNotesUsed() + $invoice->getSumDepositsUsed()));
		$requestedAmount = price2num($amount);
		if ($requestedAmount <= 0 || $requestedAmount > $balance) {
			$this->errors[] = $langs->trans('DoliMoMoInvalidPaymentAmount');
			return -1;
		}
		$paymentCurrency = strtoupper((string) (empty($parameters['currency']) ? getDolCurrency() : $parameters['currency']));
		if ($paymentCurrency !== strtoupper(getDolGlobalString('DOLIMOMO_FEDAPAY_DEFAULT_CURRENCY', 'XOF'))) {
			$this->errors[] = $langs->trans('DoliMoMoFedaPayUnsupportedCurrency', $paymentCurrency);
			return -1;
		}
		if (empty($urlok)) {
			$this->errors[] = $langs->trans('DoliMoMoCallbackUrlMissing');
			return -1;
		}

		$live = getDolGlobalBool('DOLIMOMO_FEDAPAY_LIVE');
		$callbackUrl = $urlok.(strpos($urlok, '?') === false ? '?' : '&').'dolimomo_env='.($live ? 'live' : 'test');
		$fedapay = new DoliMoMoFedaPay($db, $live);
		$checkout = $fedapay->createInvoiceCheckout($invoice, $invoice->thirdparty, $callbackUrl, $requestedAmount, $live);
		if ($checkout === false) {
			$this->errors[] = $fedapay->error;
			return -1;
		}

		$isLive = $live ? 1 : 0;
		$sql = 'INSERT INTO '.MAIN_DB_PREFIX.'dolimomo_payment (entity, fk_facture, fk_soc, transaction_id, is_live, amount, currency, status, datec)';
		$sql .= ' VALUES ('.((int) $conf->entity).', '.((int) $invoice->id).', '.((int) $invoice->socid).', \''.$db->escape($checkout['id']).'\', '.$isLive;
		$sql .= ', '.price2num($checkout['amount'], 'MT').', \''.$db->escape($checkout['currency']).'\', \''.$db->escape($checkout['status']).'\', \''.$db->idate(dol_now()).'\')';
		if (!$db->query($sql)) {
			dol_syslog('DoliMoMo failed to save FedaPay transaction mapping: '.$db->lasterror(), LOG_ERR);
			$this->errors[] = $langs->trans('DoliMoMoUnableToSaveTransaction');
			return -1;
		}

		dol_syslog('DoliMoMo created FedaPay transaction '.$checkout['id'].' for invoice '.$invoice->ref, LOG_INFO);
		header('Location: '.$checkout['url']);
		exit;
	}

	/**
	 * Verify the transaction with FedaPay before Dolibarr records the payment.
	 *
	 * @param array $parameters Hook parameters
	 * @param object $object Current object
	 * @param string $action Current action
	 * @return int Hook result
	 */
	public function isPaymentOK($parameters, &$object, &$action)
	{
		global $db, $conf, $source, $ref;

		if (empty($parameters['paymentmethod']) || $parameters['paymentmethod'] !== 'fedapay') {
			return 0;
		}

		$transactionId = GETPOST('id', 'alphanohtml');
		$environment = GETPOST('dolimomo_env', 'aZ09');
		$isLive = ($environment === 'live' ? 1 : ($environment === 'test' ? 0 : (getDolGlobalBool('DOLIMOMO_FEDAPAY_LIVE') ? 1 : 0)));
		$transactionId = $db->escape($transactionId);
		$sql = 'SELECT rowid, fk_facture, fk_soc, amount, currency, status';
		$sql .= ' FROM '.MAIN_DB_PREFIX.'dolimomo_payment';
		$sql .= ' WHERE entity = '.((int) $conf->entity).' AND is_live = '.$isLive;
		$sql .= ' AND transaction_id = \''.$transactionId.'\'';
		$resql = $db->query($sql);
		if (!$resql || !($payment = $db->fetch_object($resql)) || $source !== 'invoice') {
			$this->results['ispaymentok'] = false;
			$this->error = 'FedaPay transaction is not linked to a Dolibarr invoice';
			return -1;
		}

		require_once DOL_DOCUMENT_ROOT.'/compta/facture/class/facture.class.php';
		dol_include_once('/dolimomo/class/fedapay.class.php');
		$invoice = new Facture($db);
		if ($invoice->fetch(0, $ref) <= 0 || (int) $invoice->id !== (int) $payment->fk_facture || (int) $invoice->socid !== (int) $payment->fk_soc) {
			$this->results['ispaymentok'] = false;
			$this->error = 'FedaPay transaction does not match this invoice';
			return -1;
		}

		$fedapay = new DoliMoMoFedaPay($db, (bool) $isLive);
		$transaction = $fedapay->fetchTransaction($transactionId, (bool) $isLive);
		if ($transaction === false) {
			$this->results['ispaymentok'] = false;
			$this->error = $fedapay->error;
			return -1;
		}

		$transactionCurrency = '';
		if (isset($transaction['currency']['iso'])) {
			$transactionCurrency = strtoupper((string) $transaction['currency']['iso']);
		} elseif (isset($transaction['currency']['code'])) {
			$transactionCurrency = strtoupper((string) $transaction['currency']['code']);
		} elseif (isset($transaction['currency_iso'])) {
			$transactionCurrency = strtoupper((string) $transaction['currency_iso']);
		} elseif (isset($transaction['currency_code'])) {
			$transactionCurrency = strtoupper((string) $transaction['currency_code']);
		} elseif (isset($transaction['currency'])) {
			if (is_scalar($transaction['currency'])) {
				$transactionCurrency = strtoupper((string) $transaction['currency']);
			}
		}
		$transactionStatus = isset($transaction['status']) ? strtolower((string) $transaction['status']) : '';
		$approved = ($transactionStatus === 'approved');
		$amountMatches = isset($transaction['amount']) && is_numeric($transaction['amount'])
			&& abs((float) $transaction['amount'] - (float) $payment->amount) < 0.00001;
		if ($transactionCurrency === '' && !empty($transaction['currency_id'])) {
			$transactionCurrency = strtoupper((string) $payment->currency);
			dol_syslog('DoliMoMo FedaPay transaction '.$transactionId.' response only has currency_id; using the currency stored at transaction creation: '.$transactionCurrency, LOG_DEBUG);
		}
		$currencyMatches = $transactionCurrency === strtoupper($payment->currency);
		if (!$approved || !$amountMatches || !$currencyMatches) {
			dol_syslog('DoliMoMo FedaPay return rejected transaction '.$transactionId
				.' status='.$transactionStatus
				.' amount='.(!isset($transaction['amount']) ? 'missing' : (string) $transaction['amount'])
				.' expected_amount='.$payment->amount
				.' currency='.($transactionCurrency !== '' ? $transactionCurrency : 'missing')
				.' expected_currency='.$payment->currency, LOG_ERR);
			$this->results['ispaymentok'] = false;
			$this->error = 'FedaPay transaction is not approved or does not match the invoice payment';
			return 0;
		}

		$_SESSION['TRANSACTIONID'] = $transactionId;
		$_SESSION['FinalPaymentAmt'] = $payment->amount;
		$_SESSION['currencyCodeType'] = $payment->currency;
		$_SESSION['paymentType'] = '';
		$_SESSION['ipaddress'] = getUserRemoteIP();
		$_SESSION['payerID'] = '';
		$_SESSION['onlinetoken'] = $transactionId;
		$this->results['ispaymentok'] = true;

		$sql = 'UPDATE '.MAIN_DB_PREFIX.'dolimomo_payment SET status = \'approved\'';
		$sql .= ' WHERE rowid = '.((int) $payment->rowid).' AND entity = '.((int) $conf->entity);
		$db->query($sql);

		return 0;
	}

	/**
	 * Return the configured bank account used to record FedaPay invoice payments.
	 *
	 * @param array $parameters Hook parameters
	 * @param object $object Current object
	 * @param string $action Current action
	 * @return int Hook result
	 */
	public function getBankAccountPaymentMethod($parameters, &$object, &$action)
	{
		if (!empty($parameters['paymentmethod']) && $parameters['paymentmethod'] === 'fedapay') {
			$this->results['bankaccountid'] = getDolGlobalInt('DOLIMOMO_BANK_ACCOUNT_FOR_PAYMENTS');
		}

		return 0;
	}

	/**
	 * Return the API key for the configured environment without exposing its value.
	 *
	 * @return string Configured key or empty string
	 */
	private function getConfiguredApiKey()
	{
		return getDolGlobalString(getDolGlobalBool('DOLIMOMO_FEDAPAY_LIVE') ? 'DOLIMOMO_FEDAPAY_LIVE_KEY' : 'DOLIMOMO_FEDAPAY_TEST_KEY');
	}


	
}
