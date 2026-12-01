<?php

namespace App\Support\Google;

use Google\Client;
use Google\Service\Exception as ServiceException;
use Google\Service\SearchConsole as Service;
use Google\Service\SearchConsole\SearchAnalyticsQueryRequest;
use Psr\Log\NullLogger;
use Throwable;

/** Search performance from the Search Console API (read only). */
class SearchConsole
{
    private const API = 'Google Search Console API';

    public const DIMENSIONS = ['query', 'page', 'date', 'country', 'device'];

    public function __construct(private GoogleCredentials $credentials, private GoogleHttp $http) {}

    /** The property exactly as Search Console names it: no slash is added or removed */
    public function siteUrl(): string
    {
        $url = trim((string) config('services.google.gsc_site_url'));
        if ($url === '') {
            throw new GoogleException('GSC_SITE_URL is not set in .env (after setting it run php artisan config:cache).');
        }
        if (! preg_match('#^(sc-domain:[^/\s]+|https?://\S+/)$#', $url)) {
            throw new GoogleException('GSC_SITE_URL must be sc-domain:example.com, or a URL-prefix property ending in a slash such as https://example.com/.');
        }

        return $url;
    }

    /**
     * Clicks, impressions, CTR (0–1) and average position: totals, and the top rows for one dimension.
     * Google orders rows by clicks (by date for "date").
     */
    public function performance(string $dimension, string $start, string $end, int $limit = 25): array
    {
        $site = $this->siteUrl();
        $service = $this->service();

        $totals = $this->query($service, $site, ['startDate' => $start, 'endDate' => $end]);
        $rows = $this->query($service, $site, ['startDate' => $start, 'endDate' => $end, 'dimensions' => [$dimension], 'rowLimit' => $limit]);

        return [
            'site_url' => $site,
            'dimension' => $dimension,
            'start_date' => $start,
            'end_date' => $end,
            'totals' => $totals ? array_diff_key($totals[0], ['key' => null]) : null,
            'rows' => array_map(fn (array $row) => [$dimension => $row['key']] + array_diff_key($row, ['key' => null]), $rows),
        ];
    }

    /** @return array<string, string> property => permission level, for every property the service account can see */
    public function properties(): array
    {
        $service = $this->service();

        return $this->call(function () use ($service) {
            $sites = [];
            foreach ($service->sites->listSites()->getSiteEntry() ?? [] as $site) {
                $sites[$site->getSiteUrl()] = $site->getPermissionLevel();
            }

            return $sites;
        });
    }

    private function query(Service $service, string $site, array $body): array
    {
        return $this->call(function () use ($service, $site, $body) {
            $rows = [];
            foreach ($service->searchanalytics->query($site, new SearchAnalyticsQueryRequest($body))->getRows() ?? [] as $row) {
                $rows[] = [
                    'key' => $row->getKeys()[0] ?? null,
                    'clicks' => (int) $row->getClicks(),
                    'impressions' => (int) $row->getImpressions(),
                    'ctr' => round((float) $row->getCtr(), 4),
                    'position' => round((float) $row->getPosition(), 1),
                ];
            }

            return $rows;
        });
    }

    private function call(callable $request): array
    {
        try {
            return $request();
        } catch (ServiceException $e) {
            throw GoogleException::api(self::API, $e->getErrors()[0]['message'] ?? $e->getMessage(), $e->getCode());
        } catch (Throwable $e) {
            throw GoogleException::api(self::API, $e->getMessage());
        }
    }

    private function service(): Service
    {
        $client = new Client;
        $client->setLogger(new NullLogger);
        $client->setAuthConfig($this->credentials->key());
        $client->setScopes([GoogleCredentials::SEARCH_CONSOLE_SCOPE]);
        $client->setHttpClient($this->http->client(httpErrors: false));

        return new Service($client);
    }
}
