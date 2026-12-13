# Deployment and Operations Guide

## ResolveDesk — Multi-Tenant Helpdesk Management System

| Property                | Details                     |
| ----------------------- | --------------------------- |
| Document Version        | 1.0                         |
| Status                  | Draft                       |
| Date                    | 13 December 2026            |
| Development Environment | Docker Compose              |
| Operating System        | Windows 11 with WSL2        |
| PHP Runtime             | PHP 8.4                     |
| Database                | MariaDB 11.4                |
| Continuous Integration  | GitHub Actions              |
| Production Hosting      | Compatible cPanel Hosting   |
| Deployment Strategy     | Verified release deployment |
| Repository              | anilmauganj/resolvedesk-ci4 |

---

## 1. Purpose

This document defines the development environment setup, application configuration, continuous integration, production deployment, database migration, backup, recovery, monitoring and operational maintenance procedures for ResolveDesk.

The objective is to provide a reproducible, secure and maintainable application deployment process.

Local development and initial CI execution have been verified. Production deployment procedures remain proposed until tested against the selected hosting environment.

---

## 2. Deployment Objectives

- Provide reproducible development environments.
- Maintain environment-specific configuration.
- Protect application credentials.
- Isolate development, testing and production data.
- Automate software quality verification.
- Reduce deployment-related failures.
- Support controlled database migrations.
- Provide backup and recovery procedures.
- Minimize application downtime.
- Maintain traceable software releases.

---

## 3. Environment Architecture

ResolveDesk shall maintain separate environments.

### 3.1 Development

Used for local feature development, debugging and manual verification.

### 3.2 Testing

Used for automated unit, integration, feature, security and concurrency tests.

### 3.3 Continuous Integration

Used for automated build and quality verification in temporary infrastructure.

### 3.4 Staging

A separate staging environment is recommended before public production deployment.

Staging shall use independent credentials and synthetic or appropriately sanitized data.

### 3.5 Production

Used for authorized application users and operational business data.

Production shall not expose development tools, debug interfaces or automated test operations.

---

## 4. Technology Requirements

| Component               | Verified Development Configuration |
| ----------------------- | ---------------------------------- |
| Operating System        | Windows 11                         |
| Virtualization          | WSL2                               |
| Container Platform      | Docker Desktop                     |
| Container Orchestration | Docker Compose                     |
| Web Server              | Apache                             |
| PHP                     | 8.4                                |
| Framework               | CodeIgniter 4.7                    |
| Dependency Manager      | Composer 2                         |
| Database                | MariaDB 11.4                       |
| Database Administration | phpMyAdmin                         |
| Testing                 | PHPUnit 10                         |
| Coverage                | Xdebug 3                           |
| Static Analysis         | PHPStan 2                          |
| Version Control         | Git                                |
| Continuous Integration  | GitHub Actions                     |

Exact dependency versions shall be determined by the Docker configuration and composer.lock.

Production compatibility with PHP 8.2 has not yet been verified.

---

## 5. Required PHP Extensions

The development environment includes or shall provide the extensions required by the application and its dependencies.

- intl
- mbstring
- mysqli
- pdo_mysql
- zip
- bcmath
- opcache
- XML-related extensions
- fileinfo
- openssl
- curl

Xdebug shall be used only in development and testing environments.

The final production extension requirements shall be verified using Composer platform requirement checks.

---

## 6. Repository Structure

```text
resolvedesk/
├── .github/
│   └── workflows/
│       └── ci.yml
├── app/
├── docker/
│   ├── apache/
│   │   └── 000-default.conf
│   ├── database/
│   │   └── init.sh
│   └── php/
│       ├── Dockerfile
│       └── xdebug.ini
├── docs/
├── public/
├── tests/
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
├── spark
└── README.md
```

Generated dependencies, actual environment files, runtime logs, uploaded files and test reports shall not be committed to source control.

---

## 7. Local Development Setup

### 7.1 Prerequisites

Install and configure:

- Git
- Docker Desktop
- WSL2
- Visual Studio Code

Docker Desktop shall be running before starting the application containers.

### 7.2 Clone Repository

For a new development workstation:

```powershell
git clone https://github.com/anilmauganj/resolvedesk-ci4.git
cd resolvedesk-ci4
```

Existing development workspaces do not need to be cloned again.

### 7.3 Environment Configuration

For a fresh installation only:

```powershell
Copy-Item .env.example .env
Copy-Item .env.docker.example .env.docker
```

Existing environment files shall not be overwritten without reviewing their contents and backing up required configuration.

### 7.4 Generate Local Database Credentials

The following PowerShell example generates credentials compatible with the current database initialization script.

```powershell
$rootPassword = [guid]::NewGuid().ToString("N")
$devPassword = [guid]::NewGuid().ToString("N")
$testPassword = [guid]::NewGuid().ToString("N")
```

For a fresh installation, write the generated credentials to .env.docker:

```powershell
@"
DB_ROOT_PASSWORD=$rootPassword
DB_DEV_PASSWORD=$devPassword
DB_TEST_PASSWORD=$testPassword
"@ | Set-Content .env.docker -Encoding ascii
```

The development and testing database passwords in .env shall be configured using their corresponding generated values.

Actual credentials shall not be printed in shared logs or committed to Git.

Changing environment variables after database initialization does not automatically change existing MariaDB account passwords.

---

## 8. Docker Architecture

### 8.1 Application Service

Service name: app

Responsibilities:

- Apache web server.
- PHP application runtime.
- CodeIgniter execution.
- Composer commands.
- PHPUnit execution.
- Static analysis.
- Code coverage.

### 8.2 Database Service

Service name: db

Responsibilities:

- MariaDB database execution.
- Persistent database storage.
- Development database initialization.
- Testing database initialization.
- Database health checks.

### 8.3 Database Administration Service

Service name: phpmyadmin

Responsibilities:

- Local database inspection.
- Authorized manual database administration.

The development phpMyAdmin service shall not be included in the production deployment.

### 8.4 Network and Storage

Docker Compose shall provide an internal application network.

MariaDB data shall be persisted using a named Docker volume.

Local service ports shall remain bound to loopback addresses unless another configuration is explicitly required and secured.

---

## 9. Local Service Endpoints

| Service                    | Address               |
| -------------------------- | --------------------- |
| ResolveDesk                | http://localhost:8080 |
| phpMyAdmin                 | http://localhost:8081 |
| MariaDB from host          | 127.0.0.1:3308        |
| MariaDB from app container | db:3306               |

Containers shall use the database service name rather than localhost when connecting to MariaDB.

---

## 10. Start the Development Environment

### 10.1 Validate Docker Compose

```powershell
docker compose --env-file .env.docker config --quiet
```

### 10.2 Build and Start Containers

```powershell
docker compose --env-file .env.docker up -d --build
```

### 10.3 Verify Container Status

```powershell
docker compose --env-file .env.docker ps
```

The database container shall become healthy before database-dependent operations are executed.

### 10.4 Install Dependencies

```powershell
docker compose --env-file .env.docker exec app composer install
```

Composer install shall use the committed composer.lock file.

Composer update shall be reserved for deliberate dependency updates.

### 10.5 Verify Platform Requirements

```powershell
docker compose --env-file .env.docker exec app composer check-platform-reqs
```

### 10.6 Verify Framework CLI

```powershell
docker compose --env-file .env.docker exec app php spark
```

### 10.7 Verify Application

```powershell
Invoke-WebRequest http://localhost:8080/
```

The application shall return the expected HTTP response.

---

## 11. Environment Configuration

### 11.1 Development Configuration

```ini
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8080/'

database.default.hostname = db
database.default.database = resolvedesk_dev
database.default.username = resolvedesk_dev_user
database.default.password = 'CHANGE_ME'
database.default.DBDriver = MySQLi
database.default.port = 3306
```

Actual passwords shall replace placeholder values in the private environment file.

### 11.2 Testing Configuration

```ini
database.tests.hostname = db
database.tests.database = resolvedesk_test
database.tests.username = resolvedesk_test_user
database.tests.password = 'CHANGE_ME'
database.tests.DBDriver = MySQLi
database.tests.port = 3306
```

Automated tests shall use testing-specific configuration.

### 11.3 Credential Isolation

Development and testing database users shall have access only to their respective databases.

The existing database safety guard provides initial protection.

Complete test-process credential isolation shall be implemented before destructive integration tests are introduced.

---

## 12. Everyday Development Commands

### View Container Status

```powershell
docker compose --env-file .env.docker ps
```

### View Application Logs

