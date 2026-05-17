<?php

class Turbo
{
    private string $version = '1.0.0';
    private string $baseUrl = 'https://api.turbo.ms/v1/';
    private ?string $token = null;
    private ?string $siteId = null;
    private array $resources = [
        'user.sites',
        'user.modules',
        'content.titles',
    ];
    private ?string $currentResource = null;
    private array $queryParameters = [];

    public function __construct(string $token, int $siteId = null)
    {
        $this->token = $token;
        $this->siteId = $siteId;
    }

    public function getVersion(): string
    {
        return $this->version;
    }

    public function resource(string $name, string $id = null): self
    {
        if (in_array($name, $this->resources)) {
            $this->currentResource = $id ? $name . '/' . $id : $name;
            $this->queryParameters = [];
            return $this;
        }

        throw new \Exception("Resource {$name} does not exist.");
    }

    public function sites(string $id = null): self
    {
        return $this->resource('user.sites', $id);
    }

    public function modules(string $id = null): self
    {
        return $this->resource('user.modules', $id);
    }

    public function titles(string $id = null): self
    {
        return $this->resource('content.titles', $id)->setParameter('site_id', $this->siteId);
    }

    public function get(): array
    {
        return $this->request('GET', $this->currentResource, $this->queryParameters);
    }

    public function first(): ?array
    {
        return $this->get()['data'][0] ?? null;
    }

    public function all(): ?array
    {
        $initialResource = $this->currentResource;
        $initialParameters = $this->queryParameters;

        $allData = [];
        $page = 1;

        do {
            $this->currentResource = $initialResource;
            $this->queryParameters = $initialParameters;

            $this->perPage(1000)->page($page);
            $response = $this->get();

            if (isset($response['data']) && is_array($response['data'])) {
                $allData = array_merge($allData, $response['data']);
            }

            $nextPage = $response['links']['next'] ?? null;
            $page++;

        } while ($nextPage !== null);

        return $allData;
    }

    public function perPage(int $value): self
    {
        return $this->setParameter('per_page', $value);
    }

    public function limit(int $value): self
    {
        return $this->perPage($value);
    }

    public function page(int $value): self
    {
        return $this->setParameter('page', $value);
    }

    public function orderBy(string $field, string $direction = 'asc'): self
    {
        if (!in_array($direction, ['asc', 'desc'])) {
            throw new \InvalidArgumentException('Invalid sort direction');
        }
        return $this->setParameter('sort', $field)->setParameter('order', $direction);
    }

    public function where(string $field, $value): self
    {
        return $this->setParameter($field, $value);
    }

    public function whereIn(string $field, array $value): self
    {
        return $this->setParameter($field, implode(',', $value));
    }

    public function search(string $query): self
    {
        return $this->setParameter('search', $query);
    }

    public function find(int $value): ?array
    {
        return $this->setParameter('id', $value)->first();
    }

    public function findByImdbId(string $value): ?array
    {
        return $this->setParameter('imdb_id', $value)->first();
    }

    public function findByKinopoiskId(int $value): ?array
    {
        return $this->setParameter('kinopoisk_id', $value)->first();
    }

    public function findByWorldartId(int $value): ?array
    {
        return $this->setParameter('worldart_id', $value)->first();
    }

    protected function setParameter(string $name, $value): self
    {
        if ($value !== null) {
            $this->queryParameters[$name] = $value;
        }
        return $this;
    }

    protected function request(string $method, string $endpoint, array $parameters = []): array
    {
        $url = $this->baseUrl . str_replace('.', '/', $endpoint) . ($parameters ? '/?' . http_build_query($parameters) : '');

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'User-Agent: Turbo/' . $this->version . ' (Turbo PHP Class; PHP/' . PHP_VERSION . '; OS/' . PHP_OS . ')',
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->token,
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
        }

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if (!empty($error)) {
            return ['error' => $error];
        }

        if ($httpCode >= 400) {
            return ['error' => 'Request failed', 'http_code' => $httpCode];
        }

        if ($response[0] !== '{') {
            return ['error' => 'no result', 'http_code' => $httpCode];
        }

        return json_decode($response, true);
    }
}
