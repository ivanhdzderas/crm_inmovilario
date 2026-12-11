-- Tony · Funerario: DATOS DE EJEMPLO de Memorial La Cantera (lista oficial del 22-may-2026, precios anteriores).
-- Opcional. Ejecutar DESPUÉS de 2026-12-11-lista-precios.sql. Se puede correr más de una vez: no duplica
-- (paquetes por clave; los planes solo se crean si el paquete aún no tiene). Después se editan en Paquetes funerarios.

-- 1) Lugar y funeraria (si no existen)
INSERT INTO funeral_locations (name, slug, description, is_active, created_at, updated_at)
SELECT 'Memorial La Cantera', 'memorial-la-cantera', 'Memorial La Cantera SAPI de CV · contratos a previsión.', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM funeral_locations WHERE slug = 'memorial-la-cantera');

INSERT INTO funeral_homes (name, slug, is_active, created_at, updated_at)
SELECT 'Memorial La Cantera', 'memorial-la-cantera', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM funeral_homes WHERE slug = 'memorial-la-cantera');

INSERT IGNORE INTO funeral_location_homes (funeral_location_id, funeral_home_id, created_at)
SELECT l.id, h.id, NOW() FROM funeral_locations l JOIN funeral_homes h ON h.slug = 'memorial-la-cantera' WHERE l.slug = 'memorial-la-cantera';

-- 2) Paquetes (5% de descuento PCR; penalización por uso anticipado queda por definir)
INSERT IGNORE INTO funeral_products (clave, name, slug, funeral_location_id, funeral_home_id, product_type_id, base_price, cash_discount_pct, monthly_rate_pct, interest_bonus_months, penalty_free_days, early_use_penalty_pct, description, status, created_at, updated_at)
SELECT 'MLC-CRIPTA-4', 'Cripta de 4 gavetas', 'cripta-de-4-gavetas', l.id, h.id, (SELECT id FROM funeral_product_types WHERE name = 'Cripta' LIMIT 1), 73990, 5.00, 1.25, 12, 11, NULL, 'Cripta familiar de 4 gavetas.', 'Disponible', NOW(), NOW()
FROM funeral_locations l JOIN funeral_homes h ON h.slug = 'memorial-la-cantera' WHERE l.slug = 'memorial-la-cantera';

INSERT IGNORE INTO funeral_products (clave, name, slug, funeral_location_id, funeral_home_id, product_type_id, base_price, cash_discount_pct, monthly_rate_pct, interest_bonus_months, penalty_free_days, early_use_penalty_pct, description, status, created_at, updated_at)
SELECT 'MLC-CRIPTA-3', 'Cripta de 3 gavetas', 'cripta-de-3-gavetas', l.id, h.id, (SELECT id FROM funeral_product_types WHERE name = 'Cripta' LIMIT 1), 55700, 5.00, 1.25, 12, 11, NULL, 'Cripta familiar de 3 gavetas.', 'Disponible', NOW(), NOW()
FROM funeral_locations l JOIN funeral_homes h ON h.slug = 'memorial-la-cantera' WHERE l.slug = 'memorial-la-cantera';

INSERT IGNORE INTO funeral_products (clave, name, slug, funeral_location_id, funeral_home_id, product_type_id, base_price, cash_discount_pct, monthly_rate_pct, interest_bonus_months, penalty_free_days, early_use_penalty_pct, description, status, created_at, updated_at)
SELECT 'MLC-CRIPTA-2', 'Cripta de 2 gavetas', 'cripta-de-2-gavetas', l.id, h.id, (SELECT id FROM funeral_product_types WHERE name = 'Cripta' LIMIT 1), 44300, 5.00, 1.25, 12, 11, NULL, 'Cripta de 2 gavetas.', 'Disponible', NOW(), NOW()
FROM funeral_locations l JOIN funeral_homes h ON h.slug = 'memorial-la-cantera' WHERE l.slug = 'memorial-la-cantera';