```powershell
docker compose --env-file .env.docker logs --tail=100 app
```

### View Database Logs

```powershell
docker compose --env-file .env.docker logs --tail=100 db
```

### Open Application Container Shell

```powershell
docker compose --env-file .env.docker exec app bash
```

### Restart Application Container

```powershell
docker compose --env-file .env.docker restart app
```

### Stop Containers

```powershell
docker compose --env-file .env.docker stop
```

### Start Existing Containers

```powershell
docker compose --env-file .env.docker start
```

### Remove Containers While Preserving Named Volumes

```powershell
docker compose --env-file .env.docker down
```

Docker volumes containing required database information shall not be removed during ordinary development operations.

---

## 13. Database Initialization and Persistence

The MariaDB initialization script is maintained at:

```text
docker/database/init.sh
```

The initialization script creates:

- resolvedesk_dev
- resolvedesk_test
- resolvedesk_dev_user
- resolvedesk_test_user

Initialization scripts normally execute when the database data directory is initialized for the first time.

Restarting an existing database container does not repeat initial database account creation.

Database account changes shall use controlled administration procedures.

### Important Data Safety Rule

The following command removes project-associated named volumes and may permanently remove local database data:

```powershell
docker compose --env-file .env.docker down -v
```

This command shall not be used during normal local development.

Its current use in GitHub Actions is restricted to disposable CI infrastructure.

Other Docker projects, database containers and storage volumes shall not be modified by ResolveDesk maintenance operations.

---

## 14. Database Migration Strategy

Database schema changes shall use version-controlled CodeIgniter migrations.

### Review Migration Status

```powershell
docker compose --env-file .env.docker exec app php spark migrate:status
```

### Execute Application Migrations

After verifying the intended database target:

```powershell
docker compose --env-file .env.docker exec app php spark migrate
```

Package-specific migrations shall follow the requirements of the installed package.

For CodeIgniter Shield, migration namespace behavior shall be verified during authentication implementation.

### Migration Rules

- Review every migration before deployment.
- Verify the database target.
- Test migrations in an isolated database.
- Maintain migration dependencies.
- Preserve existing business records.
- Back up production data before risky schema changes.
- Verify migration results.
- Document migration recovery procedures.

MariaDB DDL operations may implicitly commit transactions.

A failed schema migration shall not be assumed to support complete transactional rollback.

Destructive migration refresh or reset commands shall never be used casually against development or production databases.

---

## 15. Database Seeder Strategy

Seeders shall be introduced alongside business modules.

Proposed seeder categories:

- Permission catalog.
- Platform administration.
- Default role templates.
- Development organization fixtures.
- Testing fixtures.
- Example ticket categories.

Production seeders shall not introduce predictable credentials or demonstration business records.

Development and testing seeders shall explicitly reject production execution.

Reference-data seeders should be safely repeatable.

---

## 16. Quality Verification

### Execute Automated Tests

```powershell
docker compose --env-file .env.docker run --rm test composer test
```

### Execute Static Analysis

```powershell
docker compose --env-file .env.docker run --rm test composer analyse
```

### Verify Coding Standards

```powershell
docker compose --env-file .env.docker run --rm test composer lint
```

### Generate Coverage Reports

```powershell
docker compose --env-file .env.docker run --rm test composer coverage
```

### Execute Complete Quality Gate

```powershell
docker compose --env-file .env.docker run --rm test composer quality
```

Quality verification shall be completed before releasing application changes.

---

## 17. Continuous Integration

The CI workflow is maintained at:

```text
.github/workflows/ci.yml
```

### 17.1 Workflow Triggers

- Push to main.
- Pull requests targeting main.
- Manual workflow execution.

### 17.2 CI Pipeline

1. Checkout source code.
2. Generate temporary database credentials.
3. Prepare environment files.
4. Validate Docker Compose.
5. Build and start required containers.
6. Install Composer dependencies.
7. Validate Composer configuration.
8. Execute coding standards checks.
9. Execute static analysis.
10. Execute automated tests.
11. Generate code coverage.
12. Clean up temporary infrastructure.

### 17.3 CI Security

- Use minimum repository permissions.
- Generate temporary credentials.
- Mask credentials in logs.
- Avoid production secrets.
- Use isolated database volumes.
- Clean up disposable infrastructure.

### 17.4 Current CI Status

The initial GitHub Actions workflow has completed successfully.

