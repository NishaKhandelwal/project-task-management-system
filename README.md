# Project & Task Management System

A web-based project and task management application built with **Laravel, PHP, MySQL, Blade, CSS and JavaScript**. It allows authenticated users to organize projects, manage tasks, track progress and monitor activity through a centralized dashboard.

The application supports both **browser-based session authentication** and a **REST API secured with Laravel Passport**.

## Features

### Authentication and User Management
- User registration and login.
- Session-based authentication for the web application.
- Logout functionality.
- Password reset and profile management.
- Protected routes for authenticated users.

### Dashboard
- Overview of total projects and tasks.
- Task counts by status: Pending, In Progress and Completed.
- Recently created projects and tasks.
- Quick navigation and creation links.
- Dashboard data scoped to the authenticated user.

### Project Management
- Create, view, update and delete projects.
- View project details and associated tasks.
- Display task counts for each project.
- Associate projects with their respective owners.
- Prevent deletion of projects that still contain tasks.
- Restrict access to projects owned by other users.

### Task Management
- Create, view, update and delete tasks.
- Associate tasks with projects.
- Change a task's associated project.
- Track task status and optional due dates.
- View task details and associated project information.
- Ensure tasks can only be managed through projects owned by the authenticated user.

### Search, Filtering and Pagination
- Search projects by name.
- Search tasks by title and description.
- Filter tasks by status and project.
- Combine search and filters.
- Paginate project and task listings while preserving active filters.

### Validation and User Interface
- Laravel Form Request validation.
- Server-side validation for incoming data.
- Reusable Blade components.
- Shared application layout and navigation.
- Success and error messages.
- Empty states and deletion confirmations.
- Responsive styling.

### REST API and Token Authentication
- RESTful API endpoints for authentication, projects and tasks.
- API login using email and password.
- Personal access token generation using Laravel Passport.
- Bearer token authentication for protected API endpoints.
- API logout with token revocation.
- User-specific project and task access.
- API validation and JSON responses.
- Project and task CRUD operations through the API.
- Task search, status filtering, project filtering and pagination through the API.

## Technology Stack

| Technology | Purpose |
|---|---|
| PHP | Backend programming |
| Laravel 13 | Web application framework |
| MySQL | Relational database |
| Blade | Server-side templating |
| HTML, CSS, JavaScript | Frontend |
| Vite | Frontend asset development |
| Laravel Passport | OAuth2 and API token authentication |
| Composer | PHP dependency management |
| npm | Frontend package management |
| PHPUnit / Laravel Testing | Automated testing |

## Application Architecture

The application follows Laravel's MVC architecture:

- **Models:** Represent database entities and define Eloquent relationships.
- **Views:** Blade templates render the web interface.
- **Controllers:** Handle application requests and business logic.
- **Form Requests:** Handle validation for web operations.
- **API Controllers:** Handle REST API requests and JSON responses.
- **Middleware:** Protect routes using session or Passport authentication.

The application maintains separate authentication mechanisms:

- **Web:** Session-based authentication using Laravel's web guard.
- **API:** Bearer token authentication using Laravel Passport.

## Database Design

The application uses three primary business tables.

### Users
- `id`
- `name`
- `email`
- `password`
- `created_at`
- `updated_at`

### Projects
- `id`
- `user_id`
- `name`
- `description`
- `created_at`
- `updated_at`

### Tasks
- `id`
- `project_id`
- `title`
- `description`
- `status`
- `due_date`
- `created_at`
- `updated_at`

Laravel Passport also maintains its OAuth-related database tables for API authentication and token management.

### Relationships

The application uses the following Eloquent relationships:

- A User has many Projects (`hasMany`).
- A Project belongs to a User (`belongsTo`).
- A Project has many Tasks (`hasMany`).
- A Task belongs to a Project (`belongsTo`).

Tasks are associated with users indirectly through their projects.

Project and task queries are scoped to the authenticated user to prevent unauthorized access to another user's data.

Project deletion is restricted while associated tasks exist to prevent accidental data loss.

## Application Pages

| Page | Route | Description |
|---|---|---|
| Dashboard | `/` | Application overview |
| Projects | `/projects` | User's project listing and search |
| Create Project | `/projects/create` | Create a project |
| Project Details | `/projects/{project}` | Project information and tasks |
| Edit Project | `/projects/{project}/edit` | Update a project |
| Tasks | `/tasks` | User's task listing and filters |
| Create Task | `/tasks/create` | Create a task |
| Task Details | `/tasks/{task}` | Task information |
| Edit Task | `/tasks/{task}/edit` | Update a task |
| Profile | `/profile` | Manage user profile |

