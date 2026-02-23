# Ticketing Platform — Coldplay Mumbai

A functional ticketing prototype built for high-demand events. Handles concurrent bookings without overselling, sends confirmation emails asynchronously, and runs entirely in Docker — one command to get started.

---

## Tech Stack

| Layer | Choice |
|---|---|
| Backend | PHP 8.2 · Laravel 12 |
| Frontend | React 18 · Vite · Tailwind CSS 4 |
| Database | MySQL 8 |
| Queue / Cache | Redis (phpredis) |
| Mail catcher | Mailpit (local dev) |
| Containers | Docker Compose |

---

## Quick Start

**Prerequisites:** Docker and Docker Compose. Nothing else needs to be installed on your machine.

```bash
# 1. Clone the repo
git clone <repo-url>
cd ticketing

# 2. Copy environment file
cp .env.example .env

# 3. Build images and start all containers
docker compose up -d --build

# 4. Install PHP dependencies
docker compose exec app composer install

# 5. Generate application key
docker compose exec app php artisan key:generate

# 6. Run migrations and seed four sample events
docker compose exec app php artisan migrate --seed

# 7. Install JS dependencies and build frontend assets
docker compose exec app npm install
docker compose exec app npm run build

# 8. Fix storage permissions
docker compose exec app chmod -R 777 storage bootstrap/cache
```

That's it. All six services start together:

| Service | URL |
|---|---|
| App (React SPA) | http://localhost:8000 |
| Mailpit (email inbox) | http://localhost:8025 |
| MySQL | localhost:3306 |
| Redis | localhost:6379 |

Book a ticket in the browser, then open Mailpit to see the confirmation email arrive in real time.

---

## Running Tests

```bash
docker compose exec app php artisan test
```

17 tests — 7 unit, 8 feature, 2 Laravel defaults. All green.

```
Tests:    17 passed
Duration: ~2s
```

**What is tested:**
- Successful booking creates a record and decrements available tickets
- Atomic guard: two concurrent requests for the last ticket — only one succeeds
- Available tickets never go negative
- Confirmation email job is dispatched on success, not on failure
- Each booking gets a unique reference
- HTTP 422 on insufficient tickets, sold-out event, and all validation edges
- HTTP 429 after exceeding the rate limit (20 req/min per IP)

---

## API Reference

All responses are JSON. The same API serves the React frontend and can be consumed by any mobile client.

### List events
```
GET /api/events
```

### Get single event
```
GET /api/events/{id}
```

### Book a ticket
```
POST /api/bookings
Content-Type: application/json

{
  "event_id": 1,
  "email":    "fan@example.com",
  "quantity": 2
}
```

**Success `201`**
```json
{
  "success": true,
  "message": "Booking confirmed!",
  "data": {
    "booking_reference": "Z9OC9FV4J6",
    "event_id": 1,
    "user_email": "fan@example.com",
    "quantity": 2,
    "event": { "..." }
  }
}
```

**Failure `422`** — not enough tickets, or validation error
**Failure `429`** — rate limit exceeded (20 requests/minute per IP)

---

## Project Structure

```
app/
  Http/
    Controllers/Api/   # EventController, BookingController
    Requests/          # BookingRequest (validation rules)
  Jobs/
    SendBookingConfirmationEmail.php   # Queued email job
  Mail/
    BookingConfirmationMail.php
  Models/              # Event, Booking (Eloquent)
  Services/
    BookingService.php # All booking logic lives here
resources/
  js/components/       # React: EventList, EventCard, BookingModal, BookingSuccess
  views/emails/        # Blade email template
docker/
  php/Dockerfile       # PHP 8.2-fpm + phpredis + Node 22
  nginx/default.conf
tests/
  Feature/BookingControllerTest.php
  Unit/BookingServiceTest.php
```

---

## Trade-offs

### What I prioritised

**Correctness over clever caching.**
The core problem with high-demand ticketing is overselling. I solved this with a single atomic SQL statement:

```sql
UPDATE events
SET available_tickets = available_tickets - ?
WHERE id = ? AND available_tickets >= ?
```

InnoDB serialises concurrent writes to the same row. Every booking races to execute this query — the database engine allows only one to decrement at a time. Any request that finds `available_tickets < quantity` gets 0 affected rows and is rejected immediately. No application-level locks. No Redis inventory counter. No two sources of truth to keep in sync.

I considered adding a Redis pre-check (DECRBY) in front of MySQL to keep the hot path sub-millisecond. I deliberately chose not to for the prototype: the system would hit infrastructure ceilings (single PHP-FPM container, no connection pooler, no read replicas) long before the SQL row lock becomes the bottleneck. Adding Redis inventory to a single-node setup is a premature optimisation — it adds real operational complexity (inventory drift, rollback on DB failure, seeding on deploy) without removing the actual bottlenecks.

**Async email over inline email.**
The confirmation email is dispatched as a queued job after the HTTP response is returned. The user sees "Booking confirmed!" immediately; the email arrives seconds later. This makes the booking endpoint fast regardless of mail server latency and allows the email worker to retry independently on transient failures (3 retries, exponential backoff: 10s → 30s → 60s).

**JSON API over server-rendered views.**
Every response from the backend is pure JSON. The React frontend is a thin client on top of it. A mobile app, a third-party integration, or a CLI tool can consume the exact same API with no changes to the backend.

---

### What I cut (and why)

| Cut | Why | Production approach |
|---|---|---|
| User authentication | Out of scope for prototype; booking only needs an email | Laravel Sanctum for SPA auth, API tokens for mobile |
| Payment processing | Significant scope — a prototype without real money is cleaner to demo | Stripe PaymentIntents; charge before decrementing inventory |
| Admin panel | Not in the requirements | Nova or a simple CRUD controller behind auth middleware |
| API versioning (`/api/v1/`) | Single version for now | Prefix routes with version from the start in production |
| Per-user booking limits | Not specified | Track bookings per email per event, add a unique composite index |
| View / cancel booking | Not in scope | Add `GET /bookings/{ref}` and `DELETE /bookings/{ref}` |

---

### How I would scale this for Coldplay Mumbai (millions of fans)

The current architecture is correct but single-node. Here is the progression:

**Step 1 — Remove the infrastructure ceilings (highest impact)**
- Multiple PHP-FPM container replicas behind a load balancer. The booking logic is stateless — horizontal scaling is trivial.
- A connection pooler (ProxySQL) in front of MySQL. The default `max_connections: 151` is exhausted at ~150 concurrent requests before any business logic runs.
- MySQL read replicas. Event listing and validation reads (`SELECT` on events) go to replicas; only `UPDATE`/`INSERT` touch the primary.

**Step 2 — Protect the hot row**
For a single ultra-hot event, every booking acquires an exclusive InnoDB row lock on one row. Throughput is capped at roughly `1 / lock_hold_time`. Two approaches:
- **Queue-based serialisation**: push booking requests onto a Redis queue and process with a small worker pool. Removes lock contention entirely — Redis is already in the stack.
- **Inventory partitioning**: split 100,000 tickets into N buckets. Each booking picks a random bucket, reducing contention by N× with no new infrastructure.

**Step 3 — Cache reads**
`GET /api/events` hits MySQL on every request. A Redis cache with a short TTL (60s) removes the read load entirely — events barely change between requests.

**Step 4 — Scale the queue workers**
One `queue:work` process handles ~200–500 jobs/minute. For millions of confirmation emails, run multiple worker containers (Kubernetes HPA scales them automatically based on queue depth).

The atomic SQL core does not change at any of these steps. Correctness is already production-grade.
