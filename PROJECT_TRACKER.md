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

## Initial baseline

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
| Favorites | Partly implemented | Database-backed favorites sync to accounts; legacy static favorites remain on the device. |
| User registration and login | Verified locally | Registration and login/session flows passed via HTTP in the Docker environment. Public sign-up assigns only `buyer_seller`. |
| Contact form | Verified locally | A valid contact submission was saved and returned success through the HTTP handler. |
| Property submission | Verified locally | Signed-in submissions support images and pending review; owners can edit descriptions or withdraw pending submissions. |
| Local setup and database schema documentation | Verified locally | Docker setup initialized the schema in a fresh local MySQL volume. |
| Container-based local development | Verified locally | Compose config validated; PHP/Apache and MySQL containers are running, and the database reports healthy. |
| Secure, consistent PHP database layer | Verified locally | Shared PDO connection and prepared statements were exercised by all three handlers. |
| Authentication and role-based access | Partly implemented | Sessions and CSRF tokens are in place; admins manage agent access and owners can manage pending submissions. |
| Dynamic property search, filters, and listing pages | Implemented; HTTP routes verified | Published database listings appear in the catalogue and open a published-only detail page. Filter logic covers static and database cards; interactive browser filtering was not separately exercised. |
| Agent review and publication workflow | Verified locally | An agent-only queue supports approve/reject and stores reviewer/time audit fields; approved listings become public. |
| Listing review history | HTTP workflow verified | Future approval and rejection events are written transactionally and shown to listing owners and review agents. |
| Rejection feedback | HTTP workflow verified | Agents provide an owner-visible reason when rejecting a listing; previous review records remain valid. |
| In-app review notifications | HTTP workflow verified | Owners can view and mark review notifications read; creation is part of the review transaction. |
| Property image uploads | Implemented; syntax and local configuration verified | Up to five validated JPEG/PNG/WebP images are stored privately and served to agents for review and the public only after publication. |
| Agent account administration | Implemented; local schema and access checks verified | Trusted admins can grant/revoke agent access; changes are audited, and public registration cannot assign privileged roles. |
| Responsive and accessible UI improvements | Implemented; homepage visually reviewed at desktop and mobile widths | Shared styling refreshes the navigation, cards, forms, and footer; the homepage has a responsive featured-property layout. Earlier accessibility improvements include form labels, keyboard focus, live feedback, and reduced-motion support. A full accessibility audit remains outstanding. |
| Account-synced favorites | Browser verified | Database-backed favorites sync to accounts; static listings remain local. |
| Listing owner management | HTTP workflow verified | Owners can edit and resubmit rejected or published listings for review, and update descriptions or withdraw pending listings. |
| Property enquiry workflow | HTTP verified | Published listing enquiries are stored against the listing and available in the administrator inbox. Email delivery remains unconfigured. |
| Catalogue data quality and pagination | Imported and locally verified | Community filters run in MySQL before pagination. Ten legacy listings and 67 images were imported under the local administrator; the listing 3 address is 312 Venice Blvd. |
| Agent profile management | Verified locally with isolated test accounts | Admins can publish account-linked profiles shown on the homepage and Agents page. No existing team members have been mapped to accounts; approved identities and public details are still needed. |
| Deployment readiness and operations | Partially implemented | Secure session configuration was verified with a temporary local TLS proxy; the actual production deployment remains unverified. Health checks and an isolated backup/restore rehearsal were verified locally. Production deployment, off-machine backup scheduling, monitoring, and mail delivery are not configured. |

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

**Status: Verified locally.** Registration, login/session, contact, and pending property submission passed HTTP smoke checks against the Docker stack. Temporary test rows were removed; no automated test suite was added.

## Next feature audit and proposal

Read-only inspection of `properties.html`, `agents.html`, and the current schema found:

- The public property catalogue is a static set of ten cards linking to ten hand-authored detail pages. It does not query `properties`.
- The price/location/type/status filter is client-side. Its type comparison reads the address heading as the type, and its status check looks for phrases such as “for sale” while the cards say “Sale”, “Buy”, or “Rent”; those type/status filters therefore do not match the existing card content.
- The current `properties` schema already has `pending`, `published`, and `rejected` states plus `submitted_by`, but no reviewer or review timestamp.
- The agents page has three static profiles. There is no agent dashboard or way to provision agent accounts from the site; public registration is intentionally limited to `buyer_seller`.
- Submitted properties have no image records, and upload was deferred from the first implementation slice.

