# Diagrams

## Use cases

A guest can browse. A student can do everything a guest can, plus the plan and the log. Staff publish the menu the student reads.

```mermaid
flowchart LR
    guest([Guest])
    student([Student])
    staff([Staff])

    guest --> Browse[Browse the published menu]
    guest --> OpenDish[Open one dish]
    guest --> Register[Create an account]
    guest --> SignIn[Sign in]

    student --> Browse
    student --> OpenDish
    student --> Plan[Set or edit the nutrition plan]
    student --> Diary[Log a meal]
    student --> Planner[Generate a plate]
    student --> LogPlate[Log a plate to the diary]
    student --> Weight[Record a weigh-in]
    student --> Stats[See the 7-day calorie chart]

    staff --> Foods[Edit the food catalog]
    staff --> Publish[Publish a day's menu]
    Publish --> Browse
```

## Planner activity

```mermaid
flowchart TD
    start([Student opens the planner]) --> goal{Is there a calorie target?}
    goal -->|No| noGoal[Ask them to finish the plan]
    goal -->|Yes| menu{Is today's menu published?}
    menu -->|No| noMenu[Say the cafeteria has not published a menu]
    menu -->|Yes| calories{Calories left above 0?}
    calories -->|No| noneLeft[Say there are no calories left]
    calories -->|Yes| filter[Drop sold-out dishes, profile allergens, and dishes over the calories or budget]
    filter --> any{Anything left?}
    any -->|No, budget is the reason| poor[Say the budget is too low]
    any -->|No| noFit[Say nothing fits the calories]
    any -->|Yes| plates[Build three plates: best match, cheapest, highest protein]
    plates --> pick{Student logs one?}
    pick -->|No| stop([Done])
    pick -->|Yes| check[Check each dish is still published]
    check --> ok{All still available?}
    ok -->|No| rollback[Save nothing and explain which dish dropped]
    ok -->|Yes| save[Insert every dish at one portion and commit]
    save --> stop
    noGoal --> stop
    noMenu --> stop
    noneLeft --> stop
    poor --> stop
    noFit --> stop
    rollback --> stop
```

## Sign in

```mermaid
sequenceDiagram
    actor Student
    participant Page as Login page
    participant Auth as AuthService
    participant Users as UserRepository
    participant Session

    Student->>Page: POST /login email and password
    Page->>Page: Check the CSRF token
    Page->>Auth: login(email, password)
    Auth->>Users: findByEmail
    Users-->>Auth: row or nothing
    Auth->>Auth: password_verify
    alt Password matches and the account is active
        Auth->>Session: regenerate id and store user
        Auth-->>Page: ok
        Page-->>Student: Redirect to onboarding or the dashboard
    else Unknown email or wrong password
        Auth-->>Page: error
        Page-->>Student: Show "Those details do not match our records."
    end
```

## Planner

```mermaid
sequenceDiagram
    actor Student
    participant Page as Planner page
    participant API as PlannerController
    participant Menu as MenuService
    participant Diary as DiaryService
    participant Engine as PlannerService

    Student->>Page: Plan a meal
    Page->>API: POST /api/planner/generate
    API->>API: Check CSRF and the session user
    API->>Menu: Published dishes for the date
    API->>Diary: Calories still left, unless the form overrides them
    API->>Engine: explain(published, goal, foods, limits)
    Engine-->>API: Best match, cheapest, highest protein
    API-->>Page: JSON results
    Page-->>Student: Three cards

    Student->>Page: Log this meal
    Page->>API: POST /api/planner/log food ids and meal
    API->>Diary: addPlate in one transaction
    Diary->>Menu: Each dish still published and available
    alt One dish is gone
        Diary-->>API: Rollback
        API-->>Page: 422 and the dish name
    else All dishes are still on the menu
        Diary-->>API: Saved line ids
        API-->>Page: Totals and remaining
        Page-->>Student: Logged, with a link to the diary
    end
```
