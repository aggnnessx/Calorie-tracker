create table allergens (
  id integer generated always as identity primary key,
  name text not null unique
);

create table food_categories (
  id integer generated always as identity primary key,
  name text not null unique,
  sort_order integer not null
);

create table food_items (
  id integer generated always as identity primary key,
  category_id integer not null references food_categories (id),
  name text not null unique,
  description text not null,
  portion_label text not null,
  portion_grams integer not null,
  calories numeric not null,
  protein_g numeric not null,
  carbs_g numeric not null,
  fat_g numeric not null,
  image_path text not null,
  is_active boolean not null default true
);

create table food_allergens (
  food_item_id integer not null references food_items (id),
  allergen_id integer not null references allergens (id),
  primary key (food_item_id, allergen_id)
);

create table food_meal_slots (
  food_item_id integer not null references food_items (id),
  meal_type text not null check (meal_type in ('breakfast', 'lunch', 'dinner', 'snack')),
  primary key (food_item_id, meal_type)
);

create table profiles (
  owner text primary key,
  birth_date date not null,
  gender text not null check (gender in ('male', 'female')),
  height_cm numeric not null,
  weight_kg numeric not null,
  activity_level text not null,
  fitness_goal text not null,
  updated_at timestamptz not null default now()
);

create table profile_allergens (
  owner text not null references profiles (owner),
  allergen_id integer not null references allergens (id),
  primary key (owner, allergen_id)
);

create table nutrition_goals (
  id integer generated always as identity primary key,
  owner text not null,
  calories integer not null,
  protein_g integer not null,
  carbs_g integer not null,
  fat_g integer not null,
  bmr integer not null,
  tdee integer not null,
  created_at timestamptz not null default now()
);

create table meal_logs (
  id integer generated always as identity primary key,
  owner text not null,
  log_date date not null,
  meal_type text not null check (meal_type in ('breakfast', 'lunch', 'dinner', 'snack')),
  unique (owner, log_date, meal_type)
);

create table meal_log_items (
  id integer generated always as identity primary key,
  meal_log_id integer not null references meal_logs (id) on delete cascade,
  food_item_id integer,
  name text not null,
  servings numeric not null,
  calories numeric not null,
  protein_g numeric not null,
  carbs_g numeric not null,
  fat_g numeric not null
);

create table weight_logs (
  id integer generated always as identity primary key,
  owner text not null,
  weighed_on date not null,
  weight_kg numeric not null,
  unique (owner, weighed_on)
);

create index meal_logs_owner_date on meal_logs (owner, log_date);
create index weight_logs_owner_date on weight_logs (owner, weighed_on);
create index nutrition_goals_owner on nutrition_goals (owner, created_at desc);

insert into allergens (name) values
  ('Gluten'),
  ('Milk'),
  ('Eggs'),
  ('Fish'),
  ('Peanuts'),
  ('Soy'),
  ('Sesame'),
  ('Mustard');

insert into food_categories (name, sort_order) values
  ('Breakfast', 10),
  ('Soup', 20),
  ('Main', 30),
  ('Salad', 40),
  ('Side', 50),
  ('Bread', 60),
  ('Drink', 70),
  ('Dessert', 80);

insert into food_items (
  category_id, name, description, portion_label, portion_grams,
  calories, protein_g, carbs_g, fat_g, image_path
)
select c.id, v.name, v.description, v.portion_label, v.portion_grams::integer,
       v.calories::numeric, v.protein_g::numeric, v.carbs_g::numeric, v.fat_g::numeric, v.image_path
