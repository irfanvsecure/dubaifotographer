<?php

namespace App\Mcp\Tools;

use App\Support\Google\Analytics;
use App\Support\Google\GoogleException;
use App\Support\Google\Period;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Google Analytics 4 totals for a period: active users, new users, sessions, page views and events. Default: the last 28 full days.')]
class GetAnalyticsSummary extends SiteTool
{
    public function handle(Request $request, Analytics $analytics): Response
    {
        $data = $request->validate(Period::RULES);

        try {
            $report = $analytics->report('summary', ...Period::resolve($data, lag: 1));
        } catch (GoogleException $e) {
            return Response::error($e->getMessage());
        }

        return $this->json([
            'property_id' => $report['property_id'],
            'start_date' => $report['start_date'],
            'end_date' => $report['end_date'],
            'totals' => $report['rows'][0] ?? null,
            'note' => $report['rows'] ? null : 'Google returned no data for this period.',
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'days' => $schema->integer()->description('Number of days, ending yesterday (default 28)'),
            'start_date' => $schema->string()->description('YYYY-MM-DD; use instead of days'),
            'end_date' => $schema->string()->description('YYYY-MM-DD (default yesterday)'),
        ];
    }
}
