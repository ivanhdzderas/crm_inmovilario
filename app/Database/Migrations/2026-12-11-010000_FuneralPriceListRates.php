<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Lista de precios oficial: tasa mensual por paquete (mensualidades calculadas solas) y bonificación de intereses.
 * Corrige además la FK de client_funeral_interests.selected_financing_plan_id, que se creó con
 * onUpdate/onDelete invertidos: borrar un plan borraba en cascada el interés del prospecto.
 */
class FuneralPriceListRates extends Migration
{
    public function up()
    {
        $this->forge->addColumn('funeral_products', [
            'monthly_rate_pct' => [
                'type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true, 'after' => 'cash_discount_pct',
                'comment' => 'Interés mensual simple sobre el saldo (%); NULL = mensualidad capturada a mano',
            ],
            'interest_bonus_months' => [
                'type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'monthly_rate_pct',
                'comment' => 'Plazo (meses) en que se bonifican los intereses si paga puntual; NULL = no aplica',
            ],
        ]);

        $this->db->query('ALTER TABLE client_funeral_interests DROP FOREIGN KEY client_funeral_interests_selected_financing_plan_id_foreign');
        $this->db->query('ALTER TABLE client_funeral_interests ADD CONSTRAINT client_funeral_interests_selected_financing_plan_id_foreign FOREIGN KEY (selected_financing_plan_id) REFERENCES funeral_financing_plans (id) ON DELETE SET NULL ON UPDATE CASCADE');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE client_funeral_interests DROP FOREIGN KEY client_funeral_interests_selected_financing_plan_id_foreign');
        $this->db->query('ALTER TABLE client_funeral_interests ADD CONSTRAINT client_funeral_interests_selected_financing_plan_id_foreign FOREIGN KEY (selected_financing_plan_id) REFERENCES funeral_financing_plans (id) ON DELETE CASCADE ON UPDATE SET NULL');
        $this->forge->dropColumn('funeral_products', ['monthly_rate_pct', 'interest_bonus_months']);
    }
}
