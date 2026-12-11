<?php

namespace App\Controllers;

use App\Libraries\FuneralQuote;
use App\Models\ClientFuneralInterestModel;
use App\Models\FuneralFinancingPlanModel;
use App\Models\FuneralLocationModel;
use App\Models\FuneralProductModel;
use App\Models\FuneralProductTypeModel;
use App\Models\FuneralSpaceModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Herramientas del módulo funerario para asesores y administradores:
 * cotización (imagen + calendario de cobranza) y control en vivo de espacios del panteón.
 */
class FuneralTools extends BaseController
{
    private const FREQUENCIES = ['Mensual', 'Quincenal', 'Semanal', 'Fin de mes'];

    public function cotizacion(int $productId): string
    {
        helper(['funerario', 'sitio']);

        $product = (new FuneralProductModel())
            ->select('funeral_products.*, funeral_locations.name as location_name, funeral_homes.name as home_name, funeral_product_types.name as type_name')
            ->join('funeral_locations', 'funeral_locations.id = funeral_products.funeral_location_id')
            ->join('funeral_homes', 'funeral_homes.id = funeral_products.funeral_home_id')
            ->join('funeral_product_types', 'funeral_product_types.id = funeral_products.product_type_id', 'left')
            ->find($productId);
        if (! $product) {
            throw PageNotFoundException::forPageNotFound();
        }

        $listPrice = (float) $product['base_price'];
        $cashPrice = FuneralQuote::cashPrice($listPrice, $product['cash_discount_pct'] !== null ? (float) $product['cash_discount_pct'] : null);

        $plans = [];
        foreach ($this->quotedPlans($product) as $p) {
            $plans[$p['id']] = $p;
        }

        // Datos del cliente cuando se cotiza desde su ficha (?interes=ID)
        $client   = trim((string) $this->request->getGet('cliente'));
        $planId   = (int) $this->request->getGet('plan');
        $freq     = (string) $this->request->getGet('frecuencia');
        $start    = (string) $this->request->getGet('inicio');
        $interest = null;
        $interestId = (int) $this->request->getGet('interes');
        if ($interestId > 0) {
            $interest = (new ClientFuneralInterestModel())
                ->select('client_funeral_interests.*, clients.full_name, clients.user_id')
                ->join('clients', 'clients.id = client_funeral_interests.client_id')
                ->where('client_funeral_interests.id', $interestId)
                ->where('client_funeral_interests.funeral_product_id', $productId)
                ->first();
            $esAdmin = (int) session()->get('role_id') === 1;
            if ($interest && ($esAdmin || (int) $interest['user_id'] === (int) session()->get('user_id'))) {
                $client = $client !== '' ? $client : (string) $interest['full_name'];
                $planId = $planId ?: (int) ($interest['selected_financing_plan_id'] ?? 0);
                $freq   = $freq !== '' ? $freq : (string) ($interest['payment_frequency'] ?? '');
                $start  = $start !== '' ? $start : substr((string) ($interest['apartado_date'] ?? ''), 0, 10);
            } else {
                $interest = null;
            }
        }

        if (! isset($plans[$planId])) {
            $planId = (int) (array_key_first($plans) ?? 0);
        }
        $freq  = in_array($freq, self::FREQUENCIES, true) ? $freq : 'Mensual';
        $start = preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) ? $start : date('Y-m-d');

        $schedule = $planId ? FuneralQuote::schedule($plans[$planId], $start, $freq) : [];

