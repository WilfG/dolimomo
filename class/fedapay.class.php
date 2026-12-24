<?php
/**
 * FedaPay REST API adapter for DoliMoMo.
 */

require_once DOL_DOCUMENT_ROOT.'/core/lib/geturl.lib.php';

class DoliMoMoFedaPay
{
	/** @var DoliDB */
	private $db;

	/** @var bool|null */
	private $live;

	/** @var string */
	public $error = '';

	/** @var string[] */
	public $errors = array();

	/**
	 * @param DoliDB $db Database handler
	 * @param bool|null $live Override configured environment
	 */
	public function __construct($db, $live = null)
	{
		$this->db = $db;
		$this->live = $live;
	}

	/**
	 * Create a transaction for an invoice and return its checkout URL.
	 *
	 * @param Facture $invoice Invoice to pay
	 * @param Societe $thirdparty Invoice customer
	 * @param string $callbackUrl Public return URL
	 * @param float|null $paymentAmount Amount to charge (defaults to invoice total)
	 * @param bool|null $live Override configured environment
	 * @return array|false Transaction data and checkout URL, or false on error
	 */
	public function createInvoiceCheckout($invoice, $thirdparty, $callbackUrl, $paymentAmount = null, $live = null)
	{
		global $langs;

		$this->error = '';
		$this->errors = array();

		$live = $this->isLive($live);
		$currency = strtoupper(getDolGlobalString('DOLIMOMO_FEDAPAY_DEFAULT_CURRENCY', 'XOF'));
		$apiKey = getDolGlobalString($live ? 'DOLIMOMO_FEDAPAY_LIVE_KEY' : 'DOLIMOMO_FEDAPAY_TEST_KEY');
		if (empty($apiKey)) {
			return $this->setError($langs->trans('DoliMoMoFedaPayKeyMissing'));
		}
		if (!in_array($currency, array('XOF', 'GNF'), true)) {
			return $this->setError($langs->trans('DoliMoMoFedaPayUnsupportedCurrency', $currency));
		}
		if (empty($invoice->id) || empty($thirdparty->id) || empty($thirdparty->email)) {
			return $this->setError($langs->trans('DoliMoMoFedaPayMissingInvoiceData'));
		}

		$amount = ($paymentAmount === null ? (float) $invoice->total_ttc : (float) $paymentAmount);
		$roundedAmount = (int) round($amount);
		if ($roundedAmount <= 0 || abs($amount - $roundedAmount) > 0.00001) {
			return $this->setError($langs->trans('DoliMoMoFedaPayInvalidAmount'));
		}

		$customer = array(
			'firstname' => (string) $thirdparty->name,
			'lastname' => (string) $thirdparty->name,
			'email' => (string) $thirdparty->email,
		);
		$description = $langs->transnoentities('DoliMoMoInvoicePayment', $invoice->ref);
		$transactionResponse = $this->request('POST', '/transactions', array(
			'description' => $description,
			'amount' => $roundedAmount,
			'currency' => array('iso' => $currency),
			'callback_url' => $callbackUrl,
			'customer' => $customer,
		), $live);
		if ($transactionResponse === false) {
			return false;
		}

		$transaction = $this->findTransaction($transactionResponse);
		$transactionId = isset($transaction['id']) ? (string) $transaction['id'] : '';
		if ($transactionId === '') {
			return $this->setError($langs->trans('DoliMoMoFedaPayBadTransactionResponse'));
		}

		$tokenResponse = $this->request('POST', '/transactions/'.rawurlencode($transactionId).'/token', null, $live);
		if ($tokenResponse === false) {
			return false;
		}

		$checkoutUrl = $this->findCheckoutUrl($tokenResponse);
		if ($checkoutUrl === '' || !preg_match('#^https://#i', $checkoutUrl)) {
			return $this->setError($langs->trans('DoliMoMoFedaPayBadCheckoutResponse'));
		}

		return array(
			'id' => $transactionId,
			'status' => isset($transaction['status']) ? (string) $transaction['status'] : 'pending',
			'amount' => $roundedAmount,
			'currency' => $currency,
			'url' => $checkoutUrl,
		);
	}

	/**
	 * Retrieve a transaction from FedaPay. Never trust status from a browser return.
	 *
	 * @param string $transactionId FedaPay transaction ID
	 * @param bool|null $live Override configured environment
	 * @return array|false Transaction data, or false on error
	 */
	public function fetchTransaction($transactionId, $live = null)
	{
		if (!preg_match('/^[a-zA-Z0-9_-]+$/', (string) $transactionId)) {
			return $this->setError('Invalid FedaPay transaction ID');
		}

		$response = $this->request('GET', '/transactions/'.rawurlencode($transactionId), null, $live);
		if ($response === false) {
			return false;
		}

		return $this->findTransaction($response);
	}

	/**
	 * Read the currency of a transaction.
	 * Some FedaPay responses only carry currency_id: the currency stored at creation is then used.
	 *
	 * @param array $transaction Transaction data from FedaPay
	 * @param string $storedCurrency Currency saved when the transaction was created
	 * @return string ISO code, or empty string if unknown
	 */
	public function getTransactionCurrency($transaction, $storedCurrency)
	{
		foreach (array(
			$transaction['currency']['iso'] ?? null,
			$transaction['currency']['code'] ?? null,
			$transaction['currency_iso'] ?? null,
			$transaction['currency_code'] ?? null,
			$transaction['currency'] ?? null,
		) as $candidate) {
			if (is_string($candidate) && $candidate !== '') {
				return strtoupper($candidate);
			}
		}

		return empty($transaction['currency_id']) ? '' : strtoupper($storedCurrency);
	}

	/**
	 * Verify a FedaPay webhook signature with the official timestamp.payload HMAC format.
	 *
	 * @param string $payload Raw request body
	 * @param string $signatureHeader X-FEDAPAY-SIGNATURE header
	 * @param string $secret Webhook endpoint secret
	 * @return bool True when the signature is valid
	 */
	public function verifyWebhookSignature($payload, $signatureHeader, $secret)
	{
		if ($payload === '' || $signatureHeader === '' || $secret === '') {
			return false;
		}

		$timestamp = null;
		$signatures = array();
		foreach (explode(',', $signatureHeader) as $part) {
			$pair = explode('=', trim($part), 2);
			if (count($pair) !== 2) {
				continue;
			}
			if ($pair[0] === 't' && ctype_digit($pair[1])) {
				$timestamp = (int) $pair[1];
			} elseif ($pair[0] === 's') {
				$signatures[] = $pair[1];
			}
		}

		if (empty($timestamp) || empty($signatures) || abs(time() - $timestamp) > 300) {
			return false;
		}

		$expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
		foreach ($signatures as $signature) {
			if (function_exists('hash_equals') ? hash_equals($expected, $signature) : $expected === $signature) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Send an authenticated JSON request to the configured FedaPay environment.
	 *
	 * @param string $method HTTP method
	 * @param string $path API path
	 * @param array|null $payload Request body
	 * @param bool|null $live Override configured environment
	 * @return array|false Decoded response, or false on error
	 */
	private function request($method, $path, $payload = null, $live = null)
	{
		$live = $this->isLive($live);
		$apiKey = getDolGlobalString($live ? 'DOLIMOMO_FEDAPAY_LIVE_KEY' : 'DOLIMOMO_FEDAPAY_TEST_KEY');
		$baseUrl = $live ? 'https://api.fedapay.com/v1' : 'https://sandbox-api.fedapay.com/v1';
		$headers = array(
			'Authorization: Bearer '.$apiKey,
			'Accept: application/json',
			'Content-Type: application/json',
		);
		$body = ($payload === null ? '' : json_encode($payload));
		if ($payload !== null && $body === false) {
			return $this->setError('Unable to encode FedaPay request');
		}

		if (!function_exists('curl_init')) {
			return $this->setError('FedaPay API is unavailable because the PHP cURL extension is not installed');
		}

		$curl = curl_init($baseUrl.$path);
		curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $method);
		curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, getDolGlobalInt('MAIN_USE_CONNECT_TIMEOUT', 5));
		curl_setopt($curl, CURLOPT_TIMEOUT, getDolGlobalInt('MAIN_USE_RESPONSE_TIMEOUT', 30));
		curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, true);
		curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 2);
		if ($payload !== null) {
			curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
		}

		if (getDolGlobalInt('MAIN_PROXY_USE')) {
			$proxyHost = getDolGlobalString('MAIN_PROXY_HOST');
			$proxyPort = getDolGlobalInt('MAIN_PROXY_PORT');
			if ($proxyHost !== '') {
				curl_setopt($curl, CURLOPT_PROXY, $proxyHost.($proxyPort ? ':'.$proxyPort : ''));
				$proxyUser = getDolGlobalString('MAIN_PROXY_USER');
				if ($proxyUser !== '') {
					curl_setopt($curl, CURLOPT_PROXYUSERPWD, $proxyUser.':'.getDolGlobalString('MAIN_PROXY_PASS'));
				}
			}
		}

		$responseBody = curl_exec($curl);
		$curlError = curl_error($curl);
		$httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
		curl_close($curl);
		if ($responseBody === false) {
			dol_syslog('DoliMoMo FedaPay transport error: '.$curlError, LOG_ERR);
			return $this->setError('FedaPay API is unreachable');
		}

		$response = json_decode($responseBody, true);
		if ($httpCode < 200 || $httpCode >= 300 || !is_array($response)) {
			$errorDetail = $this->extractApiErrorDetail($response);
			$errorMessage = 'FedaPay API request failed (HTTP '.$httpCode.') at '.$method.' '.$path;
			if ($errorDetail !== '') {
				$errorMessage .= ': '.$errorDetail;
			}
			dol_syslog('DoliMoMo '.$errorMessage, LOG_ERR);
			return $this->setError($errorMessage);
		}

		return $response;
	}

	/**
	 * Extract safe human-readable error fields from a FedaPay API response.
	 *
	 * @param array|null $response Decoded response body
	 * @return string Sanitized error detail without customer data or request values
	 */
	private function extractApiErrorDetail($response)
	{
		if (!is_array($response)) {
			return '';
		}

		$details = array();
		foreach (array('message', 'detail', 'title', 'error') as $key) {
			if (isset($response[$key]) && is_scalar($response[$key])) {
				$value = trim(preg_replace('/[\r\n\t]+/', ' ', (string) $response[$key]));
				if ($value !== '') {
					$details[] = $value;
				}
			}
		}

		if (isset($response['errors']) && is_array($response['errors'])) {
			$this->collectApiErrorDetails($response['errors'], $details);
		}
		if (isset($response['error']) && is_array($response['error'])) {
			$this->collectApiErrorDetails($response['error'], $details);
		}

		return substr(implode('; ', array_unique(array_filter($details))), 0, 500);
	}

	/**
	 * Collect nested validation messages without logging request data.
	 *
	 * @param mixed $value Error structure from the API
	 * @param array $details Collected messages
	 * @param string $field Current validation field
	 * @param int $depth Recursion depth guard
	 * @return void
	 */
	private function collectApiErrorDetails($value, &$details, $field = '', $depth = 0)
	{
		if ($depth > 6 || count($details) >= 10) {
			return;
		}

		if (is_scalar($value)) {
			$message = trim(preg_replace('/[\r\n\t]+/', ' ', (string) $value));
			if ($message !== '' && strlen($message) <= 300) {
				$details[] = ($field !== '' ? $field.': ' : '').$message;
			}
			return;
		}

		if (!is_array($value)) {
			return;
		}

		foreach ($value as $key => $nestedValue) {
			if (in_array((string) $key, array('source', 'pointer', 'code'), true)) {
				continue;
			}
			$nestedField = is_string($key) ? ($field !== '' ? $field.'.'.$key : $key) : $field;
			$this->collectApiErrorDetails($nestedValue, $details, $nestedField, $depth + 1);
		}
	}

	/**
	 * Normalize transaction response envelopes used by FedaPay API versions.
	 *
	 * @param array $response Decoded API response
	 * @return array Transaction data
	 */
	private function findTransaction($response)
	{
		foreach (array('v1/transaction', 'transaction', 'data') as $key) {
			if (isset($response[$key]) && is_array($response[$key])) {
				return $response[$key];
			}
		}

		return $response;
	}

	/**
	 * Extract the checkout URL from the token response.
	 *
	 * @param array $response Decoded API response
	 * @return string Checkout URL
	 */
	private function findCheckoutUrl($response)
	{
		$candidates = array(
			$response['url'] ?? '',
			$response['payment_url'] ?? '',
			$response['token']['url'] ?? '',
			$response['v1/transaction']['url'] ?? '',
			$response['v1/transaction/token']['url'] ?? '',
		);
		foreach ($candidates as $candidate) {
			if (is_string($candidate) && $candidate !== '') {
				return $candidate;
			}
		}

		return '';
	}

	/**
	 * Set an error and return false for a failed operation.
	 *
	 * @param string $message Error message
	 * @return false
	 */
	private function setError($message)
	{
		$this->error = $message;
		$this->errors[] = $message;
		return false;
	}

	/**
	 * Resolve an explicit or configured API environment.
	 *
	 * @param bool|null $live Override
	 * @return bool
	 */
	private function isLive($live = null)
	{
		if ($live !== null) {
			return (bool) $live;
		}
		if ($this->live !== null) {
			return (bool) $this->live;
		}
		return getDolGlobalBool('DOLIMOMO_FEDAPAY_LIVE');
	}
}