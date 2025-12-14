# MESUBRA SACCO Management System - Web Application

A comprehensive web-based SACCO (Savings and Credit Cooperative Organization) management system built with PHP, MySQL, and JavaScript.

## 📋 Features

### Core Functionality
- **Member Management**: Add, edit, search, import/export members
- **Loan Processing**: Create loans, check eligibility, calculate payments
- **Savings Tracking**: Record savings deposits and withdrawals
- **Welfare Management**: Track welfare contributions
- **Net Outflows**: Manage operational expenses
- **Balance Tracking**: Real-time SACCO balance calculations
- **Comprehensive Reporting**: Generate PDF reports and export data
- **User Authentication**: Secure admin login system

### Business Rules
- Minimum membership period: 90 days
- Maximum loan multiplier: 3x savings
- Default interest rate: 12% per annum
- Minimum savings required: UGX 25,000
- Maximum loan term: 24 months

## 🛠️ System Requirements

### Server Requirements
- **Web Server**: Apache 2.4+ or Nginx 1.18+
- **PHP**: Version 7.4 or higher
  - Required extensions: PDO, PDO_MySQL, mbstring, json
- **MySQL/MariaDB**: Version 5.7+ / 10.2+
- **Disk Space**: Minimum 100MB

### Client Requirements
- Modern web browser (Chrome 90+, Firefox 88+, Safari 14+, Edge 90+)
- JavaScript enabled
- Minimum screen resolution: 1024x768

## 📦 Installation

### Step 1: Extract Files
Extract all files to your web server directory:
```bash
# For Apache (typically)
/var/www/html/mesubra-sacco/

# For XAMPP
C:\xampp\htdocs\mesubra-sacco\

# For WAMP
C:\wamp64\www\mesubra-sacco\
```

### Step 2: Create Database
1. Open phpMyAdmin or MySQL command line
2. Create a new database:
   ```sql
   CREATE DATABASE mesubra_sacco CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Import the database schema:
   ```bash
   mysql -u username -p mesubra_sacco < database.sql
   ```
   Or import `database.sql` through phpMyAdmin

### Step 3: Configure Database Connection
Edit `config.php` and update the database credentials:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'mesubra_sacco');
define('DB_USER', 'your_db_username');
define('DB_PASS', 'your_db_password');
```

### Step 4: Set File Permissions
Set appropriate permissions (Linux/Mac):
```bash
# Set directory permissions
chmod 755 mesubra-sacco/
chmod 755 mesubra-sacco/uploads/
chmod 755 mesubra-sacco/backups/
chmod 755 mesubra-sacco/logs/

# Set file permissions
chmod 644 mesubra-sacco/*.php
chmod 644 mesubra-sacco/*.html
chmod 644 mesubra-sacco/*.js

# Make config.php readable only by web server
chmod 640 mesubra-sacco/config.php
```

### Step 5: Configure Application URL
Edit `config.php` and set your application URL:
```php
define('APP_URL', 'http://yourdomain.com/mesubra-sacco');
```

### Step 6: Access the Application
Open your web browser and navigate to:
```
http://yourdomain.com/mesubra-sacco/
```

Or if running locally:
```
http://localhost/mesubra-sacco/
```

## 🔐 Default Login Credentials

**Username**: `admin`  
**Password**: `admin123`

⚠️ **IMPORTANT**: Change these credentials immediately after first login!

To change password:
1. Login to the system
2. Click on your profile
3. Select "Change Password"
4. Enter current password and new password

## 📁 File Structure

```
mesubra-sacco/
│
├── index.html          # Main application interface
├── app.js             # Frontend JavaScript logic
├── api.php            # Backend API endpoints
├── config.php         # Configuration file
├── database.sql       # Database schema
├── auth.php           # Authentication handler
├── reports.php        # PDF report generator
│
├── assets/           # Images, CSS, JS libraries
├── uploads/          # File uploads directory
├── backups/          # Database backups
├── logs/             # Application logs
│
└── README.md         # This file
```

## 🔧 Configuration Options

Edit `config.php` to customize:

### Business Rules
```php
define('MIN_MEMBERSHIP_DAYS', 90);        // Minimum days before loan eligibility
define('MAX_LOAN_MULTIPLIER', 3);         // Max loan = savings × multiplier
define('DEFAULT_INTEREST_RATE', 0.12);    // 12% annual interest
define('MIN_SAVINGS_AMOUNT', 25000);      // Minimum savings in UGX
define('MAX_LOAN_TERM_MONTHS', 24);       // Maximum loan term
```

### Session Settings
```php
define('SESSION_LIFETIME', 3600);         // Session timeout (seconds)
```

### Email Notifications (Optional)
```php
define('SMTP_ENABLED', true);
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
```

## 📊 Database Backup

### Manual Backup
1. Login to phpMyAdmin
2. Select `mesubra_sacco` database
3. Click "Export"
4. Choose "Quick" export method
5. Click "Go" to download

### Command Line Backup
```bash
mysqldump -u username -p mesubra_sacco > backup_$(date +%Y%m%d).sql
```

### Automated Backup (Linux)
Add to crontab for daily backups:
```bash
0 2 * * * mysqldump -u username -p'password' mesubra_sacco > /path/to/backups/backup_$(date +\%Y\%m\%d).sql
```

## 🔍 API Endpoints

The system provides RESTful API endpoints for all operations:

### Authentication
- `POST /api.php/login` - User login
- `POST /api.php/logout` - User logout
- `POST /api.php/change-password` - Change password

### Members
- `GET /api.php/members` - List all members
- `GET /api.php/member?id=X` - Get member details
- `POST /api.php/members` - Create new member
- `PUT /api.php/member?id=X` - Update member
- `GET /api.php/member-search?q=query` - Search members

### Loans
- `GET /api.php/loans` - List all loans
- `GET /api.php/loan?id=X` - Get loan details
- `POST /api.php/loans` - Create new loan
- `GET /api.php/loan-eligibility?member_id=X` - Check eligibility
- `POST /api.php/loan-calculator` - Calculate loan

### Savings
- `GET /api.php/savings?member_id=X` - Get member savings
- `POST /api.php/savings` - Record savings transaction

### Reports
- `GET /api.php/dashboard` - Dashboard summary
- `GET /api.php/reports-member-statement?member_id=X` - Member statement
- `GET /api.php/reports-loan-portfolio` - Loan portfolio report

## 🐛 Troubleshooting

### Database Connection Error
**Problem**: "Database connection failed"
**Solution**: 
- Check database credentials in `config.php`
- Verify MySQL service is running
- Ensure database exists and user has privileges

### 404 Not Found Error
**Problem**: API endpoints return 404
**Solution**:
- Check Apache mod_rewrite is enabled
- Verify .htaccess file exists
- Check file permissions

### Session Timeout Issues
**Problem**: User logged out unexpectedly
**Solution**:
- Increase `SESSION_LIFETIME` in config.php
- Check PHP session configuration

### Blank Page
**Problem**: Page loads blank/white
**Solution**:
- Enable error display: `ini_set('display_errors', 1);`
- Check PHP error logs
- Verify all PHP extensions are installed

## 📞 Support & Contact

For support, issues, or feature requests:
- Email: support@mesubrasacco.com
- Documentation: [Your documentation URL]
- Issue Tracker: [Your issue tracker URL]

## 🔒 Security Considerations

### Production Deployment
1. **Disable error display** in `config.php`:
   ```php
   error_reporting(0);
   ini_set('display_errors', 0);
   ```

2. **Use HTTPS**: Install SSL certificate
   ```apache
   <VirtualHost *:443>
       SSLEngine on
       SSLCertificateFile /path/to/cert.pem
       SSLCertificateKeyFile /path/to/key.pem
   </VirtualHost>
   ```

3. **Strong passwords**: Enforce password policy

4. **Regular backups**: Schedule automated backups

5. **Update regularly**: Keep PHP, MySQL, and system updated

6. **Restrict file permissions**: Minimize write access

7. **Use environment variables**: Store sensitive data in .env file

## 📝 License

Copyright © 2025 MESUBRA SACCO. All rights reserved.

## 🙏 Acknowledgments

- Font Awesome for icons
- Tailwind CSS for styling
- FPDF for PDF generation

---

**Version**: 1.0.0  
**Last Updated**: 2025-01-01  
**Developer**: MESUBRA SACCO Development Team# sacco-app
# sacco-app
