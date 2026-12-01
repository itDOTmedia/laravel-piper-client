<?php

namespace Idm\LaravelPiperClient\Console;

use Idm\LaravelPiperClient\Client;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;

class PingCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'piper:ping';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Validate the connection to Piper';

    /**
     * Execute the console command.
     */
    public function handle(Client $client): int
    {
        try {
            $response = $client->ping();
        } catch (ConnectionException $e) {
            $this->error("Piper is not reachable: {$e->getMessage()}");

            return self::FAILURE;
        }

        $message = (string) ($response->json('Messages') ?? $response->body());

        if ($response->successful()) {
            $this->info($message);

            return self::SUCCESS;
        }

        $this->line("[{$response->status()}] Error in response:");
        $this->error($message);

        return self::FAILURE;
    }
}
