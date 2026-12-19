# Agent Directives

## Approval before implementation

- Do not change application code, configuration, dependencies, database contents, or deployment settings until the user explicitly approves the specific implementation work.
- Before implementation, inspect the relevant files and present a concise proposal describing scope, affected files or areas, expected behavior, and any important risks or decisions. Wait for the user's approval before editing.
- Approval for documentation or planning does not approve feature implementation. Approval for one feature does not automatically approve unrelated features.
- Analysis, read-only inspection, progress tracking, and documentation updates requested by the user may proceed without separate implementation approval.
- If an instruction is ambiguous, continue independent read-only work and ask a focused question before taking the dependent implementation step.

## Project context

- This repository contains the RealHome estate agency site in `EstateAgency/`.
- The current site is primarily static HTML, CSS, and JavaScript, with PHP form handlers and an intended MySQL database.
- The user has approved the recommended direction: retain PHP and MySQL and improve the existing application incrementally, using PDO, prepared statements, hashed passwords, sessions, and environment-based database configuration.
- No backend or feature implementation has been approved by this document. Follow the approval rule above for each implementation proposal.

## Working practices

- Read this file and `PROJECT_TRACKER.md` before beginning project work.
- Keep `PROJECT_TRACKER.md` current when the user asks to track progress or when an approved task materially changes project status.
- Separate confirmed facts, proposed work, approved work, and completed work. Do not mark a proposal approved without explicit user approval.
- Prefer small, reviewable changes. Preserve the existing visual identity unless a design change is approved.
- Do not add dependencies, tests, or external services without approval. Do not run tests unless the user asks for testing or verification.
- Never commit, publish, deploy, or send project information externally unless the user explicitly requests that action.
