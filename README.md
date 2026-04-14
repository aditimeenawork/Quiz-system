# Quiz Management System

This is a simple Laravel 12 quiz management project built with Blade and basic JavaScript.

It includes:

- A landing page with separate Admin and User sections
- Login and Logout pages without real authentication
- Admin quiz and question management
- User quiz listing, quiz attempt, result page, and profile page
- A modular question type system for validation, storage, rendering, and scoring

## Requirements

- PHP 8.2 or newer
- Composer
- Node.js and npm
- MySQL

## Setup

1. Install PHP dependencies.

```bash
composer install
```

2. Install JavaScript dependencies.

```bash
npm install
```

3. Create the environment file.

```bash
copy .env.example .env
```

On macOS/Linux, use:

```bash
cp .env.example .env
```

4. Generate the Laravel app key.

```bash
php artisan key:generate
```

5. Configure MySQL in `.env`.

Example:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3300
DB_DATABASE=wozku_assignment
DB_USERNAME=root
DB_PASSWORD=
```

Use the MySQL port, username, and password from your local machine.

6. Create the MySQL database.

```sql
CREATE DATABASE wozku_assignment;
```

7. Run migrations and seed question types.

```bash
php artisan migrate --seed
```

8. Create the storage link for uploaded question and option images.

```bash
php artisan storage:link
```

9. Start the Laravel server.

```bash
php artisan serve
```

Open:

```text
http://127.0.0.1:8000
```

## Main Pages

- Landing page: `/`
- Admin login: `/admin/login`
- Admin quiz panel: `/admin/quizzes`
- User login: `/user/login`
- User quiz listing: `/quizzes`
- User profile: `/profile`

The landing page is organized into two clear sections:

- Admin Section: links to the admin login and highlights quiz/question management tasks.
- User Section: links to the user login and highlights quiz attempts, scores, and profile history.

## Login

This project intentionally does not use Laravel authentication.

The admin login page accepts any input and redirects to the admin panel.

The user login page accepts any input and stores a simple session identity so attempts can be grouped for the profile page. It is not secure authentication.

## Admin Features

Admins can:

- Create, edit, delete, and list quizzes
- Add title and description
- Create, edit, and delete questions inside a quiz
- Add HTML question text
- Upload question images
- Add a YouTube or Vimeo URL
- Set marks and question position
- Add text/image options for supported option-based question types
- Mark correct answers

Supported question types:

- Binary
- Single Choice
- Multiple Choice
- Number Input
- Text Input

## User Features

Users can:

- View available quizzes
- Attempt quizzes
- Submit all answers at once
- See their score and percentage
- Open their profile page
- View all quizzes they attempted
- View their last 3 attempt marks
- View quizzes not yet attempted
- Reattempt already attempted quizzes

## Timeline Estimate

Estimated time to complete this assignment: 3 working days.

Plan:

- Day 1: Set up the Laravel project, create the database structure, quiz CRUD, and question type model.
- Day 2: Build the modular question type handlers, admin question editor, media uploads, and user quiz attempt flow.
- Day 3: Add scoring, results, profile history, login pages, tests, documentation, and final cleanup.

This estimate is based on the feature size: the core CRUD and database model are straightforward, while the flexible question type system, validation, scoring, and documentation need extra time to keep the implementation maintainable and easy to explain.

## Testing

Tests are configured in `phpunit.xml` to use MySQL:

```xml
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3300
DB_DATABASE=wozku_assignment_testing
DB_USERNAME=root
DB_PASSWORD=
```

Create the testing database before running tests:

```sql
CREATE DATABASE wozku_assignment_testing;
```

Run tests:

```bash
php artisan test
```

Run Laravel Pint style checks:

```bash
vendor\bin\pint --test
```

On macOS/Linux:

```bash
./vendor/bin/pint --test
```

## Useful Commands

Clear config cache:

```bash
php artisan config:clear
```

Run migrations from scratch in development:

```bash
php artisan migrate:fresh --seed
```

Build frontend assets:

```bash
npm run build
```
