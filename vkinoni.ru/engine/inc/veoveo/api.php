<?php

class VeoApiConfiguration
{
    private $host;
    private $accessToken;
    private $platform;
    private $platformVersion;

    public function setHost($host)
    {
        $this->host = $host;
    }

    public function setPlatform($platform)
    {
        $this->platform = $platform;
    }

    public function setPlatformVersion($platformVersion)
    {
        $this->platformVersion = $platformVersion;
    }

    public function setAccessToken($token)
    {
        $this->accessToken = $token;
        return $this;
    }

    public function getAccessToken()
    {
        return $this->accessToken;
    }

    public function getPlatform()
    {
        return $this->platform;
    }

    public function getPlatformVersion()
    {
        return $this->platformVersion;
    }

    public function getHost()
    {
        return $this->host;
    }
}

class ApiException extends \Exception
{
    private $responseBody;
    private $responseHeaders;

    public function __construct($message = "", $code = 0, $responseHeaders = [], $responseBody = null)
    {
        parent::__construct($message, $code);
        $this->responseHeaders = $responseHeaders;
        $this->responseBody = $responseBody;
    }

    public function getResponseBody()
    {
        return $this->responseBody;
    }

    public function getResponseHeaders()
    {
        return $this->responseHeaders;
    }
}

class ApiClient
{
    private $config;
    private $lastResponse;

    private $decodeJson = true;

    public function __construct(VeoApiConfiguration $config)
    {
        $this->config = $config;
    }

    public function setDecodeJson($newDecodeJson)
    {
        $this->decodeJson = $newDecodeJson;
    }

    public function getLastResponse()
    {
        return $this->lastResponse;
    }

    public function callApi($method, $path, $options = [], $contentType = 'application/json')
    {
        $headers = [
            'Content-Type' => $contentType,
            'Accept' => $contentType,
            'X-Real-Ip' => getRealIpAddress(),
            'X-Forwarded-For' => getRealIpAddress(),
            'INT-LANG' => 'PHP',
            'INT-LANG-VERSION' => phpversion(),
            'INT-TYPE' => $this->config->getPlatform(),
            'INT-VERSION' => $this->config->getPlatformVersion(),
            'INT-MODULE-VERSION' => VeoConfig::$apiVersion,
        ];

        if ($this->config->getAccessToken()) {
            $headers['DLE-API-TOKEN'] = 'Bearer ' . $this->config->getAccessToken();
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $this->config->getHost() . $path,
            CURLOPT_HEADER => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => getRequestHeaders($headers),
        ]);

        if (!empty($options['body'])) {
            $postData = is_string($options['body']) ? $options['body'] : json_encode($options['body']);
            curl_setopt($curl, CURLOPT_POSTFIELDS, $postData);
        }

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
        $headers = substr($response, 0, $headerSize);
        $body = substr($response, $headerSize);
        $error = curl_error($curl);

        curl_close($curl);

        if ($error) {
            throw new ApiException("cURL Error: " . $error);
        }

        $this->lastResponse = [
            'code' => $httpCode,
            'body' => $this->decodeJson ? json_decode($body, true) : $body,
            'headers' => $this->parseHeaders($headers)
        ];

        if ($httpCode >= 400) {
            throw new ApiException(
                "HTTP Request Failed: " . $response,
                $httpCode,
                $this->lastResponse['headers'],
                $this->lastResponse['body']
            );
        }

        return $this->lastResponse;
    }

    private function parseHeaders($headerStr)
    {
        $headers = [];
        $headerLines = explode("\r\n", $headerStr);
        foreach ($headerLines as $line) {
            if (strpos($line, ':') !== false) {
                list($key, $value) = explode(':', $line, 2);
                $headers[trim($key)] = trim($value);
            }
        }
        return $headers;
    }
}

class ProfileApi
{
    private $client;

    public function __construct(ApiClient $client)
    {
        $this->client = $client;
    }

    public function getProfile()
    {
        return $this->client->callApi('GET', '/dle-plugin/authenticator/profile');
    }
}

class ContentApi
{
    private $client;

    public function __construct(ApiClient $client)
    {
        $this->client = $client;
    }

    public function getDetailedContents($filter)
    {
        return $this->client->callApi('POST', '/dle-plugin/balancer-api/contents/details', [
            'body' => $filter
        ]);
    }

    public function getLightContents($filter)
    {
        return $this->client->callApi('POST', '/dle-plugin/balancer-api/contents', [
            'body' => $filter
        ]);
    }

    public function getContent($id)
    {
        return $this->client->callApi('GET', "/dle-plugin/balancer-api/contents/{$id}");
    }
}

class FilterApi
{
    private $client;

    public function __construct(ApiClient $client)
    {
        $this->client = $client;
    }

    public function getYears($jsonDecode = true)
    {
        $this->client->setDecodeJson($jsonDecode);
        return $this->client->callApi('GET', '/dle-plugin/balancer-api/filters/years');
    }

    public function getLanguages($jsonDecode = true)
    {
        $this->client->setDecodeJson($jsonDecode);
        return $this->client->callApi('GET', '/dle-plugin/balancer-api/filters/languages');
    }

    public function getGenres($jsonDecode = true, $contentTypeId = null)
    {
        $this->client->setDecodeJson($jsonDecode);

        $options = [];
        if ($contentTypeId !== null) {
            $options['query'] = ['content-type-id' => $contentTypeId];
        }

        return $this->client->callApi('GET', '/dle-plugin/balancer-api/filters/genres', $options);
    }

    public function getCountries($jsonDecode = true)
    {
        $this->client->setDecodeJson($jsonDecode);
        return $this->client->callApi('GET', '/dle-plugin/balancer-api/filters/countries');
    }

    public function getContentTypes($jsonDecode = true)
    {
        $this->client->setDecodeJson($jsonDecode);
        return $this->client->callApi('GET', '/dle-plugin/balancer-api/filters/content-types');
    }

    public function getQualities($jsonDecode = true)
    {
        $this->client->setDecodeJson($jsonDecode);
        return $this->client->callApi('GET', '/dle-plugin/balancer-api/filters/qualities');
    }
}