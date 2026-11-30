<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Cotizador, reglas del plan y control de espacios del panteón.
 * - funeral_products: descuento de contado, días sin penalización, % de penalización y reglas extra.
 * - funeral_spaces: inventario de lotes/criptas/nichos por lugar con su estado en vivo.
 */
class FuneralQuotesRulesSpaces extends Migration
{
    public function up()
    {
        $this->forge->addColumn('funeral_products', [
            'cash_discount_pct' => [
                'type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true, 'after' => 'base_price',
                'comment' => 'Descuento de contado sobre el precio de lista (%)',
            ],
            'penalty_free_days' => [
                'type' => 'INT', 'unsigned' => true, 'default' => 11, 'after' => 'cash_discount_pct',
                'comment' => 'Días desde la compra a partir de los cuales usar el paquete no tiene penalización',
            ],
            'early_use_penalty_pct' => [
                'type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true, 'after' => 'penalty_free_days',
                'comment' => 'Penalización (%) si se usa antes de penalty_free_days; NULL = por definir',
            ],
            'rules' => [
                'type' => 'TEXT', 'null' => true, 'after' => 'early_use_penalty_pct',
                'comment' => 'Reglas adicionales del plan, una por línea',
            ],
        ]);

        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'funeral_location_id' => ['type' => 'INT', 'unsigned' => true],
            'product_type_id'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'section'             => ['type' => 'VARCHAR', 'constraint' => 60],
            'row_label'           => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => ''],
            'number'              => ['type' => 'VARCHAR', 'constraint' => 20],
            'status'              => ['type' => 'ENUM', 'constraint' => ['Disponible', 'Apartado', 'Vendido', 'Ocupado', 'Bloqueado'], 'default' => 'Disponible'],
            'holder_name'         => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'comment' => 'Titular o persona sepultada'],
            'status_date'         => ['type' => 'DATE', 'null' => true],
            'notes'               => ['type' => 'TEXT', 'null' => true],
            'updated_by_user_id'  => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['funeral_location_id', 'section', 'row_label', 'number']);
        $this->forge->addKey('status');
        $this->forge->addForeignKey('funeral_location_id', 'funeral_locations', 'id', 'CASCADE', 'CASCADE');
        // Firma de CI4: (campo, tabla, columna, onUpdate, onDelete) → borrar un tipo deja el espacio sin tipo
        $this->forge->addForeignKey('product_type_id', 'funeral_product_types', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('funeral_spaces');

        // Corrige la FK existente (se creó con onUpdate/onDelete invertidos): borrar un tipo
        // borraba en cascada paquetes, planes y cuentas. Ahora solo deja el paquete sin tipo.
        $this->db->query('ALTER TABLE funeral_products DROP FOREIGN KEY funeral_products_product_type_id_foreign');
        $this->db->query('ALTER TABLE funeral_products ADD CONSTRAINT funeral_products_product_type_id_foreign FOREIGN KEY (product_type_id) REFERENCES funeral_product_types (id) ON DELETE SET NULL ON UPDATE CASCADE');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE funeral_products DROP FOREIGN KEY funeral_products_product_type_id_foreign');
        $this->db->query('ALTER TABLE funeral_products ADD CONSTRAINT funeral_products_product_type_id_foreign FOREIGN KEY (product_type_id) REFERENCES funeral_product_types (id) ON DELETE CASCADE ON UPDATE SET NULL');
        $this->forge->dropTable('funeral_spaces', true);
        $this->forge->dropColumn('funeral_products', ['cash_discount_pct', 'penalty_free_days', 'early_use_penalty_pct', 'rules']);
    }
}
