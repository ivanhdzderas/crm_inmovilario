<?php
/**
 * Lista de precios con el formato de la hoja oficial (por tipo y paquete: contado + plazos).
 *
 * @var list<array> $locations  @var int $locationId  @var array|null $location
 * @var array<string, list<array>> $groups  @var string $title
 */
$money  = static fn ($n) => '$' . number_format((float) $n, 2);
$pctTxt = static fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.') . '%';
$meses  = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$hoy    = (int) date('j') . ' de ' . $meses[(int) date('n')] . ' de ' . date('Y');

// Notas al pie: se juntan los descuentos y bonificaciones distintos de todos los paquetes
$discounts = $bonuses = [];
foreach ($groups as $items) {
    foreach ($items as $p) {
        if ((float) ($p['cash_discount_pct'] ?? 0) > 0) {
            $discounts[$pctTxt($p['cash_discount_pct'])] = true;
        }
        if ((int) ($p['interest_bonus_months'] ?? 0) > 0 && (float) ($p['monthly_rate_pct'] ?? 0) > 0) {
            $bonuses[(int) $p['interest_bonus_months']] = true;
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Lista de precios<?= $location ? ' · ' . esc($location['name']) : '' ?></title>
    <link rel="icon" type="image/png" href="<?= base_url('assets/img/logo-pacific-simbolo.png') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>
        :root { --navy: #0F2D46; --navy-2: #1F4E6B; --gold: #CFA75B; --gold-d: #A67C2E; --ink: #111827; --muted: #6B7280; }
        body { background: #E9EEF3; color: var(--ink); }
        .toolbar { background: #fff; border-bottom: 1px solid #dde3ea; position: sticky; top: 0; z-index: 10; }
        .sheet { width: 980px; max-width: 100%; margin: 24px auto; background: #fff; border-radius: 14px; overflow: hidden; box-shadow: 0 12px 30px rgba(15, 45, 70, .15); }
        .sheet-head { background: linear-gradient(135deg, var(--navy), var(--navy-2)); color: #fff; padding: 18px 32px; display: flex; justify-content: space-between; align-items: center; gap: 16px; }
        .sheet-head img { height: 72px; }
        .sheet-head .kind { color: var(--gold); letter-spacing: .14em; font-size: 12px; font-weight: 700; text-transform: uppercase; }
        .sheet-head h1 { font-size: 22px; margin: 2px 0 0; font-weight: 700; }
        .sheet-head .sub { font-size: 13px; opacity: .85; }
        .sheet-body { padding: 22px 32px 10px; }
        .group-title { background: var(--navy); color: #fff; display: inline-block; padding: 4px 14px; border-radius: 6px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; font-size: 13px; margin: 6px 0 12px; }
        .product { margin-bottom: 22px; break-inside: avoid; }
        .product-head { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; border-bottom: 2px solid var(--gold); padding-bottom: 4px; margin-bottom: 6px; }
        .product-head h2 { font-size: 17px; font-weight: 700; color: var(--navy); margin: 0; }
        .product-head .price { font-size: 17px; font-weight: 800; color: var(--navy); white-space: nowrap; }
        .product-head .rate { font-size: 12.5px; color: var(--muted); }
        table.pl { width: 100%; font-size: 13.5px; border-collapse: collapse; }
        table.pl th { background: #F3F6F9; color: var(--navy); font-size: 11.5px; text-transform: uppercase; letter-spacing: .03em; padding: 7px 8px; text-align: right; white-space: nowrap; }
        table.pl td { padding: 6px 8px; border-bottom: 1px solid #eef1f5; text-align: right; white-space: nowrap; }
        table.pl th:first-child, table.pl td:first-child { text-align: left; }
        table.pl tr.cash td { background: #FFFAF0; font-weight: 600; }
        table.pl td.monthly { font-weight: 700; color: var(--navy); }
        .tag { display: inline-block; background: var(--gold); color: #fff; font-size: 10px; font-weight: 700; padding: 1px 6px; border-radius: 4px; margin-left: 6px; vertical-align: middle; }
        .notes { background: #F7F9FB; border-radius: 10px; padding: 10px 16px; margin: 4px 0 18px; font-size: 13px; color: #374151; }
        .notes ul { margin: 0; padding-left: 18px; }
        .sheet-foot { border-top: 1px solid #edf0f4; padding: 12px 32px 18px; display: flex; justify-content: space-between; font-size: 12.5px; color: var(--muted); }
        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .sheet { box-shadow: none; margin: 0 auto; border-radius: 0; width: 100%; }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>

<form class="toolbar py-2 px-3" method="get">
    <div class="d-flex flex-wrap align-items-end gap-2" style="max-width: 1100px; margin: 0 auto;">
        <div>
            <label class="form-label small mb-0">Lugar</label>
            <select name="lugar" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php foreach ($locations as $l): ?>
                    <option value="<?= $l['id'] ?>" <?= (int) $l['id'] === $locationId ? 'selected' : '' ?>><?= esc($l['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label small mb-0">Leyenda (opcional)</label>
            <input type="text" name="titulo" class="form-control form-control-sm" value="<?= esc($title) ?>" placeholder="Ej. Lista autorizada 22 mayo 2026" style="width: 280px;">
        </div>
        <button class="btn btn-sm btn-primary"><i class="fa fa-rotate"></i> Actualizar</button>
        <div class="ms-auto d-flex gap-2">
            <?php if (session()->get('role_id') == 1): ?>
                <a href="<?= base_url('admin/funeral-products') ?>" class="btn btn-sm btn-outline-secondary"><i class="fa fa-pen"></i> Editar precios</a>
            <?php endif; ?>
            <button type="button" class="btn btn-sm btn-warning" id="shotBtn"><i class="fa fa-image"></i> Imagen</button>
            <button type="button" class="btn btn-sm btn-outline-dark" onclick="window.print()"><i class="fa fa-print"></i> Imprimir / PDF</button>
        </div>
    </div>
</form>

<div class="sheet" id="priceSheet">
    <div class="sheet-head">
        <div>
            <div class="kind">Previsión funeraria · lista de precios</div>
            <h1><?= esc($location['name'] ?? 'Sin lugares registrados') ?></h1>
            <div class="sub"><?= $title !== '' ? esc($title) : 'Vigente al ' . $hoy ?></div>
        </div>
        <img src="<?= base_url('assets/img/logo-pacific-claro.png') ?>" alt="<?= esc(sitio('site_name')) ?>">
    </div>
    <div class="sheet-body">
        <?php if (! $groups): ?>
            <p class="text-muted py-4 text-center">No hay paquetes disponibles en este lugar. Dalos de alta en Paquetes funerarios.</p>
        <?php endif; ?>

        <?php foreach ($groups as $typeName => $items): ?>
            <div class="group-title"><?= esc($typeName) ?></div>
            <?php foreach ($items as $p):
                $rate  = $p['monthly_rate_pct'];
                $bonus = (int) ($p['interest_bonus_months'] ?? 0);
            ?>
                <div class="product">
                    <div class="product-head">
                        <div>
                            <h2><?= esc($p['name']) ?></h2>
                            <span class="rate">
                                <?= $rate === null ? 'Planes con mensualidad fija' : ((float) $rate > 0 ? 'Financiamiento ' . $pctTxt($rate) . ' de interés mensual' : 'Financiamiento 0% de interés mensual') ?>
                            </span>
                        </div>
                        <span class="price">Precio de lista contado <?= $money($p['base_price']) ?></span>
                    </div>
                    <table class="pl">
                        <thead>
                            <tr>
                                <th>Plazo</th><th>Meses</th><th>Precio lista</th><th>Enganche</th>
                                <th>Saldo x financiar</th><th>Financiamiento</th><th>Precio total</th><th>Mensualidad</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="cash">
                                <td>Contado<?= (float) ($p['cash_discount_pct'] ?? 0) > 0 ? ' <small class="text-muted">(PCR −' . $pctTxt($p['cash_discount_pct']) . ': ' . $money($p['cash_price']) . ')</small>' : '' ?></td>
                                <td>0</td>
                                <td><?= $money($p['base_price']) ?></td>
                                <td>—</td><td>—</td><td>—</td>
                                <td><?= $money($p['base_price']) ?></td>
                                <td>—</td>
                            </tr>
                            <?php foreach ($p['plans'] as $pl):
                                $saldo     = $pl['saldo'] ?? round((float) $p['base_price'] - $pl['enganche'], 2);
                                $financing = $pl['financing'] ?? max(0.0, round($pl['financed'] - $saldo, 2));
                            ?>
                                <tr>
                                    <td><?= esc($pl['name']) ?><?= $bonus && $pl['months'] === $bonus && $financing > 0 ? '<span class="tag">Bonificable</span>' : '' ?></td>
                                    <td><?= $pl['months'] ?></td>
                                    <td><?= $money($p['base_price']) ?></td>
                                    <td><?= $money($pl['enganche']) ?></td>
                                    <td><?= $money($saldo) ?></td>
                                    <td><?= $financing > 0 ? $money($financing) : '—' ?></td>
                                    <td><?= $money($pl['total']) ?></td>
                                    <td class="monthly"><?= $money($pl['mensualidad']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
        <?php endforeach; ?>

        <?php if ($discounts || $bonuses): ?>
            <div class="notes">
                <ul>
                    <?php foreach (array_keys($discounts) as $d): ?>
                        <li>Aplica un <strong><?= $d ?> de descuento</strong> en PCR (pago de contado riguroso).</li>
                    <?php endforeach; ?>
                    <?php foreach (array_keys($bonuses) as $b): ?>
                        <li>Aplica <strong>bonificación de intereses</strong> en el plazo de <?= $b ?> meses, siempre y cuando se cubran puntualmente las mensualidades, al final del plazo.</li>
                    <?php endforeach; ?>
                    <li>Precios sujetos a cambio sin previo aviso.</li>
                </ul>
            </div>
        <?php endif; ?>
    </div>
    <div class="sheet-foot">
        <span><?= esc(sitio('site_name')) ?></span>
        <span><?= sitio('site_whatsapp') ? '<i class="fa-brands fa-whatsapp"></i> ' . esc(sitio('site_whatsapp')) : '' ?></span>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script>
document.getElementById('shotBtn').addEventListener('click', async e => {
    const btn = e.currentTarget, old = btn.innerHTML;
    btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Generando...';
    try {
        const canvas = await html2canvas(document.getElementById('priceSheet'), { scale: 2, backgroundColor: '#ffffff', useCORS: true });
        const a = document.createElement('a');
        a.download = 'lista-precios-<?= esc(url_title((string) ($location['name'] ?? 'funeraria'), '-', true), 'js') ?>.png';
        a.href = canvas.toDataURL('image/png');
        a.click();
    } catch (err) {
        alert('No se pudo generar la imagen: ' + err.message);
    } finally {
        btn.disabled = false; btn.innerHTML = old;
    }
});
</script>
</body>
</html>
