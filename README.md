# Moda Mini Module

A standalone WordPress plugin that stores Moda data in custom tables, exposes a REST API, provides a WordPress admin UI, and includes a WP-CLI seeder for scale testing.

## Features

- Custom database tables created on plugin activation
- REST API under `/wp-json/moda/v1/`
- Admin UI under **Moda Database**
- Admin-only write operations
- WP-CLI seed command for large sample datasets
- Paginated list queries with efficient celebrity filtering
- No custom post types used

## Installation

1. Copy the plugin folder into `wp-content/plugins/`.
2. Activate **Moda Mini Module** in the WordPress admin.
3. The plugin will create these tables with the active WordPress prefix:
    - `{prefix}moda_stylists`
    - `{prefix}moda_celebrities`
    - `{prefix}moda_stylist_celebrity`
    - `{prefix}moda_stylist_reps`
4. Open **Moda Database** in wp-admin.

## Local development setup for REST authentication

For local testing with Postman or curl, WordPress Application Passwords are the easiest option for REST API authentication.

If your local site is not running over HTTPS, add this to `wp-config.php` before the line:

```php
/* That's all, stop editing! Happy publishing. */
```

Add:

```php
define( 'WP_ENVIRONMENT_TYPE', 'local' );
```

This enables Application Passwords for a local development environment even without HTTPS.

After that:

1. Go to **Users -> Your Profile**
2. Find the **Application Passwords** section
3. Create one password for an admin user
4. Optionally create another password for a non-admin user to test permission failures

### OpenServer note

If Basic Auth is still not recognized in Postman and WordPress returns `401 rest_not_logged_in`, the `Authorization` header may not be reaching PHP.

Common fixes:

**nginx + php-fpm**

```nginx
fastcgi_param HTTP_AUTHORIZATION $http_authorization;
```

**Apache/FastCGI**

```apache
SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1
```

## Seed data

Use WP-CLI:

```bash
wp moda seed --stylists=2000 --celebs=5000 --links=30000 --reps=3000 --truncate=1
```

Available arguments:

- `--stylists=` number of stylists to create
- `--celebs=` number of celebrities to create
- `--links=` number of stylist/celebrity relationships to create
- `--reps=` number of reps to create
- `--truncate=1` clear existing Moda tables before seeding

If the wp command is not available, download wp-cli.phar into the root directory of your WordPress installation:

```bash
curl -O https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
```

Then run the seed command like this:

```bash
php wp-cli.phar moda seed --stylists=2000 --celebs=5000 --links=30000 --reps=3000 --truncate=1
```

## REST API examples

List stylists:

```text
/wp-json/moda/v1/stylists?per_page=10&page=1
```

Search stylists:

```text
/wp-json/moda/v1/stylists?q=alex
```

Sort by updated date:

```text
/wp-json/moda/v1/stylists?sort=updated_at
```

Filter by celebrity ID:

```text
/wp-json/moda/v1/stylists?celebrity=12
```

Filter by celebrity name:

```text
/wp-json/moda/v1/stylists?celebrity=Jamie
```

Get stylist detail:

```text
/wp-json/moda/v1/stylists/1
```

## REST API authentication

### Read endpoints

Read endpoints are public and do not require authentication.

Examples:
- `GET /wp-json/moda/v1/stylists`
- `GET /wp-json/moda/v1/stylists/1`

### Write endpoints

Write endpoints require a logged-in admin capability check (`manage_options`).

Examples:
- `POST /wp-json/moda/v1/stylists`
- `PATCH /wp-json/moda/v1/stylists/{id}`
- `POST /wp-json/moda/v1/stylists/{id}/celebrities`
- `DELETE /wp-json/moda/v1/stylists/{id}/celebrities/{celebrity_id}`
- `POST /wp-json/moda/v1/stylists/{id}/reps`
- `DELETE /wp-json/moda/v1/reps/{id}`

### Recommended auth method for Postman or curl

Use **Basic Auth** with a WordPress username and **Application Password**.

Example test endpoint:

```bash
curl -u "admin:YOUR_APPLICATION_PASSWORD"   https://example.com/wp-json/wp/v2/users/me
```

If this request succeeds, Basic Auth is working correctly for WordPress REST requests.

### Expected permission behavior

- Guest / no auth -> `401 Authentication is required`
- Logged-in non-admin user -> `403 You do not have permission to perform this action`
- Admin user -> write request succeeds

## Write endpoint examples

Create stylist (admin only):

```bash
curl -X POST https://example.com/wp-json/moda/v1/stylists   -u "admin:YOUR_APPLICATION_PASSWORD"   -H "Content-Type: application/json"   -d '{
    "full_name": "Alex Parker",
    "email": "alex@example.com",
    "phone": "+1-555-0100",
    "instagram": "@alexparker",
    "website": "https://alexparker.example"
  }'
```

Update stylist (admin only):

```bash
curl -X PATCH https://example.com/wp-json/moda/v1/stylists/1   -u "admin:YOUR_APPLICATION_PASSWORD"   -H "Content-Type: application/json"   -d '{
    "phone": "+1-555-9999"
  }'
```

Attach celebrity (admin only):

```bash
curl -X POST https://example.com/wp-json/moda/v1/stylists/1/celebrities   -u "admin:YOUR_APPLICATION_PASSWORD"   -H "Content-Type: application/json"   -d '{
    "celebrity_name": "Jamie",
    "industry": "Film/TV",
    "notes": "Campaign shoot"
  }'
```

Detach celebrity (admin only):

```bash
curl -X DELETE   -u "admin:YOUR_APPLICATION_PASSWORD"   https://example.com/wp-json/moda/v1/stylists/1/celebrities/5
```

Add rep (admin only):