Automatic push and manual workflow triggering have been observed.

CI artifact retention, mandatory status checks and dependency vulnerability scanning remain planned improvements.

---

## 18. Continuous Integration and Deployment Separation

Continuous Integration verifies software changes.

Continuous Deployment automatically releases verified changes into a deployment environment.

ResolveDesk currently implements Continuous Integration.

Automatic production deployment is not currently configured.

Production deployment shall initially require an explicitly approved release and a controlled manual deployment procedure.

---

## 19. Git Release Strategy

Proposed branch structure:

| Branch     | Purpose                      |
| ---------- | ---------------------------- |
| main       | Verified application source  |
| feature/\* | New functionality            |
| fix/\*     | Defect corrections           |
| docs/\*    | Documentation changes        |
| release/\* | Optional release preparation |

Feature branches should be used for upcoming business modules.

Changes should be reviewed through pull requests before merging into main.

Branch protection shall be configured where repository capabilities permit.

### Semantic Versioning

Proposed release format:

```text
MAJOR.MINOR.PATCH
```

Examples:

```text
v0.1.0
v0.2.0
v1.0.0
```

Version 1.0.0 shall represent an accepted stable application release rather than the completion of infrastructure setup alone.

---

## 20. Production Hosting Requirements

The selected cPanel hosting environment shall provide:

- Compatible PHP runtime.
- Required PHP extensions.
- Compatible MariaDB or separately validated MySQL database.
- HTTPS support.
- Configurable document root.
- Private application file storage.
- Composer dependency installation or a compatible release build process.
- Scheduled cron execution.
- SMTP connectivity.
- Sufficient database and filesystem privileges.
- Backup and restoration capability.
- Appropriate resource limits.

Hosting capabilities shall be verified before production deployment is approved.

A cPanel hosting account shall not automatically be assumed to support Docker, permanent background workers or every required database feature.

---

## 21. Proposed Production Architecture

```text
Internet
    |
HTTPS
    |
cPanel Web Server
    |
ResolveDesk public/
    |
CodeIgniter Application
    |
Production Database

Cron Scheduler
    |
Spark Commands
    |
Outbox / SLA Processing
    |
SMTP Provider
```

Application configuration, private files, dependencies and logs shall remain outside the publicly accessible document root.

Production background processing shall initially use scheduled commands rather than requiring permanent queue workers.

---

## 22. Production Directory Structure

Example hosting layout:

```text
/home/CPANEL_USER/
└── resolvedesk/
    ├── app/
    ├── public/
    ├── vendor/
    ├── writable/
    ├── .env
    ├── composer.json
    ├── composer.lock
    └── spark
```

The application domain or subdomain document root shall point to:

```text
/home/CPANEL_USER/resolvedesk/public
```

CPANEL_USER is a placeholder.

The actual layout shall be adapted to hosting restrictions.

If the hosting provider does not permit an appropriate public-only document root, an alternative secure directory layout shall be designed and verified before deployment.

The entire application directory shall not be exposed publicly.

---

## 23. Production Environment Configuration

Example configuration:

```ini
CI_ENVIRONMENT = production

app.baseURL = 'https://YOUR_DOMAIN/'
app.forceGlobalSecureRequests = true

database.default.hostname = localhost
database.default.database = 'CPANEL_DATABASE'
database.default.username = 'CPANEL_DB_USER'
database.default.password = 'REPLACE_WITH_PRIVATE_PASSWORD'
database.default.DBDriver = MySQLi
database.default.port = 3306
database.default.DBDebug = false
```

All example values are placeholders.

The hosting provider may require account-prefixed database and user names.

Production configuration shall additionally include:

- Secure session settings.
- Application logging configuration.
- SMTP configuration.
- Required application encryption settings.
- Private file storage configuration.
- Security header configuration.

Development and testing credentials shall not be copied into the production environment.

---

## 24. Production Database Setup

The database shall be created using the hosting provider's approved administration interface.

Proposed procedure:

1. Create the production database.
2. Create a dedicated database user.
3. Assign required privileges.
4. Configure the private application environment.
5. Verify database connectivity.
6. Verify database version and capabilities.
7. Apply reviewed migrations.
8. Execute authorized reference-data seeders.
9. Verify database constraints and application health.

The production application shall not use a root database account.

Separate migration and runtime database privileges should be considered where supported.

