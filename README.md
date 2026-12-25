# ResolveDesk

Enterprise-Style Multi-Tenant Helpdesk Management System

## Project Overview

ResolveDesk is a multi-tenant helpdesk and ticket management
system being developed using CodeIgniter 4, PHP and MariaDB.

The project aims to demonstrate enterprise application
architecture, secure multi-tenancy, role-based access control,
automated testing and maintainable software development practices.

## Development Status

Current Phase: Project Foundation

The development environment, database security, automated
testing and code quality infrastructure have been implemented.

Business modules are currently under development planning.

## Technology Stack

| Technology   | Version        |
| ------------ | -------------- |
| PHP          | 8.4.28         |
| CodeIgniter  | 4.7.7          |
| MariaDB      | 11.4.14 LTS    |
| Apache       | 2.4            |
| Composer     | 2.x            |
| Docker       | Docker Compose |
| PHPUnit      | 10.5.67        |
| Xdebug       | 3.5.3          |
| PHPStan      | 2.4.0          |
| PHP CS Fixer | 3.95.33        |

## Planned Features

- Multi-tenant organization management
- User authentication and authorization
- Role-based access control (RBAC)
- Department management
- Helpdesk ticket management
- Ticket assignment and workflow
- SLA management
- Ticket comments and attachments
- Notification management
- Activity and audit logs
- Dashboard and reporting
- REST API integration

## Architecture

ResolveDesk follows a modular monolithic architecture.

The planned architecture separates responsibilities into:

- Controllers
- Services
- Models
- Authorization policies
- Validation
- Database migrations
- Automated tests

The project emphasizes separation of concerns,
maintainability, security and testability.

## Project Structure

```text
resolvedesk/
├── app/
│   ├── Config/
│   ├── Controllers/
│   ├── Database/
│   ├── Filters/
│   ├── Models/
│   └── Views/
├── docker/
│   ├── apache/
│   ├── database/
│   └── php/
├── public/
├── tests/
│   ├── integration/
│   ├── unit/
│   ├── feature/
│   └── security/
├── writable/
├── .env.example
├── .env.docker.example
├── .dockerignore
├── .gitignore
├── .gitattributes
├── .php-cs-fixer.dist.php
├── compose.yaml
├── composer.json
├── composer.lock
├── phpstan.neon
├── phpunit.dist.xml
└── README.md
```

## Local Development Setup

### Prerequisites

- Git
- Docker Desktop or Docker Engine
- Docker Compose
- PowerShell for the Windows setup commands

### Environment Configuration

For a fresh installation, copy the environment templates.

```powershell
Copy-Item .env.example .env
Copy-Item .env.docker.example .env.docker
```

Generate three unique secure passwords.

```powershell
$rootPassword = [guid]::NewGuid().ToString("N")
$devPassword = [guid]::NewGuid().ToString("N")
$testPassword = [guid]::NewGuid().ToString("N")
```

Configure the generated passwords in `.env.docker`.

```powershell
@"
DB_ROOT_PASSWORD=$rootPassword
DB_DEV_PASSWORD=$devPassword
DB_TEST_PASSWORD=$testPassword
"@ | Set-Content .env.docker -Encoding ascii
```

Synchronize the development and testing database passwords
with the application environment configuration.

```powershell
$content = Get-Content .env -Raw

$content = $content -replace `
    '(?m)^database\.default\.password\s*=.*$', `
    "database.default.password = '$devPassword'"

$content = $content -replace `
    '(?m)^database\.tests\.password\s*=.*$', `
    "database.tests.password = '$testPassword'"

Set-Content .env -Value $content -Encoding ascii
```

Never commit actual environment files or database credentials.

Database initialization scripts run when a new MariaDB
data volume is initialized. Changing environment passwords
does not automatically update existing database accounts.

### Build and Start Containers

```powershell
docker compose --env-file .env.docker up -d --build
```

### Install Dependencies

```powershell
docker compose --env-file .env.docker exec app composer install
```

### Application URLs

| Service     | URL                   |
| ----------- | --------------------- |
| Application | http://localhost:8080 |
| phpMyAdmin  | http://localhost:8081 |
| MariaDB     | localhost:3308        |

