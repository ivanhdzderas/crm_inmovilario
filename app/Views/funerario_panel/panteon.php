<?= $this->extend('template') ?>
<?= $this->section('title') ?>Panteón en vivo<?= $this->endSection() ?>
<?= $this->section('styles') ?>
    .pt-legend { display: flex; flex-wrap: wrap; gap: 10px; }
    .pt-stat { flex: 1 1 130px; background: #fff; border-radius: 12px; padding: 12px 14px; border: 1px solid #e5e9ef; cursor: pointer; user-select: none; }
    .pt-stat.off { opacity: .4; }
    .pt-stat .n { font-size: 26px; font-weight: 800; line-height: 1.1; }
    .pt-stat .l { font-size: 13px; color: #6B7280; display: flex; align-items: center; gap: 6px; }
    .pt-dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; }
    .pt-section { background: #fff; border: 1px solid #e5e9ef; border-radius: 12px; padding: 14px 16px; margin-bottom: 14px; }
    .pt-section h5 { color: #0F2D46; font-weight: 700; margin-bottom: 10px; }
    .pt-row { display: flex; align-items: center; gap: 6px; margin-bottom: 6px; }
    .pt-row-label { width: 34px; flex: none; font-weight: 700; color: #1F4E6B; text-align: center; }
    .pt-cells { display: flex; flex-wrap: wrap; gap: 5px; }
    .pt-cell { width: 46px; height: 38px; border-radius: 7px; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; color: #fff; cursor: pointer; border: 2px solid transparent; transition: transform .1s; }
    .pt-cell:hover { transform: scale(1.08); border-color: #0F2D46; }
    .pt-cell.flash { animation: ptflash 1.6s ease-out; }
    @keyframes ptflash { 0% { box-shadow: 0 0 0 0 rgba(207, 167, 91, .9); } 100% { box-shadow: 0 0 0 10px rgba(207, 167, 91, 0); } }
    .st-Disponible { background: #16A34A; }
    .st-Apartado { background: #F59E0B; }
    .st-Vendido { background: #2563EB; }
    .st-Ocupado { background: #6B7280; }
    .st-Bloqueado { background: #111827; }
    .pt-live { font-size: 12px; color: #6B7280; }
    .pt-live .pt-dot { background: #16A34A; animation: ptpulse 2s infinite; }
    @keyframes ptpulse { 50% { opacity: .3; } }
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container-fluid mt-4 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 10px;">
        <div>
            <h1 class="h3 mb-0">Panteón en vivo</h1>
            <span class="pt-live"><span class="pt-dot"></span> Se actualiza solo cada 15 s · <span id="ptUpdated">—</span></span>
        </div>
        <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
            <select id="ptLocation" class="form-control" style="width: auto;">
                <?php foreach ($locations as $l): ?>
                    <option value="<?= $l['id'] ?>" <?= (int) $l['id'] === $locationId ? 'selected' : '' ?>><?= esc($l['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select id="ptType" class="form-control" style="width: auto;">
                <option value="">Todos los tipos</option>
                <?php foreach ($types as $t): ?>
                    <option value="<?= $t['id'] ?>"><?= esc($t['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <input id="ptSearch" type="search" class="form-control" placeholder="Buscar titular o número" style="width: 210px;">
            <?php if ($isAdmin): ?>
                <button class="btn btn-success" id="ptGenerate"><i class="fa fa-plus"></i> Dar de alta espacios</button>
            <?php endif; ?>
        </div>
    </div>

    <?php if (! $locations): ?>
        <div class="alert alert-info">Primero registra un lugar de descanso en <a href="<?= base_url('admin/funeral-locations') ?>">Funerario → Lugares de descanso</a>.</div>
    <?php else: ?>
        <div class="pt-legend mb-3" id="ptStats">
            <?php foreach ($statuses as $s): ?>
                <div class="pt-stat" data-status="<?= $s ?>" title="Clic para mostrar u ocultar">
                    <div class="n" id="cnt-<?= $s ?>">0</div>
                    <div class="l"><span class="pt-dot st-<?= $s ?>"></span><?= $s ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        <div id="ptBoard"><div class="text-muted">Cargando…</div></div>
    <?php endif; ?>
</div>

<script>
window.addEventListener('load', function () {
    const board = document.getElementById('ptBoard');
    if (!board) return;
    const isAdmin = <?= $isAdmin ? 'true' : 'false' ?>;
    const statuses = <?= json_encode($statuses) ?>;
    const types = <?= json_encode(array_map(static fn ($t) => ['id' => (int) $t['id'], 'name' => $t['name']], $types)) ?>;
    const base = '<?= rtrim(base_url(), '/') ?>/';
    const locSel = document.getElementById('ptLocation');
    const typeSel = document.getElementById('ptType');
    const search = document.getElementById('ptSearch');
    const hidden = new Set();
    let version = '', spaces = [], prev = {};

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fmtDate = d => d ? d.split('-').reverse().join('/') : '';

    async function load(force) {
        const url = base + 'funerario-panel/panteon/datos/' + locSel.value + (force ? '' : '?v=' + encodeURIComponent(version));
        try {
            const r = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const j = await r.json();
            document.getElementById('ptUpdated').textContent = 'revisado ' + new Date().toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            if (!j.changed) return;
            version = j.version;
            const changed = new Set();
            j.spaces.forEach(s => { if (prev[s.id] && prev[s.id] !== s.status) changed.add(s.id); });
            prev = Object.fromEntries(j.spaces.map(s => [s.id, s.status]));
            spaces = j.spaces;
            statuses.forEach(s => document.getElementById('cnt-' + s).textContent = j.counts[s] ?? 0);
            render(changed);
        } catch (e) {
            document.getElementById('ptUpdated').textContent = 'sin conexión, reintentando…';
        }
    }

    function render(changed) {
        const q = search.value.trim().toLowerCase();
        const t = typeSel.value;
        const list = spaces.filter(s => !hidden.has(s.status) && (!t || String(s.typeId) === t) &&
            (!q || (s.holder || '').toLowerCase().includes(q) || (s.row + s.number).toLowerCase().includes(q) || String(s.number) === q));
        if (!spaces.length) {
            board.innerHTML = '<div class="alert alert-light border">Este lugar aún no tiene espacios registrados.' + (isAdmin ? ' Usa <strong>Dar de alta espacios</strong> para crear la sección, filas y números.' : '') + '</div>';
            return;
        }
        if (!list.length) { board.innerHTML = '<div class="text-muted">Ningún espacio coincide con el filtro.</div>'; return; }

        const sections = {};
        list.forEach(s => ((sections[s.section] ??= {})[s.row] ??= []).push(s));
        let html = '';
        for (const [sec, rows] of Object.entries(sections)) {
            const all = Object.values(rows).flat();
            const free = all.filter(s => s.status === 'Disponible').length;
            html += `<div class="pt-section"><h5>${esc(sec)} <small class="text-muted font-weight-normal">· ${free} disponibles de ${all.length}</small></h5>`;
            for (const [row, cells] of Object.entries(rows)) {
                html += `<div class="pt-row"><div class="pt-row-label">${esc(row)}</div><div class="pt-cells">`;
                cells.forEach(s => {
                    const tip = `${s.row ? 'Fila ' + s.row + ' · ' : ''}No. ${s.number} · ${s.status}${s.type ? ' · ' + s.type : ''}${s.holder ? '\n' + s.holder : ''}${s.date ? ' (' + fmtDate(s.date) + ')' : ''}`;
                    html += `<div class="pt-cell st-${s.status}${changed && changed.has(s.id) ? ' flash' : ''}" data-id="${s.id}" title="${esc(tip)}">${esc(s.number)}</div>`;
                });
                html += '</div></div>';
            }
            html += '</div>';
        }
        board.innerHTML = html;
    }

    board.addEventListener('click', e => {
        const cell = e.target.closest('.pt-cell');
        if (!cell) return;
        const s = spaces.find(x => x.id === +cell.dataset.id);
        if (!s) return;
        const title = `${esc(s.section)} · ${s.row ? 'Fila ' + esc(s.row) + ' · ' : ''}No. ${esc(s.number)}`;
        if (!isAdmin) {
            Swal.fire({ title, html: `<p class="mb-1"><span class="badge st-${s.status} text-white">${s.status}</span></p>` +
                (s.type ? `<p class="mb-1">${esc(s.type)}</p>` : '') +
                (s.holder ? `<p class="mb-1"><strong>${esc(s.holder)}</strong> ${s.date ? '· ' + fmtDate(s.date) : ''}</p>` : '') +
                (s.notes ? `<p class="small text-muted">${esc(s.notes)}</p>` : '') });
            return;
        }
        Swal.fire({
            title,
            html: `<div class="text-left">
                <label class="small mb-0">Estado</label>
                <select id="sw-status" class="form-control mb-2">${statuses.map(x => `<option ${x === s.status ? 'selected' : ''}>${x}</option>`).join('')}</select>
                <label class="small mb-0">Tipo</label>
                <select id="sw-type" class="form-control mb-2"><option value="">—</option>${types.map(x => `<option value="${x.id}" ${x.id === s.typeId ? 'selected' : ''}>${esc(x.name)}</option>`).join('')}</select>
                <label class="small mb-0">Titular / persona sepultada</label>
                <input id="sw-holder" class="form-control mb-2" maxlength="150" value="${esc(s.holder)}">
                <label class="small mb-0">Fecha (apartado, venta o inhumación)</label>
                <input id="sw-date" type="date" class="form-control mb-2" value="${esc(s.date)}">
                <label class="small mb-0">Notas</label>
                <textarea id="sw-notes" class="form-control" rows="2">${esc(s.notes)}</textarea>
            </div>`,
            showCancelButton: true, confirmButtonText: 'Guardar', cancelButtonText: 'Cancelar',
            showDenyButton: s.status === 'Disponible', denyButtonText: 'Borrar espacio',
            preConfirm: () => ({
                status: document.getElementById('sw-status').value,
                product_type_id: document.getElementById('sw-type').value,
                holder_name: document.getElementById('sw-holder').value,
                status_date: document.getElementById('sw-date').value,
                notes: document.getElementById('sw-notes').value,
            }),
        }).then(async res => {
            if (res.isConfirmed) {
                await post('funerario-panel/espacio/' + s.id, res.value);
            } else if (res.isDenied) {
                const ok = await Swal.fire({ title: '¿Borrar este espacio?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Sí, borrar', cancelButtonText: 'No' });
                if (ok.isConfirmed) await post('funerario-panel/espacio/' + s.id + '/borrar', {});
            }
        });
    });

    async function post(path, data) {
        const r = await fetch(base + path, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: new URLSearchParams(data) });
        const j = await r.json().catch(() => ({ success: false, error: 'Respuesta inválida del servidor.' }));
        if (!j.success) { Swal.fire('No se guardó', j.error || 'Error', 'error'); return null; }
        await load(true);
        return j;
    }

    document.getElementById('ptGenerate')?.addEventListener('click', () => {
        Swal.fire({
            title: 'Dar de alta espacios',
            html: `<div class="text-left">
                <p class="small text-muted">Lugar: <strong>${esc(locSel.options[locSel.selectedIndex].text)}</strong>. Los que ya existan se omiten.</p>
                <label class="small mb-0">Sección *</label>
                <input id="g-section" class="form-control mb-2" placeholder="Ej. Jardín 1, Módulo B, Criptas Norte">
                <label class="small mb-0">Filas</label>
                <input id="g-rows" class="form-control mb-2" placeholder="A-D, 1-5, A,C · vacío = sin filas">
                <div class="d-flex" style="gap:8px">
                    <div><label class="small mb-0">Del número *</label><input id="g-from" type="number" min="1" value="1" class="form-control mb-2"></div>
                    <div><label class="small mb-0">Al número *</label><input id="g-to" type="number" min="1" value="20" class="form-control mb-2"></div>
                </div>
                <label class="small mb-0">Tipo</label>
                <select id="g-type" class="form-control"><option value="">—</option>${types.map(x => `<option value="${x.id}">${esc(x.name)}</option>`).join('')}</select>
            </div>`,
            showCancelButton: true, confirmButtonText: 'Crear', cancelButtonText: 'Cancelar',
            preConfirm: () => {
                const v = { funeral_location_id: locSel.value, section: document.getElementById('g-section').value.trim(), rows: document.getElementById('g-rows').value,
                    from: document.getElementById('g-from').value, to: document.getElementById('g-to').value, product_type_id: document.getElementById('g-type').value };
                if (!v.section) { Swal.showValidationMessage('Escribe el nombre de la sección'); return false; }
                return v;
            },
        }).then(async res => {
            if (!res.isConfirmed) return;
            const j = await post('funerario-panel/espacios/generar', res.value);
            if (j) Swal.fire('Listo', `Se crearon ${j.created} espacios${j.skipped ? ' (' + j.skipped + ' ya existían)' : ''}.`, 'success');
        });
    });

    document.getElementById('ptStats').addEventListener('click', e => {
        const st = e.target.closest('.pt-stat');
        if (!st) return;
        hidden.has(st.dataset.status) ? hidden.delete(st.dataset.status) : hidden.add(st.dataset.status);
        st.classList.toggle('off');
        render();
    });
    locSel.addEventListener('change', () => { version = ''; prev = {}; history.replaceState(null, '', '?lugar=' + locSel.value); load(true); });
    typeSel.addEventListener('change', () => render());
    search.addEventListener('input', () => render());

    load(true);
    setInterval(() => { if (!document.hidden) load(false); }, 15000);
});
</script>
<?= $this->endSection() ?>