---

## 25. Production Release Preparation

Before deploying a release:

1. Identify the approved Git commit or release tag.
2. Verify successful CI execution.
3. Review configuration changes.
4. Review database migrations.
5. Verify dependency security status.
6. Prepare a compatible production dependency installation.
7. Exclude local environment secrets.
8. Exclude testing artifacts.
9. Exclude development tools.
10. Document deployment and recovery steps.

A release artifact shall be traceable to its source commit.

Production dependency requirements shall be checked against the actual hosting runtime.

---

## 26. Production Dependency Installation

Where compatible Composer and SSH access are available, the proposed production command is:

```bash
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
```

Verify production platform requirements:

```bash
composer check-platform-reqs --no-dev
```

If Composer is unavailable on the hosting environment, production dependencies may be prepared in a compatible build environment and deployed as part of the approved release artifact.

Platform requirement verification shall not be bypassed merely to force an incompatible installation.

Composer update shall not be executed as an ordinary production deployment step.

---

## 27. Production Deployment Procedure

### Phase 1 — Pre-Deployment

- Verify the release and CI status.
- Confirm hosting compatibility.
- Back up the existing database.
- Back up private uploaded files.
- Preserve the existing environment configuration.
- Review migration requirements.
- Prepare the previous known-good application release.

### Phase 2 — Deployment

- Enable an approved maintenance procedure when necessary.
- Deploy the reviewed application release.
- Preserve private configuration and runtime data.
- Install or deploy production dependencies.
- Verify filesystem permissions.
- Apply approved database migrations.
- Execute required reference-data seeders.
- Clear relevant application caches safely.

### Phase 3 — Verification

- Verify HTTPS.
- Verify application availability.
- Verify database connectivity.
- Verify authentication.
- Verify organization-level authorization.
- Verify private file access.
- Verify email configuration.
- Verify scheduled commands.
- Review application logs.

### Phase 4 — Release Completion

- Disable maintenance mode if enabled.
- Record deployment time.
- Record release version and Git commit.
- Record migration results.
- Monitor application errors.
- Preserve the deployment record.

This procedure shall be tested in a suitable staging environment before production adoption.

---

## 28. File and Directory Permissions

Production permissions shall follow least-privilege principles.

The application shall have required write access to appropriate writable directories.

Application source files and environment configuration shall not be unnecessarily writable by other users.

Sensitive directories include:

```text
writable/cache/
writable/logs/
writable/session/
writable/uploads/
```

World-writable permission settings shall not be used as a general solution to deployment errors.

Exact permissions shall depend on the hosting provider's execution model and file ownership configuration.

---

## 29. Private File Storage

Ticket attachments shall be stored outside the public document root.

Proposed storage path:

```text
writable/uploads/tickets/
```

Production deployment shall preserve existing uploaded files.

Release updates shall not overwrite or delete customer attachments.

Attachment backups shall be coordinated with database backups to preserve metadata consistency.

Direct public URLs shall not bypass attachment authorization.

---

## 30. Email Configuration

ResolveDesk shall support SMTP-based email delivery.

Email responsibilities include:

- Password recovery.
- Organization invitations.
- Ticket assignment notifications.
- Ticket status notifications.
- SLA breach alerts.

SMTP credentials shall be stored in protected environment configuration.

Production email configuration shall verify:

- SMTP connectivity.
- Authentication.
- Encryption settings.
- Authorized sender identity.
- Delivery behavior.
- Error handling.

Automated development and testing environments shall not send real customer emails.

Sensitive information shall not be included unnecessarily in email messages.

---

## 31. Background Processing and Cron

Production background operations shall initially use CodeIgniter Spark commands executed by cron.

Proposed commands:

```bash
php spark outbox:process
php spark sla:monitor
```

Proposed initial schedule:

| Job                   | Frequency                       |
| --------------------- | ------------------------------- |
| Outbox processing     | Every minute                    |
| SLA monitoring        | Every five minutes              |
| Approved data cleanup | Daily                           |
| Backup verification   | According to operational policy |

These commands have not yet been implemented.

The schedule shall be enabled only after the corresponding functionality is implemented and tested.

Example future cron entry:

```cron
* * * * * cd /home/CPANEL_USER/resolvedesk && /PATH/TO/PHP spark outbox:process
```

The actual PHP executable path shall be obtained from the hosting environment.

