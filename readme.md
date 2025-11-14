# NWSDB Bandarawela - Customer Document Management System

## 📋 Project Overview

This is a comprehensive **Customer Document Management System** developed for the **National Water Supply and Drainage Board (NWSDB) - Bandarawela Regional Office**. The system is designed to digitize and manage customer files, water supply schemes, and administrative operations for efficient tracking and reporting.

**Project Purpose:** This system was created for a client working at the Bandarawela Water Board to demonstrate to their supervisor the modernization of customer file management processes through digital transformation.

---

## 🎯 Key Features

### 👤 User Management
- **Multi-Role Authentication System**
  - User, Admin, and Super Admin roles
  - Secure login and registration
  - Session management with automatic logout
  - Role-based access control

### 📊 Dashboard & Analytics
- **Real-time Statistics**
  - Total customer count
  - Weekly and monthly upload trends
  - Customer registration analytics
  - Visual charts and graphs
  - Activity monitoring

### 📁 Customer File Management
- **Digital File Storage**
  - Upload customer documents (PDF, images)
  - Account number tracking
  - Customer name and details
  - File status management
  - Document preview and download

### 🗺️ Geographic Organization
- **Hierarchical Structure**
  - **Regions** - Top-level geographic divisions
  - **Areas** - Sub-divisions within regions
  - **Water Supply Schemes (WSS)** - Specific supply points
  - Filter and search by location

### 🔍 Advanced Search & Filtering
- Search by account number or customer name
- Filter by region, area, and WSS
- Quick access to customer records
- Paginated results for better performance

### ⚙️ Administrative Functions
- **For Admins:**
  - Add/manage regions, areas, and WSS
  - Add new customers with document upload
  - Update customer information
  - Manage system users
  - View all system activities

---

![Landing Page](./screenshot.png)

---

## 🛠️ Technology Stack

### Frontend
- **HTML5** - Structure and semantic markup
- **Tailwind CSS** - Modern, utility-first styling
- **JavaScript** - Interactive functionality
- **Font Awesome** - Icon library
- **Chart.js** - Data visualization

### Backend
- **PHP 7.4+** - Server-side scripting
- **MySQL/MariaDB** - Relational database
- **Session-based Authentication** - Secure user sessions

### Additional Tools
- **XAMPP/WAMP/LAMP** - Local development environment
- **PDO/MySQLi** - Database connectivity

---

## 📂 Project Structure

```
nwsdb-bandarawela/
│
├── index.php                    # Landing page
├── database_schema.sql          # Database structure
├── setup_database.sql           # Initial setup script
├── readme.md                    # This file
│
├── sql/
│   └── nwsdb.sql               # Database dump
│
├── src/
│   ├── admin/                  # Admin-only pages
│   │   ├── admindashbord.php   # Admin dashboard
│   │   ├── addarea.php         # Add new areas
│   │   ├── addcustomer.php     # Add customers
│   │   ├── addregion.php       # Add regions
│   │   ├── addwss.php          # Add water supply schemes
│   │   ├── managecustomers.php # Customer management
│   │   ├── manageusers.php     # User management
│   │   └── updatecustomer.php  # Update customer data
│   │
│   ├── api/                    # Backend API endpoints
│   │   ├── check_session.php   # Session validation
│   │   ├── dashboard_stats.php # Statistics API
│   │   ├── login.php           # Login handler
│   │   ├── logout.php          # Logout handler
│   │   └── register.php        # Registration handler
│   │
│   ├── assets/                 # Static resources
│   │   ├── css/
│   │   │   └── main.css        # Custom styles
│   │   └── images/
│   │       ├── backgrounds/    # Background images
│   │       └── logo/           # NWSDB logos
│   │
│   ├── components/             # Reusable UI components
│   │   ├── adminsidenav.php    # Admin navigation
│   │   └── sidenav.php         # User navigation
│   │
│   ├── config/
│   │   └── config.php          # Database configuration
│   │
│   └── pages/                  # User pages
│       ├── customers.php       # Customer listing
│       ├── dashbord.php        # User dashboard
│       ├── settings.php        # User settings
│       ├── upload.php          # File upload
│       └── Auth/
│           ├── login.php       # Login page
│           └── register.php    # Registration page
│
└── uploads/                    # Uploaded files storage
    └── customer_documents/     # Customer file uploads
```

