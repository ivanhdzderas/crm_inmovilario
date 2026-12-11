<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\FuneralQuote;
use App\Models\FuneralFinancingPlanModel;
use App\Models\FuneralHomeModel;
use App\Models\FuneralLocationModel;
use App\Models\FuneralProductModel;
use App\Models\FuneralProductTypeModel;

class FuneralProductsController extends BaseController
{
    public function index(): string
    {
        return view('admin/funeral_products/index', [
            'products' => (new FuneralProductModel())->getAdminList(),
        ]);
    }

    public function create(): string
    {
        return $this->form(null, []);
    }

    public function store()
    {
        $productModel = new FuneralProductModel();
        $id = $productModel->insert([
            'clave'               => $this->request->getPost('clave'),
            'name'                => $this->request->getPost('name'),
            'funeral_location_id' => $this->request->getPost('funeral_location_id'),
            'funeral_home_id'     => $this->request->getPost('funeral_home_id'),
            'product_type_id'     => $this->request->getPost('product_type_id') ?: null,
            'base_price'          => $this->request->getPost('base_price') ?: 0,
            'description'         => $this->request->getPost('description'),
            'status'              => $this->request->getPost('status') ?: 'Disponible',
        ] + $this->ruleFields(), true);

        $this->savePlans((int) $id);
        $this->guardarImagen((int) $id, null);

        return redirect()->to('admin/funeral-products')->with('success', 'Paquete funerario creado.');
    }

    public function edit(int $id): string
    {
        $product = (new FuneralProductModel())->find($id);
        if (! $product) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $plans = (new FuneralFinancingPlanModel())->getByProduct($id, true);

        return $this->form($product, $plans);
    }

    public function update(int $id)
    {
        $productModel = new FuneralProductModel();
        $actual = $productModel->find($id);
        if (! $actual) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $productModel->update($id, [
            'clave'               => $this->request->getPost('clave'),
            'name'                => $this->request->getPost('name'),
            'funeral_location_id' => $this->request->getPost('funeral_location_id'),
            'funeral_home_id'     => $this->request->getPost('funeral_home_id'),
            'product_type_id'     => $this->request->getPost('product_type_id') ?: null,
            'base_price'          => $this->request->getPost('base_price') ?: 0,
            'description'         => $this->request->getPost('description'),
            'status'              => $this->request->getPost('status') ?: 'Disponible',
        ] + $this->ruleFields());

        $this->savePlans($id);
        $this->guardarImagen($id, $actual['image_path'] ?? null);

        return redirect()->to('admin/funeral-products')->with('success', 'Paquete actualizado.');
    }

    /** Foto del paquete para el sitio público (solo imágenes reales, máx. 8 MB). */
    private function guardarImagen(int $id, ?string $actual): void
    {
        $model = new FuneralProductModel();
        $file  = $this->request->getFile('image');

        if ($file && $file->isValid() && ! $file->hasMoved()) {
            $mimes = ['image/jpeg', 'image/png', 'image/webp'];
            if (! in_array((string) $file->getMimeType(), $mimes, true) || $file->getSize() > 8 * 1024 * 1024 || @getimagesize($file->getTempName()) === false) {
                session()->setFlashdata('error', 'La foto no se guardó: debe ser JPG, PNG o WEBP de máximo 8 MB.');

                return;
            }
            $dir = FCPATH . 'uploads/funeral_products';
            is_dir($dir) || mkdir($dir, 0755, true);
            $nombre = $file->getRandomName();
            $file->move($dir, $nombre);
            $model->update($id, ['image_path' => 'uploads/funeral_products/' . $nombre]);
            $this->borrarImagen($actual);
        } elseif ($this->request->getPost('quitar_imagen')) {
            $model->update($id, ['image_path' => null]);
            $this->borrarImagen($actual);
        }
    }

    private function borrarImagen(?string $ruta): void
    {
        if ($ruta && str_starts_with($ruta, 'uploads/funeral_products/') && ! str_contains($ruta, '..') && is_file(FCPATH . $ruta)) {
            @unlink(FCPATH . $ruta);
        }
    }

    /** Descuento de contado y reglas de uso del plan (vacío = por definir). */
    private function ruleFields(): array
    {
        $pct = static function ($v): ?float {
            $v = trim((string) $v);

            return $v === '' ? null : max(0.0, min(100.0, (float) $v));
        };
        $days  = trim((string) $this->request->getPost('penalty_free_days'));
        $bonus = (int) $this->request->getPost('interest_bonus_months');

        return [
            'cash_discount_pct'     => $pct($this->request->getPost('cash_discount_pct')),
            'monthly_rate_pct'      => $pct($this->request->getPost('monthly_rate_pct')),
            'interest_bonus_months' => $bonus > 0 ? $bonus : null,
            'penalty_free_days'     => $days === '' ? 11 : max(0, (int) $days),
            'early_use_penalty_pct' => $pct($this->request->getPost('early_use_penalty_pct')),
            'rules'                 => trim((string) $this->request->getPost('rules')) ?: null,
        ];
    }

    public function delete(int $id)
    {
        (new FuneralProductModel())->delete($id);

        return redirect()->to('admin/funeral-products')->with('success', 'Paquete eliminado.');
    }

    public function homesByLocation(int $locationId)
    {
        return $this->response->setJSON([
            'success' => true,
            'homes'   => (new FuneralHomeModel())->getByLocation($locationId),
        ]);
    }

    private function form(?array $product, array $plans): string
    {
        helper(['form']);

        return view('admin/funeral_products/form', [
            'product'      => $product,
            'plans'        => $plans,
            'locations'    => (new FuneralLocationModel())->orderBy('name', 'ASC')->findAll(),
            'homes'        => (new FuneralHomeModel())->getActivas(),
            'productTypes' => (new FuneralProductTypeModel())->getAllOrdered(),
        ]);
    }

    /**
     * Con tasa mensual la mensualidad la calcula el sistema (igual que la lista oficial);
     * sin tasa se respeta la que se capturó a mano. Un plan sin nombre toma "N meses".
     */
    private function savePlans(int $productId): void
    {
        $product = (new FuneralProductModel())->find($productId);
        $rate    = $product['monthly_rate_pct'] ?? null;

        $ids           = $this->request->getPost('plan_id') ?? [];
        $names         = $this->request->getPost('plan_name') ?? [];
        $enganches     = $this->request->getPost('plan_enganche') ?? [];
        $mensualidades = $this->request->getPost('plan_mensualidad') ?? [];
        $months        = $this->request->getPost('plan_months') ?? [];

        $plans = [];
        foreach ($months as $i => $m) {
            $m    = (int) $m;
            $name = trim((string) ($names[$i] ?? ''));
            if ($m < 1 || ($name === '' && trim((string) ($enganches[$i] ?? '')) === '')) {
                continue;
            }
            $enganche    = (float) ($enganches[$i] ?? 0);
            $mensualidad = $rate !== null
                ? FuneralQuote::rated((float) $product['base_price'], $enganche, $m, (float) $rate)['mensualidad']
                : (float) ($mensualidades[$i] ?? 0);

            $plans[] = [
                'id'          => $ids[$i] ?? 0,
                'name'        => $name !== '' ? $name : $m . ' meses',
                'enganche'    => $enganche,
                'mensualidad' => $mensualidad,
                'months'      => $m,
                'sort_order'  => (count($plans) + 1) * 10,
            ];
        }

        (new FuneralFinancingPlanModel())->syncForProduct($productId, $plans);
    }
}