## Database Architecture

ResolveDesk uses separate development and testing databases.

| Environment | Database         | Database User         |
| ----------- | ---------------- | --------------------- |
| Development | resolvedesk_dev  | resolvedesk_dev_user  |
| Testing     | resolvedesk_test | resolvedesk_test_user |

### Implemented Database Safety Features

- Separate database credentials
- Bidirectional database permission isolation
- Testing environment validation
- Testing database name validation
- Testing database user validation
- Unsafe DSN configuration rejection
- Automated database safety tests

The safety guard protects the default testing configuration.
Database permissions provide an additional isolation layer.

## Automated Testing

ResolveDesk uses PHPUnit for automated testing.

### Run Tests

```powershell
docker compose --env-file .env.docker run --rm test composer test
```

### Generate Code Coverage

```powershell
docker compose --env-file .env.docker run --rm test composer coverage
```

The HTML coverage report is generated at:

```text
build/logs/html/index.html

```

Coverage reports are generated inside the isolated test container.

The HTML and Clover XML reports use temporary container storage
and are removed when the test container exits.

Persistent coverage artifact storage is planned for a future release.

## Static Code Analysis

PHPStan is configured at Level 5.

```powershell
docker compose --env-file .env.docker run --rm test composer analyse
```

## Coding Standards

ResolveDesk uses PSR-12 coding standards with PHP CS Fixer.

Check coding standards:

```powershell
docker compose --env-file .env.docker run --rm test composer lint
```

Automatically format source code:

```powershell
docker compose --env-file .env.docker exec app composer format
```

## Automated Quality Gate

Run all code quality checks using a single command.

```powershell
docker compose --env-file .env.docker run --rm test composer quality
```

The quality gate includes:

1. PSR-12 coding standards verification
2. PHPStan static code analysis
3. PHPUnit automated testing

## Initial Quality Report

| Metric                               | Result    |
| ------------------------------------ | --------- |
| Automated tests                      | 13 passed |
| Assertions                           | 25        |
| Static analysis level                | 5         |
| Files statically analysed            | 56        |
| Static analysis errors               | 0         |
| Files checked for coding standards   | 56        |
| Coding standard violations           | 0         |
| Initial line coverage                | 16.19%    |
| Database configuration line coverage | 100%      |

These results represent the initial project foundation,
not the coverage of future business modules.

Default framework error and welcome templates are excluded
from static analysis. Views are excluded from code formatting.

## Security Principles

- Environment-based configuration
- Least privilege database access
- Secure credential management
- Tenant data isolation (planned)
- Role-based authorization (planned)
- Input validation (planned for business modules)
- Secure file handling (planned)
- Audit logging (planned)

## Engineering Practices

- Test-Driven Development (TDD)
- Separation of Concerns
- SOLID Principles
- PSR-12 Coding Standards
- Static Code Analysis
- Regression Testing
- Secure Application Configuration
- Conventional Commits

## Development Roadmap

- [x] Docker development environment
- [x] CodeIgniter configuration
- [x] MariaDB configuration
- [x] Development and testing databases
- [x] Database Safety Guard
- [x] PHPUnit configuration
- [x] Xdebug and code coverage
- [x] PHPStan static analysis
- [x] PSR-12 coding standards
- [x] Automated quality gate
- [ ] GitHub Actions CI pipeline
- [ ] Software Requirements Specification
- [ ] High-Level Design
- [ ] Low-Level Design
- [ ] Database design
- [x] Core web authentication and identity foundation
- [x] Responsive authentication and dashboard UI
- [ ] Email verification and password recovery
- [ ] API authentication integration
- [ ] Organization management
- [ ] Role-based access control
- [ ] Ticket management
- [ ] SLA management
- [ ] Notifications
- [ ] Audit logging
- [ ] Reporting
- [ ] REST API
- [ ] Production deployment

## Production Compatibility

Development is currently verified on PHP 8.4.
The Composer minimum requirement is PHP 8.2,
but PHP 8.2 compatibility has not yet been verified.

Xdebug and development tools are intended for local
development and testing, not production deployment.

## License

MIT License
