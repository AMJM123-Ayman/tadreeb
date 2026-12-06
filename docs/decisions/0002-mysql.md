# 0002. MySQL 8.4

Date: 2026-12-06. Status: accepted.

## Context

Institutes like the ones this is built for host on shared or cPanel servers, where MySQL or MariaDB is what is offered. Two features depend on real row locks: no double booking of a room or trainer, and voucher numbers that never repeat.

## Decision

MySQL 8.4 with InnoDB. Locally it runs in Docker (`docker-compose.yml`, port 3307). The tests run against a separate MySQL database, not SQLite, so the locking code is tested on the engine it runs on.

## Consequences

- `SELECT ... FOR UPDATE` and transactions behave as they will in production.
- The test suite needs the Docker container running.
- The SQL is plain InnoDB SQL. MariaDB 10.6 and later should behave the same, but the tests have only been run on MySQL 8.4.
