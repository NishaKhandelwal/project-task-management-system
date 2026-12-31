# Project & Task Management System

A web-based application built with **Laravel 13, PHP, MySQL, Blade, JavaScript and jQuery** that allows authenticated users to manage projects, assign and track tasks, discuss work, share task attachments and monitor activity through a dashboard.

The application uses **Laravel Passport** for OAuth 2.0 authorization and a **Backend-for-Frontend (BFF)** architecture to connect the Blade interface to a protected REST API. **jQuery and AJAX** handle dynamic interactions without a full page reload.

## Features

- **Authentication:** Registration, login, logout, password reset and profile management.
- **OAuth 2.0 Authorization:** Authorization Code flow with PKCE using Laravel Passport.
- **Roles:** `user` and `admin`, with an admin dashboard for projects and user roles.
- **Secure Token Handling:** Tokens are stored server-side, refreshed automatically, rotated and revoked.
- **Project Management:** Create, view, update and delete projects with an owner.
- **Task Management:** Assign tasks, set due dates and update status.
- **Discussions:** Comments and replies on tasks and projects, with edit and delete, without page reloads.
- **Task Attachments:** Upload, list, preview, download and delete task attachments.
- **File Validation:** New uploads are restricted to PDF, JPG and JPEG files, with a maximum size of 5 MB per file.
- **AWS S3 Integration:** Configurable file storage using local storage or a private AWS S3 bucket.
- **Drag-and-Drop Uploads:** Dropzone.js supports multiple file uploads with progress indicators, status feedback and retry functionality.
- **File Previews:** Preview PDF and JPG/JPEG attachments in a popup without making the S3 bucket public.
- **Dashboard:** Statistics and recent activity, including tasks assigned to you.
- **Notifications:** Task assignment notifications.
- **Dynamic Search and Filtering:** Search, filter and paginate without reloading.
- **AJAX Forms:** Modal forms with validation feedback.
- **Validation:** Client-side and server-side.

## Technology Stack

| Technology | Purpose |
|---|---|
| PHP 8.4 | Backend |
| Laravel 13 | Application framework |
| MySQL | Database |
| Blade, HTML, CSS | Frontend rendering and styling |
| JavaScript, jQuery, AJAX | Client-side interaction |
| Dropzone.js | Drag-and-drop file uploads |
| Laravel Passport | OAuth 2.0 and API authentication |
| Laravel HTTP Client | Communication between the BFF and API |
| Laravel Filesystem | Local and AWS S3 file storage |
| AWS S3 | Private attachment storage |
| Vite | Frontend asset management |
| PHPUnit | Automated testing |

## Application Architecture

1. The user interacts with the Blade frontend; jQuery handles search, filtering, pagination, forms and comments.
2. The browser calls only Laravel web routes, protected by session authentication and CSRF.
3. Web controllers send requests to the REST API through a dedicated API client service.
4. The API validates the bearer token, checks the scope and applies the access policy.
5. Web controllers return Blade pages, or JSON with rendered partials for AJAX requests.
6. Attachment requests are handled through Laravel, which performs authorization checks before accessing files from the configured storage disk.

The browser never receives Passport access or refresh tokens. AWS S3 objects are kept private and are accessed through authorized Laravel requests.

### Authentication and Token Lifecycle

- The authorization flow uses a state parameter and PKCE.
- Access tokens last 5 minutes and refresh tokens 30 days, with rotation on refresh.
- Tokens are revoked on logout, manual revoke, password change, password reset and account deletion.
- Requests from one session run one at a time, so tokens are not refreshed twice.

## Roles and access rules

| Action | Owner | Admin | Assignee | Others |
|---|---|---|---|---|
| View project | Yes | Yes | Yes | No |
| View all project tasks | Yes | Yes | No | No |
| Create, assign, edit and delete tasks | Yes | Yes | No | No |
| Change task status | Yes | Yes | Own tasks | No |
| Project discussion | Yes | Yes | Yes | No |
| Task discussion | Yes | Yes | Own tasks | No |
| Edit project | Yes | Yes | No | No |
| Delete project (only without tasks) | Yes | No | No | No |

- An **assignee** has a task currently assigned in the project. Project access ends when the last one is reassigned.
- Comments can be edited or deleted only by their author.
- Admins can change a project's owner and users' roles, but not their own role.
- An account cannot be deleted while it owns projects or has unfinished tasks. The last admin cannot be deleted or demoted.
- Attachment access follows the application's task authorization rules.

