<?php

declare(strict_types=1);

namespace FluxTokens;

/**
 * Chat API namespace.
 */
class Chat
{
    private FluxTokens $client;
    private Completions $completions;

    public function __construct(FluxTokens $client)
    {
        $this->client = $client;
        $this->completions = new Completions($client);
    }

    /**
     * Get the Completions API.
     */
    public function completions(): Completions
    {
        return $this->completions;
    }
}

/**
 * Chat Completions API.
 */
class Completions
{
    private FluxTokens $client;

    public function __construct(FluxTokens $client)
    {
        $this->client = $client;
    }

    /**
     * Create a chat completion.
     *
     * @param array{
     *     model: string,
     *     messages: array<array{role: string, content: string|array}>,
     *     temperature?: float,
     *     max_tokens?: int,
     *     top_p?: float,
     *     top_k?: int,
     *     frequency_penalty?: float,
     *     presence_penalty?: float,
     *     stop?: string|array<string>,
     *     stream?: bool,
     *     user?: string,
     *     tools?: array,
     *     tool_choice?: string|array
     * } $params Request parameters
     * @return array<string, mixed>|iterable<array<string, mixed>> Response or stream
     */
    public function create(array $params): array|iterable
    {
        if (isset($params['stream']) && $params['stream'] === true) {
            return $this->client->stream('/v1/chat/completions', $params);
        }

        $params['stream'] = false;
        return $this->client->request('POST', '/v1/chat/completions', $params);
    }

    /**
     * Create a streaming chat completion.
     *
     * @param array{
     *     model: string,
     *     messages: array<array{role: string, content: string|array}>,
     *     temperature?: float,
     *     max_tokens?: int,
     *     top_p?: float,
     *     top_k?: int,
     *     frequency_penalty?: float,
     *     presence_penalty?: float,
     *     stop?: string|array<string>,
     *     user?: string,
     *     tools?: array,
     *     tool_choice?: string|array
     * } $params Request parameters
     * @return \Generator<array<string, mixed>>
     */
    public function stream(array $params): \Generator
    {
        return $this->client->stream('/v1/chat/completions', $params);
    }
}
