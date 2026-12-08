# STAR MALL Yaoundé: website, retailer portal and back office

The digital platform for STAR MALL, Nouvelle Route Bastos, Yaoundé. It has three parts:

- **Public site** (`/fr`, `/en`): bilingual, French by default, with localized URLs (`/fr/boutiques` ↔ `/en/stores`, `/fr/evenements` ↔ `/en/events`). It covers the homepage, store directory and profiles, promotions, events, dining, the visit page, about, contact, legal pages and the newsletter, plus the STAR Assistant.
- **Retailer portal** (`/portail-commercant`, sign-in at `/connexion` or `/business/login`). Each store manages its own profile, promotions, products, events, announcements, enquiries, statistics and team. A store only ever sees its own data.
- **Back office** (`/admin`): tenants, categories, promotion approval and placements, homepage curation, events, product moderation, media, site content, newsletter, users and roles, the audit log and configuration.

Stack: Next.js (App Router, server components and server actions), TypeScript, SQLite through Node's built-in `node:sqlite`, and Zod. There is no UI framework and no ORM. The only AI dependency is the official Anthropic SDK, called from the server only.

## Quick start

Requires Node.js 22.13 or later.

```bash
npm install
cp .env.example .env.local          # then edit as needed
npm run seed -- --demo              # categories, 11 tenants, settings, demo accounts and content
npm run dev                         # http://localhost:3000
```

The demo seed creates these accounts, all with the password `StarMall-Demo-2026`. They are for local or staging use only.

| Email | Role |
| --- | --- |
| admin@starmall.test | Super administrator |
| mall@starmall.test | Mall administrator |
| marketing@starmall.test | Marketing manager |
| editor@starmall.test | Content editor |
| spar@starmall.test, defacto@starmall.test, lg@starmall.test, kayser@starmall.test | Store owners |

## Scripts

| Command | What it does |
| --- | --- |
| `npm run dev` | Development server |
| `npm run build` then `npm start` | Production build and server |
| `npm run seed` | Production seed: categories, the 11 initial tenants, default settings, a super admin from `SEED_ADMIN_EMAIL` / `SEED_ADMIN_PASSWORD` |
| `npm run seed -- --demo` | Adds demo accounts, promotions, events and products |
| `npm run seed -- --reset` | Deletes the database file first |
| `npm run typecheck` | TypeScript check |
| `npm test` | Unit tests (permissions, tenant isolation, workflows) |
| `npm run test:e2e` | Browser acceptance journeys against a running, demo-seeded server (see `tests/e2e/journeys.mjs`) |

## Documentation

- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md): structure, data model, security model, workflows, the assistant, SEO.
- [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md): environment variables, migrations, storage, authentication, AI configuration, first admin, onboarding retailers, going to production.

## Content rules

The seed and the code do not invent store addresses, phone numbers, opening hours, floor positions or product inventories. Each of these appears on the site only after the mall or the retailer enters it. A store's location appears only once an administrator marks it as verified. Mall-level facts (address, main phone number, hours) are editable in **Admin → Contenu**.
