<?php

namespace App\Models;

use CodeIgniter\Model;

class FuneralSpaceModel extends Model
{
    public const STATUSES = ['Disponible', 'Apartado', 'Vendido', 'Ocupado', 'Bloqueado'];

    protected $table         = 'funeral_spaces';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'funeral_location_id', 'product_type_id', 'section', 'row_label', 'number',
        'status', 'holder_name', 'status_date', 'notes', 'updated_by_user_id',
    ];
    protected $useTimestamps = true;

    /** Espacios de un lugar ordenados por sección, fila y número (natural: 2 antes que 10). */
    public function getByLocation(int $locationId): array
    {
        return $this->select('funeral_spaces.*, funeral_product_types.name as type_name')
            ->join('funeral_product_types', 'funeral_product_types.id = funeral_spaces.product_type_id', 'left')
            ->where('funeral_location_id', $locationId)
            ->orderBy('section', 'ASC')
            ->orderBy('row_label', 'ASC')
            ->orderBy('LENGTH(number)', 'ASC', false)
            ->orderBy('number', 'ASC')
            ->findAll() ?: [];
    }

    /** Conteo por estado: ['Disponible' => n, ...] con todos los estados presentes. */
    public function countByStatus(int $locationId): array
    {
        $counts = array_fill_keys(self::STATUSES, 0);
        $rows   = $this->select('status, COUNT(*) as n')->where('funeral_location_id', $locationId)->groupBy('status')->findAll();
        foreach ($rows as $r) {
            $counts[$r['status']] = (int) $r['n'];
        }

        return $counts;
    }

    /** Marca de última modificación para que el tablero sepa si debe redibujar. */
    public function lastChange(int $locationId): string
    {
        // Huella del contenido: detecta dos cambios en el mismo segundo y ediciones fuera del panel
        $row = $this->db->query(
            "SELECT COUNT(*) AS n, COALESCE(SUM(CRC32(CONCAT_WS('|', id, status, holder_name, status_date, notes, product_type_id))), 0) AS h
               FROM funeral_spaces WHERE funeral_location_id = ?",
            [$locationId]
        )->getRowArray();

        return ($row['n'] ?? 0) . '-' . ($row['h'] ?? 0);
    }
}
