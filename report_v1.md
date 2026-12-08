# CSCU9B3 PHP Assignment 2: Campus Event Booking Website

**Student ID:** 30068298  
**Module:** CSCU9B3  

---

## 1. Use Case

**Use Case:** Log in and book a campus event  
**Actor:** Student user  
**Preconditions:** The student already has an active account with a valid username and password. At least one campus event still has places left.

### Main Flow (From the User's Point of View)

1. The user opens the website. Because they are not signed in yet, the site shows the login page.
2. They type their username and password into the form and click **Log In**.
3. The system checks the entered credentials against the user's account details. Once verified, the user is signed in and taken to the **Available Events** page.
4. On the Available Events page, the user sees a list of upcoming events that still have open spots. Events with no places left do not appear. For each available event, the user sees the title, category, date and time, location, and remaining places out of total capacity.
5. The user chooses an event they have not signed up for yet and clicks its **Book** button.
6. The system records the booking under the user's account, lowers that event's remaining places by 1, and refreshes the Available Events page with a confirmation message (`Success: Event booked successfully.`).
7. The booked event now shows `Already booked` instead of a **Book** button, or disappears from the list altogether if the user took the final open place.
8. If the user opens **My Bookings**, they see the newly booked event in their personal list alongside a **Cancel Booking** button so they can give up their place later if needed.

### Unsuccessful Outcomes

- **Wrong or missing credentials:** If the user leaves a field blank, enters an unknown username, or types the wrong password, login fails. The user stays on the login page, sees an error message (`Please enter both username and password.` or `Invalid username or password.`), and cannot view the events list.
- **Event becomes full:** Another student might claim the final place while the user is still viewing the page. When the user clicks **Book**, the system rejects the booking, leaves their bookings unchanged, and shows `Sorry, this event is already full.`
- **Duplicate booking:** Normally the page hides the **Book** button for events the user already holds a place on. If a duplicate booking request is still sent (for example from an outdated browser tab), the system rejects it, keeps the existing booking and remaining places unchanged, and shows `You have already booked this event.`

---

## 2. Architecture Design

The site has three parts. The browser displays the pages, PHP 8.3 handles the application logic, and MySQL 8.0 stores the data. While testing locally, I ran PHP at `127.0.0.1:8096`. It connected to MySQL at `127.0.0.1:3306`.

![Architecture Diagram](docs/architecture_diagram.png)

Here is how a request moves through the site:

**Browser to PHP Server (HTTP):**  
The browser only renders plain HTML forms and tables, with no JavaScript or CSS frameworks. When a user logs in, books an event, or cancels a booking, the browser sends an HTTP `POST` request carrying form inputs (`username`, `password`, `event_id`, or `booking_id`). Reading pages like `events.php` and `my_bookings.php` uses `GET`. Every request after login also carries the `PHPSESSID` cookie so PHP knows which user is making the request.

**PHP Application Layer:**  
Every protected script starts with `session_start()` and checks `$_SESSION['user_id']`. If no session exists, the script immediately redirects to `login.php` before touching the database. Pages that need data include `dbconnect.php`, which opens a PDO connection to the `cscu9b3_php` database.

The pages that show data are `events.php` and `my_bookings.php`. The two scripts that change data are `book.php` and `cancel.php`, and they only accept `POST` requests. Each one makes its database changes in an InnoDB transaction, stores a one-time status message in `$_SESSION` (`flash_success` or `flash_error`), then redirects with `HTTP 302`. This is the **Post-Redirect-Get (PRG)** pattern. It also means refreshing the result page will not submit the booking or cancellation again.

**PHP Server to MySQL Database:**  
PHP never concatenates form input into SQL strings. Every query uses a PDO prepared statement with `PDO::ATTR_EMULATE_PREPARES` turned off, so MySQL compiles the SQL structure separately from the parameter values. This keeps form input separate from the SQL command, which helps prevent SQL injection. MySQL checks the primary and foreign keys, unique indexes, and `CHECK` rules. During a transaction it can also lock rows. It returns result rows, `rowCount()`, or an error such as `SQLSTATE 23000` when a duplicate key is used. PHP formats the returned data into HTML, escapes all output with `htmlspecialchars()`, and sends the page back to the browser.

---

## 3. Database Design

