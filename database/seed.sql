-- Demo accounts for UCA Nutrition.
-- Import after schema.sql. Passwords: admin123 / student123
-- admin, aida (onboarding not finished), bekzat (onboarding not finished),
-- nargiza (plan, weight log, and a week of meals).
-- Re-importing updates the demo rows in place and skips rows that already exist.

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

-- Catalog: 8 allergens, categories, and 27 cafeteria foods.
-- Safe to re-import. Rows are skipped when the name already exists.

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
  calories, protein_g, carbs_g, fat_g
)
SELECT c.id, v.name, v.description, v.portion_label, v.portion_grams,
       v.calories, v.protein_g, v.carbs_g, v.fat_g
FROM food_categories c
JOIN (
  SELECT 'Breakfast' AS category, 'Oatmeal with milk' AS name, 'Warm oats cooked in milk.' AS description, '1 bowl' AS portion_label, 250 AS portion_grams, 190 AS calories, 7.0 AS protein_g, 28.0 AS carbs_g, 5.0 AS fat_g
  UNION ALL SELECT 'Breakfast', 'Fried eggs', 'Two eggs cooked in a little oil.', '2 eggs', 100, 180, 13.0, 1.0, 14.0
  UNION ALL SELECT 'Breakfast', 'Syrniki', 'Pan-fried cheese pancakes.', '3 pieces', 150, 290, 14.0, 32.0, 12.0
  UNION ALL SELECT 'Breakfast', 'Buckwheat porridge', 'Plain boiled buckwheat.', '1 bowl', 250, 200, 7.0, 36.0, 3.0
  UNION ALL SELECT 'Soup', 'Shorpo', 'Lamb broth with potato and herbs.', '1 bowl', 350, 220, 16.0, 6.0, 14.0
  UNION ALL SELECT 'Soup', 'Mastava', 'Rice soup with vegetables.', '1 bowl', 350, 190, 9.0, 24.0, 6.0
  UNION ALL SELECT 'Soup', 'Borscht', 'Beet soup with beef.', '1 bowl', 350, 150, 6.0, 14.0, 7.0
  UNION ALL SELECT 'Main', 'Lagman', 'Hand-pulled noodles with beef and vegetables.', '1 bowl', 350, 520, 22.0, 62.0, 18.0
  UNION ALL SELECT 'Main', 'Plov', 'Rice with beef, carrot, and onion.', '1 plate', 300, 540, 20.0, 68.0, 20.0
  UNION ALL SELECT 'Main', 'Manty', 'Steamed dumplings with beef and onion.', '3 pieces', 240, 470, 22.0, 46.0, 20.0
  UNION ALL SELECT 'Main', 'Samsa', 'Baked pastry with beef and onion.', '1 piece', 140, 330, 12.0, 32.0, 16.0
  UNION ALL SELECT 'Main', 'Grilled chicken', 'Chicken breast from the grill.', '1 piece', 180, 300, 42.0, 0.0, 14.0
  UNION ALL SELECT 'Main', 'Beef cutlet', 'Pan-fried beef cutlet.', '1 piece', 120, 270, 18.0, 12.0, 16.0
  UNION ALL SELECT 'Main', 'Fish cutlet', 'Pan-fried fish cutlet.', '1 piece', 120, 230, 16.0, 14.0, 11.0
  UNION ALL SELECT 'Salad', 'Cabbage salad', 'Fresh cabbage with a light dressing.', '1 bowl', 120, 70, 2.0, 8.0, 3.0
  UNION ALL SELECT 'Salad', 'Achichuk', 'Tomato and onion salad.', '1 bowl', 120, 40, 1.0, 7.0, 1.0
  UNION ALL SELECT 'Salad', 'Olivier salad', 'Potato salad with egg and peas.', '1 bowl', 150, 210, 6.0, 12.0, 15.0
  UNION ALL SELECT 'Side', 'Mashed potato', 'Potato mashed with milk.', '1 scoop', 180, 170, 3.0, 26.0, 6.0
  UNION ALL SELECT 'Side', 'Steamed rice', 'Plain steamed rice.', '1 scoop', 150, 195, 4.0, 42.0, 1.0
  UNION ALL SELECT 'Side', 'Vegetable stir-fry', 'Cabbage and carrot with soy and sesame.', '1 plate', 200, 140, 4.0, 12.0, 8.0
  UNION ALL SELECT 'Bread', 'Lepyoshka', 'Tandoor flatbread with sesame.', '1 piece', 80, 230, 7.0, 44.0, 3.0
  UNION ALL SELECT 'Drink', 'Compote', 'Sweet dried-fruit drink.', '1 glass', 250, 90, 0.0, 22.0, 0.0
  UNION ALL SELECT 'Drink', 'Black tea', 'Tea without sugar.', '1 cup', 200, 2, 0.0, 0.5, 0.0
  UNION ALL SELECT 'Drink', 'Kefir', 'Plain kefir.', '1 glass', 250, 130, 7.0, 10.0, 6.0
  UNION ALL SELECT 'Dessert', 'Apple', 'Whole apple.', '1 piece', 150, 80, 0.3, 19.0, 0.2
  UNION ALL SELECT 'Dessert', 'Chak-chak', 'Fried dough with honey.', '1 piece', 60, 260, 4.0, 34.0, 12.0
  UNION ALL SELECT 'Dessert', 'Peanut cookie', 'Small cookie with peanuts.', '1 piece', 40, 180, 4.0, 18.0, 10.0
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

INSERT INTO food_meal_slots (food_item_id, meal_type)
SELECT f.id, m.meal_type
FROM food_items f
JOIN food_categories c ON c.id = f.category_id
JOIN (
  SELECT 'Breakfast' AS category, 'breakfast' AS meal_type
  UNION ALL SELECT 'Soup', 'lunch'
  UNION ALL SELECT 'Soup', 'dinner'
  UNION ALL SELECT 'Main', 'lunch'
  UNION ALL SELECT 'Main', 'dinner'
  UNION ALL SELECT 'Salad', 'lunch'
  UNION ALL SELECT 'Salad', 'dinner'
  UNION ALL SELECT 'Salad', 'snack'
  UNION ALL SELECT 'Side', 'lunch'
  UNION ALL SELECT 'Side', 'dinner'
  UNION ALL SELECT 'Bread', 'breakfast'
  UNION ALL SELECT 'Bread', 'lunch'
  UNION ALL SELECT 'Bread', 'dinner'
  UNION ALL SELECT 'Bread', 'snack'
  UNION ALL SELECT 'Drink', 'breakfast'
  UNION ALL SELECT 'Drink', 'lunch'
  UNION ALL SELECT 'Drink', 'dinner'
  UNION ALL SELECT 'Drink', 'snack'
  UNION ALL SELECT 'Dessert', 'breakfast'
  UNION ALL SELECT 'Dessert', 'lunch'
  UNION ALL SELECT 'Dessert', 'dinner'
  UNION ALL SELECT 'Dessert', 'snack'
) m ON m.category = c.name
WHERE NOT EXISTS (
  SELECT 1 FROM food_meal_slots existing
  WHERE existing.food_item_id = f.id AND existing.meal_type = m.meal_type
);

UPDATE food_items
SET image_path = CASE name
  WHEN 'Oatmeal with milk' THEN 'assets/img/foods/oatmeal.svg'
  WHEN 'Fried eggs' THEN 'assets/img/foods/fried-eggs.svg'
  WHEN 'Syrniki' THEN 'assets/img/foods/syrniki.svg'
  WHEN 'Buckwheat porridge' THEN 'assets/img/foods/buckwheat.svg'
  WHEN 'Shorpo' THEN 'assets/img/foods/shorpo.svg'
  WHEN 'Mastava' THEN 'assets/img/foods/mastava.svg'
  WHEN 'Borscht' THEN 'assets/img/foods/borscht.svg'
  WHEN 'Lagman' THEN 'assets/img/foods/lagman.svg'
  WHEN 'Plov' THEN 'assets/img/foods/plov.svg'
  WHEN 'Manty' THEN 'assets/img/foods/manty.svg'
  WHEN 'Samsa' THEN 'assets/img/foods/samsa.svg'
  WHEN 'Grilled chicken' THEN 'assets/img/foods/grilled-chicken.svg'
  WHEN 'Beef cutlet' THEN 'assets/img/foods/beef-cutlet.svg'
  WHEN 'Fish cutlet' THEN 'assets/img/foods/fish-cutlet.svg'
  WHEN 'Cabbage salad' THEN 'assets/img/foods/cabbage-salad.svg'
  WHEN 'Achichuk' THEN 'assets/img/foods/achichuk.svg'
  WHEN 'Olivier salad' THEN 'assets/img/foods/olivier.svg'
  WHEN 'Mashed potato' THEN 'assets/img/foods/mashed-potato.svg'
  WHEN 'Steamed rice' THEN 'assets/img/foods/steamed-rice.svg'
  WHEN 'Vegetable stir-fry' THEN 'assets/img/foods/vegetable-stir-fry.svg'
  WHEN 'Lepyoshka' THEN 'assets/img/foods/lepyoshka.svg'
  WHEN 'Compote' THEN 'assets/img/foods/compote.svg'
  WHEN 'Black tea' THEN 'assets/img/foods/black-tea.svg'
  WHEN 'Kefir' THEN 'assets/img/foods/kefir.svg'
  WHEN 'Apple' THEN 'assets/img/foods/apple.svg'
  WHEN 'Chak-chak' THEN 'assets/img/foods/chak-chak.svg'
  WHEN 'Peanut cookie' THEN 'assets/img/foods/peanut-cookie.svg'
  ELSE image_path
END
WHERE name IN (
  'Oatmeal with milk', 'Fried eggs', 'Syrniki', 'Buckwheat porridge',
  'Shorpo', 'Mastava', 'Borscht', 'Lagman', 'Plov', 'Manty', 'Samsa',
  'Grilled chicken', 'Beef cutlet', 'Fish cutlet', 'Cabbage salad', 'Achichuk',
  'Olivier salad', 'Mashed potato', 'Steamed rice', 'Vegetable stir-fry',
  'Lepyoshka', 'Compote', 'Black tea', 'Kefir', 'Apple', 'Chak-chak', 'Peanut cookie'
);

-- Nargiza has finished onboarding, so the weight log and the 7-day chart have something to show.
-- Same student password as Aida and Bekzat. Targets match NutritionCalculator for
-- female, 62 kg, 165 cm, age 21, moderate, maintenance: 1385 / 2147 / 2147 / 87 / 315 / 60.

INSERT INTO users (email, password_hash, full_name, role, is_active, onboarding_done) VALUES
(
  'nargiza@uca.edu',
  '$2y$10$1pVu9QtktrtHE9YB3hs4.Ob337ByN00BDVkAtXnHsORGf2Mzoer.y',
  'Nargiza Student',
  'student',
  1,
  1
)
ON DUPLICATE KEY UPDATE
  password_hash = VALUES(password_hash),
  full_name = VALUES(full_name),
  role = VALUES(role),
  is_active = VALUES(is_active),
  onboarding_done = 1;

INSERT INTO user_profiles (user_id, birth_date, gender, height_cm, activity_level, fitness_goal)
SELECT id, '2005-03-12', 'female', 165, 'moderate', 'maintenance'
FROM users
WHERE email = 'nargiza@uca.edu'
ON DUPLICATE KEY UPDATE
  birth_date = VALUES(birth_date),
  gender = VALUES(gender),
  height_cm = VALUES(height_cm),
  activity_level = VALUES(activity_level),
  fitness_goal = VALUES(fitness_goal);

INSERT INTO user_allergens (user_id, allergen_id)
SELECT u.id, a.id
FROM users u
JOIN allergens a ON a.name = 'Milk'
WHERE u.email = 'nargiza@uca.edu'
AND NOT EXISTS (
  SELECT 1 FROM user_allergens existing
  WHERE existing.user_id = u.id AND existing.allergen_id = a.id
);

INSERT INTO nutrition_goals (user_id, fitness_goal, bmr, tdee, calories, protein_g, carbs_g, fat_g, valid_from)
SELECT u.id, 'maintenance', 1385, 2147, 2147, 87, 315, 60, CURDATE()
FROM users u
WHERE u.email = 'nargiza@uca.edu'
AND NOT EXISTS (
  SELECT 1 FROM nutrition_goals existing
  WHERE existing.user_id = u.id AND existing.valid_from = CURDATE()
);

INSERT INTO weight_logs (user_id, log_date, weight_kg)
SELECT u.id, DATE_SUB(CURDATE(), INTERVAL days.n DAY), days.weight_kg
FROM users u
JOIN (
  SELECT 7 AS n, 63.40 AS weight_kg
  UNION ALL SELECT 6, 63.10
  UNION ALL SELECT 5, 62.80
  UNION ALL SELECT 4, 62.50
  UNION ALL SELECT 3, 62.40
  UNION ALL SELECT 2, 62.20
  UNION ALL SELECT 1, 62.10
  UNION ALL SELECT 0, 62.00
) days
WHERE u.email = 'nargiza@uca.edu'
AND NOT EXISTS (
  SELECT 1 FROM weight_logs existing
  WHERE existing.user_id = u.id
    AND existing.log_date = DATE_SUB(CURDATE(), INTERVAL days.n DAY)
);

INSERT INTO meal_logs (user_id, log_date, meal_type)
SELECT u.id, DATE_SUB(CURDATE(), INTERVAL plan.n DAY), plan.meal
FROM users u
JOIN (
  SELECT 0 AS n, 'breakfast' AS meal UNION ALL SELECT 0, 'lunch'
  UNION ALL SELECT 1, 'breakfast' UNION ALL SELECT 1, 'lunch' UNION ALL SELECT 1, 'dinner'
  UNION ALL SELECT 2, 'breakfast' UNION ALL SELECT 2, 'lunch' UNION ALL SELECT 2, 'dinner'
  UNION ALL SELECT 3, 'breakfast' UNION ALL SELECT 3, 'lunch' UNION ALL SELECT 3, 'dinner'
  UNION ALL SELECT 4, 'breakfast' UNION ALL SELECT 4, 'lunch' UNION ALL SELECT 4, 'dinner'
  UNION ALL SELECT 5, 'breakfast' UNION ALL SELECT 5, 'lunch' UNION ALL SELECT 5, 'dinner'
  UNION ALL SELECT 6, 'breakfast' UNION ALL SELECT 6, 'lunch' UNION ALL SELECT 6, 'dinner'
) plan
WHERE u.email = 'nargiza@uca.edu'
AND NOT EXISTS (
  SELECT 1 FROM meal_logs existing
  WHERE existing.user_id = u.id
    AND existing.log_date = DATE_SUB(CURDATE(), INTERVAL plan.n DAY)
    AND existing.meal_type = plan.meal
);

INSERT INTO meal_log_items (
  meal_log_id, food_item_id, food_name, servings, calories, protein_g, carbs_g, fat_g
)
SELECT m.id, f.id, f.name, 1.00, f.calories, f.protein_g, f.carbs_g, f.fat_g
FROM users u
JOIN meal_logs m ON m.user_id = u.id
JOIN (
  SELECT 0 AS n, 'breakfast' AS meal, 'Buckwheat porridge' AS food
  UNION ALL SELECT 0, 'lunch', 'Lagman'
  UNION ALL SELECT 0, 'lunch', 'Cabbage salad'
  UNION ALL SELECT 1, 'breakfast', 'Fried eggs'
  UNION ALL SELECT 1, 'lunch', 'Plov'
  UNION ALL SELECT 1, 'lunch', 'Lepyoshka'
  UNION ALL SELECT 1, 'dinner', 'Grilled chicken'
  UNION ALL SELECT 1, 'dinner', 'Steamed rice'
  UNION ALL SELECT 2, 'breakfast', 'Buckwheat porridge'
  UNION ALL SELECT 2, 'lunch', 'Manty'
  UNION ALL SELECT 2, 'dinner', 'Grilled chicken'
  UNION ALL SELECT 2, 'dinner', 'Apple'
  UNION ALL SELECT 3, 'breakfast', 'Fried eggs'
  UNION ALL SELECT 3, 'lunch', 'Lagman'
  UNION ALL SELECT 3, 'lunch', 'Compote'
  UNION ALL SELECT 3, 'dinner', 'Plov'
  UNION ALL SELECT 4, 'breakfast', 'Buckwheat porridge'
  UNION ALL SELECT 4, 'lunch', 'Shorpo'
  UNION ALL SELECT 4, 'lunch', 'Lepyoshka'
  UNION ALL SELECT 4, 'dinner', 'Grilled chicken'
  UNION ALL SELECT 5, 'breakfast', 'Fried eggs'
  UNION ALL SELECT 5, 'lunch', 'Plov'
  UNION ALL SELECT 5, 'lunch', 'Cabbage salad'
  UNION ALL SELECT 5, 'dinner', 'Manty'
  UNION ALL SELECT 5, 'dinner', 'Compote'
  UNION ALL SELECT 6, 'breakfast', 'Buckwheat porridge'
  UNION ALL SELECT 6, 'lunch', 'Lagman'
  UNION ALL SELECT 6, 'lunch', 'Apple'
  UNION ALL SELECT 6, 'dinner', 'Grilled chicken'
  UNION ALL SELECT 6, 'dinner', 'Steamed rice'
) plan ON m.log_date = DATE_SUB(CURDATE(), INTERVAL plan.n DAY) AND m.meal_type = plan.meal
JOIN food_items f ON f.name = plan.food
WHERE u.email = 'nargiza@uca.edu'
AND NOT EXISTS (
  SELECT 1 FROM meal_log_items existing
  WHERE existing.meal_log_id = m.id AND existing.food_name = f.name
);