### Second implementation slice — approved and implemented

Deliver a moderated listing path from submission to public visibility, without adding image uploads or a general agent administration panel:

1. Add a role-guarded agent review page that lists pending submissions and supports approve/reject actions. Protect changes with CSRF tokens, prepared statements, role checks, and escaped output.
2. Record the reviewing agent and review time in the schema, including a migration for the existing Docker database volume.
3. Show published database listings alongside the ten existing static listings and provide a safe detail view for a published database listing. Repair the catalogue filters so location, price, type, and sale/rent can work across both card sources.
4. Document how a trusted local administrator can grant the existing `agent` role to an already registered account. Keep public registration unable to grant agent access.

This slice defers image uploads, a user/agent account management UI, editing/deleting published listings, saved-favorite synchronization, and converting all ten existing static detail pages to database records.

Affected areas: `EstateAgency/properties.html`, `EstateAgency/agents.html`, `EstateAgency/listproperty.html`, a dynamic property detail page, an agent review page, review and public-listing handlers, `EstateAgency/database/schema.sql`, migration `002_property_review.sql`, and `EstateAgency/SETUP.md`. **Status: Implemented and verified with HTTP smoke checks.** PHP syntax checks passed; interactive browser testing of the catalogue filters was not performed.

## Approval and decision log

| Date | Decision | Scope |
|---|---|---|
| 2026-12-20 | Approved direction to retain PHP and MySQL and improve incrementally. | Architecture recommendation only; feature implementation requires its own explicit approval. |
| 2026-12-20 | Approved creation of project tracking and agent directive documentation. | Added `AGENTS.md` and this tracker; no application code changed. |
| 2026-12-20 | Completed read-only audit of current forms and PHP handlers. | Recorded blockers and a first implementation slice; implementation is not approved yet. |
| 2026-12-20 | User approved the first implementation slice. | Implemented setup/schema, PDO handlers, form wiring, session authentication, contact persistence, and pending property submissions. |
| 2026-12-20 | User approved Docker Compose as the local backend environment. | Added a PHP/Apache and MySQL Compose setup. |
| 2026-12-20 | Verified the approved form flows in Docker. | Registration, login/session, contact submission, and pending property submission succeeded; temporary records were removed. |
| 2026-12-20 | User approved the second implementation slice. | Added agent moderation, public published listings and detail pages, filter fixes, and a database migration. |
| 2026-12-20 | Verified the second slice in Docker. | Buyer submission, agent login, review queue, publish/reject actions, published-only detail access, and reviewer audit fields passed checks; temporary records were removed. |

## Next steps

Following the project audit, favorites privacy and individual add/remove operations were corrected. Listing owners can edit pending descriptions or withdraw pending submissions. Listing enquiries, community catalogue pagination, and an admin-managed agent directory were added. Migration 006 was applied locally and a fresh schema imported successfully. HTTP checks passed for signed-in favorites, owner permissions, listing enquiries, agent profiles and role audit. Headless Chrome checks passed for guest favorites, sign-in merge, account removal, owner editing and withdrawal, listing enquiries, and publishing an agent profile. Temporary records were removed. Device and accessibility checks remain outstanding. Legacy listing consolidation and production hosting, backups, monitoring, and email delivery remain outstanding.

On 2026-12-23 the catalogue was inspected at a 390 × 844 viewport. Its mobile navigation opened with a pointer and closed with the keyboard, and its button exposed expanded and collapsed states to the accessibility tree. This is a focused check, not a full accessibility or device audit. The legacy listing ownership and agent account mapping still need to be confirmed before those records can be migrated. Production infrastructure and email service remain unconfigured.

1. Review remaining gaps and choose a focused follow-up.
2. Get explicit approval for each separate implementation slice.

## Next feature proposals

The audit below surfaced additional candidate work. Prioritize and approve each slice separately; no feature in this section is approved by being listed here.

