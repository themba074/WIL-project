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
- No application implementation has been made as part of creating this documentation.

## Feature and work tracker

Statuses: **Baseline** = exists in some form; **Proposed** = candidate work not yet approved; **Approved** = explicitly authorized for implementation; **In progress** = implementation underway; **Done** = completed and recorded.

| Feature / work area | Status | Notes |
|---|---|---|
| Property browsing and detail pages | Baseline | Static HTML pages and bundled property photos. |
| Favorites | Baseline | Browser local storage; no account synchronization. |
| User registration and login | Baseline, incomplete | Handler exists; form route mismatch and database setup are unresolved. |
| Contact form | Baseline, incomplete | PHP handler expects a database table and is wired through browser JavaScript. |
| Property listing submission and management | Baseline, incomplete | Handler supports add/edit/delete, but full workflow and access controls need review. |
| Local setup and database schema documentation | Proposed | Document PHP/MySQL setup and provide a schema and sample data after approval. |
| Secure, consistent PHP database layer | Proposed | Move handlers toward PDO, prepared statements, and environment-based configuration after approval. |
| Authentication and role-based access | Proposed | Sessions, validation, safe registration roles, and ownership checks after approval. |
| Dynamic property search, filters, and listing pages | Proposed | Define desired search behavior before implementation. |
| Responsive and accessible UI improvements | Proposed | Review current pages and prioritize changes with the user. |

## Approval and decision log

| Date | Decision | Scope |
|---|---|---|
| 2026-12-20 | Approved direction to retain PHP and MySQL and improve incrementally. | Architecture recommendation only; feature implementation requires its own explicit approval. |
| 2026-12-20 | Approved creation of project tracking and agent directive documentation. | Added `AGENTS.md` and this tracker; no application code changed. |

## Next steps (not yet approved for implementation)

1. Inspect all page forms and PHP handlers to define an end-to-end functionality proposal.
2. Propose the database schema and local setup process.
3. Present a small first implementation scope, affected files, and expected behavior; wait for explicit user approval.

## Progress notes

- 2026-12-20: Repository cloned and initial structure inspected.
- 2026-12-20: Added agent directives and this project tracker. Application implementation remains unstarted.
