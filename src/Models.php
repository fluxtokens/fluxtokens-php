<?php

declare(strict_types=1);

namespace FluxTokens;

/**
 * Models API.
 */
class Models
{
    /**
     * Available models.
     *
     * @var array<string, array{
     *     id: string,
     *     name: string,
     *     provider: string,
     *     input_price: float,
     *     output_price: float,
     *     max_tokens: int,
     *     supports_vision: bool,
     *     supports_audio: bool,
     *     supports_video: bool
     * }>
     */
    private const MODELS = [
        'gpt-4.1-mini' => [
            'id' => 'gpt-4.1-mini',
            'name' => 'GPT-4.1 Mini',
            'provider' => 'OpenAI',
            'input_price' => 0.28,
            'output_price' => 1.12,
            'max_tokens' => 16384,
            'supports_vision' => true,
            'supports_audio' => false,
            'supports_video' => false,
        ],
        'gpt-4.1-nano' => [
            'id' => 'gpt-4.1-nano',
            'name' => 'GPT-4.1 Nano',
            'provider' => 'OpenAI',
            'input_price' => 0.07,
            'output_price' => 0.28,
            'max_tokens' => 16384,
            'supports_vision' => true,
            'supports_audio' => false,
            'supports_video' => false,
        ],
        'gemini-2.5-flash' => [
            'id' => 'gemini-2.5-flash',
            'name' => 'Gemini 2.5 Flash',
            'provider' => 'Google',
            'input_price' => 0.21,
            'output_price' => 1.75,
            'max_tokens' => 65536,
            'supports_vision' => true,
            'supports_audio' => true,
            'supports_video' => true,
        ],
    ];

    /**
     * List all available models.
     *
     * @return array<array{
     *     id: string,
     *     name: string,
     *     provider: string,
     *     input_price: float,
     *     output_price: float,
     *     max_tokens: int,
     *     supports_vision: bool,
     *     supports_audio: bool,
     *     supports_video: bool
     * }>
     */
    public function list(): array
    {
        return array_values(self::MODELS);
    }

    /**
     * Get model info by ID.
     *
     * @param string $id Model ID
     * @return array{
     *     id: string,
     *     name: string,
     *     provider: string,
     *     input_price: float,
     *     output_price: float,
     *     max_tokens: int,
     *     supports_vision: bool,
     *     supports_audio: bool,
     *     supports_video: bool
     * }|null
     */
    public function get(string $id): ?array
    {
        return self::MODELS[$id] ?? null;
    }
}
