-- Run once on a database created before the cafeteria catalog change.
-- mysql -u root uca_nutrition < database/migrate_free_menu.sql

USE uca_nutrition;

ALTER TABLE food_items DROP COLUMN IF EXISTS base_price;
ALTER TABLE meal_log_items DROP COLUMN IF EXISTS price_paid;
DROP TABLE IF EXISTS daily_menu_items;
DROP TABLE IF EXISTS daily_menus;
