# Project Rules & Engineering Standards (`CLAUDE.md`)

## 1. Tech Stack & Environment

- **Backend:** PHP 8.4+ (`declare(strict_types=1);`), Latest Laravel
- **Frontend:** Blade Templates, Bootstrap 5, jQuery, Vanilla JS
- **Database & Cache:** MySQL / MariaDB, Redis (for cache & queues)
- **Static Design Reference:** `_frontend_design/` (Frontend UI) and `_admin_design/` (Admin Dashboard UI)

---

## 2. Core Behavioral & Token-Saving Rules

1. **No Unauthorized Work:** Never add unrequested features, routes, migrations, packages, or refactors. Execute only what is explicitly asked in the current step.
2. **Strict Step-by-Step Execution:** Complete one phase or one module at a time. Wait for confirmation before proceeding to the next phase.
3. **Token Efficiency (Code-First Output):**
    - Keep responses concise and action-oriented. Output file paths and clean code without long introductory or closing explanations.
    - Read only the files directly required for the active task. Never scan `vendor/`, `node_modules/`, `storage/`, `public/build/`, or `bootstrap/cache/`.
    - Do not rewrite unchanged files in full; modify only the targeted sections/files.
4. **No Unsolicited UI/UX Changes:**
    - Preserve the exact Bootstrap 5 layout, grid system, CSS classes, color palette, typography, and custom JS/jQuery behavior from `_frontend_design/` and `_admin_design/`.
    - Only replace static placeholders with Blade syntax (`{{ }}`, `@foreach`, `@if`, `@csrf`) and dynamic bindings.

---

## 3. Architecture & Scalability (Mobile-API Ready)

1. **Modular MVC + Service Pattern:**
    - **Controllers (`app/Http/Controllers/`):** Thin controllers only. Accept validated requests, call a Service method, and return a View, Redirect, or JSON response. Never place business logic or raw SQL queries in controllers.
    - **FormRequests (`app/Http/Requests/`):** All input validation and request-level authorization must live in dedicated `Store...Request` and `Update...Request` classes.
    - **Services (`app/Services/<Domain>/`):** All business logic, state transitions, multi-step operations, and `DB::transaction()` blocks must live in domain-organized Service classes so the same logic can later be reused by `routes/api.php` for mobile apps.
    - **Models (`app/Models/`):** Define relationships, query scopes, casts, and explicit `$fillable` arrays. Keep models free of HTTP/request logic.
    - **API Resources (`app/Http/Resources/`):** Format structured data cleanly when returning JSON responses so web AJAX and future mobile endpoints share consistent payloads.
2. **Database & Performance:**
    - Prevent N+1 query issues using `with()` eager loading.
    - Always paginate list queries (`paginate()`).
    - Add proper foreign keys and database indexes on frequently queried or filtered columns (`status`, `user_id`, `slug`, `created_at`).
    - Offload heavy tasks (emails, notifications, file processing, exports) to Laravel Queues/Jobs.

---

## 4. Mandatory Security Standards

1. **Authentication & Authorization (RBAC):**
    - Strictly separate Admin and Customer/User authentication flows, guards, and middleware.
    - Enforce ownership and role checks using Laravel `Policies` and `Gates` on every protected action to prevent IDOR (Insecure Direct Object Reference).
2. **Mass Assignment Protection:**
    - Always define explicit `$fillable` properties on every Eloquent Model. Never use `$guarded = []`.
3. **Input Validation & XSS Prevention:**
    - Validate and sanitize all user inputs via `FormRequest`.
    - Escape all Blade outputs with `{{ $variable }}`. Avoid `{!! !!}` unless HTML is strictly sanitized beforehand.
4. **CSRF & SQL Injection Protection:**
    - Include `@csrf` in every HTML form and `X-CSRF-TOKEN` headers in all jQuery AJAX requests.
    - Use Eloquent ORM or parameterized query bindings; never concatenate raw user input into SQL queries.
5. **File Upload Security:**
    - Validate file MIME types, extensions, and maximum size strictly.
    - Store uploaded files safely using `Storage` with randomized filenames; never trust original client filenames or allow executable uploads inside public directories.
6. **Secrets & Error Exposure:**
    - Never hardcode API keys, credentials, or secrets in code. Use `config()` backed by `.env`.
    - Never expose stack traces or sensitive system details in production responses.

---

## 5. Code Quality & Frontend Conventions

- Add `declare(strict_types=1);` at the top of every new PHP file.
- Use explicit parameter types and return types on all methods and functions.
- Wrap jQuery scripts inside `$(function () { ... });` and handle AJAX validation/server errors gracefully without breaking existing Bootstrap 5 UI components.
- Keep Date/Time (`UTC` storage, app timezone display), Currency, and Status enums standardized across backend and frontend.