---

## 🚀 Installation & Setup

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher / MariaDB 10.3+
- Apache/Nginx web server
- XAMPP/WAMP (for Windows) or LAMP (for Linux)

### Installation Steps

1. **Clone or Download the Repository**
   ```bash
   git clone <repository-url>
   cd nwsdb-bandarawela
   ```

2. **Configure Database Connection**
   - Open `src/config/config.php`
   - Update database credentials:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_USER', 'root');        // Your MySQL username
     define('DB_PASS', '');            // Your MySQL password
     define('DB_NAME', 'nwsdb');       // Database name
     ```

3. **Create Database**
   - Open phpMyAdmin or MySQL command line
   - Import the database schema:
     ```sql
     source database_schema.sql;
     ```
   - Or import `sql/nwsdb.sql` for sample data

4. **Set File Permissions**
   - Ensure `uploads/customer_documents/` is writable:
     ```bash
     chmod -R 755 uploads/
     ```

5. **Start Web Server**
   - For XAMPP: Start Apache and MySQL
   - Access the application: `http://localhost/nwsdb-bandarawela/`

6. **Default Login Credentials**
   - **Super Admin:**
     - Username: `admin`
     - Password: `admin123` *(Change after first login)*

---

## 📊 Database Schema

### Main Tables

1. **users** - System users with authentication
   - Roles: user, admin, superadmin
   - Tracks login credentials and profile info

2. **regions** - Geographic regions
   - Region code and name
   - Status tracking

3. **areas** - Areas within regions
   - Linked to parent region
   - Area code and name

4. **water_supply_schemes (WSS)** - Water supply points
   - Linked to areas
   - WSS code and details

5. **customers** - Customer records
   - Account number (unique)
   - Customer name
   - Linked to WSS
   - Document file path
   - Status tracking

---

## 👥 User Roles & Permissions

### 🔵 User
- View dashboard with personal statistics
- Browse customer files
- Search and filter customers
- Upload new customer documents
- Update personal profile

### 🟡 Admin
- All User permissions
- Add/manage regions, areas, and WSS
- Add new customers
- Update customer information
- View system-wide statistics

### 🔴 Super Admin
- All Admin permissions
- Manage system users
- Full database access
- System configuration

---

## 🎓 Usage Guide

### For Regular Users

1. **Login** to your account
2. **Dashboard** shows your upload statistics
3. **Customers** page to browse/search files
4. **Upload** new customer documents
5. **Settings** to update your profile

### For Administrators

1. Access **Admin Dashboard**
2. **Add Region/Area/WSS** to set up locations
3. **Add Customer** with document upload
4. **Manage Customers** to update records
5. **Manage Users** to control access

---

## 🔒 Security Features

- Password hashing with PHP's `password_hash()`
- Session-based authentication
- Role-based access control (RBAC)
- SQL injection prevention with prepared statements
- XSS protection with input sanitization
- File upload validation and restrictions
- Secure file storage outside web root

---

## 📝 Development Notes

**Project Context:**
This system was developed as a practical solution for the NWSDB Bandarawela office to transition from manual paper-based customer file management to a modern digital system. The primary goal was to demonstrate to supervisors how technology can improve efficiency, reduce physical storage requirements, and provide instant access to customer records.

**Key Achievements:**
- Reduced file retrieval time from minutes to seconds
- Eliminated physical file storage constraints
- Enabled remote access to customer records
- Provided analytics and reporting capabilities
- Improved data security and backup

---

## 🤝 Contributing

This is a client-specific project developed for NWSDB Bandarawela. For modifications or enhancements, please contact the system administrator.

---

## 📞 Support & Contact

For technical support or inquiries about this system:
- Contact: NWSDB Bandarawela Regional Office
- Purpose: Internal use for Water Board customer management

---

## 📄 License

This project is proprietary software developed for the National Water Supply and Drainage Board - Bandarawela Regional Office. Unauthorized copying, distribution, or modification is prohibited.

---

## 🙏 Acknowledgments

- **Client:** NWSDB Bandarawela Regional Office Staff
- **Purpose:** Supervisor demonstration and operational efficiency improvement
- **Developed:** 2025

---

**Made with ❤️ for NWSDB Bandarawela** 

*Modernizing Water Board Operations, One File at a Time*
