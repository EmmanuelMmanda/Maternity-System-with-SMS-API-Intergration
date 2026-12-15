Local database setup

maternity.sql creates six empty tables. It does not contain user accounts,
passwords or records. Import it only into a fresh local database with
InnoDB and utf8mb4. It is not an upgrade script.

Follow docs/local-setup.md to set the local connection environment variables
and create your own staff account. Never commit database exports, credentials
or real records to this repository.
