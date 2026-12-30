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

### Assistant, templates and copies
- **Assistant** that turns a client request into a first draft: sections, items and questions to ask. It only uses prices the client mentioned, and the owner reviews everything
- **Templates** from your own proposals, plus ready-made ones in English and Arabic
- **Duplicate** any proposal

### Pricing
- 15 currencies, tax, discounts and decimal quantities
- Dashboard totals are kept separate per currency

### Secure client review
- Each proposal has a unique **tokenized public link** (`/p/{token}`)
- Clients can **accept or reject** the proposal directly from the link, with their name or a reason
- Client page, PDF and email in **English or Arabic** (right to left)
- Tokens can be **regenerated** to revoke old links
- Drafts stay private, and expired proposals can no longer be answered
- An answer only counts for the exact content and prices the client was shown
- Answered proposals are **locked** until the owner explicitly reopens them

### Delivery and follow-up
- **Send by email** straight from the app, or prepare the message for Gmail
- **Notifications** when a client opens, accepts or rejects a proposal
- Proposals without content, with an invalid discount or past their date cannot be sent
- Answers given by phone or chat can be recorded by the owner
- **Follow-up tracking**: mark proposals as followed up, **snooze** follow-ups to get an email reminder, and keep **follow-up notes**

### Workspace
- **Clients** management, where removed clients and proposals are **archived** and can be restored
- **Dashboard**
- Global **search**
- **Workspace settings**: logo, brand name, colors, contact details and footer on client pages and PDFs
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
| Proposals | `/proposals` (resource), `preview`, `send`, `send-screen`, `delivery-center`, `pdf`, `pdf/view`, `regenerate-token`, `send-email`, `decision`, `reopen`, `restore` |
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
php artisan storage:link
php artisan serve
```

New accounts have to verify their email address. With the default `MAIL_MAILER=log`, the verification link is written to `storage/logs/laravel.log`.

Platform settings are limited to admins. Give an existing account access with:

```bash
php artisan platform:admin you@example.com
```

Load demo data with `php artisan db:seed` (sign in with `test@example.com` / `password`). Use it in development only.

Run the tests with `php artisan test`. GitHub runs them on SQLite and MySQL for every push.

### Proposal assistant

Set `ASSISTANT_API_KEY` and `ASSISTANT_MODEL`, and `ASSISTANT_URL` for a provider other than OpenAI. Every provider with an OpenAI-compatible chat endpoint works. Without a key the assistant stays switched off and everything else works as usual.

### Email, notifications and reminders

Set the `MAIL_*` values in `.env` to deliver real emails, then add one cron entry. It sends the reminders and processes the queued notifications:

```
* * * * * cd /path/to/pitchflow && php artisan schedule:run >> /dev/null 2>&1
```

Set `QUEUE_VIA_SCHEDULER=false` when you run a permanent `queue:work` process instead. Behind a load balancer or proxy, configure Laravel's trusted proxies so that rate limits see the real visitor address.

---

## Development Approach

Pitchflow is developed with an **AI-assisted workflow**: AI coding assistants are used to accelerate implementation, while architecture decisions, code review and testing remain under my direct responsibility.

---

## Author

**Omar Abo Musallam**, Laravel Backend Developer, Gaza, Palestine
GitHub: [@omarmusallam](https://github.com/omarmusallam) · LinkedIn: [omar-musallam](https://www.linkedin.com/in/omar-musallam/)
