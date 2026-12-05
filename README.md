# Fieldnotes — PhD Research Tracker

**Research operations without the administrator problem.** A Laravel 12 API and Vue 3 client for research items, papers, progress logs and deadlines.

[Portfolio case study](https://mdimtiaz2651-prog.github.io/portfolio/#work) · [Postman collection](docs/PhD-Research-Tracker.postman_collection.json) · [Lumen Store (sister project)](https://github.com/mdimtiaz2651-prog/assignment/tree/main)

![Fieldnotes v1.0.0](https://img.shields.io/badge/Fieldnotes-v1.0.0-blue?style=flat-square)
![Laravel 12](https://img.shields.io/badge/Laravel-12-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![PHP 8.2](https://img.shields.io/badge/PHP-8.2+-777BB4?style=flat-square&logo=php&logoColor=white)
![Vue 3](https://img.shields.io/badge/Vue-3-42B883?style=flat-square&logo=vue.js&logoColor=white)
![MySQL 8](https://img.shields.io/badge/MySQL-8-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Sanctum](https://img.shields.io/badge/Sanctum-API-FF2D20?style=flat-square)
![PHPUnit](https://img.shields.io/badge/PHPUnit-42%20tests%20%C2%B7%20277%20assertions-3C9?style=flat-square)

A Laravel 12 + MySQL REST API for a PhD researcher's reading, experiments and writing, with supervisors who oversee the researchers assigned to them. A Vue 3 single-page app in `frontend/` consumes the API.

Every response is JSON. There are no Blade views and no session login. Authentication is passwordless: request a six-digit code by email, exchange it for a Sanctum personal access token.

---

## Stack

| Layer | Choice |
| --- | --- |
| API | Laravel 12, PHP 8.2+ |
| Database | MySQL 8 (MariaDB 11 works too) |
| Auth | Laravel Sanctum personal access tokens |
| Frontend | Vue 3, Vite, Pinia, Vue Router, Axios |
| Tests | PHPUnit feature tests against a MySQL test database |

---

## Quick start

```bash
# 1. API dependencies
composer install

# 2. Environment
cp .env.example .env
php artisan key:generate

# 3. Create the database (MySQL 8 / MariaDB)
mysql -u root -p -e "CREATE DATABASE phd_tracker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. Point .env at it
#    DB_DATABASE=phd_tracker
#    DB_USERNAME=your_user
#    DB_PASSWORD=your_password
#    MAIL_MAILER=log

# 5. Schema + demo data
php artisan migrate:fresh --seed

# 6. Serve the API
php artisan serve --host=0.0.0.0 --port=12000
```

The API is then at `http://localhost:12000/api`. Check `GET /api/health-check`.

### Frontend

```bash
cd frontend
npm install
npm run dev
```

Vite runs on `http://localhost:12001` and proxies `/api` to `http://127.0.0.1:12000`. To point at a different API, set `VITE_API_URL` before starting Vite.

```bash
VITE_API_URL=https://api.example.com/api npm run dev
```

`npm run build` produces a static bundle in `frontend/dist`; `npm run preview` serves it with the same API proxy.

---

## Seeded accounts

The seeder creates 2 supervisors, 5 researchers, 30 research items (across all four statuses), 20 papers and 60 progress logs through model factories.

| Role | Name | Email |
| --- | --- | --- |
| Supervisor | Dr. Alice Rahman | `alice.supervisor@example.com` |
| Supervisor | Dr. Bob Chowdhury | `bob.supervisor@example.com` |
| Researcher (Alice) | Rina Das | `rina.researcher@example.com` |
| Researcher (Alice) | Mizan Hossain | `mizan.researcher@example.com` |
| Researcher (Alice) | Farhana Akter | `farhana.researcher@example.com` |
| Researcher (Bob) | Tanvir Ahmed | `tanvir.researcher@example.com` |
| Researcher (Bob) | Nusrat Jahan | `nusrat.researcher@example.com` |

Login uses **only** the one-time code. Passwords exist solely for recovery; every seeded account has the recovery password `password`.

Alice can see Rina, Mizan and Farhana. Bob can see Tanvir and Nusrat. Neither supervisor can see the other's students, and a supervisor cannot log progress.

---

## Reading a one-time code in local development

The code is delivered by a Laravel Notification (`App\Notifications\LoginOtpNotification` and `PasswordResetOtpNotification`). It is never stored in plain text — only `Hash::make()` output is written to the database.

**Log driver (default)**

`MAIL_MAILER=log` writes the rendered email to `storage/logs/laravel.log`.

```bash
grep -oE '[0-9]{6}' storage/logs/laravel.log | tail -1
```

Or open the log and search for “login code”.

**Mailpit**

Run Mailpit, then set:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
```

Open the Mailpit UI at `http://localhost:8025`.

A login code expires five minutes after `sent_at`. A second request inside 60 seconds is refused with `429` (`OTP_COOLDOWN`). The routes are also throttled at 5 requests per minute per IP.

---

## API overview

All routes are under `/api`.

| Method | Path | Purpose | Access |
| --- | --- | --- | --- |
| GET | `/health-check` | Liveness probe | Public |
| POST | `/otp-request` | Email a login code | Public |
| POST | `/otp-verify` | Exchange the code for a token | Public |
| POST | `/password/otp-request` | Email a reset code | Public |
| POST | `/password/otp-verify` | Return a short-lived reset token | Public |
| POST | `/password/reset` | Set a new password and revoke old tokens | Public |
| GET | `/me` | Current user | Auth |
| POST | `/logout` | Revoke the current token | Auth |
| GET | `/dashboard` | Role-dependent summary | Auth |
| GET | `/research-items` | List items, scoped by role | Auth |
| POST | `/research-items` | Create an item | Auth |
| GET | `/research-items/{item}` | Show one item | Auth + policy |
| PUT | `/research-items/{item}` | Update an item | Auth + policy |
| DELETE | `/research-items/{item}` | Delete an item | Auth + policy |
| POST | `/research-items/{item}/logs` | Record hours | Auth + policy |
| POST | `/research-items/{item}/papers` | Attach or detach papers (sync) | Auth + policy |
| GET | `/papers` | List papers the caller added | Auth |
| POST | `/papers` | Add a paper | Auth |
| GET | `/papers/{paper}` | Show one paper | Auth + policy |
| PUT | `/papers/{paper}` | Update a paper | Auth + policy |
| GET | `/reading-list` | Papers grouped by reading status | Auth |

List endpoints accept `page`, `per_page`, and their documented filters (`status`, `type`, `priority`, `search`, `overdue`, `reading_status`).

### Response envelope

Every success:

```json
{
  "success": true,
  "message": "Research item created.",
  "data": {}
}
```

Paginated lists add:

```json
{
  "success": true,
  "message": "Research items retrieved.",
  "data": [],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 30,
    "last_page": 2
  }
}
```

Every failure:

```json
{
  "success": false,
  "message": "The given data was invalid.",
  "errors": {
    "due_date": ["The due date field must be a date after or equal to today."]
  },
  "code": "VALIDATION_ERROR"
}
```

Status codes are honest: `200` read/update/delete, `201` create, `401` unauthenticated, `403` forbidden action on a visible record, `404` missing or outside visibility, `422` validation, `429` throttled.

---

## Roles and visibility

| Action | Supervisor | Researcher |
| --- | --- | --- |
| List items | Items whose researcher has `supervisor_id = supervisor.id` | Own items only |
| Create | For one of their own researchers | For themselves; body `researcher_id` is ignored |
| Update | Any field on their own researchers' items | Own items; `researcher_id` can never change |
| Delete | Their own researchers' items | Only items they created themselves |
| Log progress | Not permitted (`403`) | Own items only |
| Papers | Papers they added; attach to their researchers' items | Papers they added; attach to their own items |
| Dashboard | One row per supervised researcher | Own figures only |

The rules live in `App\Policies\ResearchItemPolicy` and `ResearchItem::scopeVisibleTo()`. The list endpoint constrains the SQL query, not a PHP collection. Visibility is transitive: a supervisor reaches an item through `users.supervisor_id`, not through a column on `research_items`.

The frontend hides controls the caller cannot use, but the API does not trust it. A researcher token sending `researcher_id` is ignored; a supervisor token asking for another supervisor's item gets `404`.

### Why 404 rather than 403 for out-of-scope records

For a record the caller may not see, the API returns **404**. A 403 would confirm that the record exists, turning the endpoint into an existence oracle: a supervisor could probe IDs and learn that another supervisor's student owns item 41. Returning the same 404 as a genuinely missing row leaks nothing. The rule is applied consistently through `AuthorizesVisibility::authorizeVisible()`, which every policy-protected controller calls before the ability check. There is one deliberate distinction: when the caller *can* see the record but the specific action is forbidden — for example a supervisor trying to log hours against their own student's item — the API returns **403**. At that point the existence of the record is already known to the caller, and 403 is the clearer answer.

---

## Why the database alone cannot cleanly enforce “blocked implies a reason”

`research_items` has both `status` and `blocked_reason`. The rule is conditional: `blocked_reason` must be non-null exactly when `status = 'blocked'`, and should be cleared when the item leaves the blocked state. A plain `NOT NULL` cannot express that. MySQL 8 *can* express it with a `CHECK (status <> 'blocked' OR blocked_reason IS NOT NULL)`, but Laravel migrations have no first-class check-constraint API, so it would have to be raw SQL that differs across MySQL versions and is awkward to roll back. The database also cannot produce the API's `422` validation envelope or a field-level error message; it would surface as a `SQLSTATE` integrity error, which is a poor client contract. A trigger would hide business logic in the schema and make the failure harder to test and debug.

The rule is therefore enforced in `StoreResearchItemRequest` and `UpdateResearchItemRequest`, where it can return a precise `422` with `errors.blocked_reason`. The update request re-checks the *effective* status (incoming status, or the existing status when the field is omitted) so a partial update cannot slip past. The controller clears `blocked_reason` whenever the resulting status is not `blocked`, preventing stale reasons. The database still owns the structural invariants it can enforce cleanly: foreign keys, enums, unique DOI, and the unique pivot pair.

---

## Code quality notes

- Relationships exist on both sides: `ResearchItem` belongs to `researcher` and `creator`, has many `progressLogs` and belongs to many `papers`; `Paper` belongs to `addedBy` and belongs to many `researchItems`; `User` has many `researchItems`, `createdResearchItems`, `papers`, and (as a supervisor) many `researchers` through `supervisor_id`.
- No N+1 on the item list or supervisor dashboard: both eager-load relations and aggregate with `withSum`/`withCount`/`withMax`. `tests/Feature/QueryPerformanceTest.php` asserts the query count does not grow when rows are added.
- Controllers stay thin. Reused logic lives in `OtpService`, model scopes, policies and Form Requests. `routes/api.php` only wires routes.
- All writes use dedicated Form Requests. Enumerated columns use `Rule::in()`; `researcher_id` must exist and be a researcher; `due_date` must be a real date and not in the past.
- Models are serialised through API Resources, so password hashes and tokens cannot leak.
- Run `./vendor/bin/pint` before committing.

### Tests

```bash
php artisan test
```

The suite covers OTP expiry, cooldown, attempt limits, single use, no account enumeration, password reset, hostile researcher payloads, cross-supervisor invisibility, validation, status codes and query counts.

`phpunit.xml` points at a separate MySQL database (`phd_tracker_test`); create it before running the suite:

```bash
mysql -u root -p -e "CREATE DATABASE phd_tracker_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

---

## Postman collection

Import `docs/PhD-Research-Tracker.postman_collection.json`. Set the `baseUrl` variable (default `http://localhost:12000/api`) and run the requests in order:

1. **Auth → Request login code**
2. Read the code from the log or Mailpit, put it in the `code` variable, then **Auth → Verify login code**. The test script stores the token automatically.
3. **Research items → Create** stores `itemId`; **Papers → Create** stores `paperId`.
4. Use the stored IDs for update, logs, sync, delete and paper update.

The collection includes example bodies for every write endpoint, including a blocked item with a reason and a supervisor creating for a researcher.

---

## Frontend tour

- **Login** — email → six-digit code, with a local-development hint and a 60-second resend cooldown.
- **Password recovery** — three steps: request code, verify code, set password. Success revokes every existing token.
- **Dashboard** — researchers see status counts, hours in the last seven days, overdue count, the next three deadlines and reading-list totals. Supervisors see one row per supervised researcher with status counts, overdue count, hours and the last progress-log date.
- **Research items** — filters, search, pagination, create/edit, delete, log hours and attach papers. Supervisor create/edit includes a researcher picker; researcher create ignores ownership fields.
- **Papers** — searchable library with DOI links, reading status and attachment counts.
- **Reading list** — three-column board (to read / reading / read) with one-click moves.

The UI deliberately reflects the server's rules: supervisors never see a “Log hours” action, and delete is hidden unless the caller is a supervisor or the item's creator.

---

## Project layout

```
app/
  Http/Controllers/Api/     thin JSON controllers
  Http/Requests/            every write payload
  Http/Resources/           API serialisation
  Models/                   relationships and query scopes
  Policies/                 ResearchItemPolicy, PaperPolicy
  Services/OtpService.php   code issue, verify, reset
  Support/ApiResponse.php   one envelope
frontend/                   Vue 3 SPA
docs/                       Postman collection
tests/Feature/              auth, visibility, dashboard, validation, query counts
```

---

## Related

The `main` branch contains **Lumen Store**, a passwordless Laravel 12 + Vue 3 ecommerce build.

- Branch: https://github.com/mdimtiaz2651-prog/assignment/tree/main
- Live demo: https://work-2-tuabtlloamufwkjc.prod-runtime.all-hands.dev/
- Portfolio: https://mdimtiaz2651-prog.github.io/portfolio/

## License

MIT — see [LICENSE](LICENSE).