from food_categories c
join (values
  ('Breakfast', 'Oatmeal with milk', 'Warm oats cooked in milk.', '1 bowl', 250, 190, 7.0, 28.0, 5.0, 'assets/img/foods/oatmeal.jpg'),
  ('Breakfast', 'Fried eggs', 'Two eggs cooked in a little oil.', '2 eggs', 100, 180, 13.0, 1.0, 14.0, 'assets/img/foods/fried-eggs.jpg'),
  ('Breakfast', 'Syrniki', 'Pan-fried cheese pancakes.', '3 pieces', 150, 290, 14.0, 32.0, 12.0, 'assets/img/foods/syrniki.jpg'),
  ('Breakfast', 'Buckwheat porridge', 'Plain boiled buckwheat.', '1 bowl', 250, 200, 7.0, 36.0, 3.0, 'assets/img/foods/buckwheat.jpg'),
  ('Soup', 'Shorpo', 'Lamb broth with potato and herbs.', '1 bowl', 350, 220, 16.0, 6.0, 14.0, 'assets/img/foods/shorpo.jpg'),
  ('Soup', 'Mastava', 'Rice soup with vegetables.', '1 bowl', 350, 190, 9.0, 24.0, 6.0, 'assets/img/foods/mastava.jpg'),
  ('Soup', 'Borscht', 'Beet soup with beef.', '1 bowl', 350, 150, 6.0, 14.0, 7.0, 'assets/img/foods/borscht.jpg'),
  ('Main', 'Lagman', 'Hand-pulled noodles with beef and vegetables.', '1 bowl', 350, 520, 22.0, 62.0, 18.0, 'assets/img/foods/lagman.jpg'),
  ('Main', 'Plov', 'Rice with beef, carrot, and onion.', '1 plate', 300, 540, 20.0, 68.0, 20.0, 'assets/img/foods/plov.jpg'),
  ('Main', 'Manty', 'Steamed dumplings with beef and onion.', '3 pieces', 240, 470, 22.0, 46.0, 20.0, 'assets/img/foods/manty.jpg'),
  ('Main', 'Samsa', 'Baked pastry with beef and onion.', '1 piece', 140, 330, 12.0, 32.0, 16.0, 'assets/img/foods/samsa.jpg'),
  ('Main', 'Grilled chicken', 'Chicken breast from the grill.', '1 piece', 180, 300, 42.0, 0.0, 14.0, 'assets/img/foods/grilled-chicken.jpg'),
  ('Main', 'Beef cutlet', 'Pan-fried beef cutlet.', '1 piece', 120, 270, 18.0, 12.0, 16.0, 'assets/img/foods/beef-cutlet.jpg'),
  ('Main', 'Fish cutlet', 'Pan-fried fish cutlet.', '1 piece', 120, 230, 16.0, 14.0, 11.0, 'assets/img/foods/fish-cutlet.jpg'),
  ('Salad', 'Cabbage salad', 'Fresh cabbage with a light dressing.', '1 bowl', 120, 70, 2.0, 8.0, 3.0, 'assets/img/foods/cabbage-salad.jpg'),
  ('Salad', 'Achichuk', 'Tomato and onion salad.', '1 bowl', 120, 40, 1.0, 7.0, 1.0, 'assets/img/foods/achichuk.jpg'),
  ('Salad', 'Olivier salad', 'Potato salad with egg and peas.', '1 bowl', 150, 210, 6.0, 12.0, 15.0, 'assets/img/foods/olivier.jpg'),
  ('Side', 'Mashed potato', 'Potato mashed with milk.', '1 scoop', 180, 170, 3.0, 26.0, 6.0, 'assets/img/foods/mashed-potato.jpg'),
  ('Side', 'Steamed rice', 'Plain steamed rice.', '1 scoop', 150, 195, 4.0, 42.0, 1.0, 'assets/img/foods/steamed-rice.jpg'),
  ('Side', 'Vegetable stir-fry', 'Cabbage and carrot with soy and sesame.', '1 plate', 200, 140, 4.0, 12.0, 8.0, 'assets/img/foods/vegetable-stir-fry.jpg'),
  ('Bread', 'Lepyoshka', 'Tandoor flatbread with sesame.', '1 piece', 80, 230, 7.0, 44.0, 3.0, 'assets/img/foods/lepyoshka.jpg'),
  ('Drink', 'Compote', 'Sweet dried-fruit drink.', '1 glass', 250, 90, 0.0, 22.0, 0.0, 'assets/img/foods/compote.jpg'),
  ('Drink', 'Black tea', 'Tea without sugar.', '1 cup', 200, 2, 0.0, 0.5, 0.0, 'assets/img/foods/black-tea.jpg'),
  ('Drink', 'Kefir', 'Plain kefir.', '1 glass', 250, 130, 7.0, 10.0, 6.0, 'assets/img/foods/kefir.jpg'),
  ('Dessert', 'Apple', 'Whole apple.', '1 piece', 150, 80, 0.3, 19.0, 0.2, 'assets/img/foods/apple.jpg'),
  ('Dessert', 'Chak-chak', 'Fried dough with honey.', '1 piece', 60, 260, 4.0, 34.0, 12.0, 'assets/img/foods/chak-chak.jpg'),
  ('Dessert', 'Peanut cookie', 'Small cookie with peanuts.', '1 piece', 40, 180, 4.0, 18.0, 10.0, 'assets/img/foods/peanut-cookie.jpg')
) as v(category, name, description, portion_label, portion_grams, calories, protein_g, carbs_g, fat_g, image_path)
  on v.category = c.name;

insert into food_allergens (food_item_id, allergen_id)
select f.id, a.id
from (values
  ('Oatmeal with milk', 'Gluten'),
  ('Oatmeal with milk', 'Milk'),
  ('Fried eggs', 'Eggs'),
  ('Syrniki', 'Gluten'),
  ('Syrniki', 'Milk'),
  ('Syrniki', 'Eggs'),
  ('Lagman', 'Gluten'),
  ('Manty', 'Gluten'),
  ('Samsa', 'Gluten'),
  ('Beef cutlet', 'Gluten'),
  ('Beef cutlet', 'Eggs'),
  ('Fish cutlet', 'Fish'),
  ('Fish cutlet', 'Gluten'),
  ('Fish cutlet', 'Eggs'),
  ('Olivier salad', 'Eggs'),
  ('Olivier salad', 'Mustard'),
  ('Mashed potato', 'Milk'),
  ('Vegetable stir-fry', 'Soy'),
  ('Vegetable stir-fry', 'Sesame'),
  ('Lepyoshka', 'Gluten'),
  ('Lepyoshka', 'Sesame'),
  ('Kefir', 'Milk'),
  ('Chak-chak', 'Gluten'),
  ('Chak-chak', 'Eggs'),
  ('Peanut cookie', 'Peanuts'),
  ('Peanut cookie', 'Gluten')
) as map(food, allergen)
join food_items f on f.name = map.food
join allergens a on a.name = map.allergen;

insert into food_meal_slots (food_item_id, meal_type)
select f.id, m.meal_type
from food_items f
join food_categories c on c.id = f.category_id
join (values
  ('Breakfast', 'breakfast'),
  ('Soup', 'lunch'),
  ('Soup', 'dinner'),
  ('Main', 'lunch'),
  ('Main', 'dinner'),
  ('Salad', 'lunch'),
  ('Salad', 'dinner'),
  ('Salad', 'snack'),
  ('Side', 'lunch'),
  ('Side', 'dinner'),
  ('Bread', 'breakfast'),
  ('Bread', 'lunch'),
  ('Bread', 'dinner'),
  ('Bread', 'snack'),
  ('Drink', 'breakfast'),
  ('Drink', 'lunch'),
  ('Drink', 'dinner'),
  ('Drink', 'snack'),
  ('Dessert', 'breakfast'),
  ('Dessert', 'lunch'),
  ('Dessert', 'dinner'),
  ('Dessert', 'snack')
) as m(category, meal_type) on m.category = c.name;
