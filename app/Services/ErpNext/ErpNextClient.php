<?php

namespace App\Services\ErpNext;

use App\Services\ErpNext\Exceptions\ErpNextNotReadyException;
use App\Services\ErpNext\Exceptions\ErpNextRequestException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\RequestException;

class ErpNextClient
{
    /**
     * Instantiate the ERPNext HTTP client wrapper.
     */
    public function __construct(
        private readonly HttpFactory $http,
        private readonly ErpNextSettings $settings,
    ) {
    }

    /**
     * Execute a GET request against the ERPNext REST API.
     *
     * @return array<string, mixed>
     *
     * @throws ErpNextNotReadyException
     * @throws ErpNextRequestException
     */
    public function get(string $endpoint, array $query = []): array
    {
        if (! $this->settings->isReady()) {
            throw new ErpNextNotReadyException('ERPNext integration is not fully configured or active.');
        }

        $url = $this->buildUrl($endpoint);

        try {
            $response = $this->http
                ->withHeaders($this->authHeaders())
                ->acceptJson()
                ->timeout(15)
                ->get($url, $query);

            $response->throw();
        } catch (RequestException $exception) {
            throw ErpNextRequestException::fromRequestException($exception);
        }

        return $response->json() ?? [];
    }

    /**
     * Build a fully qualified API URL.
     */
    private function buildUrl(string $endpoint): string
    {
        $baseUrl = $this->settings->baseUrl();

        if ($baseUrl === null) {
            throw new ErpNextNotReadyException('ERPNext base URL is not configured.');
        }

        $endpoint = ltrim($endpoint, '/');

        return sprintf('%s/api/%s', $baseUrl, $endpoint);
    }

    /**
     * Resolve authentication headers for ERPNext token auth.
     *
     * @return array<string, string>
     */
    private function authHeaders(): array
    {
        return [
            'Authorization' => sprintf(
                'token %s:%s',
                $this->settings->apiKey ?? '',
                $this->settings->apiSecret ?? '',
            ),
        ];
    }
}

