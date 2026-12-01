<?php

namespace App\Support\Google;

use Google\Analytics\Data\V1beta\Client\BetaAnalyticsDataClient;
use Google\Analytics\Data\V1beta\DateRange;
use Google\Analytics\Data\V1beta\Dimension;
use Google\Analytics\Data\V1beta\Metric;
use Google\Analytics\Data\V1beta\OrderBy;
use Google\Analytics\Data\V1beta\OrderBy\DimensionOrderBy;
use Google\Analytics\Data\V1beta\OrderBy\MetricOrderBy;
use Google\Analytics\Data\V1beta\RunReportRequest;
use Google\ApiCore\ApiException;
use Google\ApiCore\CredentialsWrapper;
use Google\Auth\HttpHandler\HttpHandlerFactory;
use Throwable;

/** Reports from the GA4 Data API (v1beta, over REST so the server needs no gRPC extension). */
class Analytics
{
    private const TOTALS = ['activeUsers', 'newUsers', 'sessions', 'screenPageViews', 'eventCount'];

    private const ACQUISITION = ['sessions', 'activeUsers', 'engagementRate', 'keyEvents'];

    /** name => [dimensions, metrics]; rows are ordered by the first metric, "daily" by date */
    public const REPORTS = [
        'summary' => [[], self::TOTALS],
        'daily' => [['date'], self::TOTALS],
        'channels' => [['sessionDefaultChannelGroup'], self::ACQUISITION],
        'sources' => [['sessionSourceMedium'], self::ACQUISITION],
        'pages' => [['pagePath'], ['screenPageViews', 'activeUsers']],
        'events' => [['eventName'], ['eventCount', 'totalUsers']],
    ];

    public function __construct(private GoogleCredentials $credentials, private GoogleHttp $http) {}

    public function propertyId(): string
    {
        $id = trim((string) config('services.google.ga4_property_id'));
        if (! ctype_digit($id)) {
            throw new GoogleException($id === ''
                ? 'GA4_PROPERTY_ID is not set in .env (after setting it run php artisan config:cache).'
                : 'GA4_PROPERTY_ID must be the numeric property ID (Admin > Property details), not a G-… measurement ID.');
        }

        return $id;
    }

    /** @return array{property_id: string, report: string, start_date: string, end_date: string, row_count: int, rows: list<array>} */
    public function report(string $name, string $start, string $end, int $limit = 25): array
    {
        [$dimensions, $metrics] = self::REPORTS[$name];
        $property = $this->propertyId();

        $request = (new RunReportRequest)
            ->setProperty("properties/$property")
            ->setDateRanges([new DateRange(['start_date' => $start, 'end_date' => $end])])
            ->setDimensions(array_map(fn (string $d) => new Dimension(['name' => $d]), $dimensions))
            ->setMetrics(array_map(fn (string $m) => new Metric(['name' => $m]), $metrics))
            ->setLimit($limit);

        if ($dimensions !== []) {
            $request->setOrderBys([$name === 'daily'
                ? new OrderBy(['dimension' => new DimensionOrderBy(['dimension_name' => 'date'])])
                : new OrderBy(['metric' => new MetricOrderBy(['metric_name' => $metrics[0]]), 'desc' => true])]);
        }

        $client = $this->client();
        try {
            $response = $client->runReport($request);
        } catch (ApiException $e) {
            throw GoogleException::api('Google Analytics Data API', $e->getBasicMessage() ?: $e->getMessage(), $e->getStatus());
        } catch (Throwable $e) {
            throw GoogleException::api('Google Analytics Data API', $e->getMessage());
        } finally {
            $client->close();
        }

        $rows = [];
        foreach ($response->getRows() as $row) {
            $values = [];
            foreach ($row->getDimensionValues() as $i => $value) {
                $values[$dimensions[$i]] = $value->getValue();
            }
            foreach ($row->getMetricValues() as $i => $value) {
                $values[$metrics[$i]] = $value->getValue() + 0; // numbers arrive as strings
            }
            $rows[] = $values;
        }

        return [
            'property_id' => $property,
            'report' => $name,
            'start_date' => $start,
            'end_date' => $end,
            'row_count' => $response->getRowCount(),
            'rows' => $rows,
        ];
    }

    private function client(): BetaAnalyticsDataClient
    {
        $handler = HttpHandlerFactory::build($this->http->client());

        return new BetaAnalyticsDataClient([
            'credentials' => new CredentialsWrapper($this->credentials->fetcher(GoogleCredentials::ANALYTICS_SCOPE), $handler),
            'transport' => 'rest',
            'transportConfig' => ['rest' => ['httpHandler' => [$handler, 'async']]],
        ]);
    }
}
