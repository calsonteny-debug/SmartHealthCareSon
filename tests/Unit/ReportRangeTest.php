<?php

namespace Tests\Unit;

use App\Services\ReportService;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class ReportRangeTest extends TestCase
{
    public function test_default_range_is_last_seven_days(): void
    {
        [$from, $to] = ReportService::range(null, null);
        $this->assertTrue($to->isSameDay(Carbon::today()));
        $this->assertTrue($from->isSameDay(Carbon::today()->subDays(6)));
        $this->assertSame('23:59:59', $to->format('H:i:s'));
        $this->assertSame('00:00:00', $from->format('H:i:s'));
    }

    public function test_reversed_dates_are_swapped(): void
    {
        [$from, $to] = ReportService::range('2026-12-10', '2026-12-01');
        $this->assertSame('2026-12-01', $from->toDateString());
        $this->assertSame('2026-12-10', $to->toDateString());
    }

    public function test_invalid_input_falls_back_to_defaults(): void
    {
        [$from, $to] = ReportService::range('bukan-tanggal', '2026-12-08');
        $this->assertSame('2026-12-08', $to->toDateString());
        $this->assertSame('2026-12-02', $from->toDateString());
    }

    public function test_range_is_clamped_to_one_year(): void
    {
        [$from, $to] = ReportService::range('2000-01-01', '2026-12-08');
        $this->assertSame('2026-12-08', $to->toDateString());
        $this->assertSame(Carbon::parse('2026-12-08')->subDays(ReportService::MAX_DAYS)->toDateString(), $from->toDateString());
    }
}
