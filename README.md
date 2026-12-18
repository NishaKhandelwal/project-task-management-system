# Project & Task Management System

A web-based application built with **Laravel 13, PHP, MySQL, Blade, JavaScript and jQuery** that allows authenticated users to manage projects, organize tasks, track progress and monitor activity through a dashboard.

The application uses **Laravel Passport** for OAuth 2.0 authorization and a **Backend-for-Frontend (BFF)** architecture to connect the Blade interface to a protected REST API. **jQuery and AJAX** are used to handle dynamic interactions without requiring a full page reload for supported operations.

## Features

- **Authentication:** Registration, login, logout, password reset and profile management.
- **OAuth 2.0 Authorization:** Authorization Code flow with PKCE using Laravel Passport.
- **Backend-for-Frontend:** Blade pages communicate with the REST API through Laravel web controllers.
- **Secure Token Handling:** OAuth access and refresh tokens are stored server-side in the Laravel session rather than exposed to browser JavaScript.
- **Token Management:** Automatic access-token refresh, refresh-token rotation and token revocation.
- **Dashboard:** Project and task statistics, status summaries and recent activity.
- **Project Management:** Create, view, update and delete projects with user-specific ownership.
- **Task Management:** Manage tasks, associate them with projects, update status and set due dates.
- **AJAX Interactions:** jQuery AJAX requests handle supported project and task operations without requiring full page reloads.
- **Dynamic Search and Filtering:** Search projects and tasks, filter tasks by status or project, and update paginated results dynamically.
- **AJAX Form Submission:** Project and task forms submit asynchronously and display validation feedback without a full page refresh.
- **Dynamic List Updates:** Project and task lists are refreshed using reusable Blade partials returned by the web controllers.
- **Client-side Validation:** HTML5 validation and JavaScript-based password confirmation validation.
- **Server-side Validation:** Laravel request validation protects application operations and handles invalid input.
- **Authorization:** Passport API authentication, scope-based permissions and user-specific data ownership.
- **UI:** Reusable Blade components and a responsive interface.

## Technology Stack

| Technology | Purpose |
|---|---|
| PHP 8.4 | Backend |
| Laravel 13 | Application framework |
| MySQL | Database |
| Blade, HTML, CSS | Frontend rendering and styling |
| JavaScript | Client-side functionality |
| jQuery | DOM manipulation and event handling |
| AJAX | Asynchronous communication with Laravel web routes |
| Laravel Passport | OAuth 2.0 and API authentication |
| Laravel HTTP Client | Communication between the BFF and API |
| Vite | Frontend asset management |
| PHPUnit | Automated testing |

## Application Architecture

The application follows a Backend-for-Frontend (BFF) approach, with jQuery AJAX integrated into the Blade frontend.

1. The user interacts with the Laravel Blade frontend.
2. jQuery handles supported frontend interactions, including search, filtering, pagination and form submissions.
3. AJAX requests are sent to Laravel web routes rather than directly to the protected API.
4. Laravel web routes use session-based authentication.
5. OAuth Authorization Code with PKCE is used to authorize the application through Passport.
6. The access token and refresh token are stored in the server-side Laravel session.
7. Web controllers use a dedicated API client service to send authenticated requests to the REST API.
8. The API validates the Passport bearer token, checks the required scope and enforces user ownership.
9. API responses are returned to the web controllers.
10. For AJAX requests, the web controllers return JSON responses containing rendered Blade partials or operation results. jQuery updates the relevant page content.
11. For regular requests, the application continues to use normal Blade rendering and redirects.

The browser does not directly receive or manage Passport access and refresh tokens. The AJAX integration preserves the existing BFF architecture.

### Authentication and Token Lifecycle

- The OAuth authorization flow uses a state parameter and PKCE.
- Protected web routes require both Laravel authentication and a valid OAuth session.
- The API uses Passport bearer-token authentication.
- The API client automatically attempts token refresh when an access token is rejected.
- Refresh-token rotation is handled when a new access token is issued.
- Revocation invalidates the relevant Passport access and refresh tokens.
- Password changes and account deletion revoke the user's existing Passport tokens.

### Frontend AJAX Workflow

- jQuery handles form submissions and asynchronous requests.
- Search and filter requests retrieve updated list content from Laravel web controllers.
- Pagination updates the displayed results without reloading the entire page.
- Create, update and delete operations use AJAX where supported.
- Validation errors and operation feedback are displayed dynamically.
- Reusable Blade partials keep the initial page rendering and AJAX-rendered lists consistent.
- Browser history is updated to support navigation between search, filter and pagination states.
- Regular form submissions and server-side validation remain available as fallbacks.

## Database Relationships

- A **User** has many Projects.
- A **Project** belongs to a User and has many Tasks.
- A **Task** belongs to a Project.

Tasks are associated with users through their projects. Queries are scoped to the authenticated user to protect data ownership.

## REST API

All application API endpoints use the `/api` prefix.

### Profile

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/profile` | Retrieve the authenticated user's profile |
| PUT | `/api/profile` | Update profile information |
| PUT | `/api/profile/password` | Change the account password |
| DELETE | `/api/profile` | Delete the account |

### Dashboard

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/dashboard` | Retrieve dashboard statistics and recent activity |

### Projects

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/projects` | List the authenticated user's projects |
| POST | `/api/projects` | Create a project |
| GET | `/api/projects/{id}` | View a project |
| PUT/PATCH | `/api/projects/{id}` | Update a project |
| DELETE | `/api/projects/{id}` | Delete a project |

### Tasks

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/tasks` | List the authenticated user's tasks |
| POST | `/api/tasks` | Create a task |
| GET | `/api/tasks/{id}` | View a task |
| PUT/PATCH | `/api/tasks/{id}` | Update a task |
| DELETE | `/api/tasks/{id}` | Delete a task |

The task listing endpoint supports `search`, `status`, `project_id` and pagination query parameters.

### API Authentication and Scopes

Protected API endpoints require a valid Passport bearer token.

Include the token in the request header:

```http
Authorization: Bearer YOUR_ACCESS_TOKEN
Accept: application/json
```

The application uses the following OAuth scopes:

| Scope | Permission |
|---|---|
| `user:read` | Read account information |
| `user:write` | Update account information |
| `projects:read` | Read projects |
| `projects:write` | Create, update and delete projects |
| `tasks:read` | Read tasks |
| `tasks:write` | Create, update and delete tasks |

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
   cd example-app
   ```

2. Install PHP and frontend dependencies:

   ```bash
   composer install
   npm install
   ```

   jQuery is included as an npm dependency and bundled through Vite.

3. Create the environment file:

   ```powershell
   Copy-Item .env.example .env
   ```

4. Generate the application key:

   ```bash
   php artisan key:generate
   ```

5. Configure the MySQL database in `.env` and create the database.

6. Run migrations:

   ```bash
   php artisan migrate
   ```

7. Configure Laravel Passport and its OAuth public client. Set the OAuth client ID and endpoint URLs in `.env` according to the application's `config/services.php` configuration.

   The OAuth client must support Authorization Code with PKCE. Use the configured client rather than creating an additional personal access client.

   Configure the following environment variables:

   ```env
   APP_URL=http://example-app.test

   OAUTH_CLIENT_ID=your-public-client-id
   OAUTH_REDIRECT_URI=http://example-app.test/oauth/callback
   OAUTH_AUTHORIZE_URL=http://example-app.test/oauth/authorize
   OAUTH_TOKEN_URL=http://example-app.test/oauth/token
   ```

8. Configure the local web server to serve the Laravel `public` directory. For a Laragon setup, configure the project virtual host and use:

   ```text
   http://example-app.test
   ```

9. Start Vite in a separate terminal:

   ```bash
   npm run dev
   ```

10. Open the application in your browser and register or log in.

## Automated Testing

The project includes automated feature and unit tests covering authentication, OAuth security, API communication, CRUD operations, validation, ownership restrictions, dashboard functionality, search, filtering and pagination.

Run the complete test suite:

```bash
php artisan test
```

Run individual test files:

```bash
php artisan test tests/Feature/ProjectTest.php
php artisan test tests/Feature/TaskTest.php
php artisan test tests/Feature/OAuthSecurityTest.php
php artisan test tests/Unit/OAuthApiClientTest.php
```

Build the frontend assets:

```bash
npm run build
```

Tests use an in-memory SQLite database where configured, allowing isolated test execution without modifying the development database.

## Project Status

- Web authentication and profile management
- Project and task CRUD operations
- User-specific data ownership and authorization
- Dashboard, search, filtering and pagination
- Laravel Passport OAuth 2.0 integration
- Authorization Code flow with PKCE
- Server-side token storage using the BFF architecture
- REST API for dashboard, profile, projects and tasks
- API scope-based authorization
- Automatic token refresh and revocation
- jQuery integration through npm and Vite
- AJAX-based project and task interactions
- Dynamic search, filtering and pagination
- AJAX form submission and validation feedback
- Reusable Blade partials for dynamically updated lists
- Client-side and server-side validation
- Automated feature and unit tests

## Future Enhancements

- Role-based access control
- API documentation
- Additional dashboard analytics
- Expanded API integration and testing

---

Developed as a practical project to explore Laravel MVC architecture, Eloquent ORM, middleware, JavaScript, jQuery, AJAX, OAuth 2.0, Laravel Passport, Backend-for-Frontend architecture, REST API development and automated testing.