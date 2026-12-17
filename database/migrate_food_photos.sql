-- Run once on a database that still points dishes at the old drawings.
-- mysql -u root uca_nutrition < database/migrate_food_photos.sql
-- Safe to run again. Only the 27 seeded picture paths change.

USE uca_nutrition;

UPDATE food_items
SET image_path = CASE name
  WHEN 'Oatmeal with milk' THEN 'assets/img/foods/oatmeal.jpg'
  WHEN 'Fried eggs' THEN 'assets/img/foods/fried-eggs.jpg'
  WHEN 'Syrniki' THEN 'assets/img/foods/syrniki.jpg'
  WHEN 'Buckwheat porridge' THEN 'assets/img/foods/buckwheat.jpg'
  WHEN 'Shorpo' THEN 'assets/img/foods/shorpo.jpg'
  WHEN 'Mastava' THEN 'assets/img/foods/mastava.jpg'
  WHEN 'Borscht' THEN 'assets/img/foods/borscht.jpg'
  WHEN 'Lagman' THEN 'assets/img/foods/lagman.jpg'
  WHEN 'Plov' THEN 'assets/img/foods/plov.jpg'
  WHEN 'Manty' THEN 'assets/img/foods/manty.jpg'
  WHEN 'Samsa' THEN 'assets/img/foods/samsa.jpg'
  WHEN 'Grilled chicken' THEN 'assets/img/foods/grilled-chicken.jpg'
  WHEN 'Beef cutlet' THEN 'assets/img/foods/beef-cutlet.jpg'
  WHEN 'Fish cutlet' THEN 'assets/img/foods/fish-cutlet.jpg'
  WHEN 'Cabbage salad' THEN 'assets/img/foods/cabbage-salad.jpg'
  WHEN 'Achichuk' THEN 'assets/img/foods/achichuk.jpg'
  WHEN 'Olivier salad' THEN 'assets/img/foods/olivier.jpg'
  WHEN 'Mashed potato' THEN 'assets/img/foods/mashed-potato.jpg'
  WHEN 'Steamed rice' THEN 'assets/img/foods/steamed-rice.jpg'
  WHEN 'Vegetable stir-fry' THEN 'assets/img/foods/vegetable-stir-fry.jpg'
  WHEN 'Lepyoshka' THEN 'assets/img/foods/lepyoshka.jpg'
  WHEN 'Compote' THEN 'assets/img/foods/compote.jpg'
  WHEN 'Black tea' THEN 'assets/img/foods/black-tea.jpg'
  WHEN 'Kefir' THEN 'assets/img/foods/kefir.jpg'
  WHEN 'Apple' THEN 'assets/img/foods/apple.jpg'
  WHEN 'Chak-chak' THEN 'assets/img/foods/chak-chak.jpg'
  WHEN 'Peanut cookie' THEN 'assets/img/foods/peanut-cookie.jpg'
  ELSE image_path
END
WHERE name IN (
  'Oatmeal with milk', 'Fried eggs', 'Syrniki', 'Buckwheat porridge',
  'Shorpo', 'Mastava', 'Borscht', 'Lagman', 'Plov', 'Manty', 'Samsa',
  'Grilled chicken', 'Beef cutlet', 'Fish cutlet', 'Cabbage salad', 'Achichuk',
  'Olivier salad', 'Mashed potato', 'Steamed rice', 'Vegetable stir-fry',
  'Lepyoshka', 'Compote', 'Black tea', 'Kefir', 'Apple', 'Chak-chak', 'Peanut cookie'
);