### Roadmap candidates

1. **Agent account mapping.** Account-linked profiles now drive the homepage and Agents page. Actual team identities remain unmapped: the local database has no agent accounts or profiles, and account assignments and public details need confirmation.
2. **Production readiness.** Select hosting and an email provider, set up HTTPS and secrets, schedule protected off-machine backups, and connect monitoring to the health endpoint.
3. **Further accessibility and device review.** Check additional screen sizes, keyboard paths, and assistive technologies.
4. **Review notifications.** Let owners see when an agent approves or rejects one of their listings without checking every listing's history.

### Proposed next slice — in-app review notifications

Create a notification for the listing owner when an agent approves or rejects a listing. Save it in the same database transaction as the review decision and history entry, so the three records stay consistent. Show each signed-in user only their own notifications, with the listing title, decision, and time. Provide a CSRF-protected action to mark an individual notification as read.

Add a notification table and migration, an owner-only notifications page linked from My Listings, and setup documentation. Keep notifications in the app; email delivery, notifications for other events, bulk actions, and notification preferences remain separate work. Existing review decisions will not be backfilled.

Affected areas: `EstateAgency/database/schema.sql`, a new migration, `EstateAgency/forms/review-property.php`, the notifications page and handler, `EstateAgency/my-listings.php`, and `EstateAgency/SETUP.md`.

**Status: Implemented and verified locally through HTTP.**

### Proposed next slice — rejection reasons

Require an agent to enter a short reason when rejecting a pending listing. Save that reason with the existing review-history entry in the same transaction as the status change. Display it as escaped text to the listing owner in My Listings and to agents in the review queue, alongside the decision, reviewer, and date. Approval decisions need no reason.

Add a nullable reason column through a schema migration so older review records remain valid. Validate the reason on the server and explain any missing or oversized reason in the agent interface. Existing CSRF, role, and pending-status checks remain in force. This slice does not send notifications or add private agent-only notes; rejection reasons are visible to the listing owner.

Affected areas: `EstateAgency/agent_dashboard.php`, `EstateAgency/forms/review-property.php`, `EstateAgency/includes/review-history.php`, `EstateAgency/my-listings.php`, the database schema and migration, and `EstateAgency/SETUP.md`.

**Status: Implemented and verified locally through HTTP.**

### Proposed next slice — resubmit rejected listings

Allow an owner to edit the title, location, price, sale/rent selection, property type, and description of a rejected listing in My Listings and submit it for another review. Validate with the existing shared listing rules, require the owner session and CSRF token, and use a status-checked atomic update so a stale form cannot overwrite a listing that has changed.

On successful resubmission, set the listing to `pending`, clear the current reviewer fields, and keep its existing images, favorites, and review history. The listing stays out of public views until an agent approves it. Show the owner a clear confirmation or a failure message. Existing review history remains visible; this slice does not add rejection reasons, notifications, image replacement for rejected listings, or resubmission of withdrawn listings.

Affected areas: `EstateAgency/my-listings.php`, the shared listing validation, and `EstateAgency/SETUP.md`. No schema migration is expected.

**Status: Implemented and verified locally through HTTP.**

### Proposed next slice — listing review history

Record each future agent approval or rejection in a dedicated review-history table, including the listing, decision, reviewer, and timestamp. Write the history entry in the same transaction as the listing status change so either both succeed or neither does. Keep the existing current reviewer fields for compatibility.

Show the history to authorized agents in the review queue and to the listing owner in My Listings. Keep history read-only. Add a schema migration and document the upgrade. Earlier decisions cannot be reconstructed reliably from the current fields, so history begins with decisions made after the migration.

Affected areas: `EstateAgency/database/schema.sql`, a new migration, `EstateAgency/forms/review-property.php`, `EstateAgency/agent_dashboard.php`, `EstateAgency/my-listings.php`, and `EstateAgency/SETUP.md`. Review notes, owner notifications, and account management are separate work.

**Status: Implemented and verified locally through HTTP.**

### Proposed next slice — replace listing images

