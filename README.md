# Pitchflow – Proposal Management for Freelancers and Agencies

**Pitchflow** is a SaaS application that helps freelancers and small agencies **build, send, track and follow up on client proposals** from one workspace. Clients review proposals through a secure public link and can accept or reject them online, without creating an account.

Built with **Laravel 12** · Status: **in active development**

---

## The Problem

Freelancers often write proposals in documents, send them by email, and lose track of which client has seen them, which ones need a follow-up, and which have been accepted. Pitchflow turns this into a clear, trackable workflow.

---

## Key Features

### Proposal builder
- Create proposals with structured **sections** (scope, timeline, terms…) and **line items** (pricing)
- Preview proposals before sending
- Export to **PDF** (download or view in the browser), with support for **Arabic** and mixed Arabic/English content

### Secure client review
- Each proposal has a unique **tokenized public link** (`/p/{token}`)
- Clients can **accept or reject** the proposal directly from the link
- Tokens can be **regenerated** to revoke old links
- Drafts stay private, and expired proposals can no longer be answered
- An answer only counts for the exact content and prices the client was shown
- Answered proposals are **locked** until the owner explicitly reopens them

### Delivery and follow-up
- **Send screen** and **delivery center** to prepare and track proposal delivery
- **Email draft preparation** for sending proposals
- **Follow-up tracking**: mark proposals as followed up, **snooze** follow-ups and keep **follow-up notes**

### Workspace
- **Clients** management (full CRUD)
- **Dashboard**
- Global **search**
- **Workspace settings**: brand name, colors, contact details and footer on client pages and PDFs
- **Platform settings**, available to platform admins only
- User profile management, authentication and **email verification** (Laravel Breeze)

---

## Tech Stack

| Layer | Technologies |
|---|---|
| Backend | PHP 8.2, Laravel 12 |
| Authentication | Laravel Breeze (with email verification) |
| PDF generation | barryvdh/laravel-dompdf |
| Frontend | Blade, Tailwind CSS, Vite |
| Database | MySQL |
| Testing & quality | PHPUnit 11, Laravel Pint |

---

## Main Routes

| Area | Routes |
|---|---|
| Public review | `GET /p/{token}`, `POST /p/{token}/accept`, `POST /p/{token}/reject` |
| Proposals | `/proposals` (resource), `preview`, `send`, `send-screen`, `delivery-center`, `pdf`, `pdf/view`, `regenerate-token`, `reopen` |
| Follow-up | `follow-up`, `snooze-follow-up`, `follow-up-note` |
| Content | `/proposals/{proposal}/sections`, `/proposals/{proposal}/items` |
| Workspace | `/clients`, `/dashboard`, `/search`, `/workspace-settings`, `/platform-settings` |

---

## Getting Started

```bash
git clone https://github.com/omarmusallam/pitchflow.git
cd pitchflow
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

New accounts have to verify their email address. With the default `MAIL_MAILER=log`, the verification link is written to `storage/logs/laravel.log`.

Platform settings are limited to admins. Give an existing account access with:

```bash
php artisan platform:admin you@example.com
```

Run the tests with `php artisan test`.

---

## Development Approach

Pitchflow is developed with an **AI-assisted workflow**: AI coding assistants are used to accelerate implementation, while architecture decisions, code review and testing remain under my direct responsibility.

---

## Author

**Omar Abo Musallam**, Laravel Backend Developer, Gaza, Palestine
GitHub: [@omarmusallam](https://github.com/omarmusallam) · LinkedIn: [omar-musallam](https://www.linkedin.com/in/omar-musallam/)
