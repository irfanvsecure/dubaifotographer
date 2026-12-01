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
#[Description('A Google Analytics 4 report: "daily" (totals per day), "channels" (traffic acquisition by channel group), "sources" (by source / medium), "pages" (page views per path) or "events" (counts per event). Default: the last 28 full days.')]
class GetAnalyticsReport extends SiteTool
{
    public function handle(Request $request, Analytics $analytics): Response
    {
        $data = $request->validate([
            'report' => 'required|in:daily,channels,sources,pages,events',
            'limit' => 'nullable|integer|min:1|max:500',
        ] + Period::RULES);

        try {
            [$start, $end] = Period::resolve($data, lag: 1);
            // a daily report has one row per day, so it is not cut at the top-rows default
            $limit = $data['limit'] ?? ($data['report'] === 'daily' ? 500 : 25);

            return $this->json($analytics->report($data['report'], $start, $end, $limit));
        } catch (GoogleException $e) {
            return Response::error($e->getMessage());
        }
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'report' => $schema->string()->enum(['daily', 'channels', 'sources', 'pages', 'events'])->required()->description('Which report'),
            'days' => $schema->integer()->description('Number of days, ending yesterday (default 28)'),
            'start_date' => $schema->string()->description('YYYY-MM-DD; use instead of days'),
            'end_date' => $schema->string()->description('YYYY-MM-DD (default yesterday)'),
            'limit' => $schema->integer()->description('Max rows (default 25; 500 for daily)'),
        ];
    }
}
