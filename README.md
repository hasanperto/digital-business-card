# 🎴 Digital Business Card System

<div align="center">

![PHP Version](https://img.shields.io/badge/PHP-7.4+-blue.svg)
![License](https://img.shields.io/badge/License-MIT-green.svg)
![Status](https://img.shields.io/badge/Status-Active-success.svg)

**Modern, SEO-friendly, multi-language digital business card management system**

[Features](#-features) • [Installation](#-installation) • [Usage](#-usage) • [Admin Panel](#-admin-panel) • [Support](#-support)

</div>

---

## ✨ Features

### 🎨 **User Features**

- 📝 **Card Management**
  - ✏️ Create, edit, and delete digital business cards
  - 🖼️ Upload profile photos with automatic optimization
  - 🎨 Multiple theme options
  - 🔗 Unlimited links per card (plan-based)
  - 📱 Responsive design for all devices

- 🔗 **Link Management**
  - 📂 Categorized links (Contact, Social Media, Projects, Portfolio, Documents)
  - 🎯 Custom icons with visual icon picker (Bootstrap Icons)
  - 🎨 Custom colors for each link
  - 📊 Link click tracking and statistics

- 📊 **Advanced Statistics**
  - 📈 Real-time view tracking
  - 📉 Time-based charts (daily, monthly, yearly)
  - 🔍 Detailed link click analytics
  - 📱 Device type filtering (Desktop, Mobile, Tablet)
  - 🌐 Browser and OS analytics
  - 📍 Country-based visitor tracking
  - 📅 Custom date range filtering

- 🎫 **QR Code System**
  - 🎨 Fully customizable QR codes
  - 🖼️ Logo integration
  - 🎨 Color customization (foreground/background)
  - 📏 Size and margin control
  - 🔧 Error correction levels

- 💳 **Subscription Plans**
  - 🆓 Free tier (Normal plan)
  - 🥈 Silver plan (5 cards)
  - 🥇 Gold plan (10 cards)
  - 🔒 Plan-based feature restrictions
  - 💰 Multiple payment methods (PayPal, Stripe, Bank Transfer, Google Pay)

- 🎫 **Support Ticket System**
  - 📝 Create support tickets
  - 🏷️ Priority levels (Low, Medium, High, Urgent)
  - 💬 Two-way communication with admin
  - 📊 Ticket status tracking
  - 🔔 Real-time notifications

- 👤 **User Profile**
  - ✏️ Edit personal information
  - 📸 Avatar upload
  - 🔐 Password change
  - 📧 Email management
  - 🌍 Location and timezone settings

- 🔔 **Notification System**
  - 📬 Real-time notifications
  - ✅ Mark as read functionality
  - 📋 Notification history

- 🌍 **Multi-Language Support**
  - 🇹🇷 Turkish (TR)
  - 🇬🇧 English (EN)
  - 🇩🇪 German (DE)
  - 🔄 Automatic language detection
  - 🍪 Cookie-based preference saving
  - 🌐 Browser language detection

- 📤 **Social Sharing**
  - 📱 Share on Facebook, Twitter, LinkedIn
  - 💬 WhatsApp and Telegram sharing
  - 📋 Copy link functionality
  - 📊 Share tracking

- 📇 **vCard Export**
  - 📥 Download contact as .vcf file
  - 📊 Download tracking

### 🛡️ **Admin Features**

- 👥 **User Management**
  - 📋 View all users
  - ✏️ Edit user information
  - 💳 Change subscription plans
  - 🔒 Activate/deactivate users
  - 🔍 Advanced search and filtering

- 💳 **Subscription Plan Management**
  - ➕ Create custom plans
  - ✏️ Edit plan features
  - 💰 Set pricing
  - 🔧 Configure limits (cards, links, photo size)
  - ✅ Enable/disable features

- 🎴 **Card Management**
  - 📋 View all cards
  - 🔍 Advanced filtering (status, user, plan)
  - 📊 Bulk actions
  - 🗑️ Delete cards
  - 📈 View statistics

- ⚙️ **Site Settings**
  - 🏷️ Site name and description
  - 🔑 SEO keywords and meta tags
  - 🖼️ Logo and favicon management
  - 📝 Footer text customization
  - 🔧 General configuration

- 📊 **Analytics & Reports**
  - 📈 System-wide statistics
  - 👥 User activity logs
  - 📧 Email sending system
  - 📊 Plan distribution charts

- 🎫 **Ticket Management**
  - 📋 View all support tickets
  - 🔍 Advanced filtering
  - 💬 Reply to tickets
  - 🏷️ Status management
  - 📊 Priority tracking

### 🔒 **Security Features**

- 🔐 **Authentication**
  - 🔑 Secure password hashing (bcrypt)
  - 🛡️ Rate limiting protection
  - 🚫 Brute force prevention
  - 🔄 Password reset system
  - 📧 Email verification

- 🛡️ **Protection**
  - 🚦 Rate limiting on login attempts
  - 🔒 Session management
  - 🧹 Input sanitization
  - 🛡️ SQL injection prevention (PDO)
  - 🔐 XSS protection

### 🎨 **Design & UX**

- 📱 **Responsive Design**
  - 💻 Desktop optimized
  - 📱 Mobile-friendly
  - 📲 Tablet support
  - 🎯 Touch-friendly interface

- 🎨 **Modern UI**
  - 🎨 Gradient backgrounds
  - ✨ Smooth animations
  - 🎯 Intuitive navigation
  - 📊 Beautiful charts (Chart.js)
  - 🎨 Bootstrap Icons integration

- ⚡ **Performance**
  - 🚀 Optimized database queries
  - 📦 Efficient code structure
  - 🎯 Lazy loading
  - 💾 Caching support

### 🔍 **SEO Features**

- 🔗 **Clean URLs**
  - 📝 SEO-friendly slugs
  - 🔗 mod_rewrite support
  - 📄 Dynamic sitemap
  - 🤖 robots.txt configuration

- 📊 **Meta Tags**
  - 🏷️ Dynamic title tags
  - 📝 Meta descriptions
  - 🔑 Keywords
  - 🔗 Canonical URLs
  - 📱 Open Graph tags
  - 🐦 Twitter Card support

- 📈 **Structured Data**
  - 📊 Schema.org markup
  - 🔍 Rich snippets support

---

## 🚀 Installation

### Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache with mod_rewrite enabled
- GD Library (for image processing)

### Step 1: Clone Repository

```bash
git clone https://github.com/yourusername/digital-business-card.git
cd digital-business-card
```

### Step 2: Database Setup

1. Create a MySQL database:
```sql
CREATE DATABASE kartvizit_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Import the database schema:
```bash
mysql -u root -p kartvizit_db < database.sql
```

3. Update database configuration in `config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'kartvizit_db');
```

### Step 3: File Permissions

```bash
chmod 755 uploads/
chmod 644 config.php
```

### Step 4: Configure Site URL

Update `SITE_URL` in `config.php`:
```php
define('SITE_URL', 'http://localhost/kartvizit');
```

### Step 5: Default Credentials

**Admin Panel:**
- Username: `admin`
- Password: `admin123`

**User Account:**
- Username: `demo`
- Password: `demo123`

⚠️ **Important:** Change default passwords after first login!

---

## 📖 Usage

### For Users

1. **Register/Login**
   - Visit the homepage
   - Click "Register" to create an account
   - Or login with existing credentials

2. **Create Your First Card**
   - Go to Dashboard
   - Click "Create New Card"
   - Fill in your information
   - Add links with icons and colors
   - Save and activate

3. **Share Your Card**
   - Copy your card URL
   - Share QR code
   - Use social sharing buttons

4. **View Statistics**
   - Click "Statistics" on your card
   - View detailed analytics
   - Filter by device, browser, date range

### For Admins

1. **Access Admin Panel**
   - Go to `/admin/login.php`
   - Login with admin credentials

2. **Manage Users**
   - View all users
   - Edit user information
   - Change subscription plans

3. **Manage Plans**
   - Create custom subscription plans
   - Set features and limits
   - Configure pricing

4. **Handle Support Tickets**
   - View all tickets
   - Reply to user inquiries
   - Update ticket status

---

## 🎯 Admin Panel

Access the admin panel at `/admin/` with the following features:

- 📊 **Dashboard** - System overview and statistics
- 👥 **Users** - User management and plan changes
- 💳 **Subscription Plans** - Plan creation and editing
- 🎴 **Cards** - Card management and filtering
- ⚙️ **Settings** - Site configuration
- 📧 **Send Email** - Bulk email sending
- 📋 **Activity Logs** - System activity tracking
- 🎫 **Tickets** - Support ticket management

---

## 🛠️ Technology Stack

- **Backend:** PHP 7.4+
- **Database:** MySQL 5.7+
- **Frontend:** HTML5, CSS3, JavaScript
- **Icons:** Bootstrap Icons
- **Charts:** Chart.js
- **QR Codes:** qrcodejs
- **Security:** bcrypt, PDO, Rate Limiting

---

## 📁 Project Structure

```
├── admin/              # Admin panel files
│   ├── dashboard.php
│   ├── users.php
│   ├── cards.php
│   └── includes/
├── user/               # User panel files
│   ├── dashboard.php
│   ├── add-card.php
│   ├── stats.php
│   └── includes/
├── api/                # API endpoints
│   ├── track-click.php
│   ├── track-share.php
│   └── track-vcard.php
├── assets/             # Static assets
│   ├── css/
│   ├── js/
│   └── images/
├── includes/           # Shared includes
│   └── languages.php
├── uploads/            # User uploads
├── config.php          # Configuration
├── card.php            # Public card view
├── index.php           # Homepage
└── .htaccess           # URL rewriting
```

---

## 🔧 Configuration

### Site Settings

Configure site settings through the admin panel:
- Site name and description
- SEO keywords and meta tags
- Logo and favicon
- Footer text

### Email Configuration

Update email settings in `config.php`:
```php
define('ADMIN_EMAIL', 'admin@example.com');
```

### Subscription Plans

Default plans are created automatically:
- **Normal:** 1 card, basic features
- **Silver:** 5 cards, advanced features
- **Gold:** 10 cards, premium features

---

## 🔒 Security

- ✅ Password hashing with bcrypt
- ✅ SQL injection prevention (PDO prepared statements)
- ✅ XSS protection (input sanitization)
- ✅ Rate limiting on login attempts
- ✅ Session security
- ✅ File upload validation

---

## 🌍 Multi-Language

The system supports 3 languages:
- 🇹🇷 Turkish (TR) - Default
- 🇬🇧 English (EN)
- 🇩🇪 German (DE)

Language is automatically detected based on:
1. URL parameter (`?lang=tr`)
2. Cookie preference
3. Browser language
4. Default (Turkish)

---

## 📊 Features by Plan

| Feature | Normal | Silver | Gold |
|---------|--------|--------|------|
| Max Cards | 1 | 5 | 10 |
| Max Links/Card | 50 | 100 | Unlimited |
| Photo Size | 2MB | 5MB | 10MB |
| QR Customization | ❌ | ✅ | ✅ |
| Advanced Stats | ❌ | ✅ | ✅ |
| Custom Domain | ❌ | ❌ | ✅ |
| Priority Support | ❌ | ❌ | ✅ |

---

## 🤝 Support

- 📧 Email: support@example.com
- 🎫 Ticket System: Create a ticket in user panel
- 📖 Documentation: See this README

---

## 📝 License

This project is licensed under the MIT License.

---

## 🙏 Credits

- **Icons:** [Bootstrap Icons](https://icons.getbootstrap.com/)
- **Charts:** [Chart.js](https://www.chartjs.org/)
- **QR Codes:** [qrcodejs](https://github.com/davidshimjs/qrcodejs)

---

## 📈 Roadmap

- [ ] Email notifications
- [ ] API documentation
- [ ] Mobile app
- [ ] More payment gateways
- [ ] Advanced analytics
- [ ] Custom themes
- [ ] Team collaboration

---

<div align="center">

**Made with ❤️ for digital networking**

⭐ Star this repo if you find it useful!

</div>