```bash
curl -X POST https://example.com/wp-json/moda/v1/stylists/1/reps   -u "admin:YOUR_APPLICATION_PASSWORD"   -H "Content-Type: application/json"   -d '{
    "rep_name": "Jamie Smith",
    "company": "CAA",
    "rep_email": "jamie@example.com",
    "rep_phone": "+1-555-1111",
    "territory": "Global"
  }'
```

Delete rep (admin only):

```bash
curl -X DELETE   -u "admin:YOUR_APPLICATION_PASSWORD"   https://example.com/wp-json/moda/v1/reps/10
```

## Admin UI

### Screen 1: Stylists List

- Search by stylist name
- Filter by celebrity ID or celebrity name
- Pagination
- Sorting by name or updated date
- Click a stylist name to open the detail page

### Screen 2: Stylist Detail

- View and edit stylist fields
- View reps
- View attached celebrities
- Add a rep
- Delete a rep
- Attach a celebrity
- Detach a celebrity

## Database / index decisions

### `{prefix}moda_stylists`

- `PRIMARY KEY (id)` for direct lookups
- `KEY idx_full_name (full_name(191))` for prefix name lookups and sorting by name
- `KEY idx_updated_at (updated_at)` for update-date sorting
- `FULLTEXT ft_full_name (full_name)` added when supported to improve scalable text lookup

### `{prefix}moda_celebrities`

- `PRIMARY KEY (id)` for direct lookups
- `KEY idx_full_name (full_name(191))` for name lookup when filtering by celebrity name
- `KEY idx_industry (industry)` for possible future filters
- `FULLTEXT ft_full_name (full_name)` added when supported

### `{prefix}moda_stylist_celebrity`

- `UNIQUE KEY uniq_stylist_celebrity (stylist_id, celebrity_id)` prevents duplicates and supports joins starting from `stylist_id`
- `KEY idx_celebrity_stylist (celebrity_id, stylist_id)` supports efficient filtering when the query starts from celebrity id/name and then joins back to stylists

### `{prefix}moda_stylist_reps`

- `PRIMARY KEY (id)` for rep deletion and lookup
- `KEY idx_stylist_id (stylist_id)` for detail-page and API rep loading
- `KEY idx_rep_name (rep_name(191))` for future admin search/extensions

## Performance approach

### Pagination

`GET /stylists` uses `LIMIT` and `OFFSET`. The query never loads the full stylists table into memory.

### Celebrity filtering strategy

Celebrity filtering is implemented in SQL, not in PHP.

- If `celebrity` is numeric, the list query uses an indexed `INNER JOIN` through the join table and filters on `celebrity_id`.
- If `celebrity` is a string, the list query joins `moda_celebrities` and filters on `full_name` using indexed prefix lookup or fulltext when available.

This avoids scanning all stylists in PHP and avoids N+1 behavior.

### Avoiding N+1

- The stylist list returns `celebrity_count` using a single aggregated query with `COUNT(DISTINCT ...)`.
- The plugin does not run a separate celebrity-count query per stylist row.
- The detail endpoint loads reps and celebrities in dedicated set-based queries by `stylist_id`.

### Name search strategy

The repository prefers `FULLTEXT` search when the index exists and the term is large enough. If fulltext is unavailable in the MySQL environment, the code falls back to indexed prefix `LIKE 'term%'` search.

## Security approach

- All write REST endpoints require `manage_options`
- Read endpoints are public
- Admin screens also require `manage_options`
- Inputs are validated and sanitized before insert/update
- Database writes use `$wpdb->insert()`, `$wpdb->update()`, `$wpdb->delete()` or prepared SQL
- Read queries with dynamic values use `$wpdb->prepare()`
- Admin actions use WordPress nonces
- REST failures return consistent JSON errors with HTTP status codes such as `400`, `401`, `403`, and `404`

## Architecture

The plugin uses a class-based structure with hooks registered inside each class constructor.

- `Moda_Plugin` - bootstraps services and upgrade checks
- `Moda_Activator` - activation hook and table creation
- `Moda_Database` - table names and schema creation
- `Moda_Stylists_Repository` - stylist CRUD, list query, and link attach/detach logic
- `Moda_Celebrities_Repository` - celebrity lookup/create/detail loading
- `Moda_Reps_Repository` - rep CRUD
- `Moda_REST_API` - REST route registration and handlers
- `Moda_Admin` - wp-admin screens and form handlers
- `Moda_CLI_Seeder` - `wp moda seed` command

## Attach celebrity behavior

The plugin supports two payload styles for attaching celebrities:

- `celebrity_id` to attach an existing celebrity
- `celebrity_name` to find or create a celebrity if no exact name match exists

This approach keeps the endpoint flexible for both known and ad-hoc data entry.

## Manual test checklist

- Activate the plugin and confirm all four custom tables exist
- Run `wp moda seed --stylists=2000 --celebs=5000 --links=30000 --truncate=1`
- Open **Moda Database** and verify search, filter, sort, and pagination
- Open a stylist detail page and add/delete reps
- Attach/detach celebrities from the detail page
- Call `/wp-json/moda/v1/stylists` and `/wp-json/moda/v1/stylists/{id}`
- Test `GET /wp-json/wp/v2/users/me` with Basic Auth and an Application Password
- Call a write endpoint as admin and verify success
- Call a write endpoint as a non-admin and verify `403`
- Call a write endpoint as a logged-out user and verify `401`

## What I would improve with more time

- Add automated tests for repositories and REST endpoints
- Add database transactions around multi-step write flows where supported
- Add a dedicated capability such as `manage_moda` instead of reusing `manage_options`
- Add a richer admin list table implementation with sortable columns and bulk actions
- Add caching for heavy read endpoints if traffic patterns require it
- Add a more advanced seed routine with batched multi-row inserts for very large datasets
