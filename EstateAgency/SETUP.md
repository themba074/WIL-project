# Local setup

RealHome uses PHP with PDO MySQL and a local MySQL database. The recommended development setup is Docker Compose, so PHP, Apache, and MySQL run in containers without installing XAMPP or PHP/MySQL on Windows.

The main site pages load `assets/css/refresh.css` after `main.css` for the shared visual design and responsive layouts. The homepage featured-property panel continues to use published listing data from the existing endpoint.

## Requirements

- Docker Desktop installed and running with its Linux container engine available.
- Docker Compose (included with current Docker Desktop releases).
- Do not open the pages as `file://` URLs; PHP handlers need the web container.

## Start the Docker development environment

1. Copy `docker/.env.example` to `docker/.env` and replace both sample passwords with local development passwords.
2. From the repository root, build and start the containers:

   ```powershell
   docker compose --env-file docker/.env up --build -d
   ```

3. Open [http://localhost:8080](http://localhost:8080). The PHP/Apache container serves the `EstateAgency` folder, and the MySQL container imports `database/schema.sql` when its data volume is first created.

The database is reachable only from the Compose network; the Compose file does not publish MySQL's port to the host. The app connects using the non-root `realhome` database account. Container database data persists in the named `realhome-db-data` volume when the containers stop. Listing photos are stored outside the web document root in the named `realhome-property-uploads` volume mounted at `/var/www/uploads`.

## Stop and resume

Stop the containers while preserving the database volume:

```powershell
docker compose --env-file docker/.env down
```

Start them again with the original `up` command. To view service logs, run:

```powershell
docker compose --env-file docker/.env logs -f
```

The schema import runs only when MySQL initializes a new data volume. Existing data is preserved across `down` and subsequent starts. Avoid removing the named volume unless you intend to erase the local database.

## Native PHP/MySQL alternative

If you prefer not to use containers, you can run the app with PHP 8.0+ with `pdo_mysql`, MySQL/MariaDB, and Apache or PHP's built-in development server. Import `database/schema.sql` into MySQL and copy `.env.example` to `.env` in this directory. Set `REALHOME_DB_HOST`, `REALHOME_DB_PORT`, `REALHOME_DB_NAME`, `REALHOME_DB_USER`, and `REALHOME_DB_PASSWORD` for that local database account. Keep `.env` private; it is excluded from Git and blocked from direct Apache requests by `.htaccess`.

Register through **Register/Login**. Public registration always creates a `buyer_seller` account. Agent role changes are made by an administrator at `/admin_dashboard.php`. The PHP upload configuration allows up to five 5 MB images per submission (JPEG, PNG, or WebP); server-side MIME and image structure checks are applied. For native PHP setups, enable the `fileinfo` extension and set `REALHOME_UPLOAD_DIR` to a writable private directory outside the document root.

### Upgrade an existing Docker database

The schema import runs only for a new MySQL data volume. For a database volume created before the listing review fields were added, apply the migration once:

```powershell
docker compose --env-file docker/.env cp EstateAgency/database/migrations/002_property_review.sql db:/tmp/002_property_review.sql
docker compose --env-file docker/.env exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" realhome_db < /tmp/002_property_review.sql'
```

For a database that already has migration 002, apply migration 003 once:

```powershell
docker compose --env-file docker/.env cp EstateAgency/database/migrations/003_property_images.sql db:/tmp/003_property_images.sql
docker compose --env-file docker/.env exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" realhome_db < /tmp/003_property_images.sql'
```

For a database that already has migration 003, apply migration 004 once:

```powershell
docker compose --env-file docker/.env cp EstateAgency/database/migrations/004_agent_account_administration.sql db:/tmp/004_agent_account_administration.sql
docker compose --env-file docker/.env exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" realhome_db < /tmp/004_agent_account_administration.sql'
```

For a database that already has migration 004, apply migration 005 once:

```powershell
docker compose --env-file docker/.env cp EstateAgency/database/migrations/005_user_favorites.sql db:/tmp/005_user_favorites.sql
docker compose --env-file docker/.env exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" realhome_db < /tmp/005_user_favorites.sql'
```

For a database that already has migration 005, apply migration 006 once:

```powershell
docker compose --env-file docker/.env cp EstateAgency/database/migrations/006_listing_workflows.sql db:/tmp/006_listing_workflows.sql
docker compose --env-file docker/.env exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" realhome_db < /tmp/006_listing_workflows.sql'
```

For a database that already has migration 006, apply migration 007 once:

```powershell
docker compose --env-file docker/.env cp EstateAgency/database/migrations/007_legacy_listings.sql db:/tmp/007_legacy_listings.sql
docker compose --env-file docker/.env exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" realhome_db < /tmp/007_legacy_listings.sql'
```

For a database that already has migration 007, apply migration 008 once:

```powershell
docker compose --env-file docker/.env cp EstateAgency/database/migrations/008_property_reviews.sql db:/tmp/008_property_reviews.sql
docker compose --env-file docker/.env exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" realhome_db < /tmp/008_property_reviews.sql'
```

For a database that already has migration 008, apply migration 009 once:

```powershell
docker compose --env-file docker/.env cp EstateAgency/database/migrations/009_review_reasons.sql db:/tmp/009_review_reasons.sql
docker compose --env-file docker/.env exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" realhome_db < /tmp/009_review_reasons.sql'
```

For a database that already has migration 009, apply migration 010 once:

```powershell
docker compose --env-file docker/.env cp EstateAgency/database/migrations/010_review_notifications.sql db:/tmp/010_review_notifications.sql
docker compose --env-file docker/.env exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" realhome_db < /tmp/010_review_notifications.sql'
```

### Bootstrap the first administrator

Administrator access is never available through public registration. Register the trusted account through **Register/Login**, then use the local database administrator prompt shown above and promote that exact username once:

```sql
UPDATE users SET role = 'admin' WHERE username = 'trusted_admin_username';
```

Check that exactly one row was updated. The trusted admin can then open `/admin_dashboard.php` and grant or remove agent access. Administrators cannot change their own role or another administrator's role through the site. Subsequent agent role changes are recorded in `user_role_changes` with the account, acting admin, old/new role, and timestamp.

### Import the legacy listings

After migration 007 and administrator bootstrap, preview the existing ten static listings from the repository root, replacing `ADMIN_USERNAME` with the exact administrator username. The existing local development database has already been imported; do not rerun the importer there:

```powershell
docker compose --env-file docker/.env exec web php database/import-legacy.php --owner=ADMIN_USERNAME
```

Review the output and source content. To perform the import, repeat the command with `--apply`. The importer creates published database listings assigned to that admin and copies their existing gallery images to the private upload volume. It stops if any legacy records already exist. Listing 3 uses the confirmed 312 Venice Blvd address; listing 9 uses its catalogue address as its title because its detail page has placeholder text. The original source pages and their property images are stored outside the web document root in the repository's `legacy-listings` directory. Docker mounts this directory read-only for the importer. Existing links redirect to published database listings; they show an unavailable message while a listing is pending review or if the mapping service cannot be reached. On a fresh installation, run the importer before relying on legacy property links. Signed-in users' locally saved legacy favorites are moved to their account the next time they open Favorites.

### Grant a trusted account agent access

First register the account through **Register/Login**. Then, from the repository root, open the MySQL prompt as the database administrator:

```powershell
docker compose --env-file docker/.env exec db mysql -uroot -p realhome_db
```

Enter the root password from `docker/.env`, then run this with the exact registered username:

```sql
UPDATE users SET role = 'agent' WHERE username = 'registered_username';
```

Confirm that exactly one account was updated. Public registration never assigns the agent role. Agent accounts can review and publish any pending submission.

## Current behavior and limitations

- Contact form submissions are saved in `contact_messages`.
- Logged-in users can submit property details and choose sale or rent. New submissions are saved with `pending` status.
- Trusted administrators manage agent access from `/admin_dashboard.php`. Trusted agents can approve or reject pending listings from `/agent_dashboard.php`. Approved listings appear in the **Recently Listed** catalogue and open a dynamic detail page.
- Agent approvals and rejections after migration 008 are recorded with the reviewer and time. Agents can see history for listings in the review queue, and owners can see history for their own listings in My Listings. Earlier decisions are not backfilled.
- Agents must provide a reason of 1–1000 characters when rejecting a listing. The reason is visible to its owner and review agents in the review history. Older reviews can have no reason, and approvals do not record one.
- Owners receive an in-app notification for each approval or rejection recorded after migration 010. From My Listings, open Review notifications to see the listing, decision, time, and read status, or mark an item read. Existing decisions are not backfilled; email is not sent.
- Notification creation, access control, mark-as-read, pagination, and rollback after a forced insert failure were checked locally over HTTP using an isolated database. Browser interaction was not part of that check.
- Rejection feedback, validation, access controls, resubmission, and rollback after a forced history insert failure were checked locally through HTTP with an isolated database. Browser interaction was not part of that check.
- The review-history workflow was checked locally over HTTP, including ownership boundaries, duplicate decisions, and rollback after a forced history insert failure. The check used an isolated database; browser interaction was not part of it.
- A submission can include up to five validated JPEG, PNG, or WebP images (5 MB each). Images are stored outside the web root, previewed by agents during review, and served to the public only after publication.
- Rebuild the web image after changing PHP upload settings. PHP allows six files through to the application so that submissions containing more than five can be rejected instead of silently truncated.
- Agent access is checked against the current database role when opening the review queue, reviewing a listing, or viewing an unpublished image. Removing agent access takes effect without waiting for another login.
- The `realhome-property-uploads` Docker volume persists independently from the web container. Back it up alongside the database volume if listing photos must be retained.
- Account favorites are stored for database-backed listings. Guest favorites remain in browser storage; legacy favorites can sync after their listings are imported.
- After sign-in, the favorites page merges available guest database listings into the account. Static listing favorites stay on the device until the corresponding listings are imported.
- Submitters can view their listings, update a pending description, or withdraw a pending submission at `/my-listings.php`. They can also edit the title, location, price, listing type, property type, and description of a published listing. Saving published changes returns the listing to pending review and hides it until an agent approves it again. Existing photos and favorites remain attached.
- Owners can edit those same fields on a rejected listing and resubmit it for review. It remains hidden until approval; its photos, favorites, and recorded review history stay attached. Withdrawn listings cannot currently be resubmitted.
- The rejection, owner resubmission, and agent re-approval workflow was checked locally over HTTP in an isolated database, including access and validation failures, pending visibility, and retained images, favorites, and review history. Browser interaction was not part of that check.
- Owners can replace all photos on a pending or published listing from My Listings by uploading one to five JPEG, PNG, or WebP files, each at most 5 MB. Replacing photos on a published listing returns it to pending review. Existing listing details and favorites remain linked. Invalid uploads leave the existing images in place.
- Multipart replacement and database rollback were verified locally with temporary data, including ownership and validation failures, agent re-approval, and retained favorites. Filesystem cleanup failures and uncertain database commit outcomes were not simulated.
- The owner edit and agent re-approval path was checked locally over HTTP with temporary data, including ownership and CSRF rejection, public visibility, and retention of images and favorites. The browser interaction and legacy link UI were not part of that check.
- Published listing enquiries are saved with their property in `contact_messages`. Administrators can read recent enquiries at `/enquiries.php` and publish agent profiles at `/agent-directory.php`. The inbox is limited to administrators and displays 50 messages per page.
- Administrators can select an existing agent account and publish its approved public name and biography at `/agent-directory.php`. Published profiles appear on the homepage and `/agents.html` only while the account has the `agent` role. Both pages show an empty state when no profiles are published and an unavailable message if the directory cannot be loaded within eight seconds. The former hard-coded team cards have been removed; no account identities or profiles have been created automatically. The publication, role changes, access checks, public display, and outage recovery were verified locally with isolated test accounts.
- Deleting individual images or published listings is not part of the current implementation.
- The original property source pages are kept outside the web root for importing. Old property links resolve to published database records and show an unavailable message while those records are pending review.
- The original static agent cards remain separate from the account-managed agent directory. Catalogue listing filters are applied in MySQL before pagination. Listings load 24 at a time.

## Troubleshooting

- If Docker commands cannot connect to the engine, start Docker Desktop and wait until its engine reports ready.
- If the web service cannot connect to MySQL, check `docker compose --env-file docker/.env logs db web` and confirm both passwords are set in `docker/.env`.
- If PHP reports that the MySQL driver is missing, rebuild the web image with `docker compose --env-file docker/.env up --build -d`.
- PHP logs details for server-side database errors; the browser receives a generic error message rather than database credentials or raw SQL errors.
- If image replacement reports that old files need cleanup, inspect the web container logs for the generated filenames. Before deleting any unreferenced files from the private upload directory, verify they are not referenced by any `property_images` row and preserve a backup. A connection failure during commit can leave the outcome uncertain; inspect the listing and logs before retrying or removing files.

## Production planning

The Compose configuration is for local development. Before a production launch, select a hosting environment and mail service, configure HTTPS and secret storage, and arrange monitoring. Back up the database and the property upload volume together to an off-machine destination, restrict access to the backups, and rehearse restoring both into an isolated environment. The contact form currently records enquiries in the database; it does not send email.

### HTTPS and session cookies

For a deployment where every public request uses HTTPS, set `REALHOME_SESSION_SECURE=1` in the web process environment. This forces the session cookie's `Secure` attribute even when TLS terminates at a reverse proxy and the PHP server receives HTTP from that proxy. For native PHP, the setting can instead be placed in the private `EstateAgency/.env`; Docker Compose reads it from `docker/.env` and passes it to the web container. Recreate the web container after changing its environment. Values other than `0`, `1`, or an empty/unset value cause session initialization to return HTTP 500 without issuing a cookie; check server logs for the configuration error.

With `0` or no value, the application retains its existing behavior: it sets `Secure` when the web server reports HTTPS directly. Local Docker HTTP should use `0`; a `Secure` cookie will generally not be sent over ordinary HTTP. Cookies remain `HttpOnly` and `SameSite=Lax`. The application does not use forwarded headers to decide whether a cookie is secure.

The cookie setting alone does not enable HTTPS or redirect HTTP traffic. Configure the public-facing server or trusted proxy to terminate TLS, redirect or reject HTTP, protect the connection to the application as appropriate for the deployment, and prevent direct public access to the backend. Configure the proxy to remove or replace client-supplied forwarding headers before forwarding requests. Do not use the local Compose configuration as a production deployment without reviewing its ports, secrets, persistent storage, backups, and network access. The setting was verified locally with a temporary TLS proxy and test accounts; verify cookie attributes and login over the actual HTTPS deployment before launch.

The `/health.php` endpoint returns HTTP 200 only when the application can connect to MySQL and its configured property upload directory exists and is readable and writable by the web process. It returns a generic HTTP 503 response if either check fails, without exposing the underlying reason; inspect the server logs and configuration for diagnosis. The check does not create the directory or write a file. On native installations, create the configured private upload directory with appropriate permissions before using it for monitoring. Permission checks do not prove that a real upload will succeed, that the expected volume is mounted, or that existing photos are intact; email delivery and backup health are not checked. An operator can configure an external monitor to request this endpoint and alert on repeated failures, but no monitoring service is configured by this project.

The endpoint was verified locally in an isolated Docker stack for healthy and missing/unreadable/unwritable upload directories, database outage and recovery, unsupported methods, and absence of probe files. This does not replace checks of actual uploads or a deployed monitoring service.

For a local backup, run the following from the repository root while the database and web containers are running. Choose a new directory on a protected drive:

```powershell
./docker/backup.ps1 -Destination 'C:\secure-backups\realhome-2026-12-23'
```

If Windows PowerShell blocks local scripts under its execution policy, check `Get-ExecutionPolicy -List` and follow your organization's policy. Where permitted, run this repository script in a single process without changing the machine-wide policy:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\docker\backup.ps1 -Destination 'C:\secure-backups\realhome-2026-12-23'
```

This creates `database.sql`, `uploads.tar`, and `manifest.json` with file sizes and SHA-256 hashes. An `INCOMPLETE` marker is created at the start and removed only after both files and the manifest have been written. Treat a backup as incomplete if the marker is present, the manifest is missing, or the command fails. Do not reuse an incomplete destination; investigate and start again in a new directory.

The files contain private account and enquiry data and property photos; restrict access and move a copy to a protected off-machine location. The database dump and image archive are captured sequentially, so pause listing and upload changes throughout the backup to keep them consistent. The hashes detect accidental corruption; they do not authenticate the backup or encrypt it. Protect the manifest and backup together, and restore only from a trusted source.

### Rehearse a restore in isolation

The following PowerShell procedure verifies a completed `realhome-backup-v1` backup, then imports it into a **new disposable container** with no network and no published port. It does not restore the running application. Use the same MySQL major version as the backup source; this example matches the current MySQL 8.4 local setup. The named container has no persistent volume: deleting it also deletes the restored data. A successful hash check alone does not prove that the database and files are consistent or usable.

1. Verify that both expected files match the manifest before starting a restore:

   ```powershell
   $backupDir = 'C:\secure-backups\realhome-2026-12-23'
   function Get-BackupSha256([string] $Path) {
       $sha = [System.Security.Cryptography.SHA256]::Create()
       $stream = [IO.File]::OpenRead($Path)
       try { return ([BitConverter]::ToString($sha.ComputeHash($stream))).Replace('-', '').ToLowerInvariant() }
       finally { $stream.Dispose(); $sha.Dispose() }
   }
   if (Test-Path -LiteralPath (Join-Path $backupDir 'INCOMPLETE')) { throw 'Backup is incomplete.' }
   $manifest = Get-Content -Raw -LiteralPath (Join-Path $backupDir 'manifest.json') | ConvertFrom-Json
   if ($manifest.format -ne 'realhome-backup-v1' -or @($manifest.files).Count -ne 2) { throw 'Invalid backup manifest.' }
   foreach ($name in @('database.sql', 'uploads.tar')) {
       $entry = @($manifest.files | Where-Object { $_.name -ceq $name })
       if ($entry.Count -ne 1) { throw "Missing or duplicate manifest entry: $name" }
       $file = Get-Item -LiteralPath (Join-Path $backupDir $name)
       if ($file.Length -ne $entry[0].bytes -or
           (Get-BackupSha256 $file.FullName) -ne $entry[0].sha256) {
           throw "Backup verification failed: $name"
       }
   }
   ```

2. Start a new isolated MySQL container with a **temporary** password, and wait until it reports `mysqld is alive` before continuing. The password is visible in the local container configuration while the container exists; never reuse a production password.

   ```powershell
   $restoreContainer = 'realhome-restore-' + [guid]::NewGuid().ToString('N')
   $restorePassword = Read-Host 'Choose a temporary restore password'
   docker run -d --name $restoreContainer --network none -e "MYSQL_ROOT_PASSWORD=$restorePassword" -e MYSQL_DATABASE=realhome_restore mysql:8.4
   if ($LASTEXITCODE -ne 0) { throw 'Could not start the restore container.' }
   Remove-Variable restorePassword
   docker exec $restoreContainer sh -c 'mysqladmin ping -h 127.0.0.1 -uroot -p"$MYSQL_ROOT_PASSWORD"'
   ```

3. Copy and restore the verified files into that container. Stop if any command fails. Extract uploads only from a trusted backup; a checksum does not establish that archive contents are safe.

   ```powershell
   docker cp (Join-Path $backupDir 'database.sql') "${restoreContainer}:/tmp/database.sql"
   if ($LASTEXITCODE -ne 0) { throw 'Database copy failed.' }
   docker cp (Join-Path $backupDir 'uploads.tar') "${restoreContainer}:/tmp/uploads.tar"
   if ($LASTEXITCODE -ne 0) { throw 'Uploads copy failed.' }
   docker exec $restoreContainer sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" realhome_restore < /tmp/database.sql'
   if ($LASTEXITCODE -ne 0) { throw 'Database restore failed.' }
   docker exec $restoreContainer sh -c 'mkdir -p /tmp/restored-uploads && tar --no-same-owner -xf /tmp/uploads.tar -C /tmp/restored-uploads'
   if ($LASTEXITCODE -ne 0) { throw 'Uploads restore failed.' }
   docker exec $restoreContainer sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" realhome_restore -e "SHOW TABLES" && find /tmp/restored-uploads -type f | wc -l'
   if ($LASTEXITCODE -ne 0) { throw 'Restore inspection failed.' }
   ```

4. Inspect representative records and photos and confirm that referenced images are present. Record the outcome and elapsed recovery time without exposing private data. When finished, remove **only** the disposable container created above: `docker rm -f $restoreContainer`. This deletes the rehearsal data. Production recovery requires a separate, approved plan for its target environment.

On 2026-12-24, the new backup and manifest were rehearsed against an isolated Docker database and upload volume with synthetic data. The database and referenced upload were restored into a separate network-isolated MySQL container. Incomplete and missing manifests, altered archives, and attempts to overwrite an existing backup were rejected. The temporary resources were removed. Repeat this rehearsal for actual backups and verify representative records and images; scheduling and off-machine storage are still required.

The ten legacy listings are hand-authored content. In the current local development database they were imported under `realhome_admin`. Its generated credentials are stored in `docker/admin-credentials.local`, which is excluded from Git. Keep that file private and use this account only for local development. The placeholder email address cannot receive mail. Review the listing information and image rights before production publication. The existing static agent cards likewise need to be matched to actual agent accounts before replacing them with account-managed profiles.

The third legacy catalogue card names 312 Venice Blvd, while its detail page gives 312 Beveryly Hills as the location. Resolve this discrepancy before importing that listing. Keep the static listings available until their database replacements have been reviewed and published.

The mobile navigation and Properties submenu have keyboard-operable controls that expose their expanded state. The submenu was checked with the keyboard at desktop size and at a 390 × 844 viewport. Sign-in was checked at 320 × 640, and contact and listing forms at 768 × 1024. Physical devices and assistive technologies have not yet been checked.
