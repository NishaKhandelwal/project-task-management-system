# Project & Task Management System

A web-based application built with **Laravel, PHP, MySQL, Blade, CSS and JavaScript** to organize projects, manage tasks, track progress and monitor activity through a centralized dashboard.

## Features

### Dashboard
- Overview of total projects and tasks.
- Task counts by status: Pending, In Progress and Completed.
- Recently created projects and tasks.
- Quick navigation and creation links.

### Project Management
- Create, view, update and delete projects.
- View project details and associated tasks.
- Display task counts for each project.
- Prevent deletion of projects that still contain tasks.

### Task Management
- Create, view, update and delete tasks.
- Associate tasks with projects.
- Change a task's associated project.
- Track task status and optional due dates.
- View task details and associated project information.

### Search, Filtering and Pagination
- Search projects by name.
- Search tasks by title.
- Filter tasks by status and project.
- Combine search and filters.
- Paginate project and task listings while preserving active filters.

### Validation and User Interface
- Laravel Form Request validation.
- Reusable Blade components.
- Shared application layout and navigation.
- Success and error messages.
- Empty states and deletion confirmations.
- Responsive styling.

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
| PHP | Backend programming |
| Laravel | Web application framework |
| MySQL | Application database |
| SQLite | Isolated automated testing database |
| Blade | Server-side templating |
| HTML, CSS, JavaScript | Frontend |
| Vite | Frontend asset development |
| Composer | PHP dependency management |
| npm | Frontend package management |
| PHPUnit | Automated testing |

## Database Design

The application uses two primary tables:

**Projects**
- `id`
- `name`
- `description`
- `created_at`
- `updated_at`

**Tasks**
- `id`
- `project_id`
- `title`
- `description`
- `status`
- `due_date`
- `created_at`
- `updated_at`

### Relationship

The application uses a one-to-many relationship:

- A Project has many Tasks (`hasMany`).
- A Task belongs to a Project (`belongsTo`).

Project deletion is restricted while associated tasks exist to prevent accidental data loss.

## Application Pages

| Page | Route | Description |
|---|---|---|
| Dashboard | `/` | Application overview |
| Projects | `/projects` | Project listing and search |
| Create Project | `/projects/create` | Create a project |
| Project Details | `/projects/{project}` | Project information and tasks |
| Edit Project | `/projects/{project}/edit` | Update a project |
| Tasks | `/tasks` | Task listing and filters |
| Create Task | `/tasks/create` | Create a task |
| Task Details | `/tasks/{task}` | Task information |
| Edit Task | `/tasks/{task}/edit` | Update a task |

## Getting Started

### Prerequisites

- PHP
- Composer
- MySQL
- Node.js and npm
- Git

### Installation

1. Clone the repository:

   ```bash
   git clone <repository-url>
   ```

2. Navigate into the project directory:

   ```bash
   cd project-task-management-system
   ```

3. Install PHP dependencies:

   ```bash
   composer install
   ```

4. Install frontend dependencies:

   ```bash
   npm install
   ```

5. Create your environment file:

   ```bash
   cp .env.example .env
   ```

   On Windows PowerShell, you can use:

   ```powershell
   Copy-Item .env.example .env
   ```

6. Generate the application key:

   ```bash
   php artisan key:generate
   ```

7. Configure your MySQL database in `.env`:

   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=task_management
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   Create the database in MySQL before running migrations. Update the credentials if your local setup differs.

8. Run database migrations:

   ```bash
   php artisan migrate
   ```

9. Start the Laravel development server:

   ```bash
   php artisan serve
   ```

10. In a separate terminal, start Vite:

    ```bash
    npm run dev
    ```

11. Open the application at:

    `http://127.0.0.1:8000`

## Running Automated Tests

The application uses Laravel's testing framework with PHPUnit.

Tests run against an **SQLite in-memory database**, configured separately from the MySQL development database. This keeps test data isolated and prevents tests from modifying the application's actual database.

Run the complete test suite:

```bash
php artisan test
```

To run a specific test class:

```bash
php artisan test --filter=ProjectTest
php artisan test --filter=TaskTest
php artisan test --filter=DashboardTest
php artisan test --filter=SearchFilterPaginationTest
```

The test suite covers CRUD operations, validation, relationships, dashboard statistics, search, filtering and pagination.

## Current Development Status

| Area | Status |
|---|---|
| Laravel and MySQL setup | Completed |
| Task CRUD | Completed |
| Form Request validation | Completed |
| Project CRUD | Completed |
| Project-task relationships | Completed |
| Task-project integration | Completed |
| Dashboard | Completed |
| Search and filtering | Completed |
| Pagination | Completed |
| UI and navigation | Completed |
| Automated feature testing | Completed |

## Future Enhancements

The initial version is designed as a single-user application without authentication.

Planned extensions include:

- User registration, login and logout.
- Project ownership and authorization.
- Role-based access where required.
- REST API development.
- API authentication using Laravel Sanctum.

## Project Scope

This project is being developed incrementally to practise Laravel fundamentals, MVC architecture, routing, controllers, Form Requests, Eloquent ORM, database relationships, Blade templating, automated testing and practical application development.
