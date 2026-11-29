-- Demo accounts for UCA Nutrition.
-- Import after schema.sql. Passwords: admin123 / student123
-- Re-importing updates the three demo rows in place.

USE uca_nutrition;

INSERT INTO users (email, password_hash, full_name, role, is_active, onboarding_done) VALUES
(
  'admin@uca.edu',
  '$2y$10$kw1gdZIjr/rvLFIvzqq3xerJPriwuovushj8FDiLRLAdr4NhUunci',
  'Cafeteria Admin',
  'admin',
  1,
  1
),
(
  'aida@uca.edu',
  '$2y$10$1pVu9QtktrtHE9YB3hs4.Ob337ByN00BDVkAtXnHsORGf2Mzoer.y',
  'Aida Student',
  'student',
  1,
  0
),
(
  'bekzat@uca.edu',
  '$2y$10$6jkbrYjqZQuuzzysXCqfbeC.ZP12CCkpx3WOVhFDkiE/yOfXdjf7e',
  'Bekzat Student',
  'student',
  1,
  0
)
ON DUPLICATE KEY UPDATE
  password_hash = VALUES(password_hash),
  full_name = VALUES(full_name),
  role = VALUES(role),
  is_active = VALUES(is_active);

-- Catalog: 8 allergens, categories, 27 cafeteria foods, and today's menu.
-- Safe to re-import. Prices are in som. Rows are skipped when the name already exists.

INSERT INTO allergens (name) VALUES
  ('Gluten'),
  ('Milk'),
  ('Eggs'),
  ('Fish'),
  ('Peanuts'),
  ('Soy'),
  ('Sesame'),
  ('Mustard')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO food_categories (name, sort_order) VALUES
  ('Breakfast', 10),
  ('Soup', 20),
  ('Main', 30),
  ('Salad', 40),
  ('Side', 50),
  ('Bread', 60),
  ('Drink', 70),
  ('Dessert', 80)
ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);

INSERT INTO food_items (
  category_id, name, description, portion_label, portion_grams,
  calories, protein_g, carbs_g, fat_g, base_price
)
SELECT c.id, v.name, v.description, v.portion_label, v.portion_grams,
       v.calories, v.protein_g, v.carbs_g, v.fat_g, v.base_price
FROM food_categories c
JOIN (
  SELECT 'Breakfast' AS category, 'Oatmeal with milk' AS name, 'Warm oats cooked in milk.' AS description, '1 bowl' AS portion_label, 250 AS portion_grams, 190 AS calories, 7.0 AS protein_g, 28.0 AS carbs_g, 5.0 AS fat_g, 40.00 AS base_price
  UNION ALL SELECT 'Breakfast', 'Fried eggs', 'Two eggs cooked in a little oil.', '2 eggs', 100, 180, 13.0, 1.0, 14.0, 45.00
  UNION ALL SELECT 'Breakfast', 'Syrniki', 'Pan-fried cheese pancakes.', '3 pieces', 150, 290, 14.0, 32.0, 12.0, 70.00
  UNION ALL SELECT 'Breakfast', 'Buckwheat porridge', 'Plain boiled buckwheat.', '1 bowl', 250, 200, 7.0, 36.0, 3.0, 35.00
  UNION ALL SELECT 'Soup', 'Shorpo', 'Lamb broth with potato and herbs.', '1 bowl', 350, 220, 16.0, 6.0, 14.0, 80.00
  UNION ALL SELECT 'Soup', 'Mastava', 'Rice soup with vegetables.', '1 bowl', 350, 190, 9.0, 24.0, 6.0, 70.00
  UNION ALL SELECT 'Soup', 'Borscht', 'Beet soup with beef.', '1 bowl', 350, 150, 6.0, 14.0, 7.0, 65.00
  UNION ALL SELECT 'Main', 'Lagman', 'Hand-pulled noodles with beef and vegetables.', '1 bowl', 350, 520, 22.0, 62.0, 18.0, 150.00
  UNION ALL SELECT 'Main', 'Plov', 'Rice with beef, carrot, and onion.', '1 plate', 300, 540, 20.0, 68.0, 20.0, 140.00
  UNION ALL SELECT 'Main', 'Manty', 'Steamed dumplings with beef and onion.', '3 pieces', 240, 470, 22.0, 46.0, 20.0, 130.00
  UNION ALL SELECT 'Main', 'Samsa', 'Baked pastry with beef and onion.', '1 piece', 140, 330, 12.0, 32.0, 16.0, 70.00
  UNION ALL SELECT 'Main', 'Grilled chicken', 'Chicken breast from the grill.', '1 piece', 180, 300, 42.0, 0.0, 14.0, 160.00
  UNION ALL SELECT 'Main', 'Beef cutlet', 'Pan-fried beef cutlet.', '1 piece', 120, 270, 18.0, 12.0, 16.0, 90.00
  UNION ALL SELECT 'Main', 'Fish cutlet', 'Pan-fried fish cutlet.', '1 piece', 120, 230, 16.0, 14.0, 11.0, 95.00
  UNION ALL SELECT 'Salad', 'Cabbage salad', 'Fresh cabbage with a light dressing.', '1 bowl', 120, 70, 2.0, 8.0, 3.0, 25.00
  UNION ALL SELECT 'Salad', 'Achichuk', 'Tomato and onion salad.', '1 bowl', 120, 40, 1.0, 7.0, 1.0, 25.00
  UNION ALL SELECT 'Salad', 'Olivier salad', 'Potato salad with egg and peas.', '1 bowl', 150, 210, 6.0, 12.0, 15.0, 60.00
  UNION ALL SELECT 'Side', 'Mashed potato', 'Potato mashed with milk.', '1 scoop', 180, 170, 3.0, 26.0, 6.0, 35.00
  UNION ALL SELECT 'Side', 'Steamed rice', 'Plain steamed rice.', '1 scoop', 150, 195, 4.0, 42.0, 1.0, 30.00
  UNION ALL SELECT 'Side', 'Vegetable stir-fry', 'Cabbage and carrot with soy and sesame.', '1 plate', 200, 140, 4.0, 12.0, 8.0, 55.00
  UNION ALL SELECT 'Bread', 'Lepyoshka', 'Tandoor flatbread with sesame.', '1 piece', 80, 230, 7.0, 44.0, 3.0, 20.00
  UNION ALL SELECT 'Drink', 'Compote', 'Sweet dried-fruit drink.', '1 glass', 250, 90, 0.0, 22.0, 0.0, 15.00
  UNION ALL SELECT 'Drink', 'Black tea', 'Tea without sugar.', '1 cup', 200, 2, 0.0, 0.5, 0.0, 10.00
  UNION ALL SELECT 'Drink', 'Kefir', 'Plain kefir.', '1 glass', 250, 130, 7.0, 10.0, 6.0, 35.00
  UNION ALL SELECT 'Dessert', 'Apple', 'Whole apple.', '1 piece', 150, 80, 0.3, 19.0, 0.2, 20.00
  UNION ALL SELECT 'Dessert', 'Chak-chak', 'Fried dough with honey.', '1 piece', 60, 260, 4.0, 34.0, 12.0, 50.00
  UNION ALL SELECT 'Dessert', 'Peanut cookie', 'Small cookie with peanuts.', '1 piece', 40, 180, 4.0, 18.0, 10.0, 30.00
) v ON v.category = c.name
WHERE NOT EXISTS (
  SELECT 1 FROM food_items existing WHERE existing.name = v.name
);

