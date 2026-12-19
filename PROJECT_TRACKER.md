# RealHome Project Tracker

This document records the project baseline, agreed direction, feature status, directives, and approval history. Update it as work is discussed and approved.

## Project summary

RealHome is an estate agency website located in `EstateAgency/`. It contains static pages for browsing properties and agents, along with PHP handlers intended for authentication, contact messages, and property submissions.

## Agreed direction

- Retain the existing PHP and MySQL approach and improve it incrementally.
- Use PDO and prepared statements for database access.
- Store database configuration outside application source code using environment configuration.
- Use password hashing and login sessions; restrict actions by user role and ownership.
- Get explicit user approval for a proposed implementation before changing application code. See `AGENTS.md`.

## Current baseline

- Pages include home, about, services, properties, agents, contact, registration/login, favorites, property submission, and ten property detail pages.
- Frontend assets include CSS, JavaScript, property images, and bundled Bootstrap, Swiper, AOS, Font Awesome, and Bootstrap Icons.
- Favorites are stored in browser local storage.
- PHP handlers exist for authentication, contact messages, and listing submissions.
- The PHP code assumes a local MySQL database called `realhome_db`.
- The login page currently submits to `auth.php`, while the handler is in `forms/auth.php`.
- No database schema, setup guide, or project README was present at the time this tracker was created.
- At tracker creation, application implementation had not started; current status is recorded below.

## Feature and work tracker

Statuses: **Baseline** = exists in some form; **Proposed** = candidate work not yet approved; **Approved** = explicitly authorized for implementation; **In progress** = implementation underway; **Done** = completed and recorded.

| Feature / work area | Status | Notes |
|---|---|---|
| Property browsing and detail pages | Baseline | Static HTML pages and bundled property photos. |
| Favorites | Baseline | Browser local storage; no account synchronization. |
| User registration and login | Implemented; local run unverified | Form uses the PHP handler, creates hashed-password accounts, authenticates users, and stores a session. Public sign-up assigns only `buyer_seller`. |
| Contact form | Implemented; local run unverified | Validated submissions are stored through PDO and receive JSON feedback. |
| Property submission | Implemented; local run unverified | Signed-in users can submit listings saved as pending. Image uploads and management actions are deferred. |
| Local setup and database schema documentation | Implemented; local run unverified | Added schema, `.env.example`, and `EstateAgency/SETUP.md`. |
| Container-based local development | Implemented; engine unavailable | Added Compose services for PHP/Apache and MySQL, a PHP image with PDO MySQL, a local credentials example, and Docker run instructions. Docker Desktop engine still needs to start before containers can run. |
| Secure, consistent PHP database layer | Implemented; local run unverified | Added shared PDO connection; all three handlers use prepared statements and environment-based configuration. |
| Authentication and role-based access | Partly implemented | Sessions and CSRF tokens are in place; public role escalation is blocked. Agent management and ownership-based listing administration remain deferred. |
| Dynamic property search, filters, and listing pages | Proposed | Define desired search behavior before implementation. |
| Responsive and accessible UI improvements | Proposed | Review current pages and prioritize changes with the user. |

## First functionality audit

Read-only inspection of `register_login.html`, `contact.html`, `listproperty.html`, and the three PHP handlers found:

- **Authentication is currently mock-only in the browser.** JavaScript prevents the login/register form from submitting, displays an alert, and redirects as if successful. The form action points to `auth.php`, but the actual handler is `forms/auth.php`.
- **Authentication backend is incomplete for a usable session.** The PHP handler checks passwords and inserts users, but does not start a session, validate required fields and allowed roles robustly, or consistently report errors. The register/login submit-button name is not updated when the UI toggles modes, which also prevents its PHP branch from being selected reliably.
- **Contact has a real submission path.** `contact.html` sends `FormData` to `forms/contact.php` and expects JSON. The handler writes to `contact_messages`, but uses direct database configuration and does not consistently return structured responses for database failures.
- **Property submission is not a safe end-to-end workflow.** The page offers add/edit/delete buttons, but has no listing selector or populated record ID for edit/delete. The handler trusts submitted action and fields, accepts client filenames for uploads, and stores uploaded files under a relative path. No user authorization or ownership check exists.
- **Shared setup is absent.** No schema or sample database setup instructions are present, so the expected `users`, `contact_messages`, and `properties` tables cannot be created from the repository as-is.

