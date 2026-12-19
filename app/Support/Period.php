<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;

final class Period
{
    public const MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public const SHORT_MONTHS = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    public function __construct(
        public readonly string $mode,
        public readonly int $month,
        public readonly int $year,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $mode = $request->query('period') === 'yearly' ? 'yearly' : 'monthly';
        $month = (int) $request->query('month', now()->month);
        $year = (int) $request->query('year', now()->year);

        return new self(
            $mode,
            max(1, min(12, $month ?: now()->month)),
            max(2000, min(2100, $year ?: now()->year)),
        );
    }

    public static function month(int $month, int $year): self
    {
        return new self('monthly', max(1, min(12, $month)), $year);
    }

    public static function year(int $year): self
    {
        return new self('yearly', 1, $year);
    }

    public function isYearly(): bool
    {
        return $this->mode === 'yearly';
    }

    public function start(): CarbonImmutable
    {
        return $this->isYearly()
            ? CarbonImmutable::create($this->year, 1, 1)->startOfDay()
            : CarbonImmutable::create($this->year, $this->month, 1)->startOfDay();
    }

    public function end(): CarbonImmutable
    {
        return $this->isYearly()
            ? CarbonImmutable::create($this->year, 12, 31)->endOfDay()
            : CarbonImmutable::create($this->year, $this->month, 1)->endOfMonth()->endOfDay();
    }

    /**
     * Date-only bounds matching the "Y-m-d" date columns.
     */
    public function startBound(): string
    {
        return $this->start()->toDateString();
    }

    public function endBound(): string
    {
        return $this->end()->toDateString();
    }

    public function label(): string
    {
        return $this->isYearly()
            ? "Tahun {$this->year}"
            : self::MONTHS[$this->month].' '.$this->year;
    }

    public function shortLabel(): string
    {
        return $this->isYearly()
            ? (string) $this->year
            : self::SHORT_MONTHS[$this->month].' '.$this->year;
    }

    /**
     * @return array<int, array{key: int, label: string}>
     */
    public function buckets(): array
    {
        if ($this->isYearly()) {
            return array_map(
                fn (int $month): array => ['key' => $month, 'label' => self::SHORT_MONTHS[$month]],
                range(1, 12),
            );
        }

        $days = CarbonImmutable::create($this->year, $this->month, 1)->daysInMonth;

        return array_map(
            fn (int $day): array => ['key' => $day, 'label' => (string) $day],
            range(1, $days),
        );
    }

    public function bucketKey(CarbonInterface|string $date): int
    {
        $carbon = $date instanceof CarbonInterface ? $date : CarbonImmutable::parse($date);

        return $this->isYearly() ? (int) $carbon->month : (int) $carbon->day;
    }

    /**
     * @return array{mode: string, month: int, year: int, label: string}
     */
    public function toArray(): array
    {
        return [
            'mode' => $this->mode,
            'month' => $this->month,
            'year' => $this->year,
            'label' => $this->label(),
        ];
    }
}
