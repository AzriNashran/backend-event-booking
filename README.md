## Tech Stack

- Laravel 11
- PHP 8.2+
- Laravel Sanctum (API token authentication)
- MySQL

## Setup Instructions

### Prerequisites

- PHP 8.2 or higher
- Composer
- MySQL

### Installation

1. Navigate to the backend directory:
```bash
cd backend-event-booking
```

2. Install dependencies:
```bash
composer install
```

3. Copy environment file:
```bash
cp .env.example .env
```

4. Generate application key:
```bash
php artisan key:generate
```

5. Configure database in `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=event_booking
DB_USERNAME=root
DB_PASSWORD=
```

6. Run migrations:
```bash
php artisan migrate
```

7. Seed default admin user:
```bash
php artisan db:seed --class=AdminSeeder
```

8. Start the development server:
```bash
php artisan serve
```

The API will be available at `http://localhost:8000`

### Default Admin Credentials

After running the seeder, you can login with:
- **Email**: `admin@example.com`
- **Password**: `admin123`

## Database Structure

### Users Table
- `id` (bigint, primary key)
- `name` (string)
- `email` (string, unique)
- `password` (string, hashed)
- `role` (enum: 'admin', 'user', default: 'user')
- `created_at` (timestamp)
- `updated_at` (timestamp)

### Events Table
- `id` (bigint, primary key)
- `title` (string)
- `date` (date)
- `max_attendees` (integer)
- `current_attendees` (integer, default: 0)
- `created_at` (timestamp)
- `updated_at` (timestamp)

### Registrations Table
- `id` (bigint, primary key)
- `name` (string)
- `email` (string)
- `event_id` (bigint, foreign key to events.id, cascade delete)
- `created_at` (timestamp)
- `updated_at` (timestamp)

### Personal Access Tokens Table (Sanctum)
- Used for API token authentication

## API Endpoints

### Public Endpoints

#### Get All Events
```
GET /api/events
```
Returns: Array of all events

#### Register for Event
```
POST /api/register
Body: {
  "name": "John Doe",
  "email": "john@example.com",
  "event_id": 1
}
```
Returns: Success message

#### Check Registration Status
```
GET /api/check-registration?email=john@example.com&event_id=1
```
Returns: Registration status and message

#### Admin Login
```
POST /api/admin/login
Body: {
  "email": "admin@example.com",
  "password": "admin123"
}
```
Returns: Token and user data

### Protected Endpoints (Require Authentication)

All protected endpoints require `Authorization: Bearer {token}` header.

#### Get Current Admin
```
GET /api/admin/me
```

#### Admin Logout
```
POST /api/admin/logout
```

#### Create Event
```
POST /api/admin/events
Body: {
  "title": "Tech Conference",
  "date": "2025-12-01",
  "max_attendees": 100
}
```

#### Delete Event
```
DELETE /api/admin/events/{id}
```

#### Get Event Registrations
```
GET /api/admin/events/{id}/registrations
```

## Validation Logic

### Event Registration Validation

1. **Required Fields**: name, email, event_id must be provided
2. **Email Format**: Must be valid email format
3. **Event Existence**: Event must exist
4. **Event Capacity**: Event must not be full (current_attendees < max_attendees)
5. **Same Date Conflict**: User cannot register for multiple events on the same date
6. **Same Event Duplicate**: User cannot register twice for the same event

### Event Creation Validation

1. **Required Fields**: title, date, max_attendees must be provided
2. **Date Validation**: Date must be today or in the future
3. **Max Attendees**: Must be at least 1
4. **Admin Only**: Only users with 'admin' role can create events

### Event Deletion Validation

1. **Event Existence**: Event must exist
2. **No Registrations**: Event cannot be deleted if it has registrations (current_attendees > 0)
3. **Admin Only**: Only users with 'admin' role can delete events

## Security Features

- **Password Hashing**: All passwords are hashed using bcrypt
- **Token Authentication**: Laravel Sanctum for secure API authentication
- **Role-Based Access**: Admin routes protected by role checking
- **CORS Configuration**: Configured for frontend communication
- **SQL Injection Protection**: Using Eloquent ORM with parameter binding
- **XSS Protection**: Laravel's built-in XSS protection

## Database Transactions

Registration process uses database transactions to prevent race conditions when multiple users register simultaneously. The transaction ensures:
- Registration is created
- Event's current_attendees is incremented atomically
- Rollback on any error

## Error Handling

All endpoints return consistent JSON responses:
```json
{
  "success": true/false,
  "message": "Description message",
  "data": {} // optional
}
```

Error status codes:
- `200` - Success
- `201` - Created
- `400` - Bad Request (validation errors)
- `401` - Unauthorized (authentication required)
- `403` - Forbidden (insufficient permissions)
- `404` - Not Found
- `500` - Internal Server Error

## Development Notes

- All dates are stored in UTC and formatted for Malaysia Kuala Lumpur timezone on frontend
- Registration check uses debouncing on frontend (500ms delay)
- Event deletion is prevented if registrations exist to maintain data integrity
- Admin authentication tokens expire and are automatically removed on 401 responses
- Database uses foreign key constraints with cascade delete for data integrity
