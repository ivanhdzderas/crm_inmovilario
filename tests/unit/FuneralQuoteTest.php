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

    /**
     * Cifras de la lista oficial Memorial La Cantera (22-may-2026): la fórmula debe cuadrar al centavo.
     *
     * @return list<array{float,float,int,float,float,float,float}>
     */
    public static function officialListProvider(): array
    {
        // lista, enganche, meses, tasa, financiamiento, precio total, mensualidad
        return [
            'cripta 4 · 12m'    => [73990, 4000, 12, 1.25, 10498.50, 84488.50, 6707.38],
            'cripta 4 · 36m'    => [73990, 2000, 36, 1.25, 32395.50, 106385.50, 2899.60],
            'cripta 3 · 18m'    => [55700, 3000, 18, 1.25, 11857.50, 67557.50, 3586.53],
            'cripta 2 · 24m'    => [44300, 1750, 24, 1.25, 12765.00, 57065.00, 2304.79],
            'nicho premier · 18m' => [45540, 3300, 18, 0, 0.0, 45540.00, 2346.67],
            'nicho excel · 36m' => [39990, 1450, 36, 0, 0.0, 39990.00, 1070.56],
            'cremación · 12m'   => [12550, 4330, 12, 1.25, 1233.00, 13783.00, 787.75],
            'cremación · 36m'   => [12550, 1450, 36, 1.25, 4995.00, 17545.00, 447.08],
        ];
    }

    /**
     * @dataProvider officialListProvider
     */
    public function testRatedMatchesOfficialList(float $list, float $eng, int $months, float $rate, float $fin, float $total, float $monthly): void
    {
        $r = FuneralQuote::rated($list, $eng, $months, $rate);

        $this->assertSame($fin, $r['financing']);
        $this->assertSame($total, $r['total']);
        $this->assertSame($monthly, $r['mensualidad']);
        $this->assertSame(round($list - $eng, 2), $r['saldo']);
    }

    public function testRatedPlanTotalUsesFinancedNotRoundedMonthly(): void
    {
        $r = FuneralQuote::rated(12550, 1450, 36, 1.25);
        $p = FuneralQuote::plan(['enganche' => 1450, 'mensualidad' => $r['mensualidad'], 'months' => 36, 'financed' => $r['financed']], 12550, 12550);

        $this->assertSame(17545.0, $p['total']);   // no 17,544.88 (447.08 × 36 + 1,450)
        $rows = FuneralQuote::schedule($p, '2026-01-15', 'Mensual');
        $this->assertSame(16095.0, round(array_sum(array_column($rows, 'amount')) - 1450, 2));
    }
}