Allow an owner to replace all photos on one pending or published listing from My Listings. Reuse the existing JPEG, PNG, and WebP validation and the five-file, 5 MB-per-file limits. Keep the current photos when the replacement upload is invalid or the database update fails. A successful replacement on a published listing returns it to pending review, clears the previous review details, and hides it until an agent approves it again. Favorites and listing details remain associated with the same listing.

The handler would require a current owner session and CSRF token, check the listing status within a database transaction, and clean up newly stored files on failure. Remove superseded private files only after the database transaction succeeds; document how failed filesystem cleanup is reported and handled. The agent review page should show the replacement photos.

Affected areas: `EstateAgency/my-listings.php`, `EstateAgency/includes/property-images.php`, the property image metadata, and `EstateAgency/SETUP.md`. Individual photo ordering, partial deletion, remote URLs, and replacing photos on rejected or withdrawn listings are outside this slice.

**Status: Implemented and verified locally through multipart HTTP checks.**

### Proposed next slice — editing published listings

Allow a listing owner to update the title, location, price, sale/rent selection, property type, and description from My Listings. Validate the same fields and limits used for new submissions, enforce ownership and CSRF checks, and apply each change atomically.

Recommended review policy: submitting an edit changes the listing from `published` to `pending` and removes it from public views until an agent approves it again. Clear the previous reviewer and review time so the next decision is recorded accurately. Explain the visibility change before the owner submits. Existing images and favorites remain associated with the listing; image replacement and deleting published listings are separate work.

Affected areas: `EstateAgency/my-listings.php`, the shared listing validation or submission handler, the agent review workflow, and `EstateAgency/SETUP.md`. Consider a schema migration only if a separate audit trail is added. Test owner and non-owner access, validation, visibility before and after re-approval, and retained images/favorites when verification is requested.

**Status: Implemented and verified locally through HTTP.**

### Audit observations

- The ten legacy property listings are imported locally and their old links redirect to database detail pages. Guest favorites remain on the device until sign-in.
- Pending listings can be edited or withdrawn by their owner. Editing a published listing or resubmitting a rejected listing returns it to pending review.
- Catalogue filters run on the server with pagination. Legacy source pages are outside the web root so pending listings cannot remain public through a static fallback.
- Local setup is documented, but production hosting, durable off-machine backups, and outbound email are not configured.

### Option A — secure property image uploads

**Status: approved and implemented; verification recorded below.**

Add up to five property photos to a new submission and show them to agents during review and to the public after approval.

- Accept JPEG, PNG, and WebP only; validate file contents/MIME and size on the server, generate opaque filenames, and reject partial/invalid submissions with a clear message.
- Store files outside the public document root in a persistent Docker volume, and provide a configurable path for native PHP setups.
- Add a `property_images` table and migration `003_property_images.sql`, with ordering and foreign-key cleanup.
- Serve images through a PHP endpoint that allows agent access for review and public access only for published listings.
- Show the first image on catalogue cards and a small gallery on the detail page; keep the current neutral placeholder for listings without images and for the static legacy listings.
- Update `docker/php` PHP upload limits, `compose.yaml`, the upload form, review/public listing queries, and local setup instructions.

Out of scope: editing/replacing images on existing listings, remote image URLs, SVG uploads, image cropping, and image moderation tooling beyond the existing listing review.

### Option B — agent account administration

Add a protected administrator page to manage which registered accounts can review listings.

- Introduce an `admin` role and an audit table recording role changes, actor, and time.
- Bootstrap the first administrator only through a trusted local SQL instruction; do not expose public admin registration.
- Allow administrators to promote a `buyer_seller` to `agent` and demote an `agent` back to `buyer_seller`; prevent self-demotion and do not edit other administrator accounts.
- Protect every role change with an admin role check, CSRF token, prepared statements, and a transaction.
- Document the role model and initial bootstrap procedure.

Out of scope: invitation emails, password resets, deleting accounts, multiple administrator tiers, or changing a user's own role.

**Status: approved and implemented; verification recorded below.**

### Option C — responsive and accessible UI improvements

**Status: approved and implemented; source review recorded below.**

Improve core page forms and property catalogue access without changing the visual identity:

- Add useful form labels and accessible announcements for feedback.
- Add descriptions to catalogue property photos and accessible names to price filters.
- Improve keyboard focus visibility, reduced-motion behavior, and small-screen form spacing.

