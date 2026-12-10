# Golden Blade Barbershop - Online Barber Shop Booking System

**Student:** MUGISHA GAD | **Reg No:** 224007786
**Stack:** HTML5, CSS3, JavaScript, PHP 8 (PDO), MySQL/MariaDB on XAMPP. No frameworks or libraries.

## 1. XAMPP installation (Windows)
1. Install XAMPP (PHP 8.0+). Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy the folder `barber-shop-booking` to `C:\xampp\htdocs\barber-shop-booking`.
3. Open http://localhost/phpmyadmin > **Import** > choose `database/schema.sql` > Go. Then import `database/seed.sql`.
   (Or in a terminal: `C:\xampp\mysql\bin\mysql -u root < database\schema.sql` then `... < database\seed.sql`.)
4. If your MySQL root has a password, edit `config/database.php` (`DB_USER`, `DB_PASS`).
5. Open http://localhost/barber-shop-booking/ .
6. PHP errors are logged (not shown) in `C:\xampp\apache\logs\error.log`.

## 2. Test accounts (plain passwords)
| Role   | Login (username or email)                               | Password       |
|--------|---------------------------------------------------------|----------------|
| admin  | `admin` / admin@goldenblade.example                     | `Admin@12345`  |
| barber | `Eric Mutabazi` / eric@goldenblade.example              | `Barber@12345` |
| barber | `Patrick Niyonzima` / patrick@goldenblade.example       | `Barber@12345` |
| client | `Alice Uwimana` / alice@example.com                     | `Client@12345` |
| client | `David Kamanzi` / david@example.com                     | `Client@12345` |

Samuel Habimana is a barber profile with no login and no bookings (shows count 0).

## 2b. Database credentials, routes and JSON API
DB: host `localhost`, database `barber_shop`, user `root`, password empty (edit `config/database.php`).

| Route | Access | Purpose |
|---|---|---|
| `/index.php`, `/pages/services.php`, `/pages/barbers.php` | public | Home, services, barbers (admin sees add/edit/delete + booking counts) |
| `/book.php` | public | Booking with server-computed free slots |
| `/register.php`, `/login.php`, `/logout.php` (POST) | public / logged in | Auth |
| `/dashboard.php` | logged in | Role-aware dashboard (aggregates for admin) |
| `/pages/appointments.php`, `/pages/appointment-detail.php?id=` | logged in | List (filter/sort/paginate/status buttons) and detail |
| `/pages/appointment-form.php[?id=]`, `appointment-delete.php` (POST) | admin | Appointment CRUD |
| `/pages/service-form.php[?id=]`, `service-delete.php` (POST) | admin | Service CRUD |
| `/pages/barber-form.php[?id=]`, `barber-delete.php` (POST) | admin | Barber CRUD |
| `/pages/users.php`, `user-form.php[?id=]`, `user-delete.php` (POST) | admin (profile: any user) | User CRUD |
| `GET /api/search-appointments.php?q=` | logged in | **JSON live search** (role-scoped, max 6 results). Returns `{ok,total,results:[{id,client,barber,service,when,status,url}]}`; 401 if not logged in, 405 for non-GET. Called with `fetch()` from `js/app.js` on the Appointments search box. |

## 3. Architecture
- **Presentation:** `*.php` pages + `includes/header.php|footer.php`, `css/`, `js/`.
- **Logic:** `includes/auth.php` (session, roles, CSRF), `validation.php` (rules), `flash.php` (flash + view helpers).
- **Data:** `includes/queries.php` (all SQL, prepared, no HTML), `config/database.php` (`db()`).
- **Three-layer validation:** HTML5 + `js/validation.js` -> `includes/validation.php` -> DB constraints.

Schema design decisions (columns are exactly as specified; only indexes/constraints were added):
- `users.username` and `barbers.full_name` have UNIQUE indexes because they are the join keys
  (barber login = `barbers.full_name`; client bookings = `appointments.client_name`). Without them two
  accounts could see the same bookings.
