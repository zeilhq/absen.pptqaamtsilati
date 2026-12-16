<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class ProductivityController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const RANGES = [
        'this_week' => 'This week',
        'last_week' => 'Last week',
        'this_month' => 'This month',
        'last_month' => 'Last month',
        'last_90_days' => 'Last 90 days',
    ];

    /**
     * @var array<string, string>
     */
    private const TEAM_HUES = [
        'Design' => 'peach',
        'Engineering' => 'sky',
        'Product' => 'teal',
        'Marketing' => 'sand',
        'Operations' => 'slate',
    ];

    /**
     * Show the productivity report for the selected range and team.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $rangeKey = (string) $request->query('range', 'this_month');
        if (! array_key_exists($rangeKey, self::RANGES)) {
            $rangeKey = 'this_month';
        }

        [$from, $to] = $this->range($rangeKey);

        $teams = User::query()
            ->whereNotNull('team')
            ->distinct()
            ->orderBy('team')
            ->pluck('team');

        $team = (string) $request->query('team', 'all');
        if ($team !== 'all' && ! $teams->contains($team)) {
            $team = 'all';
        }

        $entries = TimeEntry::query()
            ->with('user:id,name,team,job_title')
            ->whereBetween('date', [$from->startOfDay()->toDateTimeString(), $to->endOfDay()->toDateTimeString()])
            ->when(! $user->isAdmin(), fn ($query) => $query->where('user_id', $user->id))
            ->when($team !== 'all', fn ($query) => $query->whereHas(
                'user',
                fn ($userQuery) => $userQuery->where('team', $team),
            ))
            ->get();

        $productive = (int) $entries->sum('productive_minutes');
        $idle = (int) $entries->sum('idle_minutes');
        $offline = (int) $entries->sum('offline_minutes');
        $tracked = max($productive + $idle + $offline, 1);

        $days = $entries
            ->groupBy(fn (TimeEntry $entry) => $entry->date->toDateString())
            ->map(function ($rows, string $date) {
                $productive = (int) $rows->sum('productive_minutes');
                $idle = (int) $rows->sum('idle_minutes');
                $worked = $productive + $idle;

                return [
                    'date' => $date,
                    'productive' => $worked > 0 ? round($productive / $worked * 100, 1) : 0,
                    'idle' => $worked > 0 ? round($idle / $worked * 100, 1) : 0,
                ];
            })
            ->filter(fn (array $day) => $day['productive'] + $day['idle'] > 0)
            ->sortBy('date')
            ->values();

        $people = $entries
            ->groupBy('user_id')
            ->map(function ($rows) {
                $entry = $rows->first();
                $productive = (int) $rows->sum('productive_minutes');
                $idle = (int) $rows->sum('idle_minutes');
                $worked = $productive + $idle;

                return [
                    'id' => $entry->user->id,
                    'name' => $entry->user->name,
                    'team' => $entry->user->team ?? 'Unassigned',
                    'job_title' => $entry->user->job_title ?? 'Team member',
                    'share' => $worked > 0 ? round($idle / $worked, 3) : 0,
                    'worked_minutes' => $worked,
                ];
            })
            ->filter(fn (array $person) => $person['worked_minutes'] > 0)
            ->values();

        $teamHours = $entries
            ->groupBy(fn (TimeEntry $entry) => $entry->user->team ?? 'Unassigned')
            ->map(fn ($rows, string $name) => [
                'name' => $name,
                'people' => $rows->pluck('user_id')->unique()->count(),
                'hours' => round((int) $rows->sum('productive_minutes') / 60, 1),
                'hue' => self::TEAM_HUES[$name] ?? 'slate',
            ])
            ->sortByDesc('hours')
            ->values();

        return Inertia::render('reports/productivity', [
            'range' => [
                'key' => $rangeKey,
                'label' => self::RANGES[$rangeKey],
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'sub' => $from->format('j M'),
            ],
            'options' => [
                'ranges' => self::RANGES,
            ],
            'team' => $team,
            'teams' => $teams,
            'totals' => [
                'productive' => round($productive / 60, 1),
                'idle' => round($idle / 60, 1),
                'offline' => round($offline / 60, 1),
                'share' => [
                    'productive' => round($productive / $tracked * 100, 1),
                    'idle' => round($idle / $tracked * 100, 1),
                    'offline' => round($offline / $tracked * 100, 1),
                ],
            ],
            'days' => $days,
            'mostIdle' => $people->sortByDesc('share')->take(5)->values(),
            'leastIdle' => $people->sortBy('share')->take(5)->values(),
            'teamHours' => $teamHours,
        ]);
    }

    /**
     * Resolve the selected range into a start and end date.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function range(string $key): array
    {
        $now = now();

        return match ($key) {
            'this_week' => [$now->copy()->startOfWeek(), $now->copy()->endOfDay()],
            'last_week' => [$now->copy()->subWeek()->startOfWeek(), $now->copy()->subWeek()->endOfWeek()],
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            'last_90_days' => [$now->copy()->subDays(89)->startOfDay(), $now->copy()->endOfDay()],
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
        };
    }
}
