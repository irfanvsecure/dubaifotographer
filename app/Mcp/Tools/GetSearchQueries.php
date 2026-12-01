<?php

namespace App\Mcp\Tools;

use App\Support\Google\GoogleException;
use App\Support\Google\Period;
use App\Support\Google\SearchConsole;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Google Search Console performance: clicks, impressions, CTR (0 to 1) and average position, as totals and top rows by search query (default), page, date, country or device. Default: 28 days ending 3 days ago, because newer data is not complete.')]
class GetSearchQueries extends SiteTool
{
    public function handle(Request $request, SearchConsole $searchConsole): Response
    {
        $data = $request->validate([
            'dimension' => 'nullable|in:'.implode(',', SearchConsole::DIMENSIONS),
            'limit' => 'nullable|integer|min:1|max:1000',
        ] + Period::RULES);

        try {
            [$start, $end] = Period::resolve($data, lag: 3);
            $dimension = $data['dimension'] ?? 'query';
            $limit = $data['limit'] ?? ($dimension === 'date' ? 500 : 25);

            return $this->json($searchConsole->performance($dimension, $start, $end, $limit));
        } catch (GoogleException $e) {
            return Response::error($e->getMessage());
        }
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'dimension' => $schema->string()->enum(SearchConsole::DIMENSIONS)->description('Group rows by (default query)'),
            'days' => $schema->integer()->description('Number of days (default 28)'),
            'start_date' => $schema->string()->description('YYYY-MM-DD; use instead of days'),
            'end_date' => $schema->string()->description('YYYY-MM-DD (default 3 days ago)'),
            'limit' => $schema->integer()->description('Max rows (default 25; 500 for date)'),
        ];
    }
}