- Renaming a barber renames the linked barber login; renaming a client renames their bookings (transaction).
- A client cannot register a name that already has guest bookings (prevents seeing someone else's history);
  admins may link them deliberately.
- Booking slots start 09:00-17:30 every 30 min; the service must finish by 18:00. End time = start + duration (SQL/PHP).
- Double booking: barber row is locked (`FOR UPDATE`) inside a transaction, then overlap is re-checked before INSERT/UPDATE.

Extra files beyond your list (needed for user CRUD): `pages/user-form.php`, `pages/user-delete.php`.

## 4. Test matrix
Execute these in the browser after importing the seed. I could not run PHP/MySQL in the environment where this code was written, so the last column is for you to tick.

| # | Test | Steps | Expected result | Enforced in | Pass |
|---|------|-------|-----------------|-------------|------|
| 1 | Create valid | Admin > Services > Add: "Scalp Massage", 2500, 15 | Row added, flash "was added", list shows it | `service-form.php`, `createService()` | ☐ |
| 2 | Create invalid | Same form: empty name, price "abc", duration 7 | No row; error under each field; typed values kept | `validate_service()` | ☐ |
| 3 | Edit valid | Edit "Scalp Massage" price to 3000 | One row updated, flash "updated"; saving again unchanged -> "No changes were made" | `updateService()` + `update_outcome()` | ☐ |
| 4 | Duplicate email | Register with email alice@example.com | Friendly error on email, no second row | `emailExists()`, UNIQUE `uq_users_email` | ☐ |
| 5 | Delete referenced barber | Admin > Barbers > delete Eric Mutabazi > confirm | Modal names the barber; flash "cannot be deleted because appointments still reference them"; no crash | `barber-delete.php` catches PDOException (FK RESTRICT) | ☐ |
| 5b | Delete unreferenced barber | Delete Samuel Habimana | Deleted, flash success | `deleteBarber()` rowCount | ☐ |
| 6 | Refresh after POST | Create a service, press F5 on the result page | No duplicate row, no re-submit prompt | Post-Redirect-Get everywhere | ☐ |
| 7 | SQL injection | Admin > Appointments > search `' OR '1'='1` | Zero results ("No appointments match") | named placeholders + `escape_like()` | ☐ |
| 8 | Sorting + pagination | Appointments: sort Client A-Z / Z-A / Oldest; 11 seeded rows = 2 pages | Order changes; "Page 1 of 2", Next works, Prev disabled on page 1; unknown `sort=` value falls back to Newest | `APPOINTMENT_SORTS` whitelist, LIMIT/OFFSET | ☐ |
| 9 | Zero-booking barber | Admin > Barbers | Samuel Habimana listed with "Bookings: 0" | `getAllBarbers()` LEFT JOIN + COUNT | ☐ |
| 10 | Double booking | Book Eric, Haircut and Beard (60 min), today at a free slot; in a second browser/tab book Eric, any service, overlapping time | Second request rejected "that time was just taken"; slot no longer offered | `saveAppointmentGuarded()` transaction + `findOverlap()` | ☐ |
| 11 | Delete via GET | Open `/pages/service-delete.php` in the address bar | HTTP 405 page | `require_post()` | ☐ |
| 12 | Role access | Log in as client, open `/pages/users.php` | Redirected to dashboard with permission message | `require_role()` | ☐ |
| 13 | Barber actions | Eric: confirm a pending booking, then complete it | Status changes; cannot set invalid transitions | `allowed_status_transitions()` | ☐ |
| 14 | Client cancel | Alice: cancel a pending booking (modal confirm) | Status cancelled; confirmed ones have no cancel button | same | ☐ |
| 16 | Live search (Fetch/JSON) | Appointments page: type `ali` in Search | Dropdown shows matching bookings without reloading; clicking one opens its detail | `api/search-appointments.php`, `js/app.js` | ☐ |
| 17 | API unauthenticated | Log out, open `/api/search-appointments.php?q=alice` | JSON `{ok:false}` with HTTP 401 | `is_logged_in()` check | ☐ |
| 15 | Invalid ID | `/pages/appointment-detail.php?id=9999` | Friendly "Appointment not found" page (HTTP 404) | `not_found_page()` | ☐ |

## 5. Test evidence
Test Video: https://drive.google.com/file/d/1JeYeQngP795Yq__cwpG_pd6_DRgwyOHI/view?usp=drive_link

Test Screenshots: https://github.com/coach0012/BIT-Y3-G1--224007786---Golden-blade-/tree/main/docs
