# ER Diagram — Campus Canteen

```mermaid
erDiagram
    categories ||--o{ food_items : "has"
    customers ||--o{ orders : "places"
    customers ||--o| users : "student login"
    orders ||--o{ order_items : "contains"
    food_items ||--o{ order_items : "sold in"
    orders ||--o{ payments : "paid via"
    orders ||--o{ order_status_history : "tracked by"
    food_items ||--o{ inventory_logs : "adjusted in"
    orders ||--o{ inventory_logs : "caused by"

    categories {
        int id PK
        varchar name UK
    }
    food_items {
        int id PK
        varchar name
        decimal price
        int category_id FK
        int calories
        varchar benefit
        varchar best_for
        varchar image
        int stock
        tinyint is_available
    }
    customers {
        int id PK
        varchar name
        varchar student_id UK
        varchar phone
        varchar class_name
    }
    users {
        int id PK
        varchar username UK
        varchar password_hash
        enum role
        int customer_id FK,UK "nullable, admin=NULL"
    }
    orders {
        int id PK
        int customer_id FK
        varchar token_no
        date token_date "UNIQUE(token_date,token_no)"
        datetime order_date
        enum status "Pending,Confirmed,Preparing,Ready,Delivered,Cancelled"
        decimal total_amount
    }
    order_items {
        int id PK
        int order_id FK
        int food_id FK
        int quantity
        decimal price
    }
    payments {
        int id PK
        int order_id FK
        decimal amount
        enum method "Cash,bKash,Nagad,Card"
        enum type "Payment,Refund"
        varchar note
        datetime paid_at
    }
    order_status_history {
        int id PK
        int order_id FK
        varchar old_status
        varchar new_status
        varchar changed_by
        datetime created_at
    }
    inventory_logs {
        int id PK
        int food_id FK
        int order_id FK "nullable"
        int qty_change
        varchar reason
        datetime created_at
    }
    daily_token_counter {
        date token_date PK
        int last_seq
    }
```

## Relationship notes
- `order_items` is the junction table resolving orders ↔ food_items (many-to-many).
- Deleting a food/customer/category that is referenced by history is blocked (RESTRICT); deleting an order cascades its items, history and payments.
- `users.customer_id` is UNIQUE + nullable: one customer = one student login; admins have NULL.
