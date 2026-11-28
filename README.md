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

### Workspaces

The workspace migration creates an empty `workspace` collection before the other collections. Set `SEED_WORKSPACE_COUNT` in `.env` to choose how many workspaces to seed (default: 1). Each workspace receives the full amount of the other resources. For example, `SEED_WORKSPACE_COUNT=10` creates ten complete sets. These counts assume a fresh database; rerunning the seeders adds additional sample records.

Workspaces use email addresses such as `client-2@example.com`. Where the "2" corresponds to the id of that workspace. All seeded clients use the password `password`.

Send the header `X-Workspace: workspace-2` or replace the "2" with the id of your workspace which will also match the id in your client email. The "X-Workspace" header is required on every authenticated API request together with the bearer token after login. A token can only access the workspace assigned to its user. Missing or malformed headers return 400, mismatched membership returns 403, and resources in another workspace return 404.

Resource jobs carry their workspace context in the queue payload. Jobs without workspace context will fail closed. Commands and seeders that create or query workspace resources must set `App\Support\WorkspaceContext` explicitly. The database seeder establishes a separate workspace context while running the resource seeders for each workspace.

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
- Sync a task's attachments.

SyncTaskAttachments statuses are `pending`, `processing`, `retrying`, `completed`, `partially_failed`, and `failed`. Update failures are retried up to three attempts; attachments removed after the request are reported as not found. Identical requests share an active sync, while a different request for the same task receives a `409` until the active sync finishes. Completed changes are retained if some operations fail, and a new sync can be requested afterwards.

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

## 8. Task summary PDFs

### Task Summary Generation

The Task Summary feature allows authenticated users to generate downloadable PDF reports containing task information. This feature integrates with the [PDF.co API](https://pdf.co/) to generate professionally formatted PDF documents asynchronously, without blocking the original API request.

#### Features

- Generate simple or detailed task summaries.
- Asynchronous PDF generation using Laravel queue workers.
- Monitor the progress of summary generation through a dedicated API endpoint.
- Download completed summaries as PDF documents.
- Automatic reuse of existing in-progress summaries to prevent duplicate generation requests.
- Configurable polling intervals, generation timeouts and rate limits.
- Persistent storage of generated summaries and their associated PDF documents.

#### Configuration

A valid PDF.co API key is required to use this feature. Add the following environment variables to your `.env` file:

```env
PDFCO_API_KEY=your_api_key_here
PDFCO_POLL_SECONDS=3
PDFCO_TIMEOUT_MINUTES=15
PDF_SUMMARY_STATUS_RATE_LIMIT=60
```

| Environment Variable | Default | Description |
|---|---|---|
| `PDFCO_API_KEY` | None | API key used to authenticate with PDF.co. |
| `PDFCO_POLL_SECONDS` | `3` | Interval in seconds between PDF.co status checks. |
| `PDFCO_TIMEOUT_MINUTES` | `15` | Maximum time allowed in minutes for PDF generation. |
| `PDF_SUMMARY_STATUS_RATE_LIMIT` | `60` | Maximum summary status requests per minute, per user. |

##### Queue Worker

Summary generation is handled asynchronously through Laravel's queue system. Ensure that a queue worker is running:

```bash
php artisan queue:work
```

The queue worker must remain running to monitor PDF generation jobs and enforce configured timeouts.

#### API Endpoints

All summary endpoints require authentication.

| Method | Endpoint | Description |
|---|---|---|
| `POST` | `/api/v1/summaries/tasks/{task}/summaries` | Request a new task summary. |
| `GET` | `/api/v1/summaries/task-summaries/{summary}` | Retrieve the current summary status. |
| `GET` | `/api/v1/summaries/task-summaries/{summary}/download` | Download the generated PDF. |

#### Usage

##### 1. Request a Task Summary

Send a `POST` request to the task summaries endpoint using the ID of the task you wish to summarise.

```http
POST /api/v1/summaries/tasks/{task}/summaries
Authorization: Bearer <token>
Content-Type: application/json
```

The request body accepts a `detail` parameter to specify the level of detail included in the generated report.

```json
{
    "detail": "simple"
}
```

Alternatively, request a detailed summary:

```json
{
    "detail": "detailed"
}
```

| Detail Level | Description |
|---|---|
| `simple` | Generates a concise overview of the task. |
| `detailed` | Generates a more comprehensive task report. |

If the `detail` parameter is omitted, it defaults to `simple`.

The API returns a `202 Accepted` response containing the summary ID, which can be used to monitor the generation process.

##### 2. Check the Summary Status

Use the returned summary ID to monitor the progress of PDF generation.

```http
GET /api/v1/summaries/task-summaries/{summary}
Authorization: Bearer <token>
```

Continue polling this endpoint until the summary reaches one of the following terminal statuses:

| Status | Description |
|---|---|
| `completed` | The PDF has been successfully generated and is available for download. |
| `failed` | An error occurred or the generation timeout was exceeded. |

##### 3. Download the Summary

Once the summary status is `completed`, the generated PDF can be downloaded using the following endpoint:

```http
GET /api/v1/summaries/task-summaries/{summary}/download
Authorization: Bearer <token>
```

#### Duplicate Request Handling

To prevent unnecessary PDF generation and external API usage, the application checks for existing in-progress summaries before creating a new summary.

- If an in-progress summary exists for the same task and detail level, the existing summary is returned.
- If a summary is requested using a different detail level, a separate summary is created.
- If the previous summary has completed or failed, a new request creates a fresh summary.

This allows users to generate updated reports as task information changes while avoiding duplicate generation jobs.

#### Error Handling

The application handles PDF generation failures through the summary status system.

- PDF.co submission is attempted once.
- Errors encountered while checking the PDF.co generation status cause the summary to fail.
- Errors encountered while retrieving the generated PDF cause the summary to fail.
- Summaries that exceed the configured generation timeout are marked as failed.

Users can request a new summary following a failed generation attempt.

#### Security and Data Retention

> **Important:** Task content is transmitted to PDF.co, an external third-party service, during PDF generation.

The following limitations currently apply:

- All summary endpoints require authentication.
- Any authenticated user can currently access any generated task summary.
- Task summaries and their associated PDF documents are retained indefinitely.
