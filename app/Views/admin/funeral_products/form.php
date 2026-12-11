<?php helper(['form', 'funerario']); ?>
<?= $this->extend('template') ?>
<?= $this->section('content') ?>
<div class="container-fluid mt-4 mb-5">
    <h1><?= $product ? 'Editar paquete' : 'Nuevo paquete funerario' ?></h1>
    <?= form_open_multipart($product ? 'admin/funeral-products/update/' . $product['id'] : 'admin/funeral-products/store') ?>
    <?= csrf_field() ?>
    <div class="row">
        <div class="col-md-3 mb-3">
            <label class="form-label">Clave *</label>
            <input type="text" name="clave" class="form-control" required value="<?= esc(old('clave', $product['clave'] ?? '')) ?>">
        </div>
        <div class="col-md-5 mb-3">
            <label class="form-label">Nombre del paquete *</label>
            <input type="text" name="name" class="form-control" required value="<?= esc(old('name', $product['name'] ?? '')) ?>">
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label">Tipo</label>
            <select name="product_type_id" class="form-select">
                <option value="">—</option>
                <?php foreach ($productTypes as $t): ?>
                    <option value="<?= $t['id'] ?>" <?= (old('product_type_id', $product['product_type_id'] ?? '') == $t['id']) ? 'selected' : '' ?>><?= esc($t['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label">Lugar de descanso *</label>
            <select name="funeral_location_id" id="funeral_location_id" class="form-select" required>
                <option value="">Selecciona...</option>
                <?php foreach ($locations as $loc): ?>
                    <option value="<?= $loc['id'] ?>" <?= (old('funeral_location_id', $product['funeral_location_id'] ?? '') == $loc['id']) ? 'selected' : '' ?>><?= esc($loc['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label">Funeraria *</label>
            <select name="funeral_home_id" id="funeral_home_id" class="form-select" required>
                <option value="">Selecciona lugar primero...</option>
                <?php foreach ($homes as $h): ?>
                    <option value="<?= $h['id'] ?>" data-all="1" <?= (old('funeral_home_id', $product['funeral_home_id'] ?? '') == $h['id']) ? 'selected' : '' ?>><?= esc($h['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 mb-3">
            <label class="form-label">Precio base *</label>
            <input type="number" step="0.01" min="0" name="base_price" class="form-control" required value="<?= esc(old('base_price', $product['base_price'] ?? '0')) ?>">
        </div>
        <div class="col-md-2 mb-3">
            <label class="form-label">Estado</label>
            <select name="status" class="form-select">
                <option value="Disponible" <?= old('status', $product['status'] ?? '') === 'Disponible' ? 'selected' : '' ?>>Disponible</option>
                <option value="No disponible" <?= old('status', $product['status'] ?? '') === 'No disponible' ? 'selected' : '' ?>>No disponible</option>
            </select>
        </div>
        <div class="col-12 mb-3">
            <label class="form-label">Descripción</label>
            <textarea name="description" class="form-control" rows="3"><?= esc(old('description', $product['description'] ?? '')) ?></textarea>
        </div>
        <div class="col-12 mb-3">
            <label class="form-label">Foto para el sitio público (opcional)</label>
            <?php if (! empty($product['image_path'])): ?>
                <div class="d-flex align-items-center mb-2" style="gap: 12px;">
                    <img src="<?= base_url($product['image_path']) ?>" alt="" style="height: 90px; border-radius: 8px; object-fit: cover;">
                    <label class="mb-0"><input type="checkbox" name="quitar_imagen" value="1"> Quitar foto</label>
                </div>
            <?php endif; ?>
            <input type="file" name="image" class="form-control-file" accept="image/jpeg,image/png,image/webp">
            <small class="text-muted">JPG, PNG o WEBP, máximo 8 MB. Se muestra en el catálogo funerario.</small>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><strong>Contado y reglas del plan</strong></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label class="form-label">Descuento de contado (%)</label>
                    <input type="number" step="0.01" min="0" max="100" name="cash_discount_pct" class="form-control" value="<?= esc(old('cash_discount_pct', $product['cash_discount_pct'] ?? '')) ?>" placeholder="Ej. 10">
                    <small class="text-muted">Precio de contado = precio base − este %. Vacío = sin descuento.</small>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Interés mensual (%)</label>
                    <input type="number" step="0.01" min="0" max="100" name="monthly_rate_pct" id="monthly_rate_pct" class="form-control" value="<?= esc(old('monthly_rate_pct', $product['monthly_rate_pct'] ?? '')) ?>" placeholder="Ej. 1.25">
                    <small class="text-muted">Como la lista oficial: con tasa (aunque sea 0) las mensualidades se calculan solas. Vacío = capturarlas a mano.</small>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Bonificación de intereses</label>
                    <select name="interest_bonus_months" class="form-select">
                        <option value="">No aplica</option>
                        <?php foreach ([6, 12, 18, 24, 36] as $bm): ?>
                            <option value="<?= $bm ?>" <?= (string) old('interest_bonus_months', $product['interest_bonus_months'] ?? '') === (string) $bm ? 'selected' : '' ?>>Plan a <?= $bm ?> meses</option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted">Si paga puntual todas las mensualidades de ese plazo, se le bonifican los intereses al final.</small>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Días sin penalización</label>
                    <input type="number" min="0" name="penalty_free_days" class="form-control" value="<?= esc(old('penalty_free_days', $product['penalty_free_days'] ?? 11)) ?>">
                    <small class="text-muted">Si el paquete se usa después de estos días desde la compra, no hay penalización.</small>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Penalización por uso anticipado (%)</label>
                    <input type="number" step="0.01" min="0" max="100" name="early_use_penalty_pct" class="form-control" value="<?= esc(old('early_use_penalty_pct', $product['early_use_penalty_pct'] ?? '')) ?>" placeholder="Por definir">
                    <?php if ($product && ($product['early_use_penalty_pct'] ?? null) === null): ?>
                        <small class="text-warning"><i class="fa fa-exclamation-triangle"></i> Falta definir el monto; la cotización dice "aplica penalización" sin cifra.</small>
                    <?php else: ?>
                        <small class="text-muted">Sobre el precio del paquete. Vacío = por definir.</small>
                    <?php endif; ?>
                </div>
                <div class="col-md-12 mb-1">
                    <label class="form-label">Otras reglas (una por línea)</label>
                    <textarea name="rules" class="form-control" rows="3" placeholder="Ej. El plan es transferible a un familiar directo."><?= esc(old('rules', $product['rules'] ?? '')) ?></textarea>
                    <small class="text-muted">Se imprimen en la cotización debajo de la regla de penalización.</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong>Planes de financiamiento</strong>
            <button type="button" class="btn btn-sm btn-outline-primary" id="addPlanBtn"><i class="fa fa-plus"></i> Agregar plan</button>
        </div>
        <div class="card-body">
            <p class="text-muted small mb-2">
                Cada plan define su <strong>enganche</strong> y número de <strong>meses</strong>.
                Con <strong>interés mensual</strong> capturado arriba, el sistema calcula saldo, financiamiento y mensualidad como la lista oficial;
                sin tasa, la mensualidad se escribe a mano.
            </p>
            <div class="table-responsive">
                <table class="table" id="plansTable">
                    <thead>
                        <tr>
                            <th>Nombre del plan</th>
                            <th>Meses</th>
                            <th>Enganche ($)</th>
                            <th>Mensualidad ($)</th>
                            <th class="text-end rated-col">Saldo a financiar</th>
                            <th class="text-end rated-col">Financiamiento</th>
                            <th class="text-end rated-col">Precio total</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="plansBody">
                        <?php
                        $planRows = $plans ?: [
                            ['name' => '12 meses', 'months' => 12], ['name' => '18 meses', 'months' => 18],
                            ['name' => '24 meses', 'months' => 24], ['name' => '36 meses', 'months' => 36],
                        ];
                        foreach ($planRows as $plan):
                        ?>
                        <tr class="plan-row">
                            <td><input type="hidden" name="plan_id[]" value="<?= (int) ($plan['id'] ?? 0) ?>"><input type="text" name="plan_name[]" class="form-control" value="<?= esc($plan['name'] ?? '') ?>" placeholder="Ej. 24 meses"></td>
                            <td style="width: 90px;"><input type="number" min="1" name="plan_months[]" class="form-control" value="<?= esc($plan['months'] ?? 12) ?>"></td>
                            <td><input type="number" step="0.01" min="0" name="plan_enganche[]" class="form-control" value="<?= esc($plan['enganche'] ?? '') ?>"></td>
                            <td><input type="number" step="0.01" min="0" name="plan_mensualidad[]" class="form-control" value="<?= esc($plan['mensualidad'] ?? '') ?>"></td>
                            <td class="text-end align-middle rated-col" data-out="saldo">—</td>
                            <td class="text-end align-middle rated-col" data-out="financing">—</td>
                            <td class="text-end align-middle rated-col" data-out="total">—</td>
                            <td><button type="button" class="btn btn-sm btn-outline-danger remove-plan">×</button></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <button type="submit" class="btn btn-primary">Guardar paquete</button>
    <a href="<?= base_url('admin/funeral-products') ?>" class="btn btn-secondary">Cancelar</a>
    <?= form_close() ?>
</div>

<template id="planRowTemplate">
    <tr class="plan-row">
        <td><input type="hidden" name="plan_id[]" value="0"><input type="text" name="plan_name[]" class="form-control" placeholder="Ej. 36 meses"></td>
        <td style="width: 90px;"><input type="number" min="1" name="plan_months[]" class="form-control" value="12"></td>
        <td><input type="number" step="0.01" min="0" name="plan_enganche[]" class="form-control"></td>
        <td><input type="number" step="0.01" min="0" name="plan_mensualidad[]" class="form-control"></td>
        <td class="text-end align-middle rated-col" data-out="saldo">—</td>
        <td class="text-end align-middle rated-col" data-out="financing">—</td>
        <td class="text-end align-middle rated-col" data-out="total">—</td>
        <td><button type="button" class="btn btn-sm btn-outline-danger remove-plan">×</button></td>
    </tr>
</template>

<script>
// Misma fórmula que FuneralQuote::rated() (el servidor vuelve a calcular al guardar).
const rateInput  = document.getElementById('monthly_rate_pct');
const priceInput = document.querySelector('[name="base_price"]');
const fmt = n => '$' + n.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const cents = n => Math.round(Math.round(n * 1e6) / 1e4) / 100;

function recalcPlans() {
    const hasRate = rateInput.value.trim() !== '';
    const rate = parseFloat(rateInput.value) || 0;
    const list = parseFloat(priceInput.value) || 0;
    document.querySelectorAll('.rated-col').forEach(el => el.classList.toggle('d-none', !hasRate));
    document.querySelectorAll('#plansBody .plan-row').forEach(tr => {
        const monthly = tr.querySelector('[name="plan_mensualidad[]"]');
        monthly.readOnly = hasRate;
        monthly.classList.toggle('bg-light', hasRate);
        if (!hasRate) return;
        const months = Math.max(1, parseInt(tr.querySelector('[name="plan_months[]"]').value) || 1);
        const saldo = Math.max(0, list - (parseFloat(tr.querySelector('[name="plan_enganche[]"]').value) || 0));
        const financing = cents(saldo * rate / 100 * months);
        monthly.value = cents((saldo + financing) / months).toFixed(2);
        tr.querySelector('[data-out="saldo"]').textContent = fmt(saldo);
        tr.querySelector('[data-out="financing"]').textContent = fmt(financing);
        tr.querySelector('[data-out="total"]').textContent = fmt(list + financing);
    });
}
rateInput.addEventListener('input', recalcPlans);
priceInput.addEventListener('input', recalcPlans);
document.getElementById('plansBody').addEventListener('input', recalcPlans);
recalcPlans();

document.getElementById('addPlanBtn')?.addEventListener('click', () => {
    const tpl = document.getElementById('planRowTemplate');
    document.getElementById('plansBody').appendChild(tpl.content.cloneNode(true));
    recalcPlans();
});
document.getElementById('plansBody')?.addEventListener('click', e => {
    if (e.target.closest('.remove-plan')) {
        const rows = document.querySelectorAll('#plansBody .plan-row');
        if (rows.length > 1) e.target.closest('tr').remove();
    }
});

const locationSelect = document.getElementById('funeral_location_id');
const homeSelect = document.getElementById('funeral_home_id');
const selectedHome = homeSelect?.value;

async function filterHomesByLocation() {
    const locationId = locationSelect.value;
    if (!locationId) return;
    const resp = await fetch('<?= base_url('admin/funeral-products/homes-by-location/') ?>' + locationId);
    const json = await resp.json();
    homeSelect.innerHTML = '<option value="">Selecciona funeraria...</option>';
    (json.homes || []).forEach(h => {
        const opt = document.createElement('option');
        opt.value = h.id;
        opt.textContent = h.name;
        if (String(h.id) === String(selectedHome)) opt.selected = true;
        homeSelect.appendChild(opt);
    });
}
locationSelect?.addEventListener('change', filterHomesByLocation);
if (locationSelect?.value) filterHomesByLocation();
</script>
<?= $this->endSection() ?>
