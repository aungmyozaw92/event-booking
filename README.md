

## Requirements

- PHP >= 8.2
- Composer
- MySQL/PostgreSQL/SQLite
- Node.js & NPM (for frontend assets, if needed)

## Installation

### 1. Clone the repository

```bash
git clone <repository-url>
cd event-booking
```

### 2. Install dependencies

```bash
composer install
```

### 3. Environment setup

Copy the `.env.example` file to `.env`:

```bash
cp .env.example .env
```

Generate application key:

```bash
php artisan key:generate
```

### 4. Configure database

Edit `.env` file and set your database credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=event_booking
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

### 5. Run migrations

```bash
php artisan migrate
```

### 6. Seed the database

The seeder will create:
- **2 Admins**
- **3 Organizers**
- **10 Customers**
- **5 Events**
- **15 Tickets** (3 per event)
- **20 Bookings**

Run the seeder:

```bash
php artisan db:seed
```

### 7. Start the development server

```bash
php artisan serve
```

The API will be available at `http://localhost:8000`

## API Documentation

### Base URL

```
http://localhost:8000/api/v1
```

### Authentication

All protected routes require a Bearer token in the Authorization header:

```
Authorization: Bearer {token}
```

### Test Users

After seeding, you can use these test accounts:

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@example.com | password |
| Organizer | organizer@example.com | password |
| Customer | customer@example.com | password |

### Endpoints

#### Authentication

- `POST /api/v1/auth/register` - Register a new user
- `POST /api/v1/auth/login` - Login and get access token
- `POST /api/v1/auth/logout` - Logout (requires authentication)
- `GET /api/v1/auth/me` - Get authenticated user profile

#### Events

- `GET /api/v1/events` - List events (with pagination, search, filters)
  - Query parameters: `page`, `per_page`, `search`, `date`, `location`, `sort_by`, `sort_dir`
- `GET /api/v1/events/{id}` - Get event details with tickets
- `POST /api/v1/events` - Create event (Organizer/Admin only)
- `PUT /api/v1/events/{id}` - Update event (Owner/Admin only)
- `DELETE /api/v1/events/{id}` - Delete event (Owner/Admin only)

#### Tickets

- `POST /api/v1/events/{event_id}/tickets` - Create ticket (Organizer/Admin only)
- `PUT /api/v1/tickets/{id}` - Update ticket (Organizer/Admin only)
- `DELETE /api/v1/tickets/{id}` - Delete ticket (Organizer/Admin only)

#### Bookings

- `POST /api/v1/tickets/{id}/bookings` - Book a ticket (Customer only)
- `GET /api/v1/bookings` - List user's bookings (Customer only)
- `PUT /api/v1/bookings/{id}/cancel` - Cancel booking (Customer only)

#### Payments

- `POST /api/v1/bookings/{id}/payment` - Process payment (Customer only)
- `GET /api/v1/payments/{id}` - Get payment details (Customer/Admin only)

## Role-Based Access Control

### Admin
- Full access to all resources
- Can manage any event, ticket, booking, or payment
- Can view all users and data

### Organizer
- Can create and manage their own events
- Can create and manage tickets for their events
- Cannot access other organizers' events
- Cannot create bookings or payments

### Customer
- Can view all events and tickets
- Can create bookings for tickets
- Can view and cancel their own bookings
- Can process payments for their bookings
- Cannot create or modify events or tickets

## Testing

### Run all tests

```bash
php artisan test
```

### Run specific test suites

```bash
# Feature tests only
php artisan test --testsuite=Feature

# Unit tests only
php artisan test --testsuite=Unit

# Specific test file
php artisan test tests/Feature/AuthTest.php
```

### Test coverage

To generate test coverage (requires Xdebug or PCOV):

```bash
php artisan test --coverage --min=85
```

## Caching

The event listing endpoint uses caching to improve performance:
- Cache duration: 15 minutes
- Cache invalidation: Automatic on event create/update/delete
- Cache key includes filters for proper segmentation

## Queue Configuration

Email notifications are sent asynchronously via queues. Make sure to run the queue worker:

```bash
php artisan queue:work
```

Or use a process manager like Supervisor for production.