## Task Attachments

The application supports uploading and managing files associated with tasks.

### Supported functionality

- Upload individual or multiple files using Dropzone.js.
- Drag-and-drop uploads from the task details page and task creation/editing modal.
- Display file names, sizes, icons or image thumbnails, upload progress and status.
- Show upload percentage and a saving status while files are being stored.
- Retry failed uploads.
- Preview PDF and JPG/JPEG files in a popup.
- Download and delete existing attachments.
- Update the attachment list dynamically without a full page reload.

### File validation

| Setting | Supported value |
|---|---|
| Allowed new uploads | PDF, JPG, JPEG |
| Maximum file size | 5 MB per file |
| Storage | Local disk or AWS S3 |
| Access | Authorized Laravel requests |

Previously uploaded PNG attachments remain accessible, but new PNG uploads are not accepted.

### Storage configuration

The application uses Laravel's filesystem configuration. The attachment storage disk can be selected through `.env`.

For local storage:

```env
ATTACHMENTS_DISK=local
```

For AWS S3:

```env
ATTACHMENTS_DISK=s3
AWS_ACCESS_KEY_ID=your-access-key
AWS_SECRET_ACCESS_KEY=your-secret-key
AWS_DEFAULT_REGION=your-region
AWS_BUCKET=your-bucket-name
AWS_USE_PATH_STYLE_ENDPOINT=false
```

Configure the AWS credentials and bucket details using your own environment values. Keep these credentials private and never commit them to version control.

The S3 bucket should remain private. File previews and downloads are served through Laravel after authorization checks rather than exposing public object URLs.

## Database Relationships

- A user owns many projects and can be assigned many tasks.
- A project has many tasks. A task belongs to one project and optionally one assignee.
- A task has many attachments. Each attachment stores its task, uploader, storage disk, file path, original filename, MIME type and size.
- A comment belongs to a task or a project (polymorphic) and may reply to another comment. Comments are soft deleted, so replies remain.

Dates are stored in UTC. Timestamps are shown in `Asia/Kolkata` (`app.display_timezone`).

## Getting Started

### Prerequisites

PHP 8.4+, Composer, MySQL, Node.js, npm and Git.

### Installation

1. Clone and install:

   ```bash
   git clone &lt;repository-url&gt;
   cd example-app
   composer install
   npm install
   ```

2. Create the environment file and key:

   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

3. Configure MySQL in `.env`, then set up the database and Passport:

   ```bash
   php artisan migrate
   php artisan passport:keys
   php artisan passport:client --public
   ```

4. Add these to `.env` (use the redirect URI below when creating the client):

   ```env
   APP_NAME="Project & Task Management"
   APP_URL=http://example-app.test
   OAUTH_CLIENT_ID=your-public-client-id
   OAUTH_REDIRECT_URI=http://example-app.test/oauth/callback
   OAUTH_AUTHORIZE_URL=http://example-app.test/oauth/authorize
   OAUTH_TOKEN_URL=http://example-app.test/oauth/token
   ```

5. Optional demo admin (`test@example.com` / `password`, local use only):

   ```bash
   php artisan db:seed
   php artisan db:seed --class=UserRoleSeeder
   ```

6. Configure attachment storage.

   For local storage:

   ```env
   ATTACHMENTS_DISK=local
   ```

   For AWS S3, configure `ATTACHMENTS_DISK=s3` and the AWS environment variables described in the [Storage configuration](#storage-configuration) section.

7. Serve the `public` directory (for example with a Laragon virtual host) and run:

   ```bash
   npm run dev
   ```

## REST API Documentation

Base URL: `http://example-app.test/api`

Send these headers with every request:

```http
Authorization: Bearer YOUR_ACCESS_TOKEN
Accept: application/json
```

Tokens come from the Authorization Code with PKCE flow (`/oauth/authorize`, then `/oauth/token`).

**Scopes:** `user:read`, `user:write`, `projects:read`, `projects:write`, `tasks:read`, `tasks:write`

### Status codes

| Code | Meaning |
|---|---|
| 200 / 201 | Success / created |
| 401 | Missing, expired or revoked token |
| 403 | Missing scope or action not allowed |
| 404 | Not found, or hidden because you lack access |
| 422 | Validation failed: `{"message": "...", "errors": {"field": ["..."]}}` |

### Profile and users

| Method | Endpoint | Scope | Body |
|---|---|---|---|
| GET | `/profile` | `user:read` | |
| GET | `/user` | `user:read` | |
| PUT | `/profile` | `user:write` | `name`, `email` |
| PUT | `/profile/password` | `user:write` | `current_password`, `password`, `password_confirmation` |
| DELETE | `/profile` | `user:write` | `current_password` |
| GET | `/assignable-users` | `tasks:write` | |

### Admin only

| Method | Endpoint | Scope | Details |
|---|---|---|---|
| GET | `/admin/users` | `user:read` | Paginated users. `?for_assignment=1` returns all |
| PATCH | `/admin/users/{id}/role` | `user:write` | `role`: `user` or `admin` |

### Dashboard

`GET /dashboard` (`projects:read` and `tasks:read`) returns `total_projects`, `total_tasks`, `pending_tasks`, `in_progress_tasks`, `completed_tasks`, `recent_projects` and `recent_tasks`.

### Projects

| Method | Endpoint | Scope | Details |
|---|---|---|---|
| GET | `/projects` | `projects:read` | Query: `search`, `page`, `per_page` (max 100). Owned projects; admins see all |
| GET | `/projects/{id}` | `projects:read` | Project with owner and tasks (assignees get only their own) |
| POST | `/projects` | `projects:write` | `name` (required), `description`, `user_id` (admin) |
| PUT, PATCH | `/projects/{id}` | `projects:write` | Same fields; `name` is required |
| DELETE | `/projects/{id}` | `projects:write` | 422 if the project has tasks |

```http
POST /api/projects
Content-Type: application/json

{"name": "Website", "description": "Company site"}
```

Response `201`: `{"message": "Project created successfully.", "project": {...}}`

### Tasks

| Method | Endpoint | Scope | Details |
|---|---|---|---|
| GET | `/tasks` | `tasks:read` | Query: `search`, `status`, `project_id`, `page`. Returns `tasks` and `filter_projects` |
| GET | `/tasks/{id}` | `tasks:read` | Task with project and assignee |
| POST | `/tasks` | `tasks:write` | `title`, `status`, `project_id` (required); `description`, `due_date`, `assignee_id` |
| PUT, PATCH | `/tasks/{id}` | `tasks:write` | Any of the fields above. Assignees may send only `status` |
| DELETE | `/tasks/{id}` | `tasks:write` | |

`status` is `Pending`, `In Progress` or `Completed`.

```http
PATCH /api/tasks/5
Content-Type: application/json

{"status": "Completed"}
```

Response `200`: `{"message": "Task updated successfully.", "task": {...}}`

### Comments

Replace `{type}` with `tasks` or `projects`. Reading needs `{type}:read`; writing needs `{type}:write`.

| Method | Endpoint | Body |
|---|---|---|
| GET | `/{type}/{id}/comments` | |
| POST | `/{type}/{id}/comments` | `body` (required, max 2000), `parent_id` (to reply) |
| PUT | `/{type}/{id}/comments/{comment}` | `body` |
| DELETE | `/{type}/{id}/comments/{comment}` | |

```json
{"comments": [{
  "id": 1, "deleted": false, "body": "Started on this", "author": "Test User",
  "created_at": "2026-12-23T09:15:00+00:00", "can_modify": true, "replies": []
}]}
```

A deleted comment that has replies is returned with `deleted: true` and no body or author.

## Automated Testing

```bash
php artisan test
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature
npm run build
```

- **Unit tests** cover permission rules, request rule selection and the API client's token handling.
- **Feature tests** cover authentication, OAuth security, CRUD, validation, access, comments, dashboard, search and pagination.
- Tests use an in-memory SQLite database and do not touch the development database.

## Future Enhancements

- Notifications for project discussions and comments.
- Live comment updates.
- Comment moderation.
- Additional dashboard analytics.
- Expanded attachment testing and storage monitoring.

---

Developed as a practical project to explore Laravel MVC architecture, Eloquent ORM, middleware, JavaScript, jQuery, AJAX, Dropzone.js, file handling, AWS S3, OAuth 2.0, Laravel Passport, Backend-for-Frontend architecture, REST API development and automated testing.
