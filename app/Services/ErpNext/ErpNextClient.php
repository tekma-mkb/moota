<?php

namespace App\Services\ErpNext;

use App\Services\ErpNext\Exceptions\ErpNextNotReadyException;
use App\Services\ErpNext\Exceptions\ErpNextRequestException;
use App\Services\ErpNext\Traits\HasServiceLogging;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;

class ErpNextClient
{
    use HasServiceLogging;

    /**
     * Instantiate the ERPNext HTTP client wrapper.
     */
    public function __construct(
        private readonly HttpFactory $http,
        private readonly ErpNextSettings $settings,
    ) {
    }

    /**
     * Get the service-specific log channel name.
     */
    protected function getLogChannel(): string
    {
        return 'erpnext_client';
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
        $response = $this->getWithResponse($endpoint, $query);
        return $response->data;
    }

    /**
     * Execute a GET request and return a response object with enhanced error handling.
     *
     * @throws ErpNextNotReadyException
     * @throws ErpNextRequestException
     */
    public function getWithResponse(string $endpoint, array $query = []): ErpNextApiResponse
    {
        if (! $this->settings->isReady()) {
            $this->logWarning('ERPNext request attempted but integration not ready', [
                'endpoint' => $endpoint,
                'query' => $query,
            ]);
            throw new ErpNextNotReadyException('ERPNext integration is not fully configured or active.');
        }

        $url = $this->buildUrl($endpoint);

        $this->logDebug('Making ERPNext API request', [
            'url' => $url,
            'endpoint' => $endpoint,
            'query' => $query,
        ]);

        try {
            $response = $this->http
                ->withHeaders($this->authHeaders())
                ->acceptJson()
                ->timeout(15)
                ->get($url, $query);

            // Check for non-successful status codes
            if ($response->failed()) {
                $this->handleRequestFailure($response, $endpoint, $query);
            }

            $this->logDebug('ERPNext API request successful', [
                'endpoint' => $endpoint,
                'status' => $response->status(),
                'has_data' => !empty($response->json()),
            ]);

            return ErpNextApiResponse::success($response);

        } catch (RequestException $exception) {
            $this->logError('ERPNext API request failed', [
                'endpoint' => $endpoint,
                'query' => $query,
                'error' => $exception->getMessage(),
                'status' => $exception->response?->status(),
            ]);

            throw ErpNextRequestException::fromRequestException($exception);
        } catch (\Exception $exception) {
            $this->logError('Unexpected error during ERPNext API request', [
                'endpoint' => $endpoint,
                'query' => $query,
                'error' => $exception->getMessage(),
            ]);

            throw new ErpNextRequestException(
                "Unexpected error during ERPNext API request: {$exception->getMessage()}",
                0,
                $exception
            );
        }
    }

    /**
     * Handle request failure scenarios.
     */
    private function handleRequestFailure($response, string $endpoint, array $query): void
    {
        $status = $response->status();
        $body = $response->json();

        $this->logError('ERPNext API request failed', [
            'endpoint' => $endpoint,
            'query' => $query,
            'status' => $status,
            'response' => $body,
        ]);

        // Create meaningful error messages based on status code
        $errorMessages = [
            401 => 'ERPNext authentication failed. Please check API credentials.',
            403 => 'ERPNext access forbidden. Insufficient permissions.',
            404 => "ERPNext endpoint not found: {$endpoint}",
            429 => 'ERPNext rate limit exceeded. Please try again later.',
            500 => 'ERPNext server error. Please contact support.',
            502 => 'ERPNext server temporarily unavailable.',
            503 => 'ERPNext service temporarily unavailable.',
        ];

        $message = $errorMessages[$status] ??
                   $body['message'] ??
                   $body['error'] ??
                   "ERPNext API request failed with status {$status}";

        throw new ErpNextRequestException($message, $status);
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
