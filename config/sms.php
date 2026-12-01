<?php
declare(strict_types=1);

function passwordResetSmsConfigured(): bool
{
    $accountSid = getenv('TWILIO_ACCOUNT_SID');
    $authToken = getenv('TWILIO_AUTH_TOKEN');
    $from = getenv('TWILIO_FROM');
    $messagingServiceSid = getenv('TWILIO_MESSAGING_SERVICE_SID');
    return function_exists('curl_init')
        && $accountSid !== false
        && preg_match('/\AAC[0-9a-fA-F]{32}\z/D', $accountSid) === 1
        && $authToken !== false
        && trim($authToken) !== ''
        && (($from !== false && trim($from) !== '') || ($messagingServiceSid !== false && trim($messagingServiceSid) !== ''));
}

function sendPasswordResetSms(string $phone, string $code): bool
{
    $accountSid = getenv('TWILIO_ACCOUNT_SID');
    $authToken = getenv('TWILIO_AUTH_TOKEN');
    $from = getenv('TWILIO_FROM');
    $messagingServiceSid = getenv('TWILIO_MESSAGING_SERVICE_SID');

    if (
        !function_exists('curl_init')
        || $accountSid === false
        || preg_match('/\AAC[0-9a-fA-F]{32}\z/D', $accountSid) !== 1
        || $authToken === false
        || trim($authToken) === ''
        || (($from === false || trim($from) === '') && ($messagingServiceSid === false || trim($messagingServiceSid) === ''))
        || preg_match('/\A\+[1-9][0-9]{7,14}\z/D', $phone) !== 1
        || preg_match('/\A[0-9]{6}\z/D', $code) !== 1
    ) {
        error_log('Password reset SMS not sent; verify Twilio configuration and the registered E.164 phone number.');
        return false;
    }

    $parameters = [
        'To' => $phone,
        'Body' => "Ton code de réinitialisation Répit Santé est {$code}. Il expire dans 10 minutes.",
    ];
    if ($messagingServiceSid !== false && trim($messagingServiceSid) !== '') {
        $parameters['MessagingServiceSid'] = $messagingServiceSid;
    } else {
        $parameters['From'] = $from;
    }

    $curl = curl_init('https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($accountSid) . '/Messages.json');
    if ($curl === false) {
        error_log('Password reset SMS not sent; unable to initialize the Twilio request.');
        return false;
    }
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($parameters),
        CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
        CURLOPT_USERPWD => $accountSid . ':' . $authToken,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    ]);
    $response = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $curlError = curl_errno($curl);
    curl_close($curl);

    if ($response === false || $curlError !== 0 || $status < 200 || $status >= 300) {
        error_log('Password reset SMS not sent; the Twilio API request failed.');
        return false;
    }
    return true;
}
