# Workspace

## Overview

pnpm workspace monorepo using TypeScript. Each package manages its own dependencies.

## Stack

- **Monorepo tool**: pnpm workspaces
- **Node.js version**: 24
- **Package manager**: pnpm
- **TypeScript version**: 5.9
- **API framework**: Express 5
- **Database**: PostgreSQL + Drizzle ORM
- **Validation**: Zod (`zod/v4`), `drizzle-zod`
- **API codegen**: Orval (from OpenAPI spec)
- **Build**: esbuild (CJS bundle)

## Key Commands

- `pnpm run typecheck` — full typecheck across all packages
- `pnpm run build` — typecheck + build all packages
- `pnpm --filter @workspace/api-spec run codegen` — regenerate API hooks and Zod schemas from OpenAPI spec
- `pnpm --filter @workspace/db run push` — push DB schema changes (dev only)
- `pnpm --filter @workspace/api-server run dev` — run API server locally

See the `pnpm-workspace` skill for workspace structure, TypeScript setup, and package details.

## Artifacts

### Complaint Management System (`artifacts/complaint-system/`)

- Pure PHP 8.2 + MySQL 8.0 app — no Node/React/frameworks
- Served via PHP built-in server on port 3000
- MySQL runs on port 3307 with socket at `/tmp/mysql_complaint.sock`
- MySQL data dir: `/home/runner/mysql-data`
- Start script: `artifacts/complaint-system/start.sh`
- Demo admin: `admin@example.com` / `password`

**Files:**
- `db.php` — PDO database connection
- `schema.sql` — DB schema + seed data
- `index.php` — redirect by role
- `login.php` / `register.php` / `logout.php` — auth
- `user_dashboard.php` — user complaint list + stats
- `submit_complaint.php` — submit new complaint with image upload
- `admin_dashboard.php` — admin view with filters and update modal
- `update_status.php` — admin POST to update status/remark
- `assets/style.css` — all styles
- `assets/app.js` — modal helpers, image preview
- `uploads/` — uploaded complaint images
