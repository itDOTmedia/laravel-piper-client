<?php

namespace Idm\LaravelPiperClient\Tests;

use Idm\LaravelPiperClient\Client;
use Idm\LaravelPiperClient\PiperClientServiceProvider;
use Idm\LaravelPiperClient\PiperRequestException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;

class ClientTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [PiperClientServiceProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['piper.base_url' => 'https://piper.test', 'piper.api_key' => 'secret']);
    }

    public function test_ping_sends_the_api_key_header(): void
    {
        Http::fake(['piper.test/connections/validate' => Http::response(['Messages' => 'OK'])]);
        $this->assertTrue(app(Client::class)->ping()->successful());
        Http::assertSent(fn (Request $request) => $request->url() === 'https://piper.test/connections/validate'
            && $request->hasHeader('X-API-Key', 'secret')
            && ! $request->hasHeader('Piper-Connection'));
    }

    public function test_the_connection_header_is_sent_without_an_api_key(): void
    {
        config(['piper.api_key' => '', 'piper.connection' => 'licence']);
        Http::fake(['piper.test/*' => Http::response(['Messages' => 'OK'])]);
        app(Client::class)->ping();
        Http::assertSent(fn (Request $request) => $request->hasHeader('Piper-Connection', 'licence')
            && ! $request->hasHeader('X-API-Key'));
    }

    public function test_ping_command_prints_the_message_when_the_connection_is_valid(): void
    {
        Http::fake(['piper.test/*' => Http::response(['Messages' => 'Connection is valid'])]);
        $this->artisan('piper:ping')
            ->expectsOutput('Connection is valid')
            ->assertSuccessful();
    }

    public function test_ping_command_prints_the_error_when_piper_rejects_the_connection(): void
    {
        Http::fake(['piper.test/*' => Http::response(['Messages' => 'Connection is not loaded'], 401)]);
        $this->artisan('piper:ping')
            ->expectsOutput('[401] Error in response:')
            ->expectsOutput('Connection is not loaded')
            ->assertFailed();
    }

    public function test_ping_command_fails_when_piper_is_not_reachable(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection timed out'));
        $this->artisan('piper:ping')
            ->expectsOutput('Piper is not reachable: Connection timed out')
            ->assertFailed();
    }

    public function test_ping_command_prints_the_body_when_the_response_is_not_json(): void
    {
        Http::fake(['piper.test/*' => Http::response('Bad Gateway', 502)]);
        $this->artisan('piper:ping')
            ->expectsOutput('Bad Gateway')
            ->assertFailed();
    }

    public function test_ping_command_prints_messages_sent_as_a_list(): void
    {
        Http::fake(['piper.test/*' => Http::response(['Messages' => ['Connection is not loaded']], 401)]);

        $this->artisan('piper:ping')
            ->expectsOutput('["Connection is not loaded"]')
            ->assertFailed();
    }

    public function test_procedure_sends_the_parameters_and_returns_the_entries(): void
    {
        Http::fake(['piper.test/procedures/IDM_APP_GET_ARTIKEL' => Http::response([
            'Entries' => [['ARTIKELNR' => '4711  ']],
            'IsLastPage' => true,
        ])]);

        $entries = app(Client::class)->procedure('IDM_APP_GET_ARTIKEL', ['I_SEARCH' => 'Schraube'], 500, 0);
        $this->assertSame([['ARTIKELNR' => '4711  ']], $entries);
        Http::assertSent(fn (Request $request) => $request->method() === 'PUT'
            && $request->url() === 'https://piper.test/procedures/IDM_APP_GET_ARTIKEL'
            && $request->hasHeader('X-API-Key', 'secret')
            && (array) $request['Parameters'] === ['I_SEARCH' => 'Schraube']
            && $request['Limit'] === 500
            && $request['Offset'] === 0);
    }

    public function test_procedure_sends_empty_parameters_as_an_object_and_omits_paging(): void
    {
        Http::fake(['piper.test/*' => Http::response(['Entries' => null])]);
        $this->assertSame([], app(Client::class)->procedure('IDM_APP_GET_ARTIKEL'));
        Http::assertSent(fn (Request $request) => $request->body() === '{"Parameters":{}}');
    }

    public function test_procedure_returns_no_rows_on_404_only_when_asked_to(): void
    {
        Http::fake(['piper.test/*' => Http::response(null, 404)]);
        $this->assertSame([], app(Client::class)->procedure('IDM_APP_GET_ARTIKEL', emptyOn404: true));
        $this->expectException(PiperRequestException::class);
        app(Client::class)->procedure('IDM_APP_GET_ARTIKEL');
    }

    public function test_procedure_throws_a_rejection_on_a_client_error(): void
    {
        Http::fake(['piper.test/*' => Http::response(['Messages' => 'Invalid parameter'], 400)]);
        try {
            app(Client::class)->procedure('IDM_APP_ADD_BELEG', ['I_KUNDENNR' => 1]);
            $this->fail('No exception thrown.');
        } catch (PiperRequestException $e) {
            $this->assertSame(400, $e->status);
            $this->assertSame('Invalid parameter', $e->reason);
            $this->assertStringNotContainsString('Invalid parameter', $e->getMessage());
            $this->assertFalse($e->isUnavailable());
        }
    }

    public function test_procedure_throws_unavailable_when_piper_is_down(): void
    {
        Http::fake(['piper.test/*' => Http::response(['Messages' => 'Connection is not loaded'], 401)]);
        try {
            app(Client::class)->procedure('IDM_APP_GET_ARTIKEL');
            $this->fail('No exception thrown.');
        } catch (PiperRequestException $e) {
            $this->assertTrue($e->isUnavailable());
        }
    }

    public function test_procedure_throws_unavailable_when_piper_is_not_reachable(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection timed out'));
        try {
            app(Client::class)->procedure('IDM_APP_GET_ARTIKEL');
            $this->fail('No exception thrown.');
        } catch (PiperRequestException $e) {
            $this->assertNull($e->status);
            $this->assertTrue($e->isUnavailable());
        }
    }

    public function test_client_fails_loud_when_the_api_key_is_missing(): void
    {
        config(['piper.api_key' => '']);
        $this->expectException(RuntimeException::class);
        app(Client::class);
    }

    public function test_an_empty_timeout_falls_back_to_30_seconds(): void
    {
        config(['piper.timeout' => '']);
        $client = app(Client::class);
        $this->assertSame(30, (fn () => $this->timeout)->call($client));
    }

    #[TestWith([null, true])]
    #[TestWith([400, false])]
    #[TestWith([401, true])]
    #[TestWith([403, true])]
    #[TestWith([404, false])]
    #[TestWith([408, true])]
    #[TestWith([429, true])]
    #[TestWith([499, false])]
    #[TestWith([500, true])]
    #[TestWith([503, true])]
    public function test_is_unavailable(?int $status, bool $expected): void
    {
        $this->assertSame($expected, (new PiperRequestException('X', $status))->isUnavailable());
    }
}
