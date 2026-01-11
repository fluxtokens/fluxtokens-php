<?php

declare(strict_types=1);

namespace FluxTokens\Exceptions;

/**
 * Base exception for FluxTokens API errors.
 */
class FluxTokensException extends \Exception
{
    protected int $statusCode;

    public function __construct(string $message, int $statusCode = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->statusCode = $statusCode;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}

/**
 * Exception thrown when authentication fails (401).
 */
class AuthenticationException extends FluxTokensException
{
    public function __construct(string $message = 'Invalid API key')
    {
        parent::__construct($message, 401);
    }
}

/**
 * Exception thrown when rate limit is exceeded (429).
 */
class RateLimitException extends FluxTokensException
{
    private ?int $retryAfter;

    public function __construct(string $message = 'Rate limit exceeded', ?int $retryAfter = null)
    {
        parent::__construct($message, 429);
        $this->retryAfter = $retryAfter;
    }

    public function getRetryAfter(): ?int
    {
        return $this->retryAfter;
    }
}

/**
 * Exception thrown when balance is insufficient (402).
 */
class InsufficientBalanceException extends FluxTokensException
{
    public function __construct(string $message = 'Insufficient balance')
    {
        parent::__construct($message, 402);
    }
}

/**
 * Exception thrown when request is invalid (400).
 */
class BadRequestException extends FluxTokensException
{
    public function __construct(string $message)
    {
        parent::__construct($message, 400);
    }
}

/**
 * Exception thrown when server error occurs (500+).
 */
class InternalServerException extends FluxTokensException
{
    public function __construct(string $message = 'Internal server error')
    {
        parent::__construct($message, 500);
    }
}