### First implementation slice — approved and implemented

Make the local PHP/MySQL application bootstrappable and establish a safe backend foundation:

1. Add a database schema for users, contact messages, and properties, plus local setup instructions and an example environment configuration.
2. Add a shared PDO connection/configuration layer and migrate the existing three handlers to use it with prepared statements and consistent responses.
3. Fix the login/register form route and remove mock submission behavior; implement validation, hashed-password registration/login, safe public role selection, and PHP session handling.

This slice does **not** include an agent/admin dashboard, listing image upload, edit/delete workflow, dynamic search, favorites sync, broader visual redesign, deployment, or production hosting. Those should be scoped separately after this foundation is reviewed.

Affected areas: `EstateAgency/register_login.html`, `EstateAgency/contact.html`, `EstateAgency/listproperty.html`, the PHP handlers, shared session/database helpers, a CSRF token endpoint, `.env.example`, `.htaccess`, `.gitignore`, a SQL schema, and setup documentation.

**Status: Implemented.** Local PHP/MySQL execution has not been verified in this environment. Automated tests were not run.

## Approval and decision log

| Date | Decision | Scope |
|---|---|---|
| 2026-12-20 | Approved direction to retain PHP and MySQL and improve incrementally. | Architecture recommendation only; feature implementation requires its own explicit approval. |
| 2026-12-20 | Approved creation of project tracking and agent directive documentation. | Added `AGENTS.md` and this tracker; no application code changed. |
| 2026-12-20 | Completed read-only audit of current forms and PHP handlers. | Recorded blockers and a first implementation slice; implementation is not approved yet. |
| 2026-12-20 | User approved the first implementation slice. | Implemented setup/schema, PDO handlers, form wiring, session authentication, contact persistence, and pending property submissions. |

## Next steps

1. Start Docker Desktop and confirm the Docker engine is available, then run the Compose stack using `EstateAgency/SETUP.md`.
2. Exercise registration, login, contact submission, and signed-in property submission against the containerized database.
3. Review the next feature scope: listing review/publishing, images, and agent management. Request explicit approval before implementing new features.

## Progress notes

- 2026-12-20: Repository cloned and initial structure inspected.
- 2026-12-20: Added agent directives and this project tracker; application implementation had not yet started at that point.
- 2026-12-20: Inspected current form wiring and PHP handlers; recorded the first implementation proposal. Waiting for approval.
- 2026-12-20: User approved the first implementation slice; changes are in the working tree. Local run and tests remain unverified.
- 2026-12-20: Committed the implementation as `ada7ab6` (`Implement PHP and MySQL application foundation`).
- 2026-12-20: Checked local runtime availability; neither `php` nor `mysql.exe` is on PATH and the default `C:\xampp` PHP/MySQL executables are absent. Schema import and form-flow verification could not be performed.
- 2026-12-20: Found Docker Desktop, Docker CLI 29.10.1, and Compose 5.8.1 installed. Docker engine was unavailable; launching Docker Desktop did not bring up its engine.
- 2026-12-20: User approved Docker Compose as the local alternative. Added `compose.yaml`, `docker/php/Dockerfile`, `docker/.env.example`, and updated the setup guide. Compose configuration validation passed with `docker compose config --quiet`.
- 2026-12-20: Docker engine remains unavailable. Docker Desktop did not start from this session, and `wsl --status` returned `Wsl/E_ACCESSDENIED`; container build and form-flow verification await Docker Desktop/WSL being available.
