<?php
/**
 * CCAvenue (non-seamless, hosted page) — WHMCS payment gateway module.
 * Flow: Pay Now -> pay.php encrypts the order with AES-128-CBC (key = MD5(Working Key), IV 00..0f, HEX) as encRequest
 *       -> form is posted to CCAvenue -> customer pays -> CCAvenue posts encResp to redirect_url (callback/ccavenue.php)
 *       -> decrypt + order_status + amount + invoice checks -> invoice paid.
 *
 * @author Hostgrow
 */
if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}
require_once __DIR__ . '/ccavenue/pg_helper.php';

function ccavenue_MetaData()
{
    return array('DisplayName' => 'CCAvenue', 'APIVersion' => '1.1', 'DisableLocalCreditCardInput' => true, 'TokenisedStorage' => false);
}

function ccavenue_config()
{
    return array(
        'FriendlyName' => array('Type' => 'System', 'Value' => 'CCAvenue'),
        'merchantId' => array('FriendlyName' => 'Merchant ID', 'Type' => 'text', 'Size' => '20',
            'Description' => 'CCAvenue Dashboard → Settings → API Keys.'),
        'accessCode' => array('FriendlyName' => 'Access Code', 'Type' => 'text', 'Size' => '40'),
        'workingKey' => array('FriendlyName' => 'Working Key', 'Type' => 'password', 'Size' => '40',
            'Description' => '32 characters. Test and Live have different Access Code + Working Key, and both are linked to your registered website URL.'),
        'testMode' => array('FriendlyName' => 'Test Mode', 'Type' => 'yesno', 'Description' => 'Tick = test.ccavenue.com, untick = secure.ccavenue.com'),
        'note' => array('FriendlyName' => 'Note', 'Type' => 'System',
            'Value' => 'Use the Access Code and Working Key generated for this exact website URL (CCAvenue Dashboard → Settings → API Keys). A mismatch causes error 10002 "Merchant Authentication failed".'),
    );
}

function ccavenue_link($params)
{
    return PgHelper::linkForm($params, 'ccavenue', 'Pay Now (CCAvenue)');
}

function ccavenue_key($workingKey)
{
    return md5(trim($workingKey), true);                    // 16 bytes
}

function ccavenue_iv()
{
    return implode('', array_map('chr', range(0, 15)));    // 00 01 02 ... 0f
}

function ccavenue_encrypt($plain, $workingKey)
{
    return bin2hex(openssl_encrypt($plain, 'AES-128-CBC', ccavenue_key($workingKey), OPENSSL_RAW_DATA, ccavenue_iv()));
}

/** Returns false for a wrong key or tampered data. */
function ccavenue_decrypt($hex, $workingKey)
{
    $hex = trim((string) $hex);
    if ($hex === '' || strlen($hex) % 32 !== 0 || !ctype_xdigit($hex)) {
        return false;
    }
    return openssl_decrypt(hex2bin($hex), 'AES-128-CBC', ccavenue_key($workingKey), OPENSSL_RAW_DATA, ccavenue_iv());
}

function ccavenue_host(array $gw)
{
    return PgHelper::isTest($gw) ? 'https://test.ccavenue.com' : 'https://secure.ccavenue.com';
}
