<?php

namespace Tests\Unit;

use App\Libraries\FuneralQuote;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class FuneralQuoteTest extends CIUnitTestCase
{
    public function testCashPriceAppliesDiscount(): void
    {
        $this->assertSame(45000.0, FuneralQuote::cashPrice(50000, 10));
        $this->assertSame(50000.0, FuneralQuote::cashPrice(50000, null));
        $this->assertSame(0.0, FuneralQuote::cashPrice(50000, 150));
    }

    public function testPlanTotalsAndInterest(): void
    {
        $p = FuneralQuote::plan(['enganche' => 5000, 'mensualidad' => 2500, 'months' => 24], 50000, 45000);

        $this->assertSame(65000.0, $p['total']);
        $this->assertSame(60000.0, $p['financed']);
        $this->assertSame(15000.0, $p['interest']);
        $this->assertSame(30.0, $p['interest_pct']);
        $this->assertSame(20000.0, $p['vs_cash']);
    }

    public function testMonthlyScheduleSumsExactly(): void
    {
        $rows = FuneralQuote::schedule(['enganche' => 1000, 'mensualidad' => 333.33, 'months' => 3], '2026-01-31', 'Mensual');

        $this->assertCount(4, $rows);
        $this->assertSame('Enganche', $rows[0]['label']);
        $this->assertSame('2026-02-28', $rows[1]['date']);   // no se desborda a marzo
        $this->assertSame('2026-03-31', $rows[2]['date']);
        $this->assertSame(1999.99, round(array_sum(array_column($rows, 'amount')), 2));
        $this->assertSame(0.0, end($rows)['balance']);
    }

    public function testWeeklyScheduleSplitsMonth(): void
    {
        $rows = FuneralQuote::schedule(['enganche' => 0, 'mensualidad' => 1000, 'months' => 2], '2026-01-01', 'Semanal');

        $this->assertCount(8, $rows);
        $this->assertSame(250.0, $rows[0]['amount']);
        $this->assertSame('2026-01-08', $rows[0]['date']);
        $this->assertSame(2000.0, round(array_sum(array_column($rows, 'amount')), 2));
    }

    public function testPenaltyWindow(): void
    {
        $w = FuneralQuote::penaltyWindow('2026-11-20 10:00:00', 11, '2026-11-25');
        $this->assertSame('2026-12-01', $w['free_from']);
        $this->assertTrue($w['in_penalty']);
        $this->assertSame(6, $w['days_left']);

        $w = FuneralQuote::penaltyWindow('2026-11-01', 11, '2026-11-12');
        $this->assertFalse($w['in_penalty']);
        $this->assertSame(0, $w['days_left']);
    }
}
