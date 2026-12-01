<?php

namespace Idm\LaravelPiperClient;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Client
{
    public function __construct(
        protected string $baseUrl,
        protected string $connection,
        protected int $timeout = 30,
    ) {}

    public function ping(): Response
    {
        return $this->createRequest()
            ->get('/connections/validate');
    }

    public function procedure(string $name, array $parameters = [], ?int $limit = null, ?int $offset = null, bool $emptyOn404 = false): array
    {
        // Parameters must be a JSON object, also when empty.
        $body = array_filter([
            'Parameters' => (object) $parameters,
            'Limit' => $limit,
            'Offset' => $offset,
        ], fn (mixed $value): bool => $value !== null);

        try {
            $response = $this->createRequest()->put("/procedures/{$name}", $body);
        } catch (ConnectionException $e) {
            Log::error('Piper is not reachable.', ['procedure' => $name]);

            throw new PiperRequestException($name, null, $e);
        }

        if ($emptyOn404 && $response->status() === 404) {
            return [];
        }

        if (! $response->successful()) {
            // Never log the parameters: they may contain customer data.
            Log::error('Piper procedure failed.', ['procedure' => $name, 'status' => $response->status()]);

            // Reason kept out of the message, so error reporting does not log what Piper echoes back.
            $reason = $response->json('Messages') ?? $response->body();

            throw new PiperRequestException($name, $response->status(), reason: is_string($reason) ? $reason : json_encode($reason));
        }

        return $response->json('Entries') ?? [];
    }

    protected function createRequest(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl)
            ->timeout($this->timeout)
            ->withHeaders([
                'Accept' => 'application/json',
                'Piper-Connection' => $this->connection,
            ]);
    }
}
