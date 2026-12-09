# AGENTS.md — Unit

## Goal
Implement Unit, a small educational web application for business unit economics, using the product contract in `SPEC.md`, the visual contract in `DESIGN.md`, and `prototype.html` as the working UI reference. Russian UI; RUB; source identifiers in English.

## Non-negotiable architecture
- PHP 8.2+ (vanilla), HTML5, CSS, vanilla JavaScript, PostgreSQL 17+ via PDO. No PHP/frontend framework, SPA, build tool, REST API, or external financial API.
- Classic server-side rendering: PHP reads inputs, validates and computes results, renders full HTML documents. Normal HTML forms and navigation must work with JS disabled. JS is optional enhancement for sliders, chart interaction, confirmation dialogs; no client-only source of truth for calculations. The standalone prototype uses JS calculations solely for demonstration.
- Use GET for read-only calculator/filter/compare operations, POST for mutations (save/update/delete), then HTTP 303 redirect + exit (Post/Redirect/Get). Do not use GET to delete records. Use regular links and standard forms; no fetch needed.
- Keep PHP calculation pure and independent of persistence or rendering. Use prepared statements, output escaping (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`), server validation, session CSRF tokens for mutations, and environment-based credentials. Do not expose secrets or stack traces to the browser. The hosted app is single-user and requires a 32-character access code. Store hosted sessions in PostgreSQL so they work across container instances. A future multi-user version requires per-user access checks.
- Keep minimal structure; no custom framework, generic repository abstractions, DI container, Docker requirement or needless layers. A small public document root is preferred; config, services, repositories and SQL outside it. PHP built-in server is local development only.
- Use integer kopecks for input money and integer calculations when feasible; avoid rounding intermediate results except when required. For this bounded MVP, validate ranges and use 64-bit PHP integers. Round display only. Do not silently coerce invalid input to zero. See SPEC for zero cases.
- Prefer locally hosted assets; no network dependency for charts (SVG or canvas, as in prototype). Chart.js is optional if vendored locally; do not make a CDN mandatory.

## Workflow
1. Read SPEC, DESIGN, prototype. Inspect actual repository first; preserve existing user work. If only handoff files exist, create app separately without overwriting prototype.
2. Implement pure calculator and tests, then SSR main page, scenario persistence, comparison, and styling. Use a short implementation plan, but proceed unless blocked by a material ambiguity.
3. Run PHP lint, calculation and PostgreSQL tests, then check login, form submissions, 303 redirects, saved scenarios, comparison, mobile layout and JS-off operation where available. Report checks blocked by missing tools or database access.
4. Provide a concise README with prerequisites, schema import, environment variables, launch command and test command. Keep schema, credentials example and tests committed; do not commit real credentials.

## Suggested repository structure (adapt only when justified)
```
public/
  index.php
  scenarios.php
  compare.php
  assets/styles.css
  assets/app.js
config/database.php
services/Calculator.php
repositories/ScenarioRepository.php
views/header.php
views/footer.php
views/calculator.php
schema.sql
tests/calculator_test.php
.env.example
README.md
```
Use `php -S localhost:8000 -t public` during local development. PHP has no built-in .env loader: either document setting actual environment variables or implement a minimal explicit configuration mechanism; do not assume `.env.example` loads automatically.

## Acceptance
Meet the product and test criteria in SPEC. Keep visual fidelity to the prototype without replacing SSR with client-side rendering. Explicitly document any deviations, assumptions, tests not run and features omitted.
