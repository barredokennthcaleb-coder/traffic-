# Data Architecture & Persistence Layer

The application stores its operational data in MySQL/MariaDB and uses CodeIgniter 4 models and migrations. Automated database tests use in-memory SQLite.

## Database Configuration

| Service/Module | DB Type | Profile | Driver | Connection | Migration Tool |
|---|---|---|---|---|---|
| Application | MySQL/MariaDB | Default | MySQLi | Environment-configured; port 3306 by default | CodeIgniter 4 migrations |
| Automated tests | SQLite | Testing | SQLite3 | In-memory | CodeIgniter 4 migrations |

Schema changes are defined in `app/Database/Migrations/`. Seed data is added by migrations and seeders.

## Data Ownership per Service

| Service | Tables Owned | ORM Framework | Caching | Notes |
|---|---|---|---|---|
| Citation and violator management | `violators`, `violations`, `violation_types`, `payments`, `ticket_registry`, `receipt_registry`, `tct_sequences`, `tct_released_numbers`, `orcr_sequences` | CodeIgniter 4 models and Query Builder | No explicit data cache identified | `ViolatorRecord` maps to `violations`; `ViolatorModel` maps to `violators` |
| User and access management | `users`, `remember_tokens`, `password_reset_requests` | CodeIgniter 4 models and Query Builder | No explicit data cache identified | User roles and account recovery data are stored here |
| Field operations | `inspections` | CodeIgniter 4 models and Query Builder | No explicit data cache identified | Inspection records are independent of citations |
| Administration and system settings | `notification_events`, `email_delivery_settings`, `support_contact_settings` | CodeIgniter 4 models and Query Builder | No explicit data cache identified | Stores notifications and application-managed settings |

## Entity Model

The main domain is a violator with one or more citation rows. A ticket can group multiple violation rows, and payments are recorded against violation rows. The account diagram is separate to keep the ERD readable.

The links marked as application references are represented by matching ID fields but are not declared database foreign-key constraints in the migrations. `payments.violation_id` is the declared foreign key.

### Citation domain

<!-- mermaid-checked: every attribute is `<type> <name> [<key>] ["<description>"]` with at most one of PK/FK/UK, no \n in descriptions, no {} in descriptions, every relationship label is double-quoted -->
```mermaid
erDiagram
    VIOLATORS ||--o{ VIOLATIONS : "violator_id application reference"
    VIOLATION_TYPES ||--o{ VIOLATIONS : "violation_type_id application reference"
    USERS ||--o{ VIOLATIONS : "officer_id and created_by application references"
    VIOLATIONS ||--o{ PAYMENTS : "violation_id foreign key"

    VIOLATORS {
        int id PK
        string identity_key UK
        string license_number
        string driver_name
        string first_name
        string last_name
        string license_plate
    }
    VIOLATIONS {
        int id PK
        string ticket_id
        int violator_id
        int violation_type_id
        int officer_id
        int created_by
        string violation_type
        decimal penalty_amount
        string status
        datetime violation_date
    }
    VIOLATION_TYPES {
        int id PK
        string violation_name UK
        string category
        decimal fine_amount
        int points
        string status
    }
    USERS {
        int id PK
        string username UK
        string email UK
        string role
    }
    PAYMENTS {
        int id PK
        int violation_id FK
        decimal amount_paid
        string payment_method
        datetime payment_date
    }
```

### User access

<!-- mermaid-checked: every attribute is `<type> <name> [<key>] ["<description>"]` with at most one of PK/FK/UK, no \n in descriptions, no {} in descriptions, every relationship label is double-quoted -->
```mermaid
erDiagram
    USERS ||--o{ REMEMBER_TOKENS : "user_id application reference"
    USERS ||--o{ PASSWORD_RESET_REQUESTS : "user_id application reference"

    USERS {
        int id PK
        string username UK
        string email UK
        string role
        string status
    }
    REMEMBER_TOKENS {
        bigint id PK
        int user_id
        string token_hash UK
        datetime expires_at
    }
    PASSWORD_RESET_REQUESTS {
        bigint id PK
        int user_id
        int verified_by
        string email
        string status
        datetime requested_at
    }
```

Other tables that support the application are `inspections`, `ticket_registry`, `receipt_registry`, `tct_sequences`, `tct_released_numbers`, `orcr_sequences`, `notification_events`, `email_delivery_settings`, and `support_contact_settings`. These are standalone or registry/settings tables; the migrations do not declare foreign-key constraints connecting them to other tables.

## Key Repository Methods

| Service | Repository | Notable Methods | Purpose |
|---|---|---|---|
| Citation management | `ViolatorRecord` in `app/Models/ViolatorRecord.php` | `peekNextTctNumber`, `generateNextTctNumber`, `syncSequenceIfHigher` | Preview, allocate, and synchronize TCT numbering |
| Violator registry | `ViolatorModel` in `app/Models/ViolatorModel.php` | `resolveForTicket`, `updateSnapshot`, `syncTicket`, `pruneIfOrphan` | Match violators to tickets and maintain their registry snapshots |

## Caching Strategy

No explicit application-level database query cache or external cache provider was identified in the reviewed models and configuration. Database access uses CodeIgniter models and Query Builder.

## Data Ownership Boundaries

The application uses a shared relational database; modules are separated by table and model ownership rather than by service-specific databases. Relationships between citations, users, and violator records are primarily application-managed ID references. Payment-to-violation is the declared foreign key. No separate cache or cross-service database access pattern was identified.

### Data Classification & Sensitivity

| Entity | Sensitive Fields | Classification | Controls in Place |
|---|---|---|---|
| `users` | Names, address, email, phone, license number, profile image, password and recovery fields | PII and credentials | `UserModel` hashes passwords; no general field-level encryption or masking was identified |
| `violators` | Names, address, license number, license plate, profile image | PII | No field-level encryption or masking was identified |
| `violations` | Driver and owner names, address, license number, plate, signatures | PII | No field-level encryption or masking was identified |
| `inspections` | Operator and driver names, license number, phone | PII | No field-level encryption or masking was identified |
| `password_reset_requests` | Email, IP address, user agent | PII | No field-level encryption or masking was identified |
| `email_delivery_settings` | SMTP username and encrypted SMTP password | Credentials | SMTP password is stored as ciphertext |
| `payments` | Payment amount and transaction identifier | Financial data; no PCI card data identified | No cardholder or payment-card fields are defined |
