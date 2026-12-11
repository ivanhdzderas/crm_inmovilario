<?php

namespace App\Libraries;

/**
 * Cálculos puros del cotizador funerario (sin base de datos, probados en tests/unit/FuneralQuoteTest.php).
 */
class FuneralQuote
{
    /** Precio de contado: precio de lista menos el descuento de contado. */
    public static function cashPrice(float $listPrice, ?float $discountPct): float
    {
        $pct = max(0.0, min(100.0, (float) $discountPct));

        return round($listPrice * (1 - $pct / 100), 2);
    }

    /**
     * Plan con tasa mensual, como la lista oficial: interés simple sobre el saldo.
     *   saldo = lista − enganche; financiamiento = saldo × tasa × meses;
     *   mensualidad = (saldo + financiamiento) / meses; precio total = lista + financiamiento.
     *
     * @return array{saldo:float,financing:float,financed:float,total:float,mensualidad:float}
     */
    public static function rated(float $listPrice, float $enganche, int $months, float $ratePct): array
    {
        $months    = max(1, $months);
        $saldo     = round(max(0.0, $listPrice - $enganche), 2);
        $financing = self::money($saldo * $ratePct / 100 * $months);
        $financed  = round($saldo + $financing, 2);

        return [
            'saldo'       => $saldo,
            'financing'   => $financing,
            'financed'    => $financed,
            'total'       => round($listPrice + $financing, 2),
            'mensualidad' => self::money($financed / $months),
        ];
    }

    /** Redondeo a centavos con medios hacia arriba (6,707.375 → 6,707.38), inmune al error de flotante. */
    private static function money(float $n): float
    {
        return round(round($n, 6), 2);
    }

    /**
     * Resumen de un plan: total que se paga, interés contra el precio de lista y sobrecosto contra contado.
     * Si el plan trae 'financed' (planes con tasa), se usa en lugar de mensualidad × meses para cuadrar al centavo.
     *
     * @param array{enganche:mixed,mensualidad:mixed,months:mixed,financed?:mixed} $plan
     */
    public static function plan(array $plan, float $listPrice, float $cashPrice): array
    {
        $enganche    = round((float) $plan['enganche'], 2);
        $mensualidad = round((float) $plan['mensualidad'], 2);
        $months      = max(1, (int) $plan['months']);
        $financed    = isset($plan['financed']) ? round((float) $plan['financed'], 2) : round($mensualidad * $months, 2);
        $total       = round($enganche + $financed, 2);
        $interest    = round($total - $listPrice, 2);

        return [
            'enganche'      => $enganche,
            'mensualidad'   => $mensualidad,
            'months'        => $months,
            'financed'      => $financed,
            'total'         => $total,
            'interest'      => $interest,
            'interest_pct'  => $listPrice > 0 ? round($interest / $listPrice * 100, 1) : 0.0,
            'vs_cash'       => round($total - $cashPrice, 2),
        ];
    }

    /** Pagos por mes según la frecuencia de cobro del cliente. */
    public static function paymentsPerMonth(?string $frequency): int
    {
        return match ($frequency) {
            'Semanal'   => 4,
            'Quincenal' => 2,
            default     => 1,
        };
    }

    /**
     * Calendario de cobranza: enganche en la fecha de inicio y después los pagos periódicos.
     * El último pago absorbe el redondeo para que la suma sea exactamente mensualidad × meses.
     *
     * @return list<array{n:int,date:string,label:string,amount:float,balance:float}>
     */
    public static function schedule(array $plan, string $startDate, ?string $frequency = 'Mensual'): array
    {
        $enganche = round((float) $plan['enganche'], 2);
        $months   = max(1, (int) $plan['months']);
        $financed = isset($plan['financed']) ? round((float) $plan['financed'], 2) : round((float) $plan['mensualidad'] * $months, 2);
        $perMonth = self::paymentsPerMonth($frequency);
        $count    = $months * $perMonth;
        $amount   = round($financed / $count, 2);

        $start   = new \DateTimeImmutable($startDate);
        $balance = round($enganche + $financed, 2);
        $rows    = [];

        if ($enganche > 0) {
            $balance = round($balance - $enganche, 2);
            $rows[]  = ['n' => 0, 'date' => $start->format('Y-m-d'), 'label' => 'Enganche', 'amount' => $enganche, 'balance' => $balance];
        }

        for ($i = 1; $i <= $count; $i++) {
            $pay     = $i === $count ? $balance : $amount;
            $balance = round($balance - $pay, 2);
            $rows[]  = [
                'n'       => $i,
                'date'    => self::dueDate($start, $i, $frequency)->format('Y-m-d'),
                'label'   => 'Pago ' . $i . ' de ' . $count,
                'amount'  => round($pay, 2),
                'balance' => max(0.0, $balance),
            ];
        }

        return $rows;
    }

    private static function dueDate(\DateTimeImmutable $start, int $i, ?string $frequency): \DateTimeImmutable
    {
        return match ($frequency) {
            'Semanal'    => $start->modify('+' . (7 * $i) . ' days'),
            'Quincenal'  => $start->modify('+' . (15 * $i) . ' days'),
            'Fin de mes' => self::addMonths($start, $i)->modify('last day of this month'),
            default      => self::addMonths($start, $i),
        };
    }

    /** Suma meses sin desbordar (31 ene + 1 mes = 28/29 feb, no 3 mar). */
    private static function addMonths(\DateTimeImmutable $d, int $n): \DateTimeImmutable
    {
        $first = $d->modify('first day of this month')->modify('+' . $n . ' months');
        $day   = min((int) $d->format('j'), (int) $first->format('t'));

        return $first->setDate((int) $first->format('Y'), (int) $first->format('n'), $day);
    }

    /**
     * Regla de uso: antes de cumplir $freeDays desde la compra aplica penalización.
     *
     * @return array{free_from:string,in_penalty:bool,days_left:int}
     */
    public static function penaltyWindow(string $purchaseDate, int $freeDays, ?string $today = null): array
    {
        $purchase = new \DateTimeImmutable(substr($purchaseDate, 0, 10));
        $freeFrom = $purchase->modify('+' . max(0, $freeDays) . ' days');
        $now      = new \DateTimeImmutable($today ?? 'today');
        $left     = (int) $now->diff($freeFrom)->format('%r%a');

        return [
            'free_from'  => $freeFrom->format('Y-m-d'),
            'in_penalty' => $left > 0,
            'days_left'  => max(0, $left),
        ];
    }
}
