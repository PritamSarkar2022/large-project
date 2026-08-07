# GPT Marketplace - Deployment Guide for Hostinger Shared Hosting

## Prerequisites
- Hostinger Business Shared Hosting account
- PHP 8.2+ enabled
- MySQL database created
- Domain pointed to Hostinger

## Step 1: Database Setup

1. Create a MySQL database in Hostinger hPanel
2. Create a database user with full privileges
3. Note down: Database name, username, password, host (usually `127.0.0.1`)

## Step 2: Upload Files

### Option A: Via File Manager
1. Zip the entire project folder
2. Upload to `public_html` directory
3. Extract the zip file

### Option B: Via FTP
1. Connect using FileZilla or similar
2. Upload all files to `public_html`

## Step 3: Configure .htaccess

The `.htaccess` file is already included. Ensure it's in the root directory (`public_html`).

This file:
- Routes all traffic through Laravel's front controller
- Enables gzip compression
- Sets security headers
- Configures browser caching
- Sets PHP limits for shared hosting

## Step 4: Environment Configuration

1. Copy `.env.example` to `.env`:
```bash
cp .env.example .env
```

2. Edit `.env` with your settings:
```env
APP_NAME="GPT Marketplace"
APP_ENV=production
APP_KEY= # Will be generated
APP_DEBUG=false
APP_URL=https://yourdomain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=your_database_name
DB_USERNAME=your_database_user
DB_PASSWORD=your_secure_password
```

3. Generate application key:
```bash
php artisan key:generate
```

## Step 5: Set Folder Permissions

In Hostinger File Manager or via SSH:

```bash
chmod -R 755 storage
chmod -R 755 bootstrap/cache
chmod 644 .env
```

Or via hPanel > File Manager:
- Right-click `storage` folder > Permissions > 755
- Right-click `bootstrap/cache` folder > Permissions > 755

## Step 6: Run Migrations

```bash
php artisan migrate --force
```

This will create all database tables.

## Step 7: Install Dependencies

If composer is available on Hostinger:
```bash
composer install --optimize-autoloader --no-dev
```

If not, install locally and upload the `vendor` folder.

## Step 8: Setup Cron Job (CRITICAL)

In Hostinger hPanel:
1. Go to Advanced > Cron Jobs
2. Add new cron job:

**Command:**
```bash
/usr/bin/php82 /home/uXXXXXXX/public_html/artisan schedule:run >> /dev/null 2>&1
```

**Frequency:** Every minute (`* * * * *`)

This enables:
- Crypto deposit processing
- Offerwall reward releases (30-day hold)
- Scheduled blog post publishing
- Sitemap generation
- Quality score updates
- Cache cleanup

## Step 9: Configure Payment Gateways

### Cryptomus (Free)
1. Register at cryptomus.com (free)
2. Get API key and Merchant ID
3. Update `.env`:
```env
CRYPTOMUS_API_KEY=your_key
CRYPTOMUS_MERCHANT_ID=your_id
```

### bKash (Bangladesh)
1. Apply for bKash merchant account
2. Get API credentials
3. Update `.env`:
```env
BKASH_APP_KEY=your_key
BKASH_APP_SECRET=your_secret
BKASH_USERNAME=your_username
BKASH_PASSWORD=your_password
```

### Crypto Wallets (Self-Hosted, Free)
1. Create wallet addresses for BTC, TRX, ETH
2. Update config/crypto.php or `.env`:
```env
BTC_WALLET_ADDRESS=your_btc_address
TRX_WALLET_ADDRESS=your_trx_address
ETH_WALLET_ADDRESS=your_eth_address
```

## Step 10: Setup Admin Account

After migrations, create admin user:

```bash
php artisan tinker
```

```php
$user = App\Models\User::create([
    'name' => 'Admin',
    'email' => 'admin@yourdomain.com',
    'password' => bcrypt('YourSecurePassword123!'),
    'username' => 'admin',
    'country' => 'BD',
    'registration_country' => 'BD',
]);

$role = Spatie\Permission\Models\Role::create(['name' => 'admin']);
$user->assignRole('admin');
```

## Step 11: Enable 2FA for Admin

Login as admin, go to Settings > Security, enable 2FA.
Scan QR code with Google Authenticator app.
Save recovery codes securely.

## Step 12: Configure Site Settings

In Admin Panel:
1. Go to Settings > General
2. Set site commission percentage (10-20%)
3. Set minimum withdrawal amount
4. Set affiliate commission percentage
5. Configure offerwall providers (CPX Research, BitLabs, Primewall)

## Step 13: Create Campaign Categories

In Admin Panel:
1. Go to Campaigns > Categories
2. Add categories with min/max prices
3. Example categories:
   - Data Entry ($0.01 - $5.00)
   - Social Media ($0.05 - $10.00)
   - Content Creation ($1.00 - $50.00)
   - Testing ($0.50 - $20.00)

## Step 14: Test Everything

1. **User Registration**: Test signup and email verification
2. **Deposits**: Test crypto and bKash deposits
3. **PTC Ads**: Create ad, view as worker, verify anti-cheat
4. **Tasks**: Create task, submit, approve/reject
5. **Withdrawals**: Request withdrawal, process as admin
6. **2FA**: Test login with 2FA enabled
7. **Geolocation**: Test from different IP (use VPN)

## Troubleshooting

### 500 Error
- Check `storage/logs/laravel.log`
- Ensure `.env` has correct database credentials
- Verify file permissions

### Migration Errors
- Ensure MySQL version is 5.7+ or 8.0+
- Check database user has CREATE, ALTER privileges

### Cron Not Running
- Verify PHP path: `/usr/bin/php82` (check with Hostinger support)
- Ensure absolute path to artisan file
- Check cron logs in hPanel

### Images Not Uploading
- Verify `storage/app/public` is writable
- Run: `php artisan storage:link`
- Check PHP upload limits in `.htaccess`

## Performance Optimization

### Enable Caching (Run after deployment)
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Clear Cache (When making changes)
```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

## Security Checklist

- [ ] APP_DEBUG=false in .env
- [ ] HTTPS enabled (SSL certificate)
- [ ] Strong database password
- [ ] Admin 2FA enabled
- [ ] Regular backups configured
- [ ] .env file not accessible via web
- [ ] Directory browsing disabled

## Maintenance Mode

To enable maintenance mode:
```bash
php artisan down
```

To disable:
```bash
php artisan up
```

## Support

For issues:
1. Check Laravel logs: `storage/logs/laravel.log`
2. Review Hostinger error logs in hPanel
3. Contact Hostinger support for server-level issues

---

**Important Notes:**

1. **No WebSockets**: This platform uses AJAX polling for real-time features (compatible with shared hosting)
2. **File Uploads**: Limited to 64MB (adjustable in .htaccess)
3. **Execution Time**: Set to 300 seconds for long operations
4. **Memory Limit**: 256MB for optimal performance
5. **All APIs are FREE**: No paid subscriptions required

## Post-Deployment Commands Reference

```bash
# Generate sitemap manually
php artisan schedule:run --force

# Process pending deposits
php artisan tinker
>>> app(App\Services\CryptoPaymentService::class)->processPendingDeposits()

# Clear all caches
php artisan optimize:clear

# Regenerate autoload
composer dump-autoload --optimize
```
