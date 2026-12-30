# EVERMORE

A peer-to-peer secondhand goods marketplace for buying and selling pre-owned products in Bangladesh.

## Project Information

- Course: CSE470 — Software Engineering
- Section: 06
- Faculty: Nazmus Sakib Ahmed (SKIB)
- Architecture: Model-View-Controller (MVC)

## Technology Stack

- Backend: PHP 8.2+ and Laravel 12
- Frontend: Blade, HTML, CSS and JavaScript
- Database: MariaDB (Local Development)
- Build Tool: Vite
- Version Control: Git and GitHub

## Team Members and Feature Allocation

| Member | Name | Assigned Features |
|---|---|---|
| Member 1 | Nowshin Kabir Sneha | F11–F15 |
| Member 2 | Ovishek Sikder Oleen | F6–F10 |
| Member 3 | Nusrat Tabassum Mim | F1–F5 |
| Member 4 | Farhan Kabir | F16–F20 |

## Local Installation

1. Clone the GitHub repository.
2. Run `composer install`.
3. Run `npm install`.
4. Copy `.env.example` to `.env`.
5. Run `php artisan key:generate`.
6. Start the database server.
7. Create a database named `evermore`.
8. Configure database credentials in `.env`.
9. Run `php artisan migrate`.
10. Run `php artisan db:seed --class=CategorySeeder` to add the product categories.
11. Run `php artisan storage:link` so uploaded photos are visible.
12. Run `npm run build`.
13. Run `php artisan serve`.

Windows PowerShell users may use `npm.cmd` instead of `npm` if script execution is restricted.

## Application URL

http://127.0.0.1:8000

## Testing

Run `php artisan test`.

## Development Status

- F1–F5 (marketplace, listings, condition disclosure, search, filters): implemented.
- F6–F10 (pricing, bidding, auctions, orders, sales): implemented.
- F11–F15 (availability status, courier requests, tracking, notifications, bulk listing): implemented.
- F16–F20 (free and low-cost listings, watchlist, seller profiles, feedback, reporting and moderation): implemented.

### Demo data

`php artisan db:seed --class=DemoSeeder` adds sample products, an auction, orders and a report for local demonstrations.
Accounts: `seller@demo.test`, `buyer@demo.test`, `buyer2@demo.test` and `moderator@demo.test`, all with the password `password`.

### Moderators

Moderators review reported listings at `/moderation`. Give an existing account this role with:

`php artisan moderator:add someone@example.com`

### Courier

No real courier API is connected. "Demo Courier" is simulated; "Other courier" takes a reference typed by the seller.
A courier can push updates to `POST /courier/webhook/{code}` with the header `X-Courier-Token`
(set `COURIER_WEBHOOK_SECRET` in `.env`) and the fields `reference`, `status` and optional `note`.

### Auctions

Ended auctions are closed automatically when any page is opened. To close them on time without visitors, also run:

`php artisan schedule:work`

Dates are stored in UTC and shown in Bangladesh time.