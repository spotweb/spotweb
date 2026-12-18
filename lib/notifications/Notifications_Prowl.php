<?php

class Notifications_Prowl extends Notifications_abs
{
    private $_apikey;
    private $_appName;

    private const API_ENDPOINT = 'https://api.prowl.app/2/add';

    public function __construct($appName, array $dataArray)
    {
        $this->_appName = $appName;
        $this->_apikey = $dataArray['apikey'];
    }

    // ctor

    public function register()
    {
    }

    // register

    public function sendMessage($type, $title, $body, $sourceUrl, $smtp)
    {
        if (empty($this->_apikey)) {
            throw new InvalidArgumentException('Prowl notifications require an API key.');
        } // if

        // SpotNotifications passes notification text to providers as ISO-8859-1.
        $response = $this->postJson([
            'apikeys'     => [$this->_apikey],
            'application' => $this->_appName,
            'event'       => mb_convert_encoding($title, 'UTF-8', 'ISO-8859-1'),
            'description' => mb_convert_encoding($body, 'UTF-8', 'ISO-8859-1'),
            'priority'    => 'normal',
        ]);

        if (empty($response['notifications']) || !is_array($response['notifications'])) {
            throw new RuntimeException('Prowl API response did not include notification results.');
        } // if

        foreach ($response['notifications'] as $notification) {
            if (!is_array($notification) || !isset($notification['status']) || $notification['status'] !== 'sent') {
                $error = (is_array($notification) && isset($notification['error']) && is_string($notification['error']))
                    ? ': '.$notification['error']
                    : '';

                throw new RuntimeException('Prowl notification delivery failed'.$error.'.');
            } // if
        } // foreach
    }

    // sendMessage

    protected function postJson(array $payload)
    {
        if (!extension_loaded('curl')) {
            throw new RuntimeException('The cURL extension is required for Prowl notifications.');
        } // if

        $requestBody = json_encode($payload, JSON_THROW_ON_ERROR);
        $curl = curl_init(self::API_ENDPOINT);
        if ($curl === false) {
            throw new RuntimeException('Could not initialize the Prowl API request.');
        } // if

        $options = [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $requestBody,
            CURLOPT_HTTPHEADER     => ['Accept: application/json', 'Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];
        if (!curl_setopt_array($curl, $options)) {
            $error = curl_error($curl);
            curl_close($curl);

            throw new RuntimeException('Could not configure the Prowl API request: '.$error);
        } // if

        $responseBody = curl_exec($curl);
        $curlError = ($responseBody === false) ? curl_error($curl) : '';
        $statusCode = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        if ($responseBody === false) {
            throw new RuntimeException('Prowl API request failed: '.$curlError);
        } // if

        if ($statusCode < 200 || $statusCode >= 300) {
            $errorResponse = json_decode($responseBody, true);
            $errorCode = (is_array($errorResponse) && isset($errorResponse['code']))
                ? ' ('.$errorResponse['code'].')'
                : '';

            throw new RuntimeException('Prowl API returned HTTP '.$statusCode.$errorCode.'.');
        } // if

        $response = json_decode($responseBody, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($response)) {
            throw new RuntimeException('Prowl API returned an invalid response.');
        } // if

        return $response;
    }

    // postJson
} // Notifications_Prowl
