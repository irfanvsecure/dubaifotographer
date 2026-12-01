<?php

namespace Tests\Feature;

use App\Http\Middleware\RedirectTrailingSlash;
use App\Models\McpToken;
use App\Support\Google\GoogleHttp;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Psr\Http\Message\RequestInterface;
use Tests\TestCase;

/** The Google reports against a fake Google: requests built, answers read, errors explained. */
class GoogleReportsTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-token-0123456789-0123456789-0123456789';

    private const ACCOUNT = 'reports@test-project.iam.gserviceaccount.com';

    private string $keyFile;

    private string $privateKey;

    /** @var list<array{url: string, body: string}> */
    private array $sent = [];

    /** @var array<string, array{0: int, 1: array}> answer per API host, overriding the success answer */
    private array $answers = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(RedirectTrailingSlash::class);
        McpToken::query()->create(['name' => 'test', 'token_hash' => McpToken::hash(self::TOKEN)]);

        $this->privateKey = $this->throwawayKey();
        $this->keyFile = tempnam(sys_get_temp_dir(), 'gkey');
        $this->writeKey(self::ACCOUNT);
        config(['services.google' => [
            'credentials' => $this->keyFile,
            'ga4_property_id' => '123456789',
            'gsc_site_url' => 'https://example.com/',
            'service_account' => self::ACCOUNT,
        ]]);

        $this->app->instance(GoogleHttp::class, new GoogleHttp(HandlerStack::create(
            fn (RequestInterface $request) => Create::promiseFor($this->fakeGoogle($request))
        )));
    }

    protected function tearDown(): void
    {
        @unlink($this->keyFile);
        parent::tearDown();
    }

    public function test_analytics_reports_use_the_configured_property(): void
    {
        $summary = $this->tool('get_analytics_summary', ['start_date' => '2026-11-01', 'end_date' => '2026-11-07']);

        $this->assertFalse($summary['error'], $summary['text']);
        $this->assertSame('123456789', $summary['data']['property_id']);
        $this->assertSame(42, $summary['data']['totals']['activeUsers']);
        $this->assertStringContainsString('properties/123456789:runReport', $this->sentTo('analyticsdata')['url']);
        $this->assertStringContainsString('2026-11-07', $this->sentTo('analyticsdata')['body']);

        $channels = $this->tool('get_analytics_report', ['report' => 'channels']);
        $this->assertFalse($channels['error'], $channels['text']);
        $this->assertStringContainsString('sessionDefaultChannelGroup', end($this->sent)['body']);
    }

    public function test_search_queries_use_the_configured_site(): void
    {
        $result = $this->tool('get_search_queries', ['limit' => 5]);

        $this->assertFalse($result['error'], $result['text']);
        $this->assertSame(['query' => 'dubai photographer', 'clicks' => 7, 'impressions' => 100, 'ctr' => 0.07, 'position' => 3.4], $result['data']['rows'][0]);
        $this->assertSame(7, $result['data']['totals']['clicks']);
        $this->assertStringContainsString('sites/https%3A%2F%2Fexample.com%2F/searchAnalytics/query', $this->sentTo('searchconsole')['url']);
    }

    public function test_a_missing_permission_is_explained_without_leaking_the_key(): void
    {
        $denied = [403, ['error' => ['code' => 403, 'message' => 'User does not have sufficient permission', 'status' => 'PERMISSION_DENIED', 'errors' => [['message' => 'User does not have sufficient permission']]]]];
        $this->answers = ['analyticsdata' => $denied, 'searchconsole' => $denied];

        $ga = $this->tool('get_analytics_summary');
        $gsc = $this->tool('get_search_queries');

        $this->assertTrue($ga['error']);
        $this->assertStringContainsString('Viewer', $ga['text']);
        $this->assertTrue($gsc['error']);
        $this->assertStringContainsString('Restricted', $gsc['text']);
        foreach ([$ga['text'], $gsc['text']] as $text) {
            $this->assertStringNotContainsString('PRIVATE KEY', $text);
            $this->assertStringNotContainsString('fake-access-token', $text);
        }
    }

    public function test_setup_problems_are_reported(): void
    {
        config(['services.google.ga4_property_id' => 'G-ABC123']);
        $this->assertStringContainsString('numeric property ID', $this->tool('get_analytics_summary')['text']);

        $this->writeKey('someone-else@test-project.iam.gserviceaccount.com');
        $this->assertStringContainsString('is expected', $this->tool('get_search_queries')['text']);

        config(['services.google.credentials' => $this->keyFile.'-missing']);
        $this->assertStringContainsString('no file', $this->tool('get_search_queries')['text']);
        $this->assertSame([], $this->sent);
    }

    public function test_the_command_passes_only_when_both_apis_return_data(): void
    {
        $this->assertSame(0, Artisan::call('google:test'));
        $output = Artisan::output();
        $this->assertStringContainsString('activeUsers', $output);
        $this->assertStringContainsString('7 clicks, 100 impressions', $output);
        $this->assertStringNotContainsString('PRIVATE KEY', $output);
        $this->assertStringNotContainsString('fake-access-token', $output);

        // signed in, API answered, but no rows
        $this->answers = ['searchconsole' => [200, ['responseAggregationType' => 'byProperty']]];
        $this->assertSame(1, Artisan::call('google:test'));
        $this->assertMatchesRegularExpression('/GSC sign-in\s+PASS\s+GSC data access\s+NO DATA/', Artisan::output());
    }

    private function fakeGoogle(RequestInterface $request): Response
    {
        $url = (string) $request->getUri();
        $json = fn (int $status, array $body) => new Response($status, ['Content-Type' => 'application/json'], json_encode($body));

        if (str_contains($url, 'oauth2') || str_ends_with($url, '/token')) {
            return $json(200, ['access_token' => 'fake-access-token', 'expires_in' => 3600, 'token_type' => 'Bearer']);
        }

        $this->sent[] = ['url' => $url, 'body' => (string) $request->getBody()];
        foreach ($this->answers as $host => [$status, $body]) {
            if (str_contains($url, $host)) {
                return $json($status, $body);
            }
        }

        if (str_contains($url, 'analyticsdata')) {
            $metrics = array_column(json_decode((string) $request->getBody(), true)['metrics'], 'name');
            $dimensions = array_column(json_decode((string) $request->getBody(), true)['dimensions'] ?? [], 'name');

            return $json(200, [
                'dimensionHeaders' => array_map(fn ($name) => ['name' => $name], $dimensions),
                'metricHeaders' => array_map(fn ($name) => ['name' => $name], $metrics),
                'rows' => [[
                    'dimensionValues' => array_map(fn () => ['value' => 'Organic Search'], $dimensions),
                    'metricValues' => array_map(fn () => ['value' => '42'], $metrics),
                ]],
                'rowCount' => 1,
            ]);
        }

        $row = ['clicks' => 7, 'impressions' => 100, 'ctr' => 0.07, 'position' => 3.4];
        $grouped = isset(json_decode((string) $request->getBody(), true)['dimensions']);

        return $json(200, ['rows' => [($grouped ? ['keys' => ['dubai photographer']] : []) + $row]]);
    }

    private function sentTo(string $host): array
    {
        $matches = array_values(array_filter($this->sent, fn (array $r) => str_contains($r['url'], $host)));
        $this->assertNotEmpty($matches, "Nothing was sent to $host");

        return $matches[0];
    }

    private function writeKey(string $email): void
    {
        file_put_contents($this->keyFile, json_encode([
            'type' => 'service_account',
            'client_email' => $email,
            'client_id' => '1',
            'private_key_id' => 'test',
            'private_key' => $this->privateKey,
            'token_uri' => 'https://oauth2.googleapis.com/token',
        ]));
    }

    /** A new RSA key for each run, so no private key is stored in the repository. */
    private function throwawayKey(): string
    {
        // Windows PHP builds may need to be told where openssl.cnf is
        $config = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';
        foreach (array_filter([[], is_file($config) ? ['config' => $config] : null], 'is_array') as $options) {
            $key = @openssl_pkey_new($options + ['private_key_bits' => 2048]);
            if ($key && @openssl_pkey_export($key, $pem, null, $options)) {
                return $pem;
            }
        }
        $this->markTestSkipped('OpenSSL cannot create a test key on this machine.');
    }

    private function tool(string $name, array $arguments = []): array
    {
        $result = $this->withHeaders(['Accept' => 'application/json, text/event-stream', 'Authorization' => 'Bearer '.self::TOKEN])
            ->postJson('/api/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => $name, 'arguments' => (object) $arguments]])
            ->assertOk()->json('result');
        $text = $result['content'][0]['text'];

        return ['error' => $result['isError'] ?? false, 'data' => json_decode($text, true), 'text' => $text];
    }
}
