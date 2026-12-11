<?php
/**
 * Cotización funeraria: tarjeta descargable como imagen (para WhatsApp) + calendario de cobranza.
 *
 * @var array  $product  @var float $listPrice  @var float $cashPrice  @var array $plans
 * @var int    $planId   @var string $client    @var string $freq      @var array $schedule
 */
$money = static fn ($n) => '$' . number_format((float) $n, 2);
$moneyShort = static fn ($n) => '$' . number_format((float) $n, fmod((float) $n, 1.0) === 0.0 ? 0 : 2);
$fecha = static function (string $ymd): string {
    $meses = ['', 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    [$y, $m, $d] = array_map('intval', explode('-', $ymd));

    return sprintf('%02d %s %d', $d, $meses[$m], $y);
};
$discount  = (float) ($product['cash_discount_pct'] ?? 0);
$freeDays  = (int) ($product['penalty_free_days'] ?? 11);
$penalty   = $product['early_use_penalty_pct'];
$sel       = $plans[$planId] ?? null;
$rate      = $product['monthly_rate_pct'] ?? null;
$bonusM    = (int) ($product['interest_bonus_months'] ?? 0);
$pctTxt    = static fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.') . '%';
$wa        = sitio('site_whatsapp');
$fileBase  = 'cotizacion-' . url_title((string) $product['clave'] . ' ' . ($client ?: ''), '-', true);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Cotización · <?= esc($product['name']) ?></title>
    <link rel="icon" type="image/png" href="<?= base_url('assets/img/logo-pacific-simbolo.png') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>
        :root { --navy: #0F2D46; --navy-2: #1F4E6B; --gold: #CFA75B; --gold-d: #A67C2E; --ink: #111827; --muted: #6B7280; }
        body { background: #E9EEF3; color: var(--ink); }
        .toolbar { background: #fff; border-bottom: 1px solid #dde3ea; position: sticky; top: 0; z-index: 10; }
        .sheet { width: 820px; max-width: 100%; margin: 24px auto; background: #fff; border-radius: 14px; overflow: hidden; box-shadow: 0 12px 30px rgba(15, 45, 70, .15); }
        .sheet-head { background: linear-gradient(135deg, var(--navy), var(--navy-2)); color: #fff; padding: 18px 32px; display: flex; justify-content: space-between; align-items: center; gap: 16px; }
        .sheet-head img { height: 84px; }
        .sheet-head .kind { color: var(--gold); letter-spacing: .14em; font-size: 12px; font-weight: 700; text-transform: uppercase; }
        .sheet-head h1 { font-size: 22px; margin: 2px 0 0; font-weight: 700; }
        .sheet-body { padding: 26px 32px 18px; }
        .meta { display: flex; justify-content: space-between; gap: 16px; font-size: 14px; color: var(--muted); border-bottom: 1px solid #edf0f4; padding-bottom: 14px; margin-bottom: 18px; }
        .meta strong { color: var(--ink); }
        .product-name { font-size: 24px; font-weight: 700; color: var(--navy); margin: 0; }
        .product-sub { color: var(--muted); font-size: 14px; margin-bottom: 18px; }
        .price-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 22px; }
        .price-box { border: 1px solid #e3e8ee; border-radius: 12px; padding: 14px 18px; }
        .price-box .lbl { font-size: 12px; text-transform: uppercase; letter-spacing: .08em; color: var(--muted); font-weight: 600; }
        .price-box .val { font-size: 28px; font-weight: 800; color: var(--navy); line-height: 1.2; }
        .price-box.cash { border-color: var(--gold); background: #FFFAF0; }
        .price-box.cash .val { color: var(--gold-d); }
        .price-box .note { font-size: 13px; color: var(--muted); }
        .section-title { font-size: 13px; text-transform: uppercase; letter-spacing: .1em; color: var(--navy-2); font-weight: 700; margin: 0 0 8px; }
        table.plans { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 14px; }
        table.plans th { background: #F3F6F9; color: var(--navy); font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; padding: 9px 10px; text-align: right; }
        table.plans th:first-child, table.plans td:first-child { text-align: left; }
        table.plans td { padding: 10px; border-bottom: 1px solid #eef1f5; text-align: right; white-space: nowrap; }
        table.plans tr.sel td { background: #FFF7E6; font-weight: 600; }
        table.plans tr.sel td:first-child { box-shadow: inset 4px 0 0 var(--gold); }
        .tag { display: inline-block; background: var(--gold); color: #fff; font-size: 10px; font-weight: 700; padding: 2px 6px; border-radius: 4px; margin-left: 6px; vertical-align: middle; }
        .interest { color: #B45309; }
        .rules { background: #F7F9FB; border-radius: 10px; padding: 12px 16px; margin-top: 20px; font-size: 13px; color: #374151; }
        .rules ul { margin: 0; padding-left: 18px; }
        .sheet-foot { border-top: 1px solid #edf0f4; padding: 14px 32px 20px; display: flex; justify-content: space-between; gap: 12px; font-size: 13px; color: var(--muted); }
        .sheet-foot strong { color: var(--navy); }
        table.sched { width: 100%; font-size: 13.5px; }
        table.sched th { background: #F3F6F9; color: var(--navy); font-size: 12px; text-transform: uppercase; padding: 8px 10px; }
        table.sched td { padding: 7px 10px; border-bottom: 1px solid #eef1f5; }
        table.sched td.num, table.sched th.num { text-align: right; white-space: nowrap; }
        table.sched .box { display: inline-block; width: 16px; height: 16px; border: 1.5px solid #9CA3AF; border-radius: 3px; }
        table.sched tr.eng td { background: #FFF7E6; font-weight: 600; }
        @media print {
            body { background: #fff; }
            .toolbar, .no-print { display: none !important; }
            .sheet { box-shadow: none; margin: 0 auto; border-radius: 0; width: 100%; }
            .sheet + .sheet { page-break-before: always; }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>

<form class="toolbar py-2 px-3" method="get">
    <?php if ($interestId): ?><input type="hidden" name="interes" value="<?= (int) $interestId ?>"><?php endif; ?>
    <div class="d-flex flex-wrap align-items-end gap-2" style="max-width: 1100px; margin: 0 auto;">
        <div>
            <label class="form-label small mb-0">Cliente</label>
            <input type="text" name="cliente" class="form-control form-control-sm" value="<?= esc($client) ?>" placeholder="Nombre (opcional)" style="width: 210px;">
        </div>
        <div>
            <label class="form-label small mb-0">Plan para el calendario</label>
            <select name="plan" class="form-select form-select-sm">
                <?php foreach ($plans as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $p['id'] === $planId ? 'selected' : '' ?>><?= esc($p['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label small mb-0">Cobro</label>
            <select name="frecuencia" class="form-select form-select-sm">
                <?php foreach ($frequencies as $f): ?>
                    <option <?= $f === $freq ? 'selected' : '' ?>><?= $f ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label small mb-0">Fecha de compra</label>
            <input type="date" name="inicio" class="form-control form-control-sm" value="<?= esc($start) ?>">
        </div>
        <button class="btn btn-sm btn-primary"><i class="fa fa-rotate"></i> Actualizar</button>
        <div class="ms-auto d-flex gap-2">
            <button type="button" class="btn btn-sm btn-warning" data-shot="#quoteCard" data-name="<?= esc($fileBase) ?>"><i class="fa fa-image"></i> Imagen de cotización</button>
            <?php if ($schedule): ?>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-shot="#scheduleCard" data-name="<?= esc($fileBase) ?>-pagos"><i class="fa fa-image"></i> Imagen de pagos</button>
            <?php endif; ?>
            <button type="button" class="btn btn-sm btn-outline-dark" onclick="window.print()"><i class="fa fa-print"></i> Imprimir / PDF</button>
        </div>
    </div>
</form>

<!-- ====== Tarjeta de cotización (se descarga como imagen) ====== -->
<div class="sheet" id="quoteCard">
    <div class="sheet-head">
        <div>
            <div class="kind">Previsión funeraria</div>
            <h1>Cotización</h1>
        </div>
        <img src="<?= base_url('assets/img/logo-pacific-claro.png') ?>" alt="<?= esc(sitio('site_name')) ?>">
    </div>
    <div class="sheet-body">
        <div class="meta">
            <span><?= $client !== '' ? 'Para: <strong>' . esc($client) . '</strong>' : 'Cotización informativa' ?></span>
            <span>Fecha: <strong><?= $fecha(date('Y-m-d')) ?></strong></span>
        </div>

        <h2 class="product-name"><?= esc($product['name']) ?></h2>
        <div class="product-sub">
            <?= esc($product['location_name']) ?> · <?= esc($product['home_name']) ?><?= ! empty($product['type_name']) ? ' · ' . esc($product['type_name']) : '' ?>
            · Clave <?= esc($product['clave']) ?>
        </div>

        <div class="price-row">
            <div class="price-box">
                <div class="lbl">Precio de lista</div>
                <div class="val"><?= $moneyShort($listPrice) ?></div>
                <div class="note">Precio del paquete sin financiamiento.</div>
            </div>
            <div class="price-box cash">
                <div class="lbl">De contado<?= $discount > 0 ? ' · ' . rtrim(rtrim(number_format($discount, 2), '0'), '.') . '% de descuento' : '' ?></div>
                <div class="val"><?= $moneyShort($cashPrice) ?></div>
                <div class="note"><?= $discount > 0 ? 'Ahorras ' . $moneyShort($listPrice - $cashPrice) . ' pagando en una sola exhibición.' : 'Pago en una sola exhibición.' ?></div>
            </div>
        </div>

        <?php if ($plans): ?>
            <p class="section-title">Planes a plazos<?= $rate !== null ? ' · financiamiento ' . ((float) $rate > 0 ? $pctTxt($rate) . ' mensual' : 'sin intereses') : '' ?></p>
            <table class="plans">
                <thead>
                    <tr><th>Plan</th><th>Enganche</th><th>Mensualidad</th><th>Plazo</th><th>Total a pagar</th><th>Interés</th></tr>
                </thead>
                <tbody>
                <?php foreach ($plans as $p): ?>
                    <tr class="<?= $p['id'] === $planId && count($plans) > 1 ? 'sel' : '' ?>">
                        <td><?= esc($p['name']) ?><?= $bonusM && $p['months'] === $bonusM && $p['interest'] > 0 ? '<span class="tag">Bonificable</span>' : '' ?></td>
                        <td><?= $money($p['enganche']) ?></td>
                        <td><?= $money($p['mensualidad']) ?></td>
                        <td><?= $p['months'] ?> meses</td>
                        <td><strong><?= $money($p['total']) ?></strong></td>
                        <td class="interest"><?= $p['interest'] > 0 ? $money($p['interest']) . ' <small>(' . $p['interest_pct'] . '%)</small>' : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <p class="small text-muted mt-2 mb-0">
                Total a pagar = enganche + mensualidad × meses. Interés = lo que se paga por encima del precio de lista.
                <?php if ($sel && $sel['vs_cash'] > 0): ?>
                    Con <?= esc($sel['name']) ?> pagas <?= $money($sel['vs_cash']) ?> más que de contado.
                <?php endif; ?>
            </p>
        <?php endif; ?>

        <div class="rules">
            <p class="section-title mb-1">Condiciones</p>
            <ul>
                <li>
                    Si el paquete se utiliza <strong>después de <?= $freeDays ?> días</strong> de la compra, no hay penalización.
                    Antes de ese plazo aplica una penalización<?= $penalty !== null ? ' del <strong>' . rtrim(rtrim(number_format((float) $penalty, 2), '0'), '.') . '%</strong> sobre el precio del paquete' : '' ?>.
                </li>
                <?php if ($bonusM && $rate !== null && (float) $rate > 0): ?>
                    <li>En el plan a <strong><?= $bonusM ?> meses</strong> se bonifican los intereses al final del plazo, siempre y cuando se cubran puntualmente todas las mensualidades.</li>
                <?php endif; ?>
                <?php if ($discount > 0): ?>
                    <li>El <?= $pctTxt($discount) ?> de descuento aplica en pago de contado riguroso (una sola exhibición).</li>
                <?php endif; ?>
                <?php foreach ($rules as $r): ?>
                    <li><?= esc($r) ?></li>
                <?php endforeach; ?>
                <li>Precios sujetos a cambio sin previo aviso.</li>
            </ul>
        </div>
    </div>
    <div class="sheet-foot">
        <span><?= $advisor !== '' ? 'Te atiende: <strong>' . esc($advisor) . '</strong>' : esc(sitio('site_name')) ?></span>
        <span><?= $wa ? '<i class="fa-brands fa-whatsapp"></i> <strong>' . esc($wa) . '</strong>' : esc(sitio('site_tagline')) ?></span>
    </div>
</div>

<!-- ====== Calendario de pagos (cobranza) ====== -->
<?php if ($sel && $schedule): ?>
<div class="sheet" id="scheduleCard">
    <div class="sheet-head">
        <div>
            <div class="kind">Calendario de pagos</div>
            <h1><?= esc($sel['name']) ?> · cobro <?= mb_strtolower($freq) ?></h1>
        </div>
        <img src="<?= base_url('assets/img/logo-pacific-claro.png') ?>" alt="">
    </div>
    <div class="sheet-body">
        <div class="meta">
            <span><?= $client !== '' ? 'Cliente: <strong>' . esc($client) . '</strong>' : 'Cliente: ____________________' ?></span>
            <span><?= esc($product['name']) ?> (<?= esc($product['clave']) ?>)</span>
        </div>
        <div class="d-flex flex-wrap gap-4 mb-3 small">
            <span>Compra: <strong><?= $fecha($start) ?></strong></span>
            <span>Enganche: <strong><?= $money($sel['enganche']) ?></strong></span>
            <span>Pago <?= mb_strtolower($freq) === 'mensual' || $freq === 'Fin de mes' ? 'mensual' : mb_strtolower($freq) ?>: <strong><?= $money($perPayment) ?></strong></span>
            <span>Pagos: <strong><?= count($schedule) - ($sel['enganche'] > 0 ? 1 : 0) ?></strong></span>
            <span>Total: <strong><?= $money($sel['total']) ?></strong></span>
            <span>Sin penalización desde: <strong><?= $fecha(date('Y-m-d', strtotime($start . ' +' . $freeDays . ' days'))) ?></strong></span>
        </div>
        <table class="sched">
            <thead><tr><th>#</th><th>Fecha límite</th><th>Concepto</th><th class="num">Monto</th><th class="num">Saldo</th><th>Pagado</th><th>Recibo / firma</th></tr></thead>
            <tbody>
            <?php foreach ($schedule as $row): ?>
                <tr class="<?= $row['n'] === 0 ? 'eng' : '' ?>">
                    <td><?= $row['n'] ?: '—' ?></td>
                    <td><?= $fecha($row['date']) ?></td>
                    <td><?= esc($row['label']) ?></td>
                    <td class="num"><?= $money($row['amount']) ?></td>
                    <td class="num"><?= $money($row['balance']) ?></td>
                    <td><span class="box"></span></td>
                    <td style="min-width: 120px;"></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="sheet-foot">
        <span><?= esc(sitio('site_name')) ?></span>
        <span><?= $wa ? '<i class="fa-brands fa-whatsapp"></i> <strong>' . esc($wa) . '</strong>' : '' ?></span>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script>
document.querySelectorAll('[data-shot]').forEach(btn => btn.addEventListener('click', async () => {
    const el = document.querySelector(btn.dataset.shot);
    const old = btn.innerHTML;
    btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Generando...';
    try {
        const canvas = await html2canvas(el, { scale: 2, backgroundColor: '#ffffff', useCORS: true });
        const a = document.createElement('a');
        a.download = btn.dataset.name + '.png';
        a.href = canvas.toDataURL('image/png');
        a.click();
    } catch (e) {
        alert('No se pudo generar la imagen: ' + e.message);
    } finally {
        btn.disabled = false; btn.innerHTML = old;
    }
}));
</script>
</body>
</html>