I called the database `cscu9b3_php`. It has four tables.

I used the InnoDB engine instead of MyISAM. MyISAM cannot do foreign keys, and it cannot roll back a failed transaction either. I need both: foreign keys to keep the tables consistent, and transactions to make sure a seat count never goes wrong halfway through. The database uses `utf8mb4_unicode_ci` collation.

![ER Diagram](docs/er_diagram.png)

### Tables and Attributes

- **`users`**: `user_id` (PK), `username` (UNIQUE), `password_hash`, `full_name`, `email` (UNIQUE), `created_at`.
- **`categories`**: `category_id` (PK), `category_name` (UNIQUE), `description`.
- **`events`**: `event_id` (PK), `category_id` (FK), `title`, `event_date`, `location`, `capacity`, `remaining_places`. Has a check rule: `CHECK (capacity > 0 AND remaining_places <= capacity)`.
- **`bookings`**: `booking_id` (PK), `user_id` (FK), `event_id` (FK), `booked_at`. Has a composite unique key: `UNIQUE (user_id, event_id)`.

I pre-populated the database with 3 users (`alice`, `bob`, `u30068298`), 3 categories, 5 events, and 4 initial bookings. Two of the events were set up specifically for edge-case testing: `event_id = 4` (*SQL Query Tuning Lab*) starts with `capacity = 1` and `remaining_places = 1` to test grabbing the last place, and `event_id = 5` (*Campus Climbing Taster*) starts with `capacity = 2` and `remaining_places = 0` to verify that full events stay hidden.

### Why I Designed It This Way

**Normalisation (1NF, 2NF, 3NF):**  
If I had put everything in one table, it would repeat data over and over.

Take a simple example. Suppose I put a list of booked events inside the `users` table, like "1, 5, 7" in one cell. That cell holds more than one value, so the table is not in 1NF any more. Queries also get harder — I cannot filter or join on that column properly.

The same problem appears the other way around. If each booking row repeated the full event details (title, room, time), then fixing a typo in a room name means editing every row for that event. And if I deleted the last booking for an event, the event itself would disappear too. These are the update and delete anomalies from the lecture.

A student can book many events, and an event can be booked by many students. To handle this many-to-many (M:N) relationship properly, I introduced `bookings` as a junction table. That turns one M:N link into two clean 1:N relationships (`users` to `bookings`, and `events` to `bookings`). Every table has a single-column primary key, so there are no partial dependencies on a composite key (**2NF**).

Categories are in their own table. I could have just written the category name as a text column in `events`, but then three sports events would each carry the text "Sports & Fitness", and changing it later means three updates. Worse, one typo and the three rows silently become different categories.

With a `category_id` foreign key, there is only one place the name is stored. This puts the table in 3NF.

I know `remaining_places` stores information that could be worked out from `bookings`. That sounds like it breaks normalisation, and strictly it does.

I did it on purpose. If I recalculated `capacity - COUNT(*)` every time the events page loads, that is a `COUNT` over the whole `bookings` table on every request. With a stored column I can just filter `WHERE remaining_places > 0` on an index. Booking one place is one `UPDATE`.

The risk is that the two tables drift apart. To avoid that, bookings and cancellations always touch both tables in the same transaction. The column is `INT UNSIGNED` and there is a `CHECK` constraint, so it can never go below zero or above `capacity`.

**Surrogate Primary Keys:**  
All four tables use `INT UNSIGNED AUTO_INCREMENT` surrogate keys (`user_id`, `category_id`, `event_id`, `booking_id`). Natural keys like `email`, `username`, or `title` can change over time, and propagating those edits across foreign keys is messy. Having a single integer `booking_id` also keeps the cancel form in `my_bookings.php` simple, since the form only needs to post one integer ID.

**Double Uniqueness on `bookings`:**  
Even though `booking_id` is the primary key, I added `UNIQUE (user_id, event_id)` (`uq_bookings_user_event`). This means the database rejects a second booking for the same user and event, even if a duplicate request reaches the server. If a user cancels a booking, the row is deleted, so they are still allowed to rebook the same event later.