Affected: `EstateAgency/properties.html`, `EstateAgency/listproperty.html`, `EstateAgency/register_login.html`, `EstateAgency/contact.html`, and shared `EstateAgency/assets/css/main.css`.

## Progress notes

- 2026-12-24: Verified session configuration in isolated Docker using a temporary local TLS proxy and test accounts. Checked local HTTP and direct HTTPS cookie behavior, `Secure`/`HttpOnly`/`SameSite` attributes, HTTPS registration and login, session rotation, authenticated access, absence of secure cookies on HTTP, ignored forwarded headers, native `.env`, and Compose configuration. Fixed invalid values returning HTTP 200 with a visible PHP error: they now return HTTP 500 without issuing a cookie and log the issue. Removed the test stack, database, and temporary certificate. The actual production proxy and HTTPS deployment remain unverified.
- 2026-12-24: User approved HTTPS and session configuration. Added `REALHOME_SESSION_SECURE=1` to force secure session cookies behind a TLS proxy, retained direct HTTPS detection and local HTTP defaults, and documented proxy, network, and deployment requirements. Unexpected setting values fail session initialization. Verification, including actual HTTPS deployment behavior, remains pending.
- 2026-12-24: Verified the health endpoint in isolated Docker: healthy database and directory returned HTTP 200; missing, unreadable, or unwritable directories and a stopped database returned generic HTTP 503 responses; permission and database recovery returned HTTP 200; POST returned HTTP 405; and probes created no files. PHP syntax passed. Temporary containers and database volume were removed. Actual writes, upload-volume identity, backups, email, and external monitoring are not checked by this endpoint.
- 2026-12-24: User approved the health-monitoring slice. Extended the generic health response to require database connectivity and an existing, readable, writable property upload directory. Documented native setup, monitoring use, and the limits of permission checks. Verification is pending; no external monitoring service was configured.
- 2026-12-24: Rehearsed the new backup and restore flow against isolated Docker data. Fixed a Windows PowerShell compatibility failure by using .NET SHA-256 in the backup script and documented verifier. Confirmed the failed run left its incomplete marker; a successful backup and manifest restored a synthetic database record and referenced upload into a network-isolated container. Verified rejection of incomplete and missing manifests, same-size and appended archive corruption, and overwriting an existing destination. A process-scoped PowerShell execution-policy invocation was needed locally and is documented. Temporary resources were removed; actual backups, off-machine storage, and scheduling still require their own verification and setup.
- 2026-12-24: User approved backup and restore readiness. Added an incomplete marker and SHA-256/size manifest to the local backup script, and documented integrity checks and a network-isolated disposable restore rehearsal for database and uploads. Database and upload capture remains sequential and requires a write pause. The new procedure and backup format have not yet been verified end to end; off-machine storage and scheduling remain outstanding.
- 2026-12-24: Restored the original house logo beside the RealHome wordmark in site headers, using the existing image and a shared size that fits the responsive header. Source and whitespace review completed; browser verification has not been performed.
- 2026-12-24: Verified agent mapping in an isolated Docker database with temporary administrator, agent, and buyer accounts. HTTP checks covered promotion, profile publication and update, non-admin and CSRF rejection, invalid names and non-agent selection, escaped output, demotion hiding a profile, and role restoration. Browser checks covered administrator profile editing, public display on both pages, the empty state, and the unavailable state with the test database stopped. Added an eight-second directory request timeout after observing a prolonged loading state during an outage; verified the error message and subsequent recovery. Temporary containers and test data were removed. Actual team identities remain unmapped.
- 2026-12-24: User approved the agent-account mapping interface. Replaced hard-coded homepage and Agents-page team cards with a shared account-linked directory, including empty and unavailable states. Added administrator form validation and save feedback. No accounts or profiles were created or matched because no agent accounts or approved identity details were supplied. Verification remains pending.
- 2026-12-24: Reverified authenticated workflows after the UI refresh using a separate temporary Docker stack, database, test accounts, and upload volume. HTTP checks passed for registration and login; owner, agent, and administrator access; buyer restrictions; multipart listing submission and pending-photo privacy; rejection reason validation and owner feedback; owner-only notifications, CSRF protection, and mark-as-read; rejected-listing resubmission; approval; signed-in favorites; listing enquiries in the admin inbox; published edits and reapproval; and photo replacement and reapproval. Confirmed favorites and review history persisted. Browser checks also covered owner login, opening review history and notifications, and marking a notification read. No application fixes were needed for these checks. The temporary stack, database, uploads, and test accounts were removed; the normal local stack was not modified. This pass did not repeat forced rollback or full browser interaction for every form.
- 2026-12-24: Reviewed the refreshed catalogue at desktop and 390px widths and found that fixed navigation covered interior page headings. Restored space above the shared page-title heading and bumped the stylesheet version; visually checked the corrected catalogue at both sizes. In the browser, a Pasadena location search returned the matching listing, its detail and enquiry links opened, guest favorite save and removal worked, and mobile navigation, its property submenu, and the registration toggle worked. Also opened About, Services, Agents, and the listing form. A local HTTP attempt to check administrator sign-in and dashboards stalled and was stopped; authenticated listing submission, moderation, notifications, contact submission, and other end-to-end workflows were not reverified in this pass. This is not a full accessibility or cross-device audit.
- 2026-12-24: Refreshed shared site styling, introduced a responsive homepage hero using the existing featured-listing feed, improved catalogue card presentation and load-more placement, and corrected homepage service links. Visually reviewed the homepage at desktop and 390px mobile widths. Functional workflows and other pages were not tested as part of this UI change.

