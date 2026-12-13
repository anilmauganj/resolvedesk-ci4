#!/bin/bash

(
    set -euo pipefail

    : "${MARIADB_ROOT_PASSWORD:?Required}"
    : "${DB_DEV_PASSWORD:?Required}"
    : "${DB_TEST_PASSWORD:?Required}"

    # Validate generated passwords
    [[ "$DB_DEV_PASSWORD" =~ ^[a-f0-9]{32}$ ]]
    [[ "$DB_TEST_PASSWORD" =~ ^[a-f0-9]{32}$ ]]

    mariadb --protocol=socket \
        -u root \
        --password="${MARIADB_ROOT_PASSWORD}" <<SQL

CREATE DATABASE IF NOT EXISTS resolvedesk_dev
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

CREATE DATABASE IF NOT EXISTS resolvedesk_test
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'resolvedesk_dev_user'@'%'
IDENTIFIED BY '${DB_DEV_PASSWORD}';

CREATE USER IF NOT EXISTS 'resolvedesk_test_user'@'%'
IDENTIFIED BY '${DB_TEST_PASSWORD}';

GRANT ALL PRIVILEGES ON \`resolvedesk\\_dev\`.*
TO 'resolvedesk_dev_user'@'%';

GRANT ALL PRIVILEGES ON \`resolvedesk\\_test\`.*
TO 'resolvedesk_test_user'@'%';

SQL

    echo "ResolveDesk databases initialized successfully."
)