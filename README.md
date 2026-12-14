# BizCore ERP

A multi-company business management platform for small and medium businesses. It covers sales, inventory, procurement, finance, HR and reporting, with **M-Pesa** payments built in.

![PHP](https://img.shields.io/badge/PHP_8.3-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel_13-FF2D20?logo=laravel&logoColor=white)
![Filament](https://img.shields.io/badge/Filament_5-FDAE4B?logoColor=black)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS_4-06B6D4?logo=tailwindcss&logoColor=white)
![Vite](https://img.shields.io/badge/Vite-646CFF?logo=vite&logoColor=white)

## Features

- **Multi-company tenancy.** Users can switch between companies, and each company's data is kept separate.
- **Sales & invoicing.** Sales, customers and PDF invoices, plus M-Pesa payment callbacks.
- **Inventory.** Products, categories, stock movements and low-stock protection.
- **Procurement.** Suppliers, purchase orders, goods received and supplier payments.
- **Finance.** Income and expense entries, finance categories, and automatic sync from payments.
- **HR.** Employees, departments, attendance and leave requests.
- **Access control.** Roles and permissions, two-factor authentication and an activity log.
- **Reports.** Charts (Chart.js) plus Excel and PDF exports.
- **Operations.** Scheduled database backups and mail diagnostics.

## Tech stack

| Layer | Tools |
|---|---|
| Backend | Laravel 13, PHP 8.3 |
| Admin panel | Filament 5 |
| Frontend | Blade, Tailwind CSS 4, Vite, Chart.js |
| Documents | DomPDF, Laravel Excel |
| Payments | Safaricom Daraja (M-Pesa) |

## Getting started

```bash
git clone https://github.com/25ELIJAH/BIZCORE.git && cd BIZCORE
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
composer run dev   # or: php artisan serve & npm run dev
```

For integrations, see [docs/MPESA_SETUP.md](docs/MPESA_SETUP.md) and [docs/EMAIL_SETUP.md](docs/EMAIL_SETUP.md).

---

**Built by [Elijah James](https://github.com/25ELIJAH)**, full-stack developer, Nairobi, Kenya · [Portfolio](https://elijahjamesportfloio.vercel.app) · elijahjames420@gmail.com