Background commands shall implement:

- Safe concurrent execution.
- Atomic event claiming.
- Bounded processing.
- Controlled retries.
- Failure logging.
- Recovery from expired processing claims.

Hosting-specific cron frequency and runtime limits shall be verified.

---

## 32. Backup Strategy

Production backups shall include:

- Database records.
- Private uploaded files.
- Required environment configuration.
- Necessary encryption material.
- Deployment and recovery documentation.

Backup requirements:

- Restricted access.
- Secure storage.
- Appropriate encryption.
- Defined retention.
- Failure monitoring.
- Periodic restoration testing.
- Independent recovery access.

Proposed initial backup frequency: daily.

A successful backup operation shall not be considered sufficient proof that recovery is possible.

Recovery shall be verified through controlled restoration tests.

---

## 33. Disaster Recovery

### Recovery Point Objective

Proposed RPO: 24 hours.

This represents the maximum targeted data loss measured in time.

### Recovery Time Objective

Proposed RTO: 4 hours.

This represents the targeted time to restore acceptable application operation.

These targets require verification against hosting capabilities and actual backup restoration measurements.

### Recovery Procedure

1. Identify the failure.
2. Assess affected systems and data.
3. Prevent further damage.
4. Select a verified recovery point.
5. Prepare an isolated recovery environment.
6. Restore the database and private files.
7. Restore required configuration.
8. Verify application and tenant integrity.
9. Restore service.
10. Document the incident.

---

## 34. Deployment Rollback Strategy

Rollback procedures shall distinguish application code changes from database schema changes.

### Application Rollback

Restore the previous compatible application release and its required dependencies.

### Database Recovery

Database recovery shall be evaluated separately.

A code rollback shall not be assumed compatible with an already modified database schema.

Possible recovery approaches include:

- Backward-compatible schema changes.
- Tested corrective migrations.
- Approved database restoration.
- Controlled data reconciliation.

Production data written after deployment shall be considered before restoring an earlier database backup.

Automatic database rollback shall not be used without assessing potential data loss.

---

## 35. Application Monitoring

Operational monitoring shall cover:

- HTTP availability.
- Application error rates.
- Database connectivity.
- Disk utilization.
- PHP resource usage where available.
- Failed authentication activity.
- Outbox processing failures.
- SLA monitoring failures.
- Backup status.
- Cron execution status.

A proposed future health endpoint shall provide minimal application health information without exposing sensitive infrastructure details.

Monitoring tools shall be selected according to hosting capabilities.

---

## 36. Logging Strategy

CodeIgniter application logs shall be maintained in protected storage.

Default application log directory:

```text
writable/logs/
```

Logs may include:

- Request correlation identifier.
- Application errors.
- Database operation failures.
- Background task results.
- Security events.
- Notification delivery failures.

Logs shall not contain passwords, access tokens, session identifiers or other reusable authentication credentials.

Production log retention and rotation shall be configured.

Access to logs shall be restricted to authorized maintainers.

---

## 37. Production Security Checklist

Before accepting a production release:

- HTTPS is enabled.
- Production environment mode is configured.
- Public-only document root is verified.
- Debug information is disabled.
- Xdebug is disabled.
- Development dependencies are excluded.
- Private configuration is protected.
- Database credentials are restricted.
- Secure session configuration is verified.
- Security headers are configured.
- Unauthorized tenant access is rejected.
- Direct private file access is rejected.
- Email configuration is protected.
- Cron execution is restricted.
- Backups are configured.
- Restoration procedures are verified.
- Known critical security findings are resolved.

A successful deployment shall not be treated as a complete security assessment.

---

## 38. Post-Deployment Smoke Testing

Smoke tests shall verify critical functionality without destructive operations.

| Check                  | Expected Result               |
| ---------------------- | ----------------------------- |
| Application homepage   | Available                     |
| HTTPS                  | Valid                         |
| Database connectivity  | Successful                    |
| Authentication         | Expected behavior             |
| Unauthorized access    | Rejected                      |
| Organization selection | Authorized organizations only |
| Ticket listing         | Correct authorized data       |
| Private attachments    | Authorization required        |
| Sensitive files        | Public access rejected        |
| Application logs       | No unexpected critical errors |
| Background tasks       | Expected execution            |

Only implemented functionality shall be included in the applicable release smoke-test checklist.

