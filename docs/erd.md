# Entity relationship diagram

The MySQL database is `uca_nutrition`. A diary line keeps its own name, calories, and macros so a later catalog edit does not rewrite history.

```mermaid
erDiagram
    users ||--o| user_profiles : has
    users ||--o{ user_allergens : avoids
    users ||--o{ nutrition_goals : targets
    users ||--o{ weight_logs : weighs
    users ||--o{ meal_logs : logs
    allergens ||--o{ user_allergens : tagged
    allergens ||--o{ food_allergens : tagged
    food_categories ||--o{ food_items : groups
    food_items ||--o{ food_allergens : contains
    food_items ||--o{ food_meal_slots : served
    food_items ||--o{ meal_log_items : snapped
    meal_logs ||--o{ meal_log_items : contains

    users {
        int id PK
        string email UK
        string password_hash
        string full_name
        string role
        bool onboarding_done
    }
    user_profiles {
        int user_id PK
        date birth_date
        string gender
        int height_cm
        string activity_level
        string fitness_goal
    }
    nutrition_goals {
        int id PK
        int user_id FK
        string fitness_goal
        int bmr
        int tdee
        int calories
        int protein_g
        int carbs_g
        int fat_g
        date valid_from
    }
    weight_logs {
        int id PK
        int user_id FK
        date log_date
        decimal weight_kg
    }
    allergens {
        int id PK
        string name UK
    }
    user_allergens {
        int user_id FK
        int allergen_id FK
    }
    food_categories {
        int id PK
        string name UK
        int sort_order
    }
    food_items {
        int id PK
        int category_id FK
        string name
        string portion_label
        int calories
        decimal protein_g
        decimal carbs_g
        decimal fat_g
        bool is_active
        string image_path
    }
    food_meal_slots {
        int food_item_id FK
        string meal_type
    }
    food_allergens {
        int food_item_id FK
        int allergen_id FK
    }
    meal_logs {
        int id PK
        int user_id FK
        date log_date
        string meal_type
    }
    meal_log_items {
        int id PK
        int meal_log_id FK
        int food_item_id FK
        string food_name
        decimal servings
        decimal calories
        decimal protein_g
        decimal carbs_g
        decimal fat_g
    }
```
