-- Tony · Funerario: cotizador, reglas del plan y panteón en vivo (equivale a la migración 2026-11-29-010000).
-- Ejecutar UNA vez en phpMyAdmin sobre la BD de producción. Hacer respaldo (Exportar) antes.

-- 1) Contado y reglas por paquete
ALTER TABLE funeral_products
  ADD COLUMN cash_discount_pct DECIMAL(5,2) NULL COMMENT 'Descuento de contado sobre el precio de lista (%)' AFTER base_price,
  ADD COLUMN penalty_free_days INT UNSIGNED NOT NULL DEFAULT 11 COMMENT 'Días desde la compra a partir de los cuales usar el paquete no tiene penalización' AFTER cash_discount_pct,
  ADD COLUMN early_use_penalty_pct DECIMAL(5,2) NULL COMMENT 'Penalización (%) si se usa antes de penalty_free_days; NULL = por definir' AFTER penalty_free_days,
  ADD COLUMN rules TEXT NULL COMMENT 'Reglas adicionales del plan, una por línea' AFTER early_use_penalty_pct;

-- 2) Espacios del panteón
CREATE TABLE funeral_spaces (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  funeral_location_id INT UNSIGNED NOT NULL,
  product_type_id INT UNSIGNED NULL,
  section VARCHAR(60) NOT NULL,
  row_label VARCHAR(20) NOT NULL DEFAULT '',
  number VARCHAR(20) NOT NULL,
  status ENUM('Disponible','Apartado','Vendido','Ocupado','Bloqueado') NOT NULL DEFAULT 'Disponible',
  holder_name VARCHAR(150) NULL COMMENT 'Titular o persona sepultada',
  status_date DATE NULL,
  notes TEXT NULL,
  updated_by_user_id INT UNSIGNED NULL,
  created_at DATETIME NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY funeral_location_id_section_row_label_number (funeral_location_id, section, row_label, number),
  KEY status (status),
  KEY funeral_spaces_product_type_id_foreign (product_type_id),
  CONSTRAINT funeral_spaces_funeral_location_id_foreign FOREIGN KEY (funeral_location_id) REFERENCES funeral_locations (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT funeral_spaces_product_type_id_foreign FOREIGN KEY (product_type_id) REFERENCES funeral_product_types (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 3) Corrige FK existente: borrar un tipo ya no borra en cascada paquetes, planes y cuentas
ALTER TABLE funeral_products DROP FOREIGN KEY funeral_products_product_type_id_foreign;
ALTER TABLE funeral_products ADD CONSTRAINT funeral_products_product_type_id_foreign
  FOREIGN KEY (product_type_id) REFERENCES funeral_product_types (id) ON DELETE SET NULL ON UPDATE CASCADE;

-- 4) Registrar la migración para que spark quede sincronizado
INSERT INTO migrations (version, class, `group`, namespace, time, batch)
SELECT '2026-11-29-010000', 'App\Database\Migrations\FuneralQuotesRulesSpaces', 'default', 'App', UNIX_TIMESTAMP(), COALESCE(MAX(batch), 0) + 1 FROM migrations;