## REST API

All API endpoints are prefixed with `/api`.

### Authentication

| Method | Endpoint | Description | Authentication |
|---|---|---|---|
| POST | `/api/login` | Authenticate and generate an access token | Public |
| POST | `/api/logout` | Revoke the current access token | Bearer token |
| GET | `/api/user` | Retrieve the authenticated user | Bearer token |

### Project Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/projects` | List authenticated user's projects |
| POST | `/api/projects` | Create a project |
| GET | `/api/projects/{id}` | Retrieve a project |
| PUT/PATCH | `/api/projects/{id}` | Update a project |
| DELETE | `/api/projects/{id}` | Delete a project |

### Task Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/tasks` | List authenticated user's tasks |
| POST | `/api/tasks` | Create a task |
| GET | `/api/tasks/{id}` | Retrieve a task |
| PUT/PATCH | `/api/tasks/{id}` | Update a task |
| DELETE | `/api/tasks/{id}` | Delete a task |

### API Authentication Workflow

1. Send a POST request to `/api/login` with valid credentials.
2. Receive a personal access token in the response.
3. Include the token in the `Authorization` header for protected requests.
4. Send a POST request to `/api/logout` to revoke the current token.

Example login request:

```json
{
    "email": "user@example.com",
    "password": "your-password"
}
```

Example authorization header:

```http
Authorization: Bearer YOUR_ACCESS_TOKEN
Accept: application/json
```

### Task Filtering

The task listing endpoint supports query parameters:

| Parameter | Description |
|---|---|
| `search` | Search task titles and descriptions |
| `status` | Filter by Pending, In Progress or Completed |
| `project_id` | Filter by project |
| `page` | Select pagination page |

Example:

```http
GET /api/tasks?status=Pending&search=website&project_id=1
```

Protected API endpoints require a valid Passport bearer token. API requests return JSON responses.

## Getting Started

### Prerequisites

- PHP (compatible with the Laravel version)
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

   On Windows PowerShell:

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

   Create the database in MySQL before running migrations. Update the credentials according to your local setup.

8. Run database migrations:

   ```bash
   php artisan migrate
   ```

9. Configure Passport:

   ```bash
   php artisan install:api --passport
   ```

   If Passport has already been installed and its migrations are included in the project, do not repeat the installation command. Create a personal access client if one does not already exist:

   ```bash
   php artisan passport:client --personal
   ```

10. Start the Laravel development server:

    ```bash
    php artisan serve
    ```

11. In a separate terminal, start Vite:

    ```bash
    npm run dev
    ```

12. Open the application at:

    `http://127.0.0.1:8000`

## Automated Testing

The project includes automated feature tests for web functionality and API operations.

Test coverage includes:

- Project and task CRUD operations.
- Input validation.
- Project-task relationships.
- User authentication and authorization.
- Project and task ownership restrictions.
- API authentication and token-protected access.
- API project and task operations.
- Search and filtering functionality.

Run the complete test suite:

```bash
php artisan test
```

Run individual test files:

```bash
php artisan test tests/Feature/ProjectTest.php
php artisan test tests/Feature/TaskTest.php
```

API feature tests:

```bash
php artisan test tests/Feature/Api
```

The test environment uses SQLite in-memory database configuration through `phpunit.xml`, keeping automated tests separate from the development database.

## Development Status

| Area | Status |
|---|---|
| Laravel and MySQL setup | Completed |
| User registration and session authentication | Completed |
| Profile and password management | Completed |
| Project CRUD | Completed |
| Task CRUD | Completed |
| Project-task relationships | Completed |
| User ownership and authorization | Completed |
| Dashboard | Completed |
| Search and filtering | Completed |
| Pagination | Completed |
| UI and navigation | Completed |
| Laravel Passport integration | Completed |
| API token generation and revocation | Completed |
| REST API for projects and tasks | Completed |
| Automated feature testing | Completed |
| Full test suite | Passing |

## Future Enhancements

Potential extensions include:

- Role-based access control.
- API token scopes and more granular permissions.
- API rate limiting and additional security improvements.
- API documentation and interactive API testing documentation.
- Additional dashboard analytics and reporting.

## Project Scope

This project is being developed incrementally to practise Laravel fundamentals and build a practical full-stack application.

It covers MVC architecture, routing, controllers, middleware, Form Requests, Eloquent ORM, database relationships, Blade templating, session authentication, REST API development, Passport token authentication, authorization and automated testing.