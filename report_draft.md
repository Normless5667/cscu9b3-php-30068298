# CSCU9B3 PHP Assessment 2: Campus Event Booking Website

**Student ID:** 30068298  
**Module:** CSCU9B3  

---

## 1. Use Case

**Use Case Name:** Log In and Book a Campus Event  
**Primary Actor:** Student User  
**Preconditions:** The user already has a valid account and knows their username and password. At least one campus event has places left.

### Main Success Flow (Data Flow from the User's Point of View)
1. The user opens the website and sees the login page.
2. The user types their username and password into the form and submits it.
3. The system checks the credentials and confirms they match an existing account.
4. The system opens the Available Events page, showing only events that still have open places (full events are hidden), along with each event's title, category, date, location, and remaining places.
5. The user picks an event they have not booked yet and clicks its **Book** button.
6. The system records the booking for that user, reduces the event's remaining places by 1, and returns the user to the Available Events page with a confirmation message.
7. If the user opens **My Bookings**, they can see the newly booked event in their personal list (and cancel it later if needed).

### Unsuccessful Outcomes
- **Invalid credentials:** If the user enters an empty field, an unknown username, or a wrong password, the system refuses login, displays an error message, and keeps the user on the login page.
- **Event becomes full:** If another user takes the last remaining place just before the booking is submitted, the system rejects the booking, leaves the user's bookings unchanged, and shows a message saying the event is full.
- **Duplicate booking attempt:** If a user tries to submit a booking for an event they have already booked, the system rejects the duplicate request and keeps the existing booking and remaining places unchanged.

---

## 2. Architecture Design

I built the application using a standard three-tier client-server architecture: a **Web Browser** (client), a **PHP 8.3 Web Server** (application logic), and a **MySQL 8.0 Database Server** (persistent storage).

![System Architecture Diagram](docs/architecture_diagram.png)

### Flow of Data and Commands
1. **Browser to Server (HTTP Requests):** The user interacts with plain HTML forms and links in the browser (`login.php`, `events.php`, `my_bookings.php`). Form values (`username`, `password`, `event_id`, `booking_id`) and the `PHPSESSID` session cookie are sent to the PHP server over HTTP `GET` or `POST`.
2. **Server Processing (PHP 8.3):** Each protected script calls `session_start()` to verify that `$_SESSION['user_id']` is set. The server uses `dbconnect.php` to open a PDO connection to MySQL on `127.0.0.1:3306`. Read pages (`events.php`, `my_bookings.php`) query the data and render plain HTML tables. Write actions (`book.php`, `cancel.php`) accept `POST` requests only, run inside an InnoDB transaction, store a short flash message in `$_SESSION`, and follow the **Post-Redirect-Get (PRG)** pattern by sending an `HTTP 302` redirect so refreshing the browser will not resubmit the action.
3. **Server to Database (PDO Prepared SQL & Responses):** PHP sends parameterised SQL statements (`SELECT`, atomic `UPDATE`, `INSERT`, `DELETE`) to MySQL. MySQL checks constraints (`PRIMARY KEY`, `FOREIGN KEY`, `UNIQUE`, `CHECK`), locks affected rows during transactions, and returns matching rows, `rowCount()`, or `SQLSTATE` error codes (such as `23000` on duplicate keys).

---

## 3. Database Design

I designed a four-table relational database named `cscu9b3_php` using the **InnoDB** engine and `utf8mb4_unicode_ci` collation. Using InnoDB is important here because the booking and cancellation steps rely on ACID transactions and foreign key enforcement.

![Entity Relationship Diagram](docs/er_diagram.png)

### Entities and Attributes
- **`users`**: `user_id` (PK, `INT UNSIGNED AUTO_INCREMENT`), `username` (UQ, `VARCHAR(50)`), `password_hash` (`VARCHAR(255)`), `full_name` (`VARCHAR(100)`), `email` (UQ, `VARCHAR(120)`), `created_at` (`TIMESTAMP`).
- **`categories`**: `category_id` (PK, `INT UNSIGNED AUTO_INCREMENT`), `category_name` (UQ, `VARCHAR(60)`), `description` (`VARCHAR(255)`).
- **`events`**: `event_id` (PK, `INT UNSIGNED AUTO_INCREMENT`), `category_id` (FK, `INT UNSIGNED`), `title` (`VARCHAR(120)`), `event_date` (`DATETIME`), `location` (`VARCHAR(120)`), `capacity` (`INT UNSIGNED`), `remaining_places` (`INT UNSIGNED`). Includes `CHECK (capacity > 0 AND remaining_places <= capacity)`.
- **`bookings`**: `booking_id` (PK, `INT UNSIGNED AUTO_INCREMENT`), `user_id` (FK, `INT UNSIGNED`), `event_id` (FK, `INT UNSIGNED`), `booked_at` (`TIMESTAMP`). Includes `UNIQUE KEY uq_bookings_user_event (user_id, event_id)`.

The database is pre-populated with 3 test users (`alice`, `bob`, `u30068298`), 3 categories, **5 events** (including `event_id = 4` with `capacity = 1, remaining_places = 1` for boundary testing, and `event_id = 5` with `capacity = 2, remaining_places = 0` to verify full-event exclusion), and 4 initial bookings that match `capacity - remaining_places`.

### Justification of Design, Keys, and Normalisation
- **Why split into multiple tables:** A single-table design would repeat user details and event details on every booking, causing update and deletion anomalies and breaking First Normal Form (1NF) if multiple event IDs were stored in one column. Because one user can book many events and one event can have many users (M:N), I added `bookings` as a junction table to turn the M:N relationship into two 1:N relationships (`users` -> `bookings` and `events` -> `bookings`). I also separated `categories` from `events` so category descriptions are stored once instead of repeated across events, avoiding transitive-style repetition and keeping the tables in 3NF.
- **Primary Keys:** I chose surrogate integer `AUTO_INCREMENT` primary keys (`user_id`, `category_id`, `event_id`, `booking_id`) instead of natural keys like `username` or `title`. Surrogate keys never change if a user updates their email or an event title is edited, and a single `booking_id` makes the cancel form in `my_bookings.php` clean and simple.
- **Foreign Keys and Constraints:** `events.category_id` uses `ON DELETE RESTRICT` so a category with existing events cannot be deleted by accident. `bookings.event_id` uses `ON DELETE RESTRICT` so booked events cannot be wiped without handling existing bookings. `bookings.user_id` uses `ON DELETE CASCADE` to clean up bookings if a user account is removed. Finally, `UNIQUE (user_id, event_id)` stops a user from booking the same event twice at the database level, while `remaining_places` (`INT UNSIGNED` + `CHECK`) guarantees places can never go below zero or above `capacity`.

### How This Design Satisfies the Use Case
1. **Login:** `login.php` looks up the user by the unique `username` index and verifies the password against `password_hash`.
2. **Listing available events:** `events.php` joins `events` with `categories` and filters `WHERE remaining_places > 0`, automatically hiding `event_id = 5` (`remaining_places = 0`). It also left-joins `bookings` on `user_id` so the page knows which events the current user already booked.
3. **Booking:** `book.php` decrements `remaining_places` conditionally (`WHERE remaining_places > 0`) and inserts a row into `bookings` inside one transaction.
4. **Viewing and cancelling:** `my_bookings.php` filters `bookings` by `user_id`, and `cancel.php` verifies `booking_id` + `user_id` before deleting the row and incrementing `remaining_places` back up.

---

## 4. Implementation

I implemented the site using plain HTML5 and PHP 8.3 without CSS frameworks or JavaScript, keeping the focus on server-side validation, database transactions, and security.

### File Overview
- `dbconnect.php`: Creates a shared `$pdo` instance with `ERRMODE_EXCEPTION` and `ATTR_EMULATE_PREPARES => false` so MySQL runs real native prepared statements.
- `index.php`: Redirects logged-in users to `events.php` and guests to `login.php`.
- `login.php` & `logout.php`: Authenticate users with `password_verify()`, call `session_regenerate_id(true)` on login to prevent session fixation, and clear the session cookie on logout.
- `events.php`: Lists available events (`remaining_places > 0`), hides full events, shows `Already booked` if the current user has a row in `bookings`, and renders a `POST` form button (`Book`) for open events.
- `book.php`: Processes `POST` bookings inside a PDO transaction.
- `my_bookings.php` & `cancel.php`: Display the logged-in user's bookings and process `POST` cancellations inside a PDO transaction.

All user-facing output is escaped with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` to prevent XSS.

### Key Code Snippets

**1. PDO connection with native prepared statements (`dbconnect.php`):**
```php
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];
$pdo = new PDO($dsn, $dbUser, $dbPass, $options);
```

**2. Listing available events and excluding zero-place events (`events.php`):**
```php
$stmt = $pdo->prepare(
    'SELECT e.event_id, e.title, c.category_name, e.event_date, e.location,
            e.capacity, e.remaining_places, b.booking_id AS user_booking_id
     FROM events e
     INNER JOIN categories c ON e.category_id = c.category_id
     LEFT JOIN bookings b ON e.event_id = b.event_id AND b.user_id = ?
     WHERE e.remaining_places > 0
     ORDER BY e.event_date ASC, e.event_id ASC'
);
$stmt->execute([$userId]);
```

**3. Transactional booking with atomic place check (`book.php`):**  
Instead of doing a `SELECT` followed by an `UPDATE` (which can oversell if two users click at the same time), `book.php` decrements `remaining_places` atomically in a single statement inside a transaction. Duplicate bookings are stopped by the `uq_bookings_user_event` unique key (`SQLSTATE 23000`), which triggers a rollback so the decremented place is restored:
```php
$pdo->beginTransaction();

$updateEvent = $pdo->prepare(
    'UPDATE events
     SET remaining_places = remaining_places - 1
     WHERE event_id = ? AND remaining_places > 0'
);
$updateEvent->execute([$eventId]);

if ($updateEvent->rowCount() !== 1) {
    $pdo->rollBack();
    // Set "full" or "not found" error and redirect
}

$insertBooking = $pdo->prepare(
    'INSERT INTO bookings (user_id, event_id) VALUES (?, ?)'
);
$insertBooking->execute([$userId, $eventId]);
$pdo->commit();
```

**4. Ownership-checked cancellation (`cancel.php`):**  
To prevent one user from cancelling another user's booking by changing the `booking_id` form value, `cancel.php` filters by both `booking_id` and `$_SESSION['user_id']` with `FOR UPDATE` before deleting the row and adding 1 place back (`WHERE event_id = ? AND remaining_places < capacity`).

---

## 5. Testing

I tested the deployed website on **PHP 8.3.36** (`http://127.0.0.1:8096`) connected to **MySQL 8.0.46** (`127.0.0.1:3306`, database `cscu9b3_php`) using real HTTP requests with session cookies and direct SQL queries before and after each test. All 10 test runs passed.

### T1: User Login and Session Validation

| Test ID | Scenario / Input | Observed Output |
|---|---|---|
| **T1.1** | Normal login (`alice` / `password123`) | `HTTP 302 -> Location: events.php`; visiting `events.php` returns `HTTP 200` with `Alice` in the header. |
| **T1.2a** | Boundary: empty username and password | `HTTP 200`, displays `Error: Please enter both username and password.` |
| **T1.2b** | Boundary: logout then revisit `events.php` | `logout.php` returns `HTTP 302 -> Location: login.php?logged_out=1`; revisiting `events.php` returns `HTTP 302 -> login.php`. |
| **T1.3a** | Error: wrong password (`alice` / `wrongpass`) | `HTTP 200`, displays `Error: Invalid username or password.` |
| **T1.3b** | Security: SQL injection payload (`' OR '1'='1` / `anything`) | `HTTP 200`, displays `Error: Invalid username or password.`; login rejected. |

### T2: Listing Available Events and Excluding Full Events

| Test ID | Scenario | Observed Output |
|---|---|---|
| **T2.1** | Normal: `alice` views `events.php` | `HTTP 200`, displays 3 bookable forms (`event 1` shows `Already booked`, so no button). |
| **T2.2a** | Boundary: full event exclusion (`event 5`, `remaining_places = 0`) | `Campus Climbing` appears **0 times** in the rendered HTML. |
| **T2.3** | Error: unauthenticated `GET events.php` | `HTTP 302 -> Location: login.php`; response contains 0 event names (`Clinic` appears 0 times). |

### T3: Booking an Event and Integrity Protection

| Test ID | Scenario | Observed Output |
|---|---|---|
| **T3.1** | Normal: `alice` books `event 2` (Stage 2 run) | Redirects to `events.php`; SQL shows `remaining_places` updated `20 -> 19` and `alice` bookings increased `2 -> 3`. |
| **T3.2** | Boundary: `u30068298` books last place on `event 4` (`capacity = 1, remaining_places = 1`) | Before POST: `remaining = 1`. After POST: `HTTP 302 -> events.php`, displays `Success: Event booked successfully.`, SQL shows `remaining = 0`, and `event 4` disappears from `events.php` (0 occurrences). |
| **T3.3a/b** | Error: duplicate booking & full event (`event 5`, `remaining = 0`) (Stage 2 run) | Duplicate booking shows `Already booked` (`remaining` stays `19`, `COUNT = 1`); full event shows `Sorry, this event is already full.` (`remaining` stays `0`, `bookings` count `0`). |
| **T3.3c** | Error: non-existent event (`POST event_id=999`) | `HTTP 302 -> events.php`, displays `Error: The selected event does not exist.` |
| **T3.3d** | Error: invalid HTTP method (`GET book.php`) | `HTTP 302 -> events.php` (rejected because `book.php` only accepts `POST`). |

### T4: Viewing My Bookings and Cancelling a Booking

| Test ID | Scenario | Observed Output |
|---|---|---|
| **T4.2a** | Normal: `bob` views `my_bookings.php` | `HTTP 200`, shows `bob`'s booked events (`event 3, 5`; SQL `GROUP_CONCAT = 3,5`). |
| **T4.2b** | Boundary: `u30068298` cancels `event 4` (`booking_id = 5`) | `HTTP 302`, displays `Success: Booking cancelled successfully.`, SQL restores `remaining_places` from `0` to `1`, and `event 4` reappears on `events.php` (1 occurrence). |
| **T4.3a** | Security (IDOR): `bob` posts `cancel.php` with `alice`'s `booking_id = 1` | `HTTP 302`, displays `Error: Booking not found or does not belong to your account.`; SQL row count stays `1` before and after (not deleted). |
| **T4.3b** | Error: non-existent `booking_id = 999999` | `HTTP 302`, displays `Error: Booking not found or does not belong to your account.` |

### Database Constraint Tests & Final State Check
Direct SQL tests also confirmed the schema constraints work independently of PHP:
- Duplicate insert `(user_id=1, event_id=1)` -> `ERROR 1062 (23000): Duplicate entry '1-1' for key 'bookings.uq_bookings_user_event'`
- Setting `remaining_places = 99` on `event_id = 4` (`capacity = 1`) -> `ERROR 3819 (HY000): Check constraint 'chk_events_capacity' is violated.`
- Atomic update `UPDATE ... WHERE event_id=4 AND remaining_places>0` -> `Rows matched: 1  Changed: 1` when available, and `Rows matched: 0  Changed: 0` once full.

After finishing all Stage 3 tests, querying the database returned the exact initial state, confirming cancellations restored capacity cleanly and rejected operations left no dirty data:

```text
events:
event_id  capacity  remaining_places
1         15        14
2         20        20
3         10        9
4         1         1
5         2         0

bookings:
booking_id  user_id  event_id
1           1        1
2           1        5
3           2        5
4           2        3
```

---

## 6. Data Management Considerations

If this website were deployed on a public server instead of a local test environment, it would store personal data (`username`, `full_name`, `email`, password hashes, and event attendance records), so both technical and legal/ethical safeguards are needed.

### Technical Considerations
- **Password Security:** Passwords are never stored in plain text. I used PHP's `password_hash()` (bcrypt) and `password_verify()`, which automatically handle per-user salting.
- **SQL Injection & XSS Protection:** Every database query uses PDO prepared statements with `ATTR_EMULATE_PREPARES => false`, separating SQL structure from user input. Every output printed into HTML passes through `htmlspecialchars()` to stop cross-site scripting (XSS).
- **Transport & Session Hardening (for deployment):** On a live server, the site would need HTTPS (TLS) so login passwords and session cookies are encrypted in transit. Session cookies should also enable `HttpOnly`, `Secure`, and `SameSite=Lax`, and `dbconnect.php` should switch from `root` to a dedicated MySQL user with privileges limited to `cscu9b3_php` (`SELECT`, `INSERT`, `UPDATE`, `DELETE` only).

### Legal and Ethical Considerations (GDPR Awareness)
- **Data Minimisation & Purpose Limitation:** The `users` table only stores the fields needed to identify a student and confirm their booking (`username`, `full_name`, `email`, `password_hash`). Sensitive attributes like phone numbers, home addresses, or dates of birth are not collected because the booking system does not need them.
- **Transparency & Consent:** Users should see a short privacy notice explaining why their email and booking history are stored and who can access them (e.g., event organisers).
- **Right to Erasure & Retention Policy:** Under data protection principles such as the UK/EU GDPR, users have the right to ask for their personal data to be deleted ("right to erasure"). While `bookings.user_id` already uses `ON DELETE CASCADE`, a production deletion routine would first restore `remaining_places` on any active upcoming events before deleting the user account. Booking logs should also follow a clear retention period—for example, anonymising or deleting attendance records once an event has finished and the academic term ends, rather than keeping personal data indefinitely.

---

## 7. Submission

The submission package contains the following items in accordance with the assignment instructions:
1. **Project Report** (this document, uploaded separately to Canvas and **not** placed inside the zip archive).
2. **`code.zip`**: Contains the 8 PHP source files (`index.php`, `dbconnect.php`, `login.php`, `logout.php`, `events.php`, `book.php`, `my_bookings.php`, `cancel.php`) and the exported `database.sql` file.
3. **AI Coversheet**: Completed `CSCU9B3 PHP AR 026 Assessment Coversheet.docx` declaring AIAS Level 2 usage.
