<?php

namespace App\Models;

use App\Helpers\CatalogoFunerarioHelper;
use CodeIgniter\Model;

class FuneralFinancingPlanModel extends Model
{
    protected $table         = 'funeral_financing_plans';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['funeral_product_id', 'name', 'enganche', 'mensualidad', 'months', 'sort_order', 'is_active'];
    protected $useTimestamps = true;

    public function getByProduct(int $productId, bool $onlyActive = false): array
    {
        $builder = $this->where('funeral_product_id', $productId)->orderBy('sort_order', 'ASC')->orderBy('months', 'ASC');
        if ($onlyActive) {
            $builder->where('is_active', 1);
        }

        return $builder->findAll() ?: [];
    }

    /**
     * Guarda los planes del formulario conservando sus IDs (los prospectos y cuentas apuntan a ellos).
     * Los planes quitados se borran si nadie los usa; si un prospecto los tiene, solo se desactivan.
     *
     * @param list<array{id?:mixed,name:string,enganche:mixed,mensualidad:mixed,months:mixed,sort_order?:int}> $plans
     */
    public function syncForProduct(int $productId, array $plans): void
    {
        $existing = array_column($this->where('funeral_product_id', $productId)->findAll(), null, 'id');
        $kept     = [];

        foreach ($plans as $i => $plan) {
            $row = [
                'name'        => $plan['name'],
                'enganche'    => (float) ($plan['enganche'] ?? 0),
                'mensualidad' => (float) ($plan['mensualidad'] ?? 0),
                'months'      => max(1, (int) ($plan['months'] ?? 12)),
                'sort_order'  => (int) ($plan['sort_order'] ?? ($i + 1) * 10),
                'is_active'   => 1,
            ];
            $id = (int) ($plan['id'] ?? 0);
            if ($id > 0 && isset($existing[$id])) {
                $this->update($id, $row);
                $kept[] = $id;
            } else {
                $this->insert($row + ['funeral_product_id' => $productId]);
            }
        }

        foreach (array_diff(array_keys($existing), $kept) as $id) {
            $this->isInUse((int) $id) ? $this->update($id, ['is_active' => 0]) : $this->delete($id);
        }
    }

    private function isInUse(int $planId): bool
    {
        return $this->db->table('client_funeral_interests')->where('selected_financing_plan_id', $planId)->countAllResults() > 0
            || $this->db->table('client_funeral_interest_plans')->where('funeral_financing_plan_id', $planId)->countAllResults() > 0;
    }

    public function replaceForProduct(int $productId, array $plans): void
    {
        $this->where('funeral_product_id', $productId)->delete();

        foreach ($plans as $i => $plan) {
            if (empty($plan['name'])) {
                continue;
            }
            $this->insert([
                'funeral_product_id' => $productId,
                'name'               => $plan['name'],
                'enganche'           => (float) ($plan['enganche'] ?? 0),
                'mensualidad'        => (float) ($plan['mensualidad'] ?? 0),
                'months'             => max(1, (int) ($plan['months'] ?? 12)),
                'sort_order'         => (int) ($plan['sort_order'] ?? ($i + 1) * 10),
                'is_active'          => isset($plan['is_active']) ? (int) $plan['is_active'] : 1,
            ]);
        }
    }
}
