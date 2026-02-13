# QUICK START GUIDE - Staff Tracker

## ⚡ Fast Setup (5 Minutes)

### Step 1: Database Setup
```bash
# Create database
mysql -u root -p
CREATE DATABASE staff_tracker;
exit;

# Import schema
mysql -u root -p staff_tracker < schema.sql
```

### Step 2: Configure Database Connection
Edit `includes/config.php` (lines 3-6):
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');      // ← Change this
define('DB_PASS', 'your_password');      // ← Change this
define('DB_NAME', 'staff_tracker');
```

### Step 3: Set Encryption Key
**CRITICAL**: Generate a secure encryption key:
```bash
php -r "echo bin2hex(random_bytes(32));"
```

Update these files with YOUR generated key:
- `staff.php` (line 8)
- `staff_view.php` (line 11)

Replace:
```php
$encryption_key = 'YOUR_SECRET_ENCRYPTION_KEY_CHANGE_THIS';
```

### Step 4: Set File Permissions
```bash
chmod 750 uploads/
chmod 640 includes/config.php
chmod 644 *.php
```

### Step 5: Test Installation
1. Navigate to: `http://localhost/staff-tracker/login.php`
2. Login with:
   - **Username**: admin
   - **Password**: admin123
3. **IMMEDIATELY** change the password after first login!

## 🔐 Change Default Password

Run this PHP code to generate a new password hash:
```php
<?php
$new_password = 'YourSecurePassword123!';
$hash = password_hash($new_password, PASSWORD_DEFAULT);
echo "New hash: " . $hash;
?>
```

Then update the database:
```sql
UPDATE users 
SET password_hash = 'YOUR_NEW_HASH_HERE' 
WHERE username = 'admin';
```

## 📋 Pre-Flight Checklist

Before going live:
- [ ] Database credentials configured
- [ ] Encryption key set (3 files)
- [ ] Default password changed
- [ ] File permissions set correctly
- [ ] SSL certificate installed (HTTPS)
- [ ] Test file upload (documents.php)
- [ ] Test all forms work
- [ ] Review audit_log table

## 🚨 Security Essentials

### Must Do Now:
1. ✅ Change `$encryption_key` in 2 files
2. ✅ Update `includes/config.php` with real DB credentials
3. ✅ Change admin password immediately
4. ✅ Set file permissions (chmod 750 uploads/)

### Must Do Before Production:
1. 🔒 Install SSL certificate (Let's Encrypt)
2. 🔒 Enable HTTPS redirect in .htaccess
3. 🔒 Set `session.cookie_secure = 1` in config.php
4. 🔒 Configure automated backups
5. 🔒 Set up error logging (not to browser)

## 📞 Quick Troubleshooting

**Can't login?**
- Check database connection in config.php
- Verify MySQL service is running
- Check PHP error logs

**File upload fails?**
- Check uploads/ directory exists
- Verify write permissions (750)
- Check PHP upload_max_filesize setting

**Blank page?**
- Check PHP error logs
- Verify all files uploaded correctly
- Check database connection

**Encrypted data shows as garbage?**
- Encryption keys must match in all files
- Don't change key after data is encrypted

## 📁 File Checklist

Ensure all these files are present:
```
✓ index.php           - Dashboard
✓ login.php           - Authentication
✓ logout.php          - Logout handler
✓ staff.php           - Staff management
✓ staff_view.php      - Staff profile
✓ ppe.php             - PPE register
✓ documents.php       - Document management
✓ download.php        - File download handler
✓ schema.sql          - Database schema
✓ .htaccess           - Apache security
✓ includes/config.php - Configuration
✓ assets/css/style.css
✓ assets/js/main.js
✓ uploads/            - Document storage folder
```

## 🎯 Next Steps

After installation:
1. Create additional user accounts (if needed)
2. Add your first staff member
3. Test PPE registration
4. Upload a test document
5. Review the dashboard
6. Check audit_log table for activity

## ⚠️ IMPORTANT REMINDERS

1. **Never** commit config.php with real passwords to Git
2. **Always** use HTTPS in production
3. **Backup** database daily
4. **Monitor** audit_log for suspicious activity
5. **Update** PHP and MySQL regularly

---

Need help? Check the full README.md for detailed documentation.

**System Status**: Ready to deploy 🚀
**Security Level**: High 🛡️
**Estimated Setup Time**: 5 minutes ⏱️
