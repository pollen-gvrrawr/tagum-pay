<p align="center"><img src="public/images/logo.png" width="96" alt="TagumPay logo"></p>

<h1 align="center">TagumPay</h1>

<p align="center">A cooperative loan system for managing members, loan applications, and payments.</p>

## About

TagumPay is a web app for a cooperative. Members apply for loans online, staff review and release them, and every payment is tracked until the loan is fully paid. It was built as a project with Laravel.

## Features

**Members**

- Apply for a loan and choose the loan type, amount, and term
- Track their loans, remaining balance, and payment history on their dashboard
- Pay a loan once its money has been released

**Employees**

- Add, edit, and delete members, loans, loan types, and payments
- Approve or reject loan applications, then mark approved loans as disbursed (money released)
- Search, filter, and sort every table

**Admins**

- Everything employees can do
- Manage user accounts for every role
- View the activity logs: logins, logouts, and every create, update, and delete

**Other**

- Deleted users, members, and loan types are soft deleted, so old loans and logs still show who and what they were
- Every new loan uses a flat 5% interest rate

## Loan flow

```
pending → approved → disbursed → paid
pending → rejected
```

## Built with

- Laravel 13 (PHP 8.4)
- Jetstream + Fortify (log in with username or email)
- Blade, Tailwind CSS, and Alpine.js
- Supabase Postgres
- Pest for tests

## Getting started

1. Clone the repo and install the dependencies:
    ```sh
    composer install
    npm install
    ```
2. Get a `.env` file from a teammate (`.env` and `.env.example` are not in git), then generate the app key if it has none:
    ```sh
    php artisan key:generate
    ```
3. Fill in the database settings in `.env`. Ask a teammate for the Supabase values.
    ```
    DB_CONNECTION=pgsql
    DB_HOST=aws-1-ap-southeast-1.pooler.supabase.com
    DB_PORT=5432
    DB_DATABASE=postgres
    DB_USERNAME=postgres.<project-ref>
    DB_PASSWORD=<ask a teammate>
    DB_SSLMODE=require
    DB_PERSISTENT=true
    SESSION_DRIVER=file
    ```
4. Run the migrations and the seeders, one at a time and in this order:
    ```sh
    php artisan migrate
    php artisan db:seed --class=UserSeeder
    php artisan db:seed --class=LoanTypeSeeder
    php artisan db:seed --class=MemberSeeder
    php artisan db:seed --class=LoanSeeder
    ```
5. Start the app:
    ```sh
    composer run dev
    ```
    Then open http://localhost:8000.

> Never commit `.env` or share the database password.

## Running the tests

The tests run on an in-memory SQLite database, so they never touch Supabase.

```sh
php artisan test --compact
```

## Project rules

The coding rules for this project are in [AGENTS.md](AGENTS.md). In short, the code follows what was taught in class: inline validation in controllers, `join()` instead of Eloquent relationships, and one seeder per table.