        $rules = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($product['rules'] ?? '')))));

        return view('funerario_panel/cotizacion', [
            'product'     => $product,
            'listPrice'   => $listPrice,
            'cashPrice'   => $cashPrice,
            'plans'       => $plans,
            'planId'      => $planId,
            'client'      => $client,
            'freq'        => $freq,
            'frequencies' => self::FREQUENCIES,
            'start'       => $start,
            'schedule'    => $schedule,
            'perPayment'  => $planId ? ($schedule[$plans[$planId]['enganche'] > 0 ? 1 : 0]['amount'] ?? 0) : 0,
            'rules'       => $rules,
            'interestId'  => $interest ? $interestId : 0,
            'advisor'     => (string) session()->get('full_name'),
        ]);
    }

    /**
     * Planes activos de un paquete ya cotizados. Con tasa mensual se recalculan con la fórmula
     * de la lista oficial (cuadran al centavo); sin tasa se usa la mensualidad capturada.
     *
     * @return list<array<string,mixed>>
     */
    private function quotedPlans(array $product): array
    {
        $listPrice = (float) $product['base_price'];
        $cashPrice = FuneralQuote::cashPrice($listPrice, $product['cash_discount_pct'] !== null ? (float) $product['cash_discount_pct'] : null);
        $rate      = $product['monthly_rate_pct'] ?? null;
        $out       = [];

        foreach ((new FuneralFinancingPlanModel())->getByProduct((int) $product['id'], true) as $p) {
            $extra = ['saldo' => null, 'financing' => null];
            if ($rate !== null) {
                $r = FuneralQuote::rated($listPrice, (float) $p['enganche'], (int) $p['months'], (float) $rate);
                $p['mensualidad'] = $r['mensualidad'];
                $p['financed']    = $r['financed'];
                $extra            = ['saldo' => $r['saldo'], 'financing' => $r['financing']];
            }
            $out[] = ['id' => (int) $p['id'], 'name' => $p['name']] + FuneralQuote::plan($p, $listPrice, $cashPrice) + $extra;
        }

        return $out;
    }

    // ---------------------------------------------------------------- Lista de precios

    /** Lista de precios con el formato de la hoja oficial, agrupada por tipo; descargable como imagen o PDF. */
    public function listaPrecios(): string
    {
        helper(['sitio', 'url']);

        $locations  = (new FuneralLocationModel())->orderBy('name', 'ASC')->findAll();
        $locationId = (int) $this->request->getGet('lugar') ?: (int) ($locations[0]['id'] ?? 0);

        $products = (new FuneralProductModel())
            ->select('funeral_products.*, funeral_homes.name as home_name, funeral_product_types.name as type_name, funeral_product_types.sort_order as type_sort')
            ->join('funeral_homes', 'funeral_homes.id = funeral_products.funeral_home_id')
            ->join('funeral_product_types', 'funeral_product_types.id = funeral_products.product_type_id', 'left')
            ->where('funeral_products.funeral_location_id', $locationId)
            ->where('funeral_products.status', 'Disponible')
            ->orderBy('type_sort', 'ASC')
            ->orderBy('funeral_products.base_price', 'DESC')
            ->findAll();

        $groups = [];
        foreach ($products as $p) {
            $p['cash_price'] = FuneralQuote::cashPrice((float) $p['base_price'], $p['cash_discount_pct'] !== null ? (float) $p['cash_discount_pct'] : null);
            $p['plans']      = $this->quotedPlans($p);
            $groups[$p['type_name'] ?? 'Otros'][] = $p;
        }

        $location = array_values(array_filter($locations, static fn ($l) => (int) $l['id'] === $locationId))[0] ?? null;

        return view('funerario_panel/lista_precios', [
            'locations'  => $locations,
            'locationId' => $locationId,
            'location'   => $location,
            'groups'     => $groups,
            'title'      => trim((string) $this->request->getGet('titulo')),
        ]);
    }

    // ---------------------------------------------------------------- Panteón

    public function panteon(): string
    {
        $locations = (new FuneralLocationModel())->orderBy('name', 'ASC')->findAll();
        $locationId = (int) $this->request->getGet('lugar') ?: (int) ($locations[0]['id'] ?? 0);

        return view('funerario_panel/panteon', [
            'locations'  => $locations,
            'locationId' => $locationId,
            'types'      => (new FuneralProductTypeModel())->getAllOrdered(),
            'statuses'   => FuneralSpaceModel::STATUSES,
            'isAdmin'    => (int) session()->get('role_id') === 1,
        ]);
    }

    /** JSON para el tablero; con ?v= igual a la versión actual responde solo {changed:false}. */
    public function panteonData(int $locationId)
    {
        $model   = new FuneralSpaceModel();
        $version = $model->lastChange($locationId);
        if ((string) $this->request->getGet('v') === $version) {
            return $this->response->setJSON(['changed' => false, 'version' => $version]);
        }

        $spaces = array_map(static fn (array $s) => [
            'id'      => (int) $s['id'],
            'section' => $s['section'],
            'row'     => $s['row_label'],
            'number'  => $s['number'],
            'status'  => $s['status'],
            'type'    => $s['type_name'],
            'typeId'  => $s['product_type_id'] !== null ? (int) $s['product_type_id'] : null,
            'holder'  => $s['holder_name'],
            'date'    => $s['status_date'],
            'notes'   => $s['notes'],
        ], $model->getByLocation($locationId));

        return $this->response->setJSON([
            'changed' => true,
            'version' => $version,
            'counts'  => $model->countByStatus($locationId),
            'spaces'  => $spaces,
        ]);
    }

    public function espacioGuardar(int $spaceId)
    {
        if (! $this->esAdmin()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'error' => 'Solo un administrador cambia el estado de los espacios.']);
        }
        $model = new FuneralSpaceModel();
        if (! $model->find($spaceId)) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'error' => 'Espacio no encontrado.']);
        }

        $status = (string) $this->request->getPost('status');
        if (! in_array($status, FuneralSpaceModel::STATUSES, true)) {
            return $this->response->setJSON(['success' => false, 'error' => 'Estado no válido.']);
        }
        $date = (string) $this->request->getPost('status_date');

        $model->update($spaceId, [
            'status'             => $status,
            'holder_name'        => mb_substr(trim((string) $this->request->getPost('holder_name')), 0, 150) ?: null,
            'status_date'        => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : null,
            'notes'              => trim((string) $this->request->getPost('notes')) ?: null,
            'product_type_id'    => (int) $this->request->getPost('product_type_id') ?: null,
            'updated_by_user_id' => (int) session()->get('user_id'),
        ]);

        return $this->response->setJSON(['success' => true]);
    }

    public function espacioBorrar(int $spaceId)
    {
        if (! $this->esAdmin()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'error' => 'Solo un administrador.']);
        }
        $model = new FuneralSpaceModel();
        $space = $model->find($spaceId);
        if (! $space || $space['status'] !== 'Disponible') {
            return $this->response->setJSON(['success' => false, 'error' => 'Solo se pueden borrar espacios disponibles.']);
        }
        $model->delete($spaceId);

        return $this->response->setJSON(['success' => true]);
    }

    /** Alta masiva: sección + filas (A-D o vacío) + números del al. Omite los que ya existen. */
    public function espaciosGenerar()
    {
        if (! $this->esAdmin()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'error' => 'Solo un administrador.']);
        }

        $locationId = (int) $this->request->getPost('funeral_location_id');
        $section    = mb_substr(trim((string) $this->request->getPost('section')), 0, 60);
        $from       = max(1, (int) $this->request->getPost('from'));
        $to         = (int) $this->request->getPost('to');
        $typeId     = (int) $this->request->getPost('product_type_id') ?: null;
        $rows       = $this->parseRows((string) $this->request->getPost('rows'));

        if (! $locationId || $section === '' || $to < $from) {
            return $this->response->setJSON(['success' => false, 'error' => 'Indica lugar, sección y un rango de números válido.']);
        }
        if (count($rows) * ($to - $from + 1) > 2000) {
            return $this->response->setJSON(['success' => false, 'error' => 'Máximo 2,000 espacios por alta.']);
        }

        $model   = new FuneralSpaceModel();
        $created = 0;
        $skipped = 0;
        foreach ($rows as $row) {
            for ($n = $from; $n <= $to; $n++) {
                $exists = $model->where(['funeral_location_id' => $locationId, 'section' => $section, 'row_label' => $row, 'number' => (string) $n])->countAllResults();
                if ($exists) {
                    $skipped++;

                    continue;
                }
                $model->insert([
                    'funeral_location_id' => $locationId,
                    'product_type_id'     => $typeId,
                    'section'             => $section,
                    'row_label'           => $row,
                    'number'              => (string) $n,
                    'status'              => 'Disponible',
                    'updated_by_user_id'  => (int) session()->get('user_id'),
                ]);
                $created++;
            }
        }

        return $this->response->setJSON(['success' => true, 'created' => $created, 'skipped' => $skipped]);
    }

    /** "A-D" → A,B,C,D · "1-3" → 1,2,3 · "A,C" → A,C · vacío → una fila sin nombre. */
    private function parseRows(string $input): array
    {
        $input = strtoupper(trim($input));
        if ($input === '') {
            return [''];
        }
        if (preg_match('/^([A-Z])\s*-\s*([A-Z])$/', $input, $m) && $m[1] <= $m[2]) {
            return range($m[1], $m[2]);
        }
        if (preg_match('/^(\d+)\s*-\s*(\d+)$/', $input, $m) && (int) $m[1] <= (int) $m[2] && (int) $m[2] - (int) $m[1] < 100) {
            return array_map('strval', range((int) $m[1], (int) $m[2]));
        }

        return array_values(array_unique(array_filter(array_map(static fn ($r) => mb_substr(trim($r), 0, 20), explode(',', $input)), 'strlen')));
    }

    private function esAdmin(): bool
    {
        return (int) session()->get('role_id') === 1;
    }
}
