<?php
class VeoRenewer
{
    private $currentDomain;
    private $platform;
    private $version;
    private $pluginVersion;
    private $token;

    public function __construct($currentDomain, $platform, $version, $pluginVersion, $token)
    {
        $this->currentDomain = $currentDomain;
        $this->platform = $platform;
        $this->version = $version;
        $this->pluginVersion = $pluginVersion;
        $this->token = $token;
    }

    public function requestNew()
    {
        try {
            $response = $this->request();
            $domain = $response['domain'];

            if ($domain == $this->currentDomain) {
                return $this->currentDomain;
            }

            return $domain;
        } catch (Exception $ex) {
            veolog("Последняя проверка api домена прошла неудачно: ". $ex->getMessage(), 'report');
        }

        return $this->currentDomain;
    }

    private function request()
    {
        $contentType = 'application/json';

        $headers = [
            'Content-Type' => $contentType,
            'Accept' => $contentType,
            'X-Real-Ip' => getRealIpAddress(),
            'X-Forwarded-For' => getRealIpAddress(),
            'INT-LANG' => 'PHP',
            'INT-LANG-VERSION' => phpversion(),
            'INT-TYPE' => $this->platform,
            'INT-VERSION' => $this->version,
            'INT-MODULE-VERSION' => $this->pluginVersion,
            'DLE-API-TOKEN' => 'Bearer ' . $this->token,
        ];

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => VeoConfig::$actualizerHost . '/actualize',
            CURLOPT_HEADER => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => getRequestHeaders($headers),
        ]);

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
        $body = substr($response, $headerSize);
        $error = curl_error($curl);

        curl_close($curl);

        if ($error) {
            throw new Exception("cURL Error: {$error}");
        }

        if ($httpCode >= 300) {
            throw new Exception(
                "HTTP Request Failed: {$httpCode} {$response}",
                $httpCode
            );
        }

        return json_decode($body, true);
    }
}