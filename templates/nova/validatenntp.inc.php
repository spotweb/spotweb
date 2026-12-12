<?php

/*
 * Settings > Newsservers, "Test connection": connects and logs in with the values
 * in the form (not the saved ones). POST only, with the settings form's token.
 */
require_once __DIR__.'/../../lib/services/Nntp/Services_Nntp_Encryption.php';

$response = ['result' => 'failure', 'message' => ''];
$enc = (isset($data['enc']) && $data['enc'] !== '') ? (string) $data['enc'] : false;

if (!$tplHelper->allowed(SpotSecurity::spotsec_edit_settings, '')) {
    $response['message'] = _('Access denied');
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !SpotReq::isXsrfValid('editsettingsform')) {
    $response['message'] = _('This page has expired, reload it and try again.');
} elseif (!Services_Nntp_Encryption::isValid($enc)) {
    $response['message'] = _('Invalid encryption setting');
} else {
    $server = [
        'host'       => trim((string) ($data['host'] ?? '')),
        'port'       => (int) ($data['port'] ?? 0) ?: 119,
        'user'       => (string) ($data['user'] ?? ''),
        'pass'       => (string) ($data['pass'] ?? ''),
        'enc'        => $enc,
        'verifyname' => !empty($data['verifyname']),
    ];

    // Without a server reply the message ends in an empty [response: ""]
    $error = preg_replace('/\s*\[response: ""\]$/', '', $tplHelper->validateNntpServer($server));
    $response = ($error === '') ? ['result' => 'success', 'message' => ''] : ['result' => 'failure', 'message' => $error];
} // else

$this->sendExpireHeaders(true);
$this->sendContentTypeHeader('json');
echo json_encode($response);