Production verification shall use approved test identities and shall not create unnecessary real business records.

---

## 39. Troubleshooting

### 39.1 Application Container Not Running

Inspect service status:

```powershell
docker compose --env-file .env.docker ps -a
```

Inspect application logs:

```powershell
docker compose --env-file .env.docker logs --tail=100 app
```

### 39.2 Database Connection Failure

Verify:

- Database service status.
- Database health checks.
- Hostname.
- Port configuration.
- Database name.
- Database credentials.
- Existing user privileges.

Do not remove the database volume as the first troubleshooting step.

### 39.3 Dependency Installation Failure

Verify:

```powershell
docker compose --env-file .env.docker exec app composer validate
```

```powershell
docker compose --env-file .env.docker exec app composer check-platform-reqs
```

### 39.4 Apache Configuration Failure

```powershell
docker compose --env-file .env.docker exec app apache2ctl configtest
```

Verify the application virtual host and document root.

### 39.5 Permission Failure

Inspect file ownership and required application write permissions.

Do not use unrestricted filesystem permissions without identifying the underlying cause.

### 39.6 CI Failure

- Open the failed GitHub Actions run.
- Identify the first failed step.
- Review the relevant logs.
- Reproduce the issue locally where practical.
- Correct the underlying issue.
- Execute local quality checks.
- Commit and push the correction.

### 39.7 Port Conflict

Check whether another local service uses the required port.

Resolve conflicts without stopping or modifying unrelated application infrastructure.

---

## 40. Operational Maintenance Schedule

| Activity                        | Proposed Frequency        |
| ------------------------------- | ------------------------- |
| Application error review        | Daily                     |
| Failed background task review   | Daily                     |
| Database backup                 | Daily                     |
| Dependency vulnerability review | Weekly                    |
| Resource utilization review     | Weekly                    |
| Backup restoration test         | Monthly                   |
| Security configuration review   | Monthly                   |
| Performance review              | Periodically              |
| Recovery procedure review       | After significant changes |

The final schedule shall depend on operational requirements and hosting capabilities.

---

## 41. Deployment Acceptance Criteria

A release shall be considered deployment-ready when:

- Required application functionality is complete.
- Automated quality checks pass.
- Relevant security tests pass.
- The intended release is identified.
- Hosting compatibility is verified.
- Environment configuration is validated.
- Database migrations are reviewed.
- Required backups are available.
- A recovery procedure is documented.
- Production smoke tests pass.
- Monitoring and operational responsibilities are established.
- Remaining risks are documented.

---

## 42. Current Deployment Status

### Verified

- Docker development environment.
- Apache public document root.
- PHP and Composer runtime.
- MariaDB development and testing databases.
- Database credential isolation.
- Local HTTP access.
- Initial automated tests.
- PHPStan analysis.
- PSR-12 verification.
- Code coverage generation.
- GitHub repository.
- Successful GitHub Actions CI execution.

### Planned

- Staging environment.
- Production cPanel deployment.
- Production database migrations.
- Production SMTP configuration.
- Production cron processing.
- Production monitoring.
- Scheduled backups.
- Disaster recovery verification.
- Release automation.
- Continuous deployment.

---

## 43. Outstanding Decisions

- Production domain name.
- Hosting provider runtime capabilities.
- Available PHP version and extensions.
- SSH and Composer access.
- Document root restrictions.
- Production database version.
- Migration privilege requirements.
- Cron execution limits.
- SMTP provider.
- Backup retention.
- Release artifact strategy.
- Deployment rollback mechanism.
- Monitoring solution.
- Production availability targets.

These decisions shall be finalized before the first public production release.

---

## 44. References

- CodeIgniter User Guide: https://codeigniter.com/user_guide/
- Docker Documentation: https://docs.docker.com/
- Composer Documentation: https://getcomposer.org/doc/
- MariaDB Documentation: https://mariadb.com/docs/server/
- GitHub Actions Documentation: https://docs.github.com/en/actions
- cPanel Documentation: https://docs.cpanel.net/

---

## 45. Revision History

| Version | Date             | Description                                                                                                    |
| ------- | ---------------- | -------------------------------------------------------------------------------------------------------------- |
| 1.0     | 13 December 2026 | Initial local setup, CI, production deployment, backup, recovery, monitoring and operational maintenance guide |

**End of Document**
