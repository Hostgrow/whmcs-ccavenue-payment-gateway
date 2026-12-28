<?php
/** CCAvenue: build encRequest and post it to CCAvenue from the browser. */
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../includes/gatewayfunctions.php';
require_once __DIR__ . '/../../../includes/invoicefunctions.php';
require_once __DIR__ . '/../ccavenue.php';

$module = 'ccavenue';
$gw = getGatewayVariables($module);
if (empty($gw['type'])) {
    die('Module Not Activated');
}
$invoiceId = (int) (isset($_POST['invoiceid']) ? $_POST['invoiceid'] : (isset($_GET['invoiceid']) ? $_GET['invoiceid'] : 0));
$ctx = PgHelper::startContext($gw, $module, $invoiceId);

$mid = PgHelper::setting($gw, 'merchantId');
$code = PgHelper::setting($gw, 'accessCode');
$wk = PgHelper::setting($gw, 'workingKey');
if (!$mid || !$code || !$wk) {
    PgHelper::errorPage($gw, $invoiceId, 'This payment method is not configured yet. Please contact support.',
        'CCAvenue Merchant ID / Access Code / Working Key is not set in Payment Gateways settings.');
}
if (strlen($wk) !== 32) {
    PgHelper::errorPage($gw, $invoiceId, 'This payment method is not configured correctly. Please contact support.',
        'CCAvenue Working Key must be 32 characters (currently ' . strlen($wk) . ').');
}

$callback = PgHelper::callbackUrl($gw, $module);
$fields = array(
    'merchant_id' => $mid,
    'order_id' => PgHelper::makeOrderId($invoiceId),
    'currency' => $ctx['currency'],
    'amount' => PgHelper::money($ctx['amount']),
    'redirect_url' => $callback,
    'cancel_url' => $callback,
    'language' => 'EN',
    'billing_name' => substr(trim($ctx['firstname'] . ' ' . $ctx['lastname']), 0, 60),
    'billing_email' => $ctx['email'],
    'billing_tel' => $ctx['phone'],
    'merchant_param1' => (string) $invoiceId,
);
$plain = http_build_query(array_filter($fields, 'strlen'));

PgHelper::autoPostForm(ccavenue_host($gw) . '/transaction/transaction.do?command=initiateTransaction', array(
    'encRequest' => ccavenue_encrypt($plain, $wk),
    'access_code' => $code,
), 'CCAvenue');