**Foreign Key Delete Rules:**  
- `events.category_id -> categories.category_id` uses `ON DELETE RESTRICT`. You should not be able to delete a category while events still point to it.
- `bookings.event_id -> events.event_id` also uses `ON DELETE RESTRICT`. An event with active bookings cannot be wiped out without handling those bookings first.
- `bookings.user_id -> users.user_id` uses `ON DELETE CASCADE`, so removing a user account does not leave orphan rows in `bookings`. (In a live system, a user-deletion script would still restore `remaining_places` on upcoming events before running `DELETE FROM users`.)

### How This Design Satisfies the Use Case

Each step of the Section 1 use case maps directly to these four tables:
1. **Login:** The unique index on `users.username` finds the account quickly and returns `password_hash` for verification.
2. **Showing open events:** Joining `events` with `categories` gives the category name, `WHERE remaining_places > 0` hides full events like `event_id = 5`, and a left join to `bookings` for the current `user_id` tells the page which events are already booked.
3. **Booking an event:** Updating `events.remaining_places` (`WHERE remaining_places > 0`) and inserting into `bookings` inside one transaction stops both overselling and duplicate sign-ups (`uq_bookings_user_event`).
4. **Viewing and cancelling:** Querying `bookings` by `user_id` builds the user's personal list, and checking `booking_id` with `user_id` lets them cancel only their own rows while adding 1 place back to `events`.

---

## 4. Implementation

The site consists of 8 plain PHP/HTML5 scripts plus `database.sql`, with no external libraries, CSS frameworks, or JavaScript:

- `dbconnect.php` opens the shared PDO connection (`ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `ATTR_EMULATE_PREPARES => false`).
- `index.php` acts as an entry router, sending logged-in users to `events.php` and guests to `login.php`.
- `login.php` and `logout.php` handle authentication. `login.php` fetches the user by username, checks the password with `password_verify()`, and calls `session_regenerate_id(true)` on success to block session fixation. `logout.php` clears `$_SESSION`, expires the session cookie, and destroys the session.
- `events.php` joins `events` with `categories` and left-joins `bookings` for the current `user_id`, filtering `WHERE e.remaining_places > 0`. Full events never reach the HTML table. Events the user already booked display `Already booked`; the rest render a small `POST` form pointing to `book.php`.
- `book.php` validates `event_id` with `filter_input(..., FILTER_VALIDATE_INT)`, runs the atomic seat update and booking insert inside a transaction, sets a flash message, and redirects back to `events.php`.
- `my_bookings.php` lists all rows in `bookings` for `$_SESSION['user_id']` (including events that have since become full, so the user can still cancel them).
- `cancel.php` verifies booking ownership inside a transaction, deletes the row, adds 1 back to `remaining_places`, and redirects to `my_bookings.php`.

Every dynamic value printed into HTML passes through `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.

### Key Code Snippets

**1. Atomic seat deduction SQL (`book.php`)**  
I update the seat count in one SQL statement inside an InnoDB transaction. If I first ran `SELECT remaining_places` and updated it afterwards, two users could both read `1` when only one place is left. They could then both book it. The single update checks that a place is still available and deducts it at the same time:

```sql
UPDATE events
SET remaining_places = remaining_places - 1
WHERE event_id = ? AND remaining_places > 0;
```

InnoDB locks the matched event row until the transaction commits or rolls back. If `rowCount()` is not `1`, the script rolls back and checks whether the event is full or does not exist. If the update succeeds, `book.php` inserts `(user_id, event_id)` into `bookings`. If the user already booked that event, MySQL throws `SQLSTATE 23000` on `uq_bookings_user_event`, and the `catch` block rolls back the whole transaction so the decremented seat is given straight back.

**2. PDO prepared statements and transactional cancellation (`cancel.php`)**  
Cancellation has to guard against two bugs: one user posting another user's `booking_id` (IDOR), and double-cancelling a booking to inflate `remaining_places` above `capacity`. I handled both with a transaction, `FOR UPDATE` row locking, and an ownership filter on `user_id`:

```php
$pdo->beginTransaction();

$selectStmt = $pdo->prepare(
    'SELECT event_id
     FROM bookings
     WHERE booking_id = ? AND user_id = ?
     FOR UPDATE'
);
$selectStmt->execute([$bookingId, $userId]);
$booking = $selectStmt->fetch();

if (!$booking) {
    $pdo->rollBack();
    $_SESSION['flash_error'] = 'Booking not found or does not belong to your account.';
    header('Location: my_bookings.php');
    exit;
}

$deleteStmt = $pdo->prepare('DELETE FROM bookings WHERE booking_id = ? AND user_id = ?');
$deleteStmt->execute([$bookingId, $userId]);

$updateStmt = $pdo->prepare(
    'UPDATE events
     SET remaining_places = remaining_places + 1
     WHERE event_id = ? AND remaining_places < capacity'
);
$updateStmt->execute([(int) $booking['event_id']]);

$pdo->commit();
```

**3. Native prepared statement configuration (`dbconnect.php`)**  
Turning off emulated prepares means MySQL binds parameters natively instead of PHP interpolating them into a string:

```php
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];
$pdo = new PDO($dsn, $dbUser, $dbPass, $options);
```

---

## 5. Testing

I tested the deployed website on **PHP 8.3.36** (`http://127.0.0.1:8096`) connected to **MySQL 8.0.46** (`127.0.0.1:3306`, database `cscu9b3_php`) after resetting the database to its initial seed state. All tests used real HTTP requests with cookie-based sessions, paired with direct SQL queries against MySQL to confirm the stored state matched the HTML output.

### Functional and Security Test Results (10 Cases)

| ID | Feature & Scenario | Input / Action | Observed Output (HTTP, HTML, SQL) | Result |
|---|---|---|---|---|
| **T1.1** | Login: normal | `POST login.php` with `alice` / `password123` | `HTTP 302 -> Location: events.php`; `GET events.php` returns `HTTP 200` showing `Alice` in the header. | Pass |
| **T1.2** | Login: empty fields & logout guard | (a) Empty username/password; (b) click `Logout`, then `GET events.php` | (a) `HTTP 200` with `Error: Please enter both username and password.`; (b) `logout.php` redirects to `login.php?logged_out=1`, and revisiting `events.php` returns `HTTP 302 -> login.php`. | Pass |
| **T1.3** | Login: wrong password & SQL injection | (a) `alice` / `wrongpass`; (b) username `' OR '1'='1`, password `anything` | Both return `HTTP 200` with `Error: Invalid username or password.`; login rejected in both cases. | Pass |
| **T2.1** | Event list: normal | `alice` opens `GET events.php` | `HTTP 200`; shows 3 bookable **Book** forms (`event_id = 1` shows `Already booked` with no button). | Pass |
| **T2.2** | Event list: full event exclusion | Check whether `event_id = 5` (`remaining_places = 0`) renders | `Campus Climbing` appears **0 times** in the rendered HTML. | Pass |
| **T2.3** | Event list: unauthenticated access | Direct `GET events.php` without session cookie | `HTTP 302 -> Location: login.php`; `Clinic` appears 0 times (no event data leaked). | Pass |
| **T3.2** | Booking: last remaining place (boundary) | `u30068298` posts `event_id = 4` (`capacity = 1, remaining = 1`) | Before: `remaining = 1`. After `POST`: `HTTP 302 -> events.php`, displays `Success: Event booked successfully.`, SQL shows `remaining = 0`, and `event_id = 4` disappears from `events.php` (0 occurrences). | Pass |
| **T3.3** | Booking: bad ID & wrong HTTP method | (a) `POST book.php` with `event_id = 999`; (b) `GET book.php` | (a) `HTTP 302 -> events.php` with `Error: The selected event does not exist.`; (b) `HTTP 302 -> events.php` (rejected because `book.php` only accepts `POST`). | Pass |
| **T4.2** | My Bookings & cancel boundary (`0 -> 1`) | (a) `bob` opens `my_bookings.php`; (b) `u30068298` cancels `event_id = 4` (`booking_id = 5`) | (a) `HTTP 200`, lists `event 3, 5` (SQL `GROUP_CONCAT = 3,5`); (b) `HTTP 302`, shows `Success: Booking cancelled successfully.`, SQL restores `remaining_places` from `0` to `1`, and `event_id = 4` reappears on `events.php` (1 occurrence). | Pass |
| **T4.3** | Cancel: unauthorised (IDOR) & bad ID | (a) `bob` posts `cancel.php` with `alice`'s `booking_id = 1`; (b) `POST booking_id = 999999` | Both return `HTTP 302` with `Error: Booking not found or does not belong to your account.`; SQL row count for `booking_id = 1` stays `1` before and after. | Pass |

Earlier in development, I also verified normal booking (`alice` booking `event_id = 2`, reducing `remaining_places` from `20` to `19`), duplicate booking rejection, and direct `POST` booking on full `event_id = 5` (`remaining_places = 0`).

### Database Constraint Checks

I also ran direct SQL commands in MySQL to prove the schema enforces integrity even outside PHP:
- Duplicate insert `(user_id = 1, event_id = 1)` failed with `ERROR 1062 (23000): Duplicate entry '1-1' for key 'bookings.uq_bookings_user_event'`.
- Setting `remaining_places = 99` on `event_id = 4` (`capacity = 1`) failed with `ERROR 3819 (HY000): Check constraint 'chk_events_capacity' is violated.`
- Running the atomic `UPDATE ... WHERE event_id = 4 AND remaining_places > 0` returned `Rows matched: 1  Changed: 1` when a place was free, and `Rows matched: 0  Changed: 0` once full.

### Final Database State Verification

The strongest check came right after finishing all 10 tests. Querying `events` and `bookings` showed that the database returned to the exact initial seed state:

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

I ran all the test cases against the same database, without cleaning it between tests. At the end, the tables matched the original seed data. Cancelling `event_id = 4` had restored its place (`0 -> 1`). The rejected requests — including SQL injection, invalid IDs, and `bob` trying to cancel `alice's` booking — had not changed any rows.

---

## 6. Data Management Considerations

Right now the site only runs locally with dummy accounts. If it were deployed on a public server for real students, the `users` and `bookings` tables would hold personal data (`username`, `full_name`, `email`, password hashes, and event attendance history). That brings both technical and legal responsibilities.

### Technical Safeguards

- **Password hashing:** Plain-text passwords are never stored. Account credentials use PHP's `password_hash()` (bcrypt with per-user random salt) and are checked with `password_verify()`. Storing hashes in `VARCHAR(255)` leaves room for newer algorithms like Argon2id later without changing the schema.
- **SQL injection and XSS:** All database calls use native PDO prepared statements (`ATTR_EMULATE_PREPARES => false`), and all text rendered in HTML is escaped with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- **What would change for production:** Local testing uses plain HTTP and the MySQL `root` account in `dbconnect.php`. On a real server, the site must run over **HTTPS (TLS)** so login passwords and session cookies cannot be read on the network. Session cookies should be configured with `HttpOnly`, `Secure`, and `SameSite=Lax`, and write forms should add CSRF tokens. Finally, `dbconnect.php` should switch to a dedicated MySQL user limited strictly to `SELECT`, `INSERT`, `UPDATE`, and `DELETE` on `cscu9b3_php`, with credentials loaded from environment variables rather than hard-coded in PHP.

### Legal and Ethical Considerations (GDPR)

Under data protection law such as the UK/EU GDPR, student names, emails, and attendance records count as personal data:

- **Data minimisation:** I only included fields the booking system actually needs (`username`, `full_name`, `email`, `password_hash`). I left out unnecessary personal details like phone numbers, home addresses, or dates of birth.
- **Transparency and consent:** Before users log in or register on a live version, the site needs a clear privacy notice stating what data is stored, why it is collected (managing campus event places), and who can view attendance lists (such as event organisers).
- **Right to erasure:** Users have the right to ask for their personal data to be deleted. Although `bookings.user_id` already has `ON DELETE CASCADE`, a real account-deletion routine must first add 1 back to `remaining_places` for any upcoming events the user booked, and then delete the `users` row inside a transaction.
- **Data retention:** Booking records should not be kept indefinitely. Once an event has taken place and the academic term ends, old booking rows should be deleted or anonymised into plain attendance counts so personal data is not held longer than needed.

---

## 7. Submission

In line with the Canvas instructions, I am submitting three items:

1. **Project Report:** uploaded separately to Canvas (not placed inside the zip file).
2. **`code.zip`:** contains the 8 PHP source files (`index.php`, `dbconnect.php`, `login.php`, `logout.php`, `events.php`, `book.php`, `my_bookings.php`, `cancel.php`) together with the exported `database.sql` file.
3. **AI Coversheet:** the completed `CSCU9B3 PHP AR 026 Assessment Coversheet.docx`.
