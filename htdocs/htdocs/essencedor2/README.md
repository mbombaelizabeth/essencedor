# Essence d'Or — Deployment Guide
C2C Perfume & Jewellery Marketplace

---

## Requirements
- PHP 8.1+
- MySQL 5.7+ / MariaDB 10.4+
- Apache with mod_rewrite enabled
- PayFast merchant account (sandbox for testing)

---

## Setup Steps

### 1. Upload Files
Upload the entire `essencedor2/` folder to your web server's public directory (e.g. `public_html/essencedor2/`).

### 2. Create the Database
- Log into phpMyAdmin or your MySQL client
- Create a new database named `essencedor2` (or any name)
- Import `config/schema.sql`

### 3. Configure the Application
Edit `config/config.php`:

```php
// Site URL — no trailing slash
define('SITE_URL', 'https://yourdomain.co.za/essencedor2');

// Database credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'essencedor2');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');

// Admin access — ONLY this email can access /admin
define('ADMIN_EMAIL', 'your@email.com');

// PayFast credentials (live)
define('PF_MERCHANT_ID',  'your_merchant_id');
define('PF_MERCHANT_KEY', 'your_merchant_key');
define('PF_PASSPHRASE',   'your_passphrase');   // if set in PayFast dashboard
define('PF_URL',          'https://www.payfast.co.za/eng/process');
```

### 4. Update the Admin User Email
After importing the schema, update the Super Admin email in the database:
```sql
UPDATE users SET email = 'your@email.com' WHERE role_id = 1;
```
Or register a new account at `/pages/register.php`, then manually set `role_id = 1` in the database for that user.

### 5. PayFast ITN URL
In your PayFast merchant dashboard, set the Notify URL to:
```
https://yourdomain.co.za/essencedor2/api/transactions/payfast-itn.php
```

### 6. Disable Development Mode
In `config/config.php`, set:
```php
ini_set('display_errors', 0);
```

---

## Admin Access
The admin panel at `/admin/` is restricted to accounts where:
- `email` matches `ADMIN_EMAIL` (for super_admin role), OR
- Role is `admin` or `moderator`

Direct URL: `https://yourdomain.co.za/essencedor2/admin/`

---

## Default Demo Credentials (remove in production)
| Email | Role | Password |
|-------|------|----------|
| admin@essencedor.co.za | Super Admin | Password1! |
| naledi@mailtest.co.za  | Seller      | Password1! |
| zanele@mailtest.co.za  | Buyer       | Password1! |

**Note:** The demo password hashes in schema.sql are placeholders.
Run this to generate a correct hash, then update the table:
```php
echo password_hash('Password1!', PASSWORD_BCRYPT, ['cost'=>12]);
```

---

## PayFast Escrow Flow
1. Buyer clicks "Buy Now" → `api/transactions/initiate.php` creates a pending transaction
2. Buyer is redirected to PayFast payment page
3. On successful payment, PayFast sends ITN to `api/transactions/payfast-itn.php`
4. Transaction is moved to `escrow` status; listing is marked `sold`
5. Seller dispatches item; buyer receives it
6. Buyer clicks "Confirm Receipt" in dashboard → `api/transactions/confirm-receipt.php`
7. Transaction moves to `released`; seller payout is processed

---

## File Structure
```
essencedor2/
├── config/           Database config, schema
├── includes/         Shared PHP (auth, header, footer, card)
├── assets/           CSS, JS
├── pages/            Public pages (browse, listing, auth, etc.)
├── api/              PHP API endpoints
├── admin/            Admin panel (restricted)
│   ├── assets/       Admin CSS
│   ├── includes/     Admin header/footer
│   ├── pages/        Admin pages (users, listings, roles, etc.)
│   └── api/          Admin API endpoints
└── .htaccess         Apache configuration
```