- 2026-12-23: User approved in-app review notifications. Added migration 010, transactional notification creation, and a paginated owner-only inbox with CSRF-protected mark-as-read actions. Applied migration 010 locally and checked PHP syntax. Existing reviews were not backfilled and no email delivery was added.
- 2026-12-23: Verified notifications through local HTTP against an isolated database. Confirmed creation for approval and rejection, no duplicate notification on repeat review, owner-only visibility and mark-as-read, CSRF rejection, escaped titles, idempotent mark-as-read, and pagination. A forced notification insert failure rolled back the review history and listing status. Temporary database and log were removed. Browser interaction was not part of this check.
- 2026-12-23: User approved rejection feedback. Added a nullable reason to review history and migration 009, server-side validation for rejection reasons, and escaped reason display for owners and review agents. Applied migration 009 locally and checked PHP syntax. Existing review rows remain unchanged.
- 2026-12-23: Verified rejection feedback end to end through local HTTP against an isolated database. Confirmed missing, whitespace, oversized, and invalid UTF-8 reasons are rejected; role and CSRF checks; escaped owner and agent displays; resubmission and approval; approval without a reason; and compatibility with older review rows. A forced history insert failure rolled back the status and reviewer fields. Temporary resources were removed. Browser interaction was not included.
- 2026-12-23: User approved rejected listing resubmission. Owners can edit the existing listing fields and return a rejected listing to pending review; an ownership- and status-checked update preserves its images, favorites, and review history and clears the current reviewer fields. No schema migration was needed.
- 2026-12-23: Verified the complete rejection, resubmission, and approval workflow through local HTTP in an isolated database. Checked owner and non-owner access, CSRF, invalid and stale submissions, updated fields, hidden pending detail and image, agent preview, and retained image, favorite, and review history. Confirmed public access and favorite visibility after approval. Temporary database, upload directory, and verification log were removed. Browser interaction was not included.
- 2026-12-23: User approved listing review history. Added migration 008 and the history table, transactional review decisions, and read-only history on the agent queue and owner listings. Applied migration 008 locally and checked PHP syntax. Historical decisions were not backfilled.
- 2026-12-23: Verified review history through local HTTP against an isolated temporary database. Confirmed approval, rejection, reviewer/time consistency, duplicate prevention, non-agent and CSRF rejection, owner-only visibility, persistence through owner revision, and agent queue visibility. A forced history insert failure rolled back the listing status and reviewer fields. The temporary database and verification log were removed. Browser interaction was not part of this check.
- 2026-12-23: User approved replacing all listing photos. Added owner-only replacement for pending and published listings, transactional metadata changes, re-review for published listings, and logging for failed cleanup. Existing details and favorites are preserved.
- 2026-12-23: Verified photo replacement through real multipart HTTP requests against an isolated temporary database and upload directory. Checks passed for pending and published replacement; non-owner, invalid CSRF, missing/invalid/oversized/excess files, and stale-status rejection; old-file removal after success; rollback and new-file cleanup after a forced database insert failure; pending image access; retained favorites; and agent re-approval. Temporary resources were removed. This check did not simulate filesystem cleanup failure, a lost database connection during commit, or browser interaction.
- 2026-12-23: Replaced the Properties submenu icon with a separately named button that exposes its expanded state. Verified opening the submenu using the keyboard at desktop width and at 390 × 844 in the local browser. Updated shared asset URLs so browsers pick up the revised navigation. The local database still has no agent accounts to map to the static team cards; physical-device and assistive-technology review remains outstanding.
- 2026-12-23: User approved published listing editing with re-review. Owners can update the six listing fields; the atomic update enforces ownership and published status, sets pending, and clears prior reviewer metadata. Existing photos and favorites remain linked. New submissions and published edits use the same server-side validation. Original legacy source pages and images were moved outside the web root, public catalogue static cards were removed, and home page featured listings now load only published database records so older content cannot bypass review.
- 2026-12-23: Verified the published edit and re-approval workflow through local HTTP with temporary accounts, a published listing, a favorite, and an image. Confirmed non-owner, invalid CSRF, and invalid price rejection; pending status and cleared reviewer fields; public detail, image, and catalogue visibility; agent approval and reviewer fields; and retained image and favorite. Temporary records and the image were removed. A separate browser interaction and the legacy link UI were not exercised in this check.
- 2026-12-23: Checked the sign-in and registration form at 320 × 640 and the contact and property submission forms at 768 × 1024 using the browser accessibility tree. Made sign-in labels visible, kept the form within the narrow viewport, and separated the registration toggle styling from the submit button. Confirmed the registration toggle exposes the email field and labels. This focused review does not replace testing with assistive technologies or physical devices.
- 2026-12-23: Connected the Agents page to account-linked public profiles with loading, empty, and error states. Profiles are restricted to accounts currently holding the agent role; existing team cards remain separate pending account mapping. PHP syntax was checked; the new page integration has not been exercised in a browser.
- 2026-12-23: User chose the administrator as legacy owner and confirmed listing 3's address as 312 Venice Blvd. Added migration 007, an administrator-owned CLI importer, duplicate suppression, legacy link redirects, and account favorite conversion. Applied migration 007 locally. An isolated import rehearsal created 10 listings and 67 image records with the confirmed address; temporary resources were removed. Listing 9's placeholder detail title is replaced with its existing catalogue address during import.
- 2026-12-23: At the user's request, created the local `realhome_admin` account and imported all 10 legacy listings and 67 images. Verified administrator login, ownership, readable image files, the listing 3 address, public mapping, filtered search, detail page, and a public image response. The generated credentials are stored in the ignored local file `docker/admin-credentials.local`; they are not part of Git. The address placeholder `realhome-admin@localhost.invalid` is local-only and cannot receive email.
- 2026-12-23: Updated community catalogue filtering to run against all published database listings before pagination, with validated filter values and request cancellation. Legacy migration remains pending: static listings have no assigned owner, and listing 3's catalogue and detail page give different locations. The static content remains available. PHP syntax was checked; filtered catalogue behavior has not yet been verified end to end.
- 2026-12-23: Added a basic database connectivity endpoint and a local script to export the database and property image volume to a new directory. Verified the healthy endpoint, restored a dump into a temporary database with seven tables, and restored and compared a nonempty upload archive. Temporary resources were removed. Production scheduling, secure off-machine storage, monitoring integration, and periodic restore rehearsals remain outstanding.
- 2026-12-23: Added a paginated administrator-only enquiry inbox for database-stored contact messages. Local HTTP checks verified administrator access, buyer rejection, and escaping of message content; temporary test records were removed. Email delivery remains unconfigured.
- 2026-12-23: Fixed stale agent sessions retaining review and private-image access after demotion. Verified queue access and rejection of a review after demotion using a temporary account and listing, then removed them. Added client-side image count feedback and configured PHP to pass a sixth file to the server for rejection. Rebuilt the local web image from the previously built project image and verified `max_file_uploads` is 6. Static catalogue consolidation and production hosting, backups, monitoring, and email delivery remain outstanding.
- 2026-12-20: Repository cloned and initial structure inspected.
- 2026-12-20: Added agent directives and this project tracker; application implementation had not yet started at that point.
- 2026-12-20: Inspected current form wiring and PHP handlers; recorded the first implementation proposal. Waiting for approval.
- 2026-12-20: User approved the first implementation slice; changes are in the working tree. Local run and tests remain unverified.
- 2026-12-20: Committed the implementation as `ada7ab6` (`Implement PHP and MySQL application foundation`).
- 2026-12-20: Checked local runtime availability; neither `php` nor `mysql.exe` is on PATH and the default `C:\xampp` PHP/MySQL executables are absent. Schema import and form-flow verification could not be performed.
- 2026-12-20: Found Docker Desktop, Docker CLI 29.10.1, and Compose 5.8.1 installed. Docker engine was unavailable; launching Docker Desktop did not bring up its engine.
- 2026-12-20: User approved Docker Compose as the local alternative. Added `compose.yaml`, `docker/php/Dockerfile`, `docker/.env.example`, and updated the setup guide. Compose configuration validation passed with `docker compose config --quiet`.
- 2026-12-20: Initial Docker engine check failed; Docker Desktop did not start from the sandboxed session, and `wsl --status` returned `Wsl/E_ACCESSDENIED`. An approved elevated local Docker connection later brought up the engine.
- 2026-12-20: Docker engine became available through the elevated local Docker connection. Compose built the PHP image, initialized a fresh MySQL volume from the schema, and started the web and healthy database containers.
- 2026-12-20: HTTP checks passed for registration, login/session, contact submission, and signed-in pending property submission. Temporary test users, messages, and properties were removed; database count checks returned zero for all three test groups. Containers remain running.
- 2026-12-20: Audited static catalogue, filter logic, agent page, and schema; recorded the second implementation proposal. No application code changed; waiting for explicit approval.
- 2026-12-20: User approved the second implementation slice. Added sale/rent submission data, agent review actions, public listing JSON and detail page, catalogue filters, and schema migration `002_property_review.sql`.
- 2026-12-20: Applied the migration to the existing Docker database. PHP syntax checks passed; moderation HTTP checks and reviewer audit checks passed. Temporary test accounts/listings were removed. Catalogue filters were not separately browser-tested.
- 2026-12-20: Scoped separate proposals for secure property image uploads and agent account administration. Recommended image uploads first; no application code changed.
- 2026-12-20: User approved secure property image uploads. Implemented migration 003, private Docker upload volume, validated multi-image submission, agent previews, public image serving after publication, catalogue/detail galleries, and setup documentation. Applied migration 003 to the local Docker database; all PHP files passed `php -l`; confirmed upload limits (5M / 28M / 5) and the public listings endpoint returns valid JSON. A full browser upload and review cycle remains unverified.
- 2026-12-20: User approved agent account administration. Added the `admin` role, migration 004 and role-change audit table, admin-only account page and CSRF-protected transactional role handler, local SQL bootstrap instructions, and updated the role-model documentation. Applied migration 004 locally; focused PHP syntax checks passed; verified the admin page redirects unauthenticated visitors and the role handler rejects GET requests. An authenticated admin grant/revoke cycle was not exercised because no trusted administrator account has been bootstrapped yet.
- 2026-12-20: User approved a focused responsive/accessibility UI slice. Added accessible form labels and live status announcements, descriptions for static catalogue photos, names for minimum/maximum price filters, global keyboard focus styling, reduced-motion support, and mobile spacing for the sign-in and property submission forms. Source review and whitespace checks completed; interactive screen reader and device testing were not performed.
- 2026-12-20: User approved account-synced favorites. Added migration 005, a session/CSRF-protected favorites API, local guest listing cards, add/remove controls for database-backed community listings, login merge for database listing links, and setup instructions. Verification pending.
