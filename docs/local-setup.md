# Run Maternity Care locally

Use an **empty, disposable database** and fictional records. The steps below keep the original archive, old connection settings and any historical data outside the web root. No SMS account is required.

## 1. Prepare the application files

Requirements: PHP CLI 8.2 or newer with **mysqli** and **mysqlnd**, a transactional MySQL 8 or MariaDB server, Git, Bash and tar. The verified stack used PHP 8.4.28 and MariaDB 11.8.9.

From the root of a clean checkout of this revision, in Bash:

```bash
set -eu
umask 077
site="$(mktemp -d)"
mkdir "$site/app" "$site/sessions"
git archive HEAD -- index.php admin.php register.php assets/figtree-latin-variable.woff2 \
  assets/OFL-Figtree.txt css/care.css css/care.js includes/access.php \
  includes/care.php includes/care-sms.php includes/logout.php includes/overview.php \
  includes/records.php maternals/ officers/ | tar -x -C "$site/app"
echo "Local folder: $site"
```

Do not serve the repository root. Keep this terminal open for the next steps. The report pages use your browser’s print dialog in this setup.

## 2. Set up an empty database

In your local database client, create an empty database using UTF-8 (`utf8mb4`). Select it, then run the following **only in that new database**. This is the shape used for the local workflow check, not a migration for existing installations. Use InnoDB as the default storage engine.

```sql
CREATE TABLE maternals (id INTEGER PRIMARY KEY AUTO_INCREMENT,fullname TEXT,username VARCHAR(64) UNIQUE,password TEXT,email TEXT,phone TEXT,address TEXT,birth_date TEXT);
CREATE TABLE medical_officer (id INTEGER PRIMARY KEY AUTO_INCREMENT,username VARCHAR(64) UNIQUE,password TEXT);
CREATE TABLE appointments (id INTEGER PRIMARY KEY AUTO_INCREMENT,maternal_uname TEXT,description TEXT,req_date TEXT,stage TEXT,status INTEGER DEFAULT 0);
CREATE TABLE notifications (id INTEGER PRIMARY KEY AUTO_INCREMENT,maternal_uname TEXT,phone TEXT,notification TEXT,appointment_date TEXT,appointment_time TEXT,sent_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE diagnosis(id INTEGER PRIMARY KEY AUTO_INCREMENT,maternal_uname TEXT,blood_group TEXT,weight TEXT,stage TEXT,remarks TEXT);
CREATE TABLE child(id INTEGER PRIMARY KEY AUTO_INCREMENT,child_name TEXT,maternal_uname TEXT,blood_group TEXT,weight TEXT,gender TEXT,birthdate TEXT,vaccinated TEXT,remarks TEXT);
```

Create a local database user with SELECT, INSERT, UPDATE and DELETE access to this database only. In the original terminal, enter the details. The password is read without echoing it.

```bash
read -rp 'Local database name: ' CARE_DB
read -rp 'Local database user: ' CARE_DB_USER
read -rsp 'Local database password: ' CARE_DB_PASSWORD; echo
export CARE_DB CARE_DB_USER CARE_DB_PASSWORD
unset BEEM_KEY BEEM_SECRET BEEM_SENDER
export CARE_SMS_ENABLED=0

cat > "$site/app/includes/database.php" <<'PHP'
<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli('127.0.0.1', getenv('CARE_DB_USER'), getenv('CARE_DB_PASSWORD'), getenv('CARE_DB'), 3306);
PHP
```

Change the port in the temporary connector if your local server does not use 3306. Do not commit the local connector or any credential.

## 3. Create a care team account

Choose a local staff username and a unique password of 10 to 72 bytes. No fixed staff password is provided.

```bash
cd "$site/app"
read -rp 'Staff username: ' staff
read -rsp 'New staff password: ' secret; echo
printf '%s' "$secret" | php -r '
require "includes/database.php";
$secret = stream_get_contents(STDIN);
if (trim($argv[1]) === "" || strlen($secret) < 10 || strlen($secret) > 72) {
    fwrite(STDERR, "Check the username and password length.\n");
    exit(1);
}
$conn->execute_query("INSERT INTO medical_officer (username,password) VALUES (?,?)",
    [trim($argv[1]), password_hash($secret, PASSWORD_DEFAULT)]);
' -- "$staff"
unset secret
php -d session.save_path="$site/sessions" -d display_errors=0 -S 127.0.0.1:8613
```

## 4. Follow a visit

1. Open [patient registration](http://127.0.0.1:8613/register.php). Use a fictional profile, a non-routable phone number and an email ending in `@example.invalid`.
2. [Sign in as the patient](http://127.0.0.1:8613/), choose a future date, add the reason and select **Send request**. Check for **Pending**.
3. In a separate browser profile or private window, open [care team sign-in](http://127.0.0.1:8613/admin.php). Find the visit, check the patient and date, set a future time and approve.
4. Refresh **Visits** in the patient window. Expand the approved request and select **See confirmed time**. Check that the message shows the chosen date and time.
5. Stop the server with Ctrl+C. Close both browser windows, clear the database environment variables and discard the temporary site and test database when finished.

## Integration notes

- The [visit decision](../officers/viewapp.php) and in-app confirmation share a database transaction. A second reviewer cannot update a visit that is no longer pending.
- The [SMS adapter](../includes/care-sms.php) is optional. Keep it off locally. It requires cURL, explicit enablement, externally managed provider settings and a staff selection. A provider accepting a request does not establish delivery.
- The [report handler](../officers/generate_report.php) uses browser printing in this setup. A separately installed TCPDF library follows a different path that was not tested.
- Do not reuse old database exports or access details. Before any real use, review access control, legacy password migration, data protection, consent, audit history, credential rotation and compatibility with the actual schema separately.
