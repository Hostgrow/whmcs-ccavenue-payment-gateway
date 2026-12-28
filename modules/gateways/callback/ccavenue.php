<?php
/**
 * CCAvenue redirect_url / cancel_url (POST encResp).
 * Decrypted with the Working Key (a forged encResp cannot be decrypted) -> order_status Success + amount + invoice match -> paid.
 */
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../includes/gatewayfunctions.php';
require_once __DIR__ . '/../../../includes/invoicefunctions.php';
require_once __DIR__ . '/../ccavenue.php';

$module = 'ccavenue';
$gw = getGatewayVariables($module);
if (empty($gw['type'])) {
    die('Module Not Activated');
}
$enc = isset($_POST['encResp']) ? $_POST['encResp'] : '';
$plain = ccavenue_decrypt($enc, PgHelper::setting($gw, 'workingKey'));
if ($plain === false || $plain === '') {
    logTransaction($gw['name'], array('encResp' => substr((string) $enc, 0, 80) . '...'), 'Decrypt Failed (check Working Key and Test/Live mode)');
    PgHelper::finish($gw, 0, 'failed');
}
$d = array();
parse_str($plain, $d);

$orderId = isset($d['order_id']) ? $d['order_id'] : '';
$invoiceId = PgHelper::invoiceFromOrderId($orderId);
if (!$invoiceId || (isset($d['merchant_param1']) && (int) $d['merchant_param1'] !== $invoiceId)) {
    logTransaction($gw['name'], $d, 'Error: invoice not found / mismatch');
    PgHelper::finish($gw, 0, 'failed');
}

$raw = array();
foreach (array('order_id', 'tracking_id', 'bank_ref_no', 'order_status', 'payment_mode', 'card_name', 'currency', 'amount',
             'mer_amount', 'status_message', 'failure_message', 'merchant_param1') as $k) {
    if (isset($d[$k])) {
        $raw[$k] = $d[$k];
    }
}
$status = strtolower(isset($d['order_status']) ? $d['order_status'] : '');

if ($status === 'success') {
    $amount = isset($d['mer_amount']) && $d['mer_amount'] !== '' ? $d['mer_amount'] : (isset($d['amount']) ? $d['amount'] : 0);
    $res = PgHelper::applyPayment($module, $gw, $invoiceId, isset($d['tracking_id']) ? $d['tracking_id'] : '', $amount,
        isset($d['currency']) && $d['currency'] !== '' ? $d['currency'] : 'INR', $raw);
    PgHelper::finish($gw, $invoiceId, $res['ok'] ? 'success' : 'failed');
}
if (in_array($status, array('failure', 'aborted', 'invalid', 'timeout'), true)) {
    logTransaction($gw['name'], $raw, ucfirst($status));
    PgHelper::finish($gw, $invoiceId, 'failed');
}
logTransaction($gw['name'], $raw, 'Pending / Unknown: ' . $status);
PgHelper::finish($gw, $invoiceId, null);