INSERT IGNORE INTO funeral_products (clave, name, slug, funeral_location_id, funeral_home_id, product_type_id, base_price, cash_discount_pct, monthly_rate_pct, interest_bonus_months, penalty_free_days, early_use_penalty_pct, description, status, created_at, updated_at)
SELECT 'MLC-NICHO-PREMIER', 'Nicho cuádruple Premier (niveles 3 al 6)', 'nicho-cuadruple-premier-niveles-3-al-6', l.id, h.id, (SELECT id FROM funeral_product_types WHERE name = 'Nicho' LIMIT 1), 45540, 5.00, 0, NULL, 11, NULL, 'Nicho cuádruple en niveles 3 al 6.', 'Disponible', NOW(), NOW()
FROM funeral_locations l JOIN funeral_homes h ON h.slug = 'memorial-la-cantera' WHERE l.slug = 'memorial-la-cantera';

INSERT IGNORE INTO funeral_products (clave, name, slug, funeral_location_id, funeral_home_id, product_type_id, base_price, cash_discount_pct, monthly_rate_pct, interest_bonus_months, penalty_free_days, early_use_penalty_pct, description, status, created_at, updated_at)
SELECT 'MLC-NICHO-EXCEL', 'Nicho cuádruple Excel (niveles 1 y 2)', 'nicho-cuadruple-excel-niveles-1-y-2', l.id, h.id, (SELECT id FROM funeral_product_types WHERE name = 'Nicho' LIMIT 1), 39990, 5.00, 0, NULL, 11, NULL, 'Nicho cuádruple en niveles 1 y 2.', 'Disponible', NOW(), NOW()
FROM funeral_locations l JOIN funeral_homes h ON h.slug = 'memorial-la-cantera' WHERE l.slug = 'memorial-la-cantera';

INSERT IGNORE INTO funeral_products (clave, name, slug, funeral_location_id, funeral_home_id, product_type_id, base_price, cash_discount_pct, monthly_rate_pct, interest_bonus_months, penalty_free_days, early_use_penalty_pct, description, status, created_at, updated_at)
SELECT 'MLC-CREMACION', 'Cremación', 'cremacion', l.id, h.id, (SELECT id FROM funeral_product_types WHERE name = 'Servicio de cremación' LIMIT 1), 12550, 5.00, 1.25, 12, 11, NULL, 'Servicio de cremación a previsión.', 'Disponible', NOW(), NOW()
FROM funeral_locations l JOIN funeral_homes h ON h.slug = 'memorial-la-cantera' WHERE l.slug = 'memorial-la-cantera';

-- 3) Planes 12/18/24/36 meses (mensualidad = fórmula de la lista oficial, verificada contra la hoja)
INSERT INTO funeral_financing_plans (funeral_product_id, name, enganche, mensualidad, months, sort_order, is_active, created_at, updated_at)
SELECT p.id, t.n, t.e, t.m, t.mo, t.s, 1, NOW(), NOW() FROM funeral_products p
JOIN (SELECT '12 meses' n, 4000.00 e, 6707.38 m, 12 mo, 10 s
  UNION ALL SELECT '18 meses' n, 3500.00 e, 4797.24 m, 18 mo, 20 s
  UNION ALL SELECT '24 meses' n, 2500.00 e, 3872.38 m, 24 mo, 30 s
  UNION ALL SELECT '36 meses' n, 2000.00 e, 2899.60 m, 36 mo, 40 s) t
WHERE p.clave = 'MLC-CRIPTA-4' AND NOT EXISTS (SELECT 1 FROM funeral_financing_plans x WHERE x.funeral_product_id = p.id);

INSERT INTO funeral_financing_plans (funeral_product_id, name, enganche, mensualidad, months, sort_order, is_active, created_at, updated_at)
SELECT p.id, t.n, t.e, t.m, t.mo, t.s, 1, NOW(), NOW() FROM funeral_products p
JOIN (SELECT '12 meses' n, 3500.00 e, 5002.50 m, 12 mo, 10 s
  UNION ALL SELECT '18 meses' n, 3000.00 e, 3586.53 m, 18 mo, 20 s
  UNION ALL SELECT '24 meses' n, 2000.00 e, 2908.75 m, 24 mo, 30 s
  UNION ALL SELECT '36 meses' n, 1000.00 e, 2203.19 m, 36 mo, 40 s) t
