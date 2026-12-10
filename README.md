# Project & Task Management System

A web-based application built with **Laravel 13, PHP, MySQL and Blade** that allows authenticated users to manage projects, organize tasks, track progress and monitor activity through a dashboard.

Supports **session-based web authentication** and **REST API authentication using Laravel Passport**.

## Features

- **Authentication:** Registration, login, logout, password reset and profile management.
- **Dashboard:** Project and task statistics, status summaries and recent activity.
- **Project Management:** Create, view, update and delete projects with user-specific ownership.
- **Task Management:** Manage tasks, assign them to projects, update status and set due dates.
- **Search & Filtering:** Search projects and tasks, filter tasks by status or project, and paginate results.
- **Authorization:** Restrict access to projects and tasks based on authenticated user ownership.
- **REST API:** Token-based authentication and CRUD operations for projects and tasks.
- **Validation & UI:** Form Request validation, reusable Blade components and responsive interface.

### Automated Testing
- Automated tests using Laravel's testing framework and PHPUnit.
- Feature tests for project and task CRUD operations.
- Validation and project-task relationship tests.
- Dashboard loading and statistics tests.
- Search and filtering tests.
- Pagination and query parameter preservation tests.
- SQLite in-memory database for isolated test execution.

## Technology Stack

| Technology | Purpose |
|---|---|
| PHP 8.4 | Backend |
| Laravel 13 | Application framework |
| MySQL | Database |
| Blade, HTML, CSS, JavaScript | Frontend |
| Laravel Passport | API authentication |
| Vite | Frontend assets |
| PHPUnit | Automated testing |

## Database Relationships

- A **User** has many Projects.
- A **Project** belongs to a User and has many Tasks.
- A **Task** belongs to a Project.

Tasks are associated with users through their projects. Queries are scoped to the authenticated user to protect data ownership.

## REST API

All API endpoints use the `/api` prefix.

### Authentication

| Method | Endpoint | Description |
|---|---|---|
| POST | `/api/login` | Authenticate and generate a token |
| POST | `/api/logout` | Revoke the current token |
| GET | `/api/user` | Get authenticated user |

### Projects

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/projects` | List projects |
| POST | `/api/projects` | Create project |
| GET | `/api/projects/{id}` | View project |
| PUT/PATCH | `/api/projects/{id}` | Update project |
| DELETE | `/api/projects/{id}` | Delete project |

### Tasks

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/tasks` | List tasks |
| POST | `/api/tasks` | Create task |
| GET | `/api/tasks/{id}` | View task |
| PUT/PATCH | `/api/tasks/{id}` | Update task |
| DELETE | `/api/tasks/{id}` | Delete task |

Protected endpoints require a Passport bearer token.

Include the token in the request header:

```http
Authorization: Bearer YOUR_ACCESS_TOKEN
Accept: application/json
```

The task listing endpoint supports `search`, `status`, `project_id` and `page` query parameters.

## Getting Started

### Prerequisites

- PHP 8.4+
- Composer
- MySQL
- Node.js and npm
- Git

### Installation

1. Clone the repository and navigate into the project:

   ```bash
   git clone <repository-url>
   cd project-task-management-system
   ```

2. Install dependencies:

   ```bash
   composer install
   npm install
   ```

3. Create the environment file:

   ```powershell
   Copy-Item .env.example .env
   ```

4. Generate the application key:

   ```bash
   php artisan key:generate
   ```

5. Configure your MySQL database in `.env` and create the database.

6. Run migrations:

   ```bash
   php artisan migrate
   ```

7. Install Passport if it has not already been configured:

   ```bash
   php artisan install:api --passport
   ```

   Ensure a personal access client exists:

   ```bash
   php artisan passport:client --personal
   ```

8. Start the application:

   ```bash
   php artisan serve
   ```

9. In another terminal, start Vite:

   ```bash
   npm run dev
   ```

10. Open `http://127.0.0.1:8000`.

## Automated Testing

The project includes feature tests covering authentication, CRUD operations, validation, ownership restrictions, API endpoints, search and filtering.

Run all tests:

```bash
php artisan test
```

Run specific test suites:

```bash
php artisan test tests/Feature/ProjectTest.php
php artisan test tests/Feature/TaskTest.php
php artisan test tests/Feature/Api
```

Tests use an in-memory SQLite database configured in `phpunit.xml`.

## Project Status

- Web authentication and profile management
- Project and task CRUD operations
- User ownership and authorization
- Dashboard, search, filtering and pagination
- Laravel Passport integration and token management
- REST API for projects and tasks
- Automated feature tests

**Current implementation and automated test suite completed.**

## Future Enhancements

- Role-based access control
- API token scopes and permissions
- API documentation
- Additional dashboard analytics

---

Developed as a practical project to explore Laravel MVC architecture, Eloquent ORM, middleware, authentication, REST API development and automated testing.
