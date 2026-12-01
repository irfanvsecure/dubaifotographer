<?php

namespace App\Support\Google;

use Illuminate\Support\Carbon;

/** A report date range: start_date and end_date, or the last N days. */
class Period
{
    /** Validation rules for the date inputs of the report tools */
    public const RULES = [
        'days' => 'nullable|integer|min:1|max:480',
        'start_date' => 'nullable|date_format:Y-m-d',
        'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
    ];

    /**
     * @param  int  $lag  days back the range ends when no end_date is given (the data is not complete before then)
     * @return array{0: string, 1: string} first and last day, Y-m-d
     */
    public static function resolve(array $input, int $lag, int $defaultDays = 28): array
    {
        $end = isset($input['end_date']) ? Carbon::parse($input['end_date']) : Carbon::today()->subDays($lag);
        $start = isset($input['start_date'])
            ? Carbon::parse($input['start_date'])
            : $end->copy()->subDays(($input['days'] ?? $defaultDays) - 1);

        if ($start->gt($end)) {
            throw new GoogleException("start_date {$start->toDateString()} is after the last day with complete data ({$end->toDateString()}). Give an end_date too.");
        }

        return [$start->toDateString(), $end->toDateString()];
    }
}
