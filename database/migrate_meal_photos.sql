-- Run once on a database created before meal photos.
-- mysql -u root uca_nutrition < database/migrate_meal_photos.sql
-- Safe to run again: slots are inserted only when missing, and only the 27
-- seeded dishes get a picture path.

USE uca_nutrition;

CREATE TABLE IF NOT EXISTS food_meal_slots (
  food_item_id INT UNSIGNED NOT NULL,
  meal_type ENUM('breakfast','lunch','dinner','snack') NOT NULL,
  PRIMARY KEY (food_item_id, meal_type),
  FOREIGN KEY (food_item_id) REFERENCES food_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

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
