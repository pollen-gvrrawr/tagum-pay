<laravel-boost-guidelines>
=== .ai/class-style rules ===

# Tagum Pay — Project Rules (read first)

Tagum Pay is a cooperative loan system built for a class project. Our instructor checks that the code follows what was taught in class. Code that uses Laravel features we were not taught can look AI-generated and cost us points.

**These rules override every other guideline in this repo, including the Laravel Boost guidelines below them.** When a Boost rule says "use return types", "use Form Requests", "use Eloquent relationships", "use casts" or "create factories for new models", follow this file instead.

When you are unsure whether something was taught, don't add it. Use the simplest version that matches the existing code, or ask the person you're working with first. Repeating the same code in two controllers is fine. Clever abstractions are not.

Reference for the class style: https://github.com/pollen-gvrrawr/guevarra_project

## The app at a glance

- Laravel 13, Jetstream + Fortify (login with username or email), Blade + Tailwind, Pest tests.
- Database: Supabase Postgres, Singapore region, through the session pooler. Row-level security (RLS) is on for every table. Laravel connects as `postgres`, which bypasses RLS.
- Three roles: `admin`, `employee`, `member`.
  - Routes are grouped by role in `routes/web.php`, under `/admin/...`, `/employee/...` and `/member/...`, using the `role:` middleware.
  - Views live in `resources/views/admin`, `employee` and `member`, with layouts `layouts.admin`, `layouts.employee` and `layouts.member`.
- Main tables and primary keys:

  | Table | Primary key |
  |---|---|
  | `users` | `user_id` |
  | `members` | `member_id` (`user_id` links to the login account) |
  | `loan_types` | `loan_type_id` |
  | `loans` | `loan_id` (`borrower_id` → `members.member_id`, `loan_type_id`) |
  | `payments` | `payment_id` (`loan_id`) |
  | `logs` | `log_id` |

## Models

Only these properties:

```php
class Payment extends Model
{
    use HasFactory; // only because the tests use factories

    protected $table = 'payments';

    protected $primaryKey = 'payment_id';

    protected $fillable = ['loan_id', 'payment_amount', 'payment_date'];
}
```

- Don't add relationships (`hasMany`, `belongsTo`, `hasOne`, …), `casts()`, accessors or mutators, scopes, or `$appends`.
- Keep the constants and small helper methods that already exist (for example `Loan::DEFAULT_INTEREST_RATE`, `Loan::totalPayable()`, `$loan->canReceivePayment()`, `$user->hasRole()`). Don't add new ones unless they're needed.
- `User` is an exception because Jetstream generated it. It has casts, a `name` accessor, and `member()`, which Fortify's register and profile code uses. Leave those alone, but don't copy them into other models.

## Controllers

Follow the existing controllers, for example `app/Http/Controllers/MemberController.php`:

- **Methods:** no return types or parameter types beyond `Request $request` and route-bound models, e.g. `public function show(Member $member)`.
- **Validation:** validate inline. Don't create Form Request classes in `app/Http/Requests`.
  ```php
  $inputs = $request->validate([
      'loan_amount' => ['required', 'numeric', 'min:1000'],
  ], [
      'loan_amount.required' => 'Please enter how much you want to borrow.',
  ]);
  ```
- **Saving:** `Model::create($inputs)`, `$model->update($inputs)`, `$model->delete()`.
- **Queries:** `Model::where(...)->get()`, `->first()`, `->find()`, `->value()`, `->pluck()`, `->count()`, `->sum()`, `->orderBy()` and `->paginate(10)`. `->when(...)` is fine for optional filters.
- **Related data:** use `join()` with `select()` aliases, never relationships.
  ```php
  $loans = Loan::join('members', 'members.member_id', '=', 'loans.borrower_id')
      ->join('loan_types', 'loan_types.loan_type_id', '=', 'loans.loan_type_id')
      ->select('loans.*', 'members.first_name as borrower_first_name', 'loan_types.loan_type_name')
      ->paginate(10);
  ```
  The view then reads `$loan->borrower_first_name` and `$loan->loan_type_name`.
