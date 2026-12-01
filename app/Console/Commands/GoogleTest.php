<?php

namespace App\Console\Commands;

use App\Support\Google\Analytics;
use App\Support\Google\GoogleCredentials;
use App\Support\Google\GoogleException;
use App\Support\Google\Period;
use App\Support\Google\SearchConsole;
use Illuminate\Console\Command;

/**
 * Live check of the Google setup on this server: php artisan google:test
 * Sign-in and data access are reported separately; it passes only when both APIs return data.
 * Prints no key contents and no tokens.
 */
class GoogleTest extends Command
{
    protected $signature = 'google:test';

    protected $description = 'Test the service account key, GA4 data access and Search Console data access';

    private array $results = [];

    public function handle(GoogleCredentials $credentials, Analytics $analytics, SearchConsole $searchConsole): int
    {
        $this->configuration($credentials);

        $this->newLine();
        $this->info('A. Credentials');
        $loaded = $this->check('Key file', function () use ($credentials) {
            return 'loaded, service account '.$credentials->key()['client_email'];
        });
        if ($loaded) {
            $this->permissions($credentials->path());
        }

        $this->newLine();
        $this->info('B. Google Analytics 4');
        if ($loaded && $this->check('GA4 sign-in', fn () => $this->signIn($credentials, GoogleCredentials::ANALYTICS_SCOPE))) {
            $this->check('GA4 data access', function () use ($analytics) {
                $report = $analytics->report('summary', ...Period::resolve(['days' => 7], lag: 1));
                $range = "{$report['start_date']} to {$report['end_date']}";
                if (! $report['rows']) {
                    return $this->noData("the API answered for property {$report['property_id']} but returned no rows for $range");
                }

                return "property {$report['property_id']}, activeUsers $range: {$report['rows'][0]['activeUsers']}";
            });
        }

        $this->newLine();
        $this->info('C. Search Console');
        if ($loaded && $this->check('GSC sign-in', fn () => $this->signIn($credentials, GoogleCredentials::SEARCH_CONSOLE_SCOPE))) {
            $ok = $this->check('GSC data access', function () use ($searchConsole) {
                [$start, $end] = Period::resolve([], lag: 3);
                $result = $searchConsole->performance('query', $start, $end, 5);
                $range = "{$result['start_date']} to {$result['end_date']}";
                if (! $result['totals']) {
                    return $this->noData("the API answered for {$result['site_url']} but returned no clicks or impressions for $range");
                }
                $this->table(
                    ['Top queries', 'Clicks', 'Impressions', 'CTR', 'Position'],
                    array_map(fn (array $r) => [$r['query'], $r['clicks'], $r['impressions'], round($r['ctr'] * 100, 2).'%', $r['position']], $result['rows'])
                );

                return "{$result['site_url']}, $range: {$result['totals']['clicks']} clicks, {$result['totals']['impressions']} impressions";
            });
            if (! $ok) {
                $this->matchingProperties($searchConsole);
            }
        }

        $this->newLine();
        $this->info('Summary');
        foreach (['Key file', 'GA4 sign-in', 'GA4 data access', 'GSC sign-in', 'GSC data access'] as $name) {
            $this->line(sprintf('  %-16s %s', $name, $this->results[$name] ?? 'NOT TESTED'));
        }

        return count($this->results) === 5 && array_unique(array_values($this->results)) === ['PASS']
            ? self::SUCCESS
            : self::FAILURE;
    }

    private function configuration(GoogleCredentials $credentials): void
    {
        $this->info('Configuration');
        $this->line('  Config cached:   '.(app()->configurationIsCached() ? 'yes' : 'no'));
        $this->line('  Home directory:  '.(getenv('HOME') ?: 'unknown'));
        $this->line('  Credentials:     '.($credentials->path() ?: '(not set)'));
        $this->line('  GA4_PROPERTY_ID: '.(config('services.google.ga4_property_id') ?: '(not set)'));
        $this->line('  GSC_SITE_URL:    '.(config('services.google.gsc_site_url') ?: '(not set)'));

        $home = getenv('HOME');
        if ($home && $credentials->path() !== '' && ! str_starts_with($credentials->path(), rtrim($home, '/').'/')) {
            $this->warn('  The key path is outside this account\'s home directory. Check that it is not another account\'s path.');
        }
    }

    /** Runs one step; it returns the detail line, or noData() when it cannot pass. */
    private function check(string $name, callable $step): bool
    {
        try {
            $result = $step();
        } catch (GoogleException $e) {
            $this->results[$name] = 'FAIL';
            $this->error("  $name: FAIL. {$e->getMessage()}");

            return false;
        }

        [$status, $detail] = is_array($result) ? $result : ['PASS', $result];
        $this->results[$name] = $status;
        $status === 'PASS'
            ? $this->line("  $name: PASS ($detail)")
            : $this->warn("  $name: $status ($detail)");

        return $status === 'PASS';
    }

    /** Access works but nothing proves data comes through, so the step does not pass. */
    private function noData(string $detail): array
    {
        return ['NO DATA', $detail];
    }

    private function signIn(GoogleCredentials $credentials, string $scope): string
    {
        $credentials->authenticate($scope);

        return 'Google accepted the key';
    }

    private function permissions(string $path): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return;
        }
        foreach ([[dirname($path), 0700, 'Folder'], [$path, 0600, 'File']] as [$target, $wanted, $label]) {
            $mode = fileperms($target) & 0777;
            if (($mode & ~$wanted) !== 0) {
                $this->warn(sprintf('  %s permissions are %o; recommended %o: chmod %o %s', $label, $mode, $wanted, $wanted, $target));
            } else {
                $this->line(sprintf('  %s permissions: %o', $label, $mode));
            }
        }
    }

    /** After a failed query: which spelling of this site's property can the account see? */
    private function matchingProperties(SearchConsole $searchConsole): void
    {
        try {
            $url = $searchConsole->siteUrl();
            $host = preg_replace('/^www\./', '', str_starts_with($url, 'sc-domain:') ? substr($url, 10) : (string) parse_url($url, PHP_URL_HOST));
            // the account is shared by several websites: only this site's properties are listed
            $matches = array_filter($searchConsole->properties(), fn (string $site) => str_contains($site, $host), ARRAY_FILTER_USE_KEY);
        } catch (GoogleException) {
            return;
        }

        $this->line($matches
            ? "  Properties of $host the service account can see:"
            : "  The service account cannot see any property of $host. Add it in Search Console first.");
        foreach ($matches as $site => $level) {
            $this->line("    $site ($level)");
        }
    }
}
