# Barium Financial Core

## سوالات احتمالی

### 1) آیا در انجام این تسک از هوش مصنوعی هم استفاده کردی؟
**Answer:** بله قطعاً. نه به این صورت که کل کار با هوش مصنوعی باشه؛ من می تونم در صورت نیاز از خط به خط پروژه دفاع کنم.
اما برای نوشتن تست ها، مرور کد، تولید فایل های پستمن،خوشگل کردن یک سری فایل ها از هوش مصنوعی استفاده کردم.

### 2) از این بهتر هم میشد انجام بشه؟
**Answer:** بله حتماً میشد. اما با توجه به این که وقت فقط یک هفته بود و این صرفاً یک تسکه و هدف نشون دادن توانایی های خودم بود، به جزییات ریز نپرداختم و سعی کردم تا جای ممکن اصل کار رو در اولویت قرار بدم.

## How to Set Up

### 1) Prerequisites
- PHP 8.4+
- Composer
- MySQL (or your configured DB)

### 2) Install dependencies

```bash
composer update
```

### 3) Configure environment

```bash
cp .env.example .env
php artisan key:generate
```

Set database credentials in `.env`, then run:

```bash
php artisan migrate --seed
```

### 4) Run the API

```bash
php artisan serve
```

## Authentication (Sanctum)

Login endpoint:
- `POST /api/login`

Request body:

```json
{
  "email": "sender@barium.test",
  "password": "123456789"
}
```

Response:

```json
{
  "token": "<plain-text-token>"
}
```

Use token for protected routes:

```http
Authorization: Bearer <plain-text-token>
```

A Laravel 12 API that implements a simple financial core for load settlement between three parties:
- Sender (pays the load amount)
- Driver (receives payout)
- Platform (mediates and keeps platform fee)

This project focuses on the financial domain only: load funding, settlement, wallet balance, transaction history, authentication, and route-level role access.

## Business Rules

- Each load has two statuses:
  - `pending`
  - `shipped`
- Settlement split after successful completion:
  - Driver: `90%`
  - Platform: `4%`
  - Tax: `6%`
- Financial changes are tracked as transactions.

## Architecture at a Glance

Core pieces:
- `LoadService` for load creation and completion orchestration
- `FundRequestedLoad` listener for funding entries on load creation
- `SettleLoadFunding` listener for settlement entries on load completion
- `BalanceService` for computing user balances from ledger transactions
- Sanctum token authentication
- Role-based middleware on routes

## API Endpoints

### Public
- `POST /api/login`

### Protected (`auth:sanctum`)
- `POST /api/loads`
- `GET /api/loads/{load}`
- `POST /api/loads/{load}/complete`
- `GET /api/loads/{load}/transactions`
- `GET /api/wallet`

## Role-Based Access Matrix

| Endpoint                             | Allowed Roles                                      |
|--------------------------------------|----------------------------------------------------|
| `POST /api/loads`                    | `sender`                                           |
| `GET /api/loads/{load}`              | `sender`, `driver`, `platform`                     |
| `POST /api/loads/{load}/complete`    | `driver`                                           |
| `GET /api/loads/{load}/transactions` | load sender or load driver (request authorization) |
| `GET /api/wallet`                    | any authenticated user                             |

## ASCII Flow Diagrams

### 1) Request and Settlement Lifecycle

```text
Sender
  |
  | POST /api/loads
  v
Load (pending)
  |
  | event: LoadRequested
  v
FundRequestedLoad listener
  |
  +--> create funding transactions

Driver
  |
  | POST /api/loads/{id}/complete
  v
Load (shipped)
  |
  | event: LoadShipped
  v
SettleLoadFunding listener
  |
  +--> create settlement transactions
```

### 2) Funding Flow (at Load Creation)

```text
+----------------+                     +----------------+
| Sender Wallet  | -- debit total -->  | Platform Wallet|
+----------------+ <-- credit total -- +----------------+
```

### 3) Settlement Flow (at Completion)

```text
                  +----------------+
                  | Platform Wallet |
                  +----------------+
                    |      |      \
                    |      |       \
                 90%|    6%|      keeps 4%
                    v      v
              +---------+  +-----+
              | Driver  |  | Tax |
              +---------+  +-----+
```

## Example API Usage

### 1) Login

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"sender@barium.test","password":"123456789"}'
```

### 2) Create Load (Sender)

```bash
curl -X POST http://127.0.0.1:8000/api/loads \
  -H "Authorization: Bearer <TOKEN>" \
  -H "Content-Type: application/json" \
  -d '{"driver_id":2,"total_amount":100000}'
```

### 3) Complete Load (Driver)

```bash
curl -X POST http://127.0.0.1:8000/api/loads/1/complete \
  -H "Authorization: Bearer <TOKEN>"
```

### 4) Wallet

```bash
curl http://127.0.0.1:8000/api/wallet \
  -H "Authorization: Bearer <TOKEN>"
```

### 5) Load Transactions (with filters)

```bash
curl "http://127.0.0.1:8000/api/loads/1/transactions?type=driver_payout&direction=credit" \
  -H "Authorization: Bearer <TOKEN>"
```

## Seeded Accounts

Created by `UserSeeder`:
- `sender@barium.test` / `123456789`
- `driver@barium.test` / `123456789`
- `platform@barium.test` / `123456789`
- `tax@barium.test` / `123456789`

Initial funding by `SenderInitialFundingSeeder`:
- Sender receives `10,000,000` as initial credit transaction.

## Testing

Run all tests:

```bash
php artisan test --compact
```

The suite covers:
- login/authentication
- role-based access restrictions
- load lifecycle (create + complete)
- transaction listing and filters
- wallet balance behavior

## Notes

- Sender is derived from the authenticated user when creating a load.
- `GET /api/loads/{load}/transactions` returns only transactions belonging to the authenticated user for that load.
- Settlement amounts are calculated from `total_amount` using the fixed split percentages.