INSERT INTO food_allergens (food_item_id, allergen_id)
SELECT f.id, a.id
FROM (
  SELECT 'Oatmeal with milk' AS food, 'Gluten' AS allergen
  UNION ALL SELECT 'Oatmeal with milk', 'Milk'
  UNION ALL SELECT 'Fried eggs', 'Eggs'
  UNION ALL SELECT 'Syrniki', 'Gluten'
  UNION ALL SELECT 'Syrniki', 'Milk'
  UNION ALL SELECT 'Syrniki', 'Eggs'
  UNION ALL SELECT 'Lagman', 'Gluten'
  UNION ALL SELECT 'Manty', 'Gluten'
  UNION ALL SELECT 'Samsa', 'Gluten'
  UNION ALL SELECT 'Beef cutlet', 'Gluten'
  UNION ALL SELECT 'Beef cutlet', 'Eggs'
  UNION ALL SELECT 'Fish cutlet', 'Fish'
  UNION ALL SELECT 'Fish cutlet', 'Gluten'
  UNION ALL SELECT 'Fish cutlet', 'Eggs'
  UNION ALL SELECT 'Olivier salad', 'Eggs'
  UNION ALL SELECT 'Olivier salad', 'Mustard'
  UNION ALL SELECT 'Mashed potato', 'Milk'
  UNION ALL SELECT 'Vegetable stir-fry', 'Soy'
  UNION ALL SELECT 'Vegetable stir-fry', 'Sesame'
  UNION ALL SELECT 'Lepyoshka', 'Gluten'
  UNION ALL SELECT 'Lepyoshka', 'Sesame'
  UNION ALL SELECT 'Kefir', 'Milk'
  UNION ALL SELECT 'Chak-chak', 'Gluten'
  UNION ALL SELECT 'Chak-chak', 'Eggs'
  UNION ALL SELECT 'Peanut cookie', 'Peanuts'
  UNION ALL SELECT 'Peanut cookie', 'Gluten'
) map
JOIN food_items f ON f.name = map.food
JOIN allergens a ON a.name = map.allergen
WHERE NOT EXISTS (
  SELECT 1 FROM food_allergens existing
  WHERE existing.food_item_id = f.id AND existing.allergen_id = a.id
);

INSERT INTO daily_menus (menu_date, is_published)
SELECT CURDATE(), 1
WHERE NOT EXISTS (
  SELECT 1 FROM daily_menus WHERE menu_date = CURDATE()
);

INSERT INTO daily_menu_items (menu_id, food_item_id, price, quantity_left, is_available)
SELECT m.id, f.id, f.base_price, 40, 1
FROM daily_menus m
JOIN food_items f ON f.name IN (
  'Shorpo', 'Borscht', 'Lagman', 'Plov', 'Manty', 'Grilled chicken',
  'Cabbage salad', 'Achichuk', 'Steamed rice', 'Lepyoshka', 'Compote', 'Apple'
)
WHERE m.menu_date = CURDATE()
AND NOT EXISTS (
  SELECT 1 FROM daily_menu_items existing
  WHERE existing.menu_id = m.id AND existing.food_item_id = f.id
);