WHERE p.clave = 'MLC-CRIPTA-3' AND NOT EXISTS (SELECT 1 FROM funeral_financing_plans x WHERE x.funeral_product_id = p.id);

INSERT INTO funeral_financing_plans (funeral_product_id, name, enganche, mensualidad, months, sort_order, is_active, created_at, updated_at)
SELECT p.id, t.n, t.e, t.m, t.mo, t.s, 1, NOW(), NOW() FROM funeral_products p
JOIN (SELECT '12 meses' n, 3000.00 e, 3957.92 m, 12 mo, 10 s
  UNION ALL SELECT '18 meses' n, 2500.00 e, 2844.72 m, 18 mo, 20 s
  UNION ALL SELECT '24 meses' n, 1750.00 e, 2304.79 m, 24 mo, 30 s
  UNION ALL SELECT '36 meses' n, 1000.00 e, 1744.03 m, 36 mo, 40 s) t
WHERE p.clave = 'MLC-CRIPTA-2' AND NOT EXISTS (SELECT 1 FROM funeral_financing_plans x WHERE x.funeral_product_id = p.id);

INSERT INTO funeral_financing_plans (funeral_product_id, name, enganche, mensualidad, months, sort_order, is_active, created_at, updated_at)
SELECT p.id, t.n, t.e, t.m, t.mo, t.s, 1, NOW(), NOW() FROM funeral_products p
JOIN (SELECT '12 meses' n, 4950.00 e, 3382.50 m, 12 mo, 10 s
  UNION ALL SELECT '18 meses' n, 3300.00 e, 2346.67 m, 18 mo, 20 s
  UNION ALL SELECT '24 meses' n, 2500.00 e, 1793.33 m, 24 mo, 30 s
  UNION ALL SELECT '36 meses' n, 1650.00 e, 1219.17 m, 36 mo, 40 s) t
WHERE p.clave = 'MLC-NICHO-PREMIER' AND NOT EXISTS (SELECT 1 FROM funeral_financing_plans x WHERE x.funeral_product_id = p.id);

INSERT INTO funeral_financing_plans (funeral_product_id, name, enganche, mensualidad, months, sort_order, is_active, created_at, updated_at)
SELECT p.id, t.n, t.e, t.m, t.mo, t.s, 1, NOW(), NOW() FROM funeral_products p
JOIN (SELECT '12 meses' n, 4330.00 e, 2971.67 m, 12 mo, 10 s
  UNION ALL SELECT '18 meses' n, 2885.00 e, 2061.39 m, 18 mo, 20 s
  UNION ALL SELECT '24 meses' n, 2165.00 e, 1576.04 m, 24 mo, 30 s
  UNION ALL SELECT '36 meses' n, 1450.00 e, 1070.56 m, 36 mo, 40 s) t
WHERE p.clave = 'MLC-NICHO-EXCEL' AND NOT EXISTS (SELECT 1 FROM funeral_financing_plans x WHERE x.funeral_product_id = p.id);

INSERT INTO funeral_financing_plans (funeral_product_id, name, enganche, mensualidad, months, sort_order, is_active, created_at, updated_at)
SELECT p.id, t.n, t.e, t.m, t.mo, t.s, 1, NOW(), NOW() FROM funeral_products p
JOIN (SELECT '12 meses' n, 4330.00 e, 787.75 m, 12 mo, 10 s
  UNION ALL SELECT '18 meses' n, 2885.00 e, 657.76 m, 18 mo, 20 s
  UNION ALL SELECT '24 meses' n, 2165.00 e, 562.52 m, 24 mo, 30 s
  UNION ALL SELECT '36 meses' n, 1450.00 e, 447.08 m, 36 mo, 40 s) t
WHERE p.clave = 'MLC-CREMACION' AND NOT EXISTS (SELECT 1 FROM funeral_financing_plans x WHERE x.funeral_product_id = p.id);

