# Project Management API

## 1. Purpose

This application is a Laravel-based API which provides users with a place to manage their projects, tasks, checklist items, comments, milestones, tags and attachments.

## 2. Prerequisites

Software required for the application to run:

- PHP (8.4).
- Composer.
- MongoDB.
- Git.

Check the installed versions:

```bash
php --version
composer --version
```

## 3. Installation and Setup

### Step 1: Clone the repository

```bash
git clone https://github.com/NM-TAFE/dip-saas-bed-at2-Tyler-de-Wit-20083171.git
cd dip-saas-bed-at2-Tyler-de-Wit-20083171
```

### Step 2: Create the database

Create the database `myjamjar` using your database management tool or command line.

### Step 3: Run setup command

```bash
composer run setup
```

This command runs

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --force
npm install
npm run build
```

### Step 4: Seed the database

```bash
php artisan db:seed
```

## 4. Major Functionality

The application provides the following functionality.

### Authentication

- Authenticate users.
- All routes are only accessible by an authenticated user.

### Project Management

- Create new projects.
- View existing projects.
- Update existing project records.
- Delete project records.
- Associate projects with their relevant milestones, comments and tasks.

### Task Management

- Create new tasks.
- View existing tasks.
- Update existing task records.
- Delete task records.
- Associate tasks with their relevant projects, users, tags, comments and checklist items.

### Milestone Management

- Create new milestones.
- View existing milestones.
- Update existing milestone records.
- Delete milestone records.
- Associate milestones with their relevant projects.

### Checklist Item Management

- Create new checklist items.
- View existing checklist items.
- Update existing checklist item records.
- Delete checklist item records.
- Associate checklist items with their relevant tasks.

### Comment Management

- Create new comments.
- View existing comments.
- Update existing comment records.
- Delete comment records.
- Associate comments with their relevant projects, tasks and users.

### Tag Management

- Create new tags.
- View existing tags.
- Update existing tag records.
- Delete tag records.
- Sync a tasks tags.
- Associate tags with their relevant tasks.

### Attachment Management

- Create new attachments.
- View existing attachments.
- Update existing attachment records.
- Delete attachment records.
- Associate attachments with their relevant tasks.

### Data Validation and Database Operations

- Validate incoming requests.
- Use Eloquent models and relationships to retrieve and update records.
- Apply database migrations and seeders to maintain a consistent database structure.

## 5. Running the Application

Start the Laravel development server:

```bash
php artisan serve
```

In another terminal run the Laravel queue:

```bash
php artisan queue:work
```

Send all requests through the base URL of:

http://127.0.0.1:8000/api/v1/

## 6. Running Tests

Run the complete test suite:

```bash
php artisan test
```

### Running Individual Tests

To run a specific test file:

```bash
php artisan test tests/Feature/Auth/LoginTest.php
```

## 7. Troubleshooting

### Database Connection Errors

- Confirm that the database server is running.
- Verify the database name, username, password and URI in `.env`.
- Ensure the database exists and the configured user has the necessary permissions.
- If using MongoDB Cloud make sure your IP address is whitelisted

### Missing Application Key

Run:

```bash
php artisan key:generate
```

### Missing Dependencies

Run:

```bash
composer install
```

### Missing Database Tables Or Data

Run:

```bash
php artisan migrate:refresh --seed
```

### Tests Are Failing

- Review the failing test name and error message.
- Check that required migrations and seeders have been executed where appropriate.
- Run the affected test individually to isolate the problem.
