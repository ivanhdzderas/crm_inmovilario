-- Tony · Funerario: lista de precios con tasa mensual + corrección de FK (equivale a la migración 2026-12-11-010000).
-- Ejecutar UNA vez en phpMyAdmin sobre la BD de producción. Hacer respaldo (Exportar) antes.

-- 1) Tasa mensual (mensualidades calculadas como la lista oficial) y bonificación de intereses
ALTER TABLE funeral_products
  ADD COLUMN monthly_rate_pct DECIMAL(5,2) NULL COMMENT 'Interés mensual simple sobre el saldo (%); NULL = mensualidad capturada a mano' AFTER cash_discount_pct,
  ADD COLUMN interest_bonus_months INT UNSIGNED NULL COMMENT 'Plazo (meses) en que se bonifican los intereses si paga puntual; NULL = no aplica' AFTER monthly_rate_pct;

-- 2) Corrige FK: borrar un plan ya no borra en cascada el interés del prospecto (solo deja el plan sin elegir)
ALTER TABLE client_funeral_interests DROP FOREIGN KEY client_funeral_interests_selected_financing_plan_id_foreign;
ALTER TABLE client_funeral_interests ADD CONSTRAINT client_funeral_interests_selected_financing_plan_id_foreign
  FOREIGN KEY (selected_financing_plan_id) REFERENCES funeral_financing_plans (id) ON DELETE SET NULL ON UPDATE CASCADE;

-- 3) Registrar la migración para que spark quede sincronizado
INSERT INTO migrations (version, class, `group`, namespace, time, batch)
SELECT '2026-12-11-010000', 'App\\Database\\Migrations\\FuneralPriceListRates', 'default', 'App', UNIX_TIMESTAMP(), COALESCE(MAX(batch), 0) + 1 FROM migrations;