- **Single related record:** `Member::where('user_id', Auth::user()->user_id)->first()` or `User::where('user_id', $member->user_id)->first()`.
- **Passing data:** pass to views with `compact(...)`.
- **Redirects:** `redirect()->route(...)` or `redirect()->back()`, then `->with('status', '...')` for success or `->with('error', '...')`.
- **Logging:** record important actions with `Log::create(['user_id' => Auth::user()->user_id, 'action' => '...', 'date' => now()])`.
- **Staff pages:** pages shared by admin and employee pick the view by role, e.g. `view(Auth::user()->role.'.loans.index', ...)`.

Don't use any of these: Form Requests, Eloquent relationships, `with()`, `load()`, `whereHas()`, `withCount()`, casts, `DB::transaction()`, `lockForUpdate()`, service or repository classes, policies, events and listeners, API resources, enums, `match`, or spread `...` arrays.

## Blade views

- Use the existing layouts and components in `resources/views/components` (`x-input`, `x-label`, `x-input-error`, `x-loan-status`, `x-sortable-header`, `x-table-filters`, …) and `elements.pagination` for page links.
- Format dates with `date('M j, Y', strtotime($loan->date_applied))`. There are no casts, so dates are plain strings, not Carbon objects.
- Format money with `₱{{ number_format($amount, 2) }}`.
- Don't run queries inside views or inside loops. Get everything in the controller, using a `join` when you need related data.
- Forms need `@csrf`, plus `@method('PUT')` or `@method('DELETE')` when needed. Use `old('field')` and `@error('field')` or `<x-input-error for="field" />`.

## Seeders

Match `UserSeeder`, `MemberSeeder`, `LoanTypeSeeder` and `LoanSeeder`:

- Create one seeder per table, with plain `Model::create([...])` blocks and literal values.
- Look up foreign keys with `where()->value()`, e.g. `Member::where('first_name', 'Sylus')->where('last_name', 'Qin')->value('member_id')`.
- Don't use loops, `firstOrCreate`, or "skip if already seeded" checks.
- Don't add seeders to `DatabaseSeeder`. Run each one on its own, in order:
  ```sh
  php artisan db:seed --class=UserSeeder
  php artisan db:seed --class=LoanTypeSeeder
  php artisan db:seed --class=MemberSeeder
  php artisan db:seed --class=LoanSeeder
  ```

## Migrations

- Use normal Laravel migrations (`php artisan make:migration`). Change existing tables with a new "update" migration instead of editing old ones that have already run.
- Supabase turns RLS on automatically for new tables.

## Tests

- The Pest tests in `tests/Feature` run on in-memory SQLite (see `phpunit.xml`), so they never touch Supabase. Keep them passing with `php artisan test --compact`.
- Factories in `database/factories` exist only for the tests. Don't create factories for new models unless a test needs one.
- Models have no relationships, so tests link records by ID:
  - `Loan::factory()->state(['borrower_id' => $member->member_id])->create()`
  - `$this->actingAs(User::find($member->user_id))`
- Don't delete tests without asking. Update them when the behavior changes on purpose.
- Run `vendor/bin/pint --dirty` after changing PHP files.

## Speed (important)

Every query travels from your laptop to Supabase in Singapore, which takes about 120ms per query. Opening the connection takes another 300–500ms.

- Keep the number of queries per page low. Use one `join` instead of extra queries, and never run a query inside a `@foreach` or a PHP loop.
- Your local `.env` needs `DB_PERSISTENT=true` (see `config/database.php`). It keeps the connection open between page loads and saves about 0.4s per page.

## Local setup

`.env` and `.env.example` are not in git. Ask a teammate for the Supabase values, then set:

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

Never commit `.env`, and never paste the database password into code, docs or chats.

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== livewire/core rules ===

# Livewire

- Livewire allows you to build dynamic, reactive interfaces in PHP without writing JavaScript.
- You can use Alpine.js for client-side interactions instead of JavaScript frameworks.
- Keep state server-side so the UI reflects it. Validate and authorize in actions as you would in HTTP requests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.
- After the feature tests pass, ask the user to run the complete suite with `php artisan test --compact`.

</laravel-boost-guidelines>
