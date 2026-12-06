# PlaceBridge

> University placement and internship management for Northgate University.

`PHP 8.3` · `MySQL` · `Blade-style views` · `Composer`

---

## Overview

PlaceBridge runs the whole placement lifecycle for a university: students register and upload
credentials, companies post placement slots, supervisors review logbooks, and coordinators approve
placements and grade students — with the university's own UI identity.

## Features

- Student, supervisor, company and coordinator roles
- Placement application and approval workflow
- Logbook submission and supervisor review
- Grading and final placement reports
- Schema-versioned migrations

## Tech Stack

- PHP 8.3
- MySQL
- Blade-style views
- Composer

## Project Structure

```
placebridge/
├── app/` — controllers, services and models
├── `resources/` — views and assets
├── `migrations/` — versioned schema
├── `Northgate University UI/` — design source
```

## Getting Started

```bash
git clone https://github.com/codebyhweb/placebridge
```

```
cp .env.example .env  # fill database credentials
```

```
composer install
```

```
php migrations.php
```

## Configuration

Secrets are never committed. Copy `.env.example` to `.env` and supply your own values.

Requires PHP 8.3+ with PDO MySQL. Copy `.env.example` to `.env` before running.

## License

MIT — see [LICENSE](LICENSE).

---

Built by [CodeByHWeb](https://github.com/codebyhweb).
