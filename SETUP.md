# Quick Setup Guide

## Prerequisites Check

Before starting, ensure you have:
- [ ] PHP 8.1+ installed (`php -v`)
- [ ] MySQL/MariaDB installed and running
- [ ] Composer installed (`composer --version`)

## Step-by-Step Setup

### 1. Install Dependencies
```bash
composer install
```

### 2. Configure Environment
```bash
# Copy .env.example to .env
cp .env.example .env

# Edit .env and set your database credentials
# database.default.hostname = localhost
# database.default.database = leadflow_db
# database.default.username = root
# database.default.password = your_password
```

### 3. Create Database
```bash
mysql -u root -p
```

Then run:
```sql
CREATE DATABASE leadflow_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE leadflow_db;
SOURCE db/schema.sql;
SOURCE db/seed.sql;
EXIT;
```

### 4. Set Permissions
```bash
chmod -R 755 writable
mkdir -p writable/uploads
chmod -R 755 writable/uploads
```

### 5. Start Server
```bash
php spark serve
```

Or:
```bash
php -S localhost:8080 -t public
```

### 6. Test the Application
- Open browser: http://localhost:8080
- Navigate to Upload page
- Upload `samples/sample_random1.csv`
- Follow the mapping → preview → upload flow

## Verification Checklist

- [ ] Composer dependencies installed
- [ ] .env file configured
- [ ] Database created and seeded
- [ ] Server starts without errors
- [ ] Can access http://localhost:8080
- [ ] Can upload a CSV file
- [ ] Mapping page shows file columns
- [ ] Preview shows validation
- [ ] Leads list displays data

## Troubleshooting

**Issue: "Class not found" errors**
- Run `composer install` again
- Check that `vendor/` directory exists

**Issue: Database connection error**
- Verify MySQL is running
- Check .env database credentials
- Ensure database exists

**Issue: File upload fails**
- Check `writable/uploads/` permissions
- Verify directory exists

**Issue: Routes not working**
- Check `app/Config/Routes.php`
- Verify server is pointing to `public/` directory

