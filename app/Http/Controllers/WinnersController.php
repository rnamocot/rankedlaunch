<?php

namespace App\Http\Controllers;

use App\Services\Awards;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Award winners of the most recent finished day, week, month and year. */
class WinnersController extends Controller
{
    public function __invoke(Request $request, Awards $awards): View
    {
        $periods = [
            'day' => ['Yesterday', today()->subDay()],
            'week' => ['Last week', today()->subWeek()],
            'month' => ['Last month', today()->subMonthNoOverflow()],
            'year' => ['Last year', today()->subYear()],
        ];

        $sections = collect($periods)->map(function (array $period, string $key) use ($awards): array {
            [$label, $date] = $period;
            [$from, $to] = $awards->bounds($key, $date);

            return [
                'key' => $key,
                'label' => $label,
                'range' => $this->rangeLabel($key, $from, $to),
                'winners' => $awards->winners($key, $date),
            ];
        })->filter(fn (array $section) => $section['winners']->isNotEmpty())->values();

        return view('winners', ['sections' => $sections, 'awards' => $awards]);
    }

    private function rangeLabel(string $period, Carbon $from, Carbon $to): string
    {
        return match ($period) {
            'day' => $from->format('l, M j'),
            'week' => $from->format('M j').' – '.$to->format($from->isSameMonth($to) ? 'j' : 'M j'),
            'month' => $from->format('F Y'),
            default => $from->format('Y'),
        };
    }
}
