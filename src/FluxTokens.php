<?php

declare(strict_types=1);

namespace FluxTokens;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use FluxTokens\Exceptions\AuthenticationException;
use FluxTokens\Exceptions\BadRequestException;
use FluxTokens\Exceptions\FluxTokensException;
use FluxTokens\Exceptions\InsufficientBalanceException;
use FluxTokens\Exceptions\InternalServerException;
use FluxTokens\Exceptions\RateLimitException;

/**
 * FluxTokens API Client
 *
 * Official SDK for the FluxTokens API - Access GPT-4.1, Gemini 2.5 and more
 * at 30% lower cost than competitors.
 *
 * @example
 * ```php
 * $client = new FluxTokens('sk-flux-your-api-key');
 *
 * $response = $client->chat()->completions()->create([
 *     'model' => 'gpt-4.1-mini',
 *     'messages' => [
 *         ['role' => 'user', 'content' => 'Hello!'],
 *     ],
 * ]);
 *
 * echo $response['choices'][0]['message']['content'];
 * ```
 */
class FluxTokens
{
    private const DEFAULT_BASE_URL = 'https://api.fluxtokens.io';
    private const DEFAULT_TIMEOUT = 30;
    private const DEFAULT_MAX_RETRIES = 2;

    private string $apiKey;
    private string $baseUrl;
    private int $timeout;
    private int $maxRetries;
    private HttpClient $httpClient;
    private Chat $chat;
    private Models $models;

    /**
     * Create a new FluxTokens client.
     *
     * @param string $apiKey Your FluxTokens API key (starts with sk-flux-)
     * @param array{
     *     base_url?: string,
     *     timeout?: int,
     *     max_retries?: int,
     *     http_client?: HttpClient
     * } $options Configuration options
     */
    public function __construct(string $apiKey, array $options = [])
    {
        if (empty($apiKey)) {
            throw new \InvalidArgumentException('API key is required. Get one at https://fluxtokens.io');
        }

        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim($options['base_url'] ?? self::DEFAULT_BASE_URL, '/');
        $this->timeout = $options['timeout'] ?? self::DEFAULT_TIMEOUT;
        $this->maxRetries = $options['max_retries'] ?? self::DEFAULT_MAX_RETRIES;

        $this->httpClient = $options['http_client'] ?? new HttpClient([
            'timeout' => $this->timeout,
        ]);

        $this->chat = new Chat($this);
        $this->models = new Models();
    }

    /**
     * Get the Chat API.
     */
    public function chat(): Chat
    {
        return $this->chat;
    }

    /**
     * Get the Models API.
     */
    public function models(): Models
    {
        return $this->models;
    }

    /**
     * Make an HTTP request to the API.
     *
     * @param string $method HTTP method
     * @param string $path API path
     * @param array<string, mixed>|null $body Request body
     * @return array<string, mixed> Response data
     * @throws FluxTokensException
     *
     * @internal
     */
    public function request(string $method, string $path, ?array $body = null): array
    {
        $url = $this->baseUrl . $path;
        $headers = [
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type' => 'application/json',
        ];

        $lastException = null;

        for ($i = 0; $i <= $this->maxRetries; $i++) {
            try {
                $options = ['headers' => $headers];
                if ($body !== null) {
                    $options['json'] = $body;
                }

                $response = $this->httpClient->request($method, $url, $options);
                $data = json_decode($response->getBody()->getContents(), true);

                return $data;
            } catch (RequestException $e) {
                $response = $e->getResponse();
                $statusCode = $response ? $response->getStatusCode() : 0;

                // Retry on rate limit or server errors
                if ($statusCode === 429 || $statusCode >= 500) {
                    $lastException = $e;
                    usleep((int) (pow(2, $i) * 1000000)); // Exponential backoff
                    continue;
                }

                $this->handleError($e);
            }
        }

        if ($lastException !== null) {
            $this->handleError($lastException);
        }

        throw new FluxTokensException('Request failed');
    }

    /**
     * Make a streaming request to the API.
     *
     * @param string $path API path
     * @param array<string, mixed> $body Request body
     * @return \Generator<array<string, mixed>>
     *
     * @internal
     */
    public function stream(string $path, array $body): \Generator
    {
        $url = $this->baseUrl . $path;
        $body['stream'] = true;

        $response = $this->httpClient->request('POST', $url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ],
            'json' => $body,
            'stream' => true,
        ]);

        $body = $response->getBody();
        $buffer = '';

        while (!$body->eof()) {
            $buffer .= $body->read(1024);
            $lines = explode("\n", $buffer);
            $buffer = array_pop($lines);

            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line) || $line === 'data: [DONE]') {
                    continue;
                }

                if (str_starts_with($line, 'data: ')) {
                    $data = json_decode(substr($line, 6), true);
                    if ($data !== null) {
                        yield $data;
                    }
                }
            }
        }
    }

    /**
     * Handle API errors.
     *
     * @throws FluxTokensException
     */
    private function handleError(RequestException $e): never
    {
        $response = $e->getResponse();
        $statusCode = $response ? $response->getStatusCode() : 0;
        $body = $response ? $response->getBody()->getContents() : '';

        $data = json_decode($body, true);
        $message = $data['error']['message'] ?? $e->getMessage();

        throw match ($statusCode) {
            401 => new AuthenticationException($message),
            402 => new InsufficientBalanceException($message),
            429 => new RateLimitException($message),
            400 => new BadRequestException($message),
            default => $statusCode >= 500
                ? new InternalServerException($message)
                : new FluxTokensException($message, $statusCode),
        };
    }
}
