<?php

namespace Idm\LaravelPiperClient\Console;

use Idm\LaravelPiperClient\Client;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;

class PingCommand extends Command
{
    protected $signature = 'piper:ping';

    protected $description = 'Validate the connection to Piper';

    public function handle(Client $client): int
    {
        try {
            $response = $client->ping();
        } catch (ConnectionException $e) {
            $this->error("Piper is not reachable: {$e->getMessage()}");
            return self::FAILURE;
        }

        $message = $response->json('Messages') ?? $response->body();
        $message = is_string($message) ? $message : json_encode($message);

        if ($response->successful()) {
            $this->info($message);
            return self::SUCCESS;
        }

        $this->line("[{$response->status()}] Error in response:");
        $this->error($message);
        return self::FAILURE;
    }
}
