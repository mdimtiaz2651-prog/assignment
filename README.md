# Lumen Store — Laravel 12 API + Vue 3 storefront

**Passwordless commerce, end to end.** A complete customer path: catalogue, cart, wishlist, checkout, demo SSLCommerz payment and order history.

[Live demo](https://work-2-tuabtlloamufwkjc.prod-runtime.all-hands.dev/) · [Portfolio](https://mdimtiaz2651-prog.github.io/portfolio/) · [Fieldnotes (sister project)](https://github.com/mdimtiaz2651-prog/assignment/tree/phd-tracker) · [Postman collection](docs/Lumen-Store.postman_collection.json)

![Lumen v1.0.0](https://img.shields.io/badge/Lumen-v1.0.0-blue?style=flat-square)
![Laravel 12](https://img.shields.io/badge/Laravel-12-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![PHP 8.2](https://img.shields.io/badge/PHP-8.2+-777BB4?style=flat-square&logo=php&logoColor=white)
![Vue 3](https://img.shields.io/badge/Vue-3-42B883?style=flat-square&logo=vue.js&logoColor=white)
![MySQL 8](https://img.shields.io/badge/MySQL-8-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Sanctum](https://img.shields.io/badge/Sanctum-API-FF2D20?style=flat-square)
![Tests](https://img.shields.io/badge/PHPUnit-16%20tests-3C9?style=flat-square)

A complete ecommerce demo built for the Laravel 12 assignment. The API is JSON-only, uses passwordless email OTP login with Sanctum personal access tokens, and is consumed by a Vue 3 single-page storefront in `frontend/`.

The demo covers the full customer path: browse the catalogue, filter products, save a wishlist, manage a cart, place an order, complete a **demo** SSLCommerz payment, and review order history.

| Home | Shop |
| --- | --- |
| ![Home](docs/screenshots/home.png) | ![Shop](docs/screenshots/shop.png) |

| Product | Payment |
| --- | --- |
| ![Product](docs/screenshots/product.png) | ![Payment](docs/screenshots/payment.png) |

---

## Stack

| Layer | Choice |
| --- | --- |
| API | Laravel 12, PHP 8.2+ |
| Database | MySQL 8 (MariaDB 11 also works) |
| Auth | Laravel Sanctum personal access tokens |
| Frontend | Vue 3, Vite, Pinia, Vue Router, Axios |
| Tests | PHPUnit feature tests on in-memory SQLite |

---

## Quick start

### 1. API

```bash
composer install
cp .env.example .env
php artisan key:generate

# Create the database (MySQL 8 / MariaDB)
mysql -u root -p -e "CREATE DATABASE lumen_store CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Set DB_DATABASE / DB_USERNAME / DB_PASSWORD in .env, then:
php artisan migrate:fresh --seed
php artisan serve --host=0.0.0.0 --port=8000
```

The API is available at `http://localhost:8000/api`. Check `GET /api/health-check`.

### 2. Frontend

```bash
cd frontend
cp .env.example .env
npm install
npm run dev
```

Vite runs at `http://localhost:5173` and proxies `/api` to `http://127.0.0.1:8000` by default. Change `VITE_API_PROXY` in `frontend/.env` if the API runs elsewhere.

`npm run build` produces a static bundle in `frontend/dist`; `npm run preview` serves it locally.

---

## Seeded accounts

`DatabaseSeeder` creates everything through model factories:

| Data | Count |
| --- | --- |
| Users | 2 |
| Brands | 6 |
| Categories | 8 |
| Products | 30 |
| Sliders | 4 |
| Orders | 2 (with 5 order items) |
| Cart items | 2 |
| Wishlist items | 3 |

| Name | Email | Notes |
| --- | --- | --- |
| Ayesha Rahman | `demo@lumenstore.test` | Demo customer with cart, wishlist and orders |
| Rafi Chowdhury | `rafi@lumenstore.test` | Second customer for ownership checks |

Login is **only** by one-time code. The seeded recovery password for both users is `password`; it is not used by the login screen.

---

## Reading a one-time code in local development

The code is delivered by `App\Notifications\LoginOtpNotification`. Only the `Hash::make()` hash is stored in `otp_verifications.otp_hash`; the plain code never touches the database.

**Log driver (default)**

`MAIL_MAILER=log` writes the rendered email to `storage/logs/laravel.log`:

```bash
grep -Eo '<strong[^>]*>[0-9]{6}</strong>' storage/logs/laravel.log | tail -1 | sed -E 's/<[^>]+>//g'
```

**Mailpit**

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
```

Open Mailpit at `http://localhost:8025`.

A code expires five minutes after `sent_at`. A second request inside 60 seconds is refused with `429 OTP_COOLDOWN`, and the route is throttled at 5 requests per minute per IP.

---

## API overview

All routes live under `/api`.

| Method | Path | Purpose | Access |
| --- | --- | --- | --- |
| GET | `/health-check` | Liveness probe | Public |
| GET | `/home` | Sliders, brands, categories, latest/featured products | Public |
| GET | `/products` | Paginated catalogue with filters | Public |
| GET | `/products/{slug}` | Product detail + related products | Public |
| GET | `/brands` | Brands with product counts | Public |
| GET | `/brands/{slug}` | Brand + products | Public |
| GET | `/categories` | Categories with product counts | Public |
| GET | `/categories/{slug}` | Category + products | Public |
| POST | `/otp-request` | Email a login code | Public, throttled |
| POST | `/otp-verify` | Exchange the code for a Sanctum token | Public, throttled |
| GET | `/profile` | Current user + counts | Auth |
| POST | `/logout` | Revoke the current token | Auth |
| GET | `/cart` | Cart with summary | Auth |
| POST | `/cart` | Add a product | Auth |
| PUT | `/cart/{cartItem}` | Change quantity | Auth + ownership |
| DELETE | `/cart/{cartItem}` | Remove a cart item | Auth + ownership |
| GET | `/wishlist` | Saved products | Auth |
| POST | `/wishlist` | Save a product | Auth |
| DELETE | `/wishlist/{wishlist}` | Remove a saved product | Auth + ownership |
| POST | `/checkout` | Create an order from the cart | Auth |
| POST | `/payments/{order}/complete` | Complete the demo gateway result | Auth + ownership |
| GET | `/orders` | Paginated order history | Auth |
| GET | `/orders/{order}` | One order | Auth + ownership |

List endpoints accept `page` and `per_page`. Products also accept `brand`, `category`, `search`, `featured` and `sort` (`latest`, `price_asc`, `price_desc`, `name`).

### Response envelope

Every response — success or failure — uses the same shape.

Success:

```json
{
  "success": true,
  "message": "Products retrieved.",
  "data": [],
  "meta": { "pagination": { "current_page": 1, "last_page": 3, "per_page": 12, "total": 30 } }
}
```

Failure:

```json
{
  "success": false,
  "message": "The given data was invalid.",
  "code": "VALIDATION_ERROR",
  "errors": { "email": ["The email field is required."] }
}
```

Status codes are honest: `200` read, `201` create, `401` unauthenticated, `404` missing or not owned, `422` validation, `429` throttled, `500` server error.

---

## Frontend routes

| Route | Purpose |
| --- | --- |
| `/` | Editorial home page with hero slider, brands, categories and product rails |
| `/shop` | Catalogue with brand/category filters, search, sort and pagination |
| `/product/:slug` | Product detail, quantity picker, add to cart, wishlist |
| `/cart` | Cart lines, quantity controls and order summary |
| `/wishlist` | Saved products; move to cart or remove |
| `/checkout` | Shipping form and demo payment selection |
| `/payment/:orderNumber` | SSLCommerz demo gateway (pay, cancel, fail) |
| `/orders` | Order history |
| `/orders/:orderNumber` | Order detail with delivery and payment summary |
| `/login` | Passwordless OTP request and verification |
| `/profile` | Account details and quick links |

The storefront is responsive, uses Fraunces + DM Sans, and keeps cart/wishlist counts in Pinia stores shared by the header.

---

## Security and ownership decisions

- **No account enumeration.** An unknown email and a known email receive the same `200` body from `/otp-request`. A wrong code and an unknown email receive the same `422` body from `/otp-verify`.
- **Hashed OTPs.** The six-digit code is generated with `random_int()`, stored with `Hash::make()`, and never returned in a response.
- **Single use.** A successful verification sets `used_at`; replaying the same code fails.
- **Brute-force defence.** Each wrong guess increments `attempts`; three failures lock the code until a new one is requested.
- **Cooldown and throttling.** A 60-second `sent_at` cooldown plus `throttle:5,1` on the OTP request route.
- **Token revocation.** `POST /logout` deletes the current Sanctum token. The same token then returns `401`.
- **Ownership is enforced server-side.** Cart, wishlist, order and payment endpoints compare `user_id` with the authenticated user. A record that exists but belongs to somebody else returns `404`, not `403`, so the API does not confirm that another customer's record exists.
- **No mass assignment of ownership.** Cart and wishlist rows are created through the authenticated user's relationship; `user_id` is never accepted from the request body.

---

## Tests

```bash
php artisan test
```

The suite covers:

- identical responses for known and unknown emails
- hashed OTP, five-minute expiry and single use
- attempt counting and three-failure lockout
- 60-second cooldown
- token revocation on logout
- catalogue filters and inactive-product hiding
- cart ownership and quantity updates
- checkout → payment → paid order, stock decrement and cart clearing
- another user cannot read or pay for an order
- checkout validation

Current result: **16 passed, 87 assertions**.

---

## Project structure

```
app/
  Http/Controllers/Api/   thin JSON controllers
  Http/Requests/          dedicated Form Requests for every write endpoint
  Http/Resources/         API Resources (never exposes password hashes or tokens)
  Models/                 relationships, scopes and casts
  Notifications/          LoginOtpNotification
  Services/               OtpService
  Support/                ApiResponse envelope
database/
  factories/              model factories used by the seeder
  migrations/             schema
  seeders/                DatabaseSeeder
frontend/
  src/components/         header, footer, product card, hero, icons, toasts
  src/views/              home, shop, product, cart, wishlist, checkout, payment, orders, login, profile
  src/stores/             Pinia auth, cart, wishlist, UI
  src/api/client.js       Axios instance + auth/error interceptors
docs/
  Lumen-Store.postman_collection.json
```

---

## Demo flow

1. `POST /api/otp-request` with `demo@lumenstore.test`.
2. Read the code from `storage/logs/laravel.log` (or Mailpit).
3. `POST /api/otp-verify` with the email and code; copy the returned token.
4. Add a product to the cart, open checkout, complete the demo payment.
5. Open `/orders` to see the paid order; the cart is empty and stock has been decremented.

The Postman collection in `docs/` contains every endpoint with example bodies and a test script that stores the token automatically.

---

## Notes and limitations

- SSLCommerz is represented by a local demo gateway. No real card data is collected and no money moves.
- Product photography is loaded from Unsplash; an internet connection is needed for images.
- The assignment is intentionally single-vendor and customer-facing; there is no admin panel.
- Passwords exist only for account recovery and are not part of the login flow.

---

## Also in this repository

The `phd-tracker` branch contains **Fieldnotes**, a separate Laravel 12 + Vue 3 build for PhD research operations. It focuses on transitive supervisor visibility, OTP auth, policies and query scopes.

- Branch: https://github.com/mdimtiaz2651-prog/assignment/tree/phd-tracker
- Portfolio case study: https://mdimtiaz2651-prog.github.io/portfolio/#work

## License

MIT
