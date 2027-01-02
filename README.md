# MUJSTAYS – Find Your Perfect PG Near MUJ

**A web-based PG discovery and accommodation management platform designed for students around Manipal University Jaipur.**

MUJSTAYS simplifies the process of finding, comparing, and booking Paying Guest (PG) accommodations near Manipal University Jaipur (MUJ). It provides a centralized platform connecting students with accommodation owners while giving administrators the tools to manage listings, users, bookings, and platform activities.

---

## Table of Contents

- [Overview](#overview)
- [Problem Statement](#problem-statement)
- [Objectives](#objectives)
- [Key Features](#key-features)
- [User Roles](#user-roles)
- [Technology Stack](#technology-stack)
- [Project Architecture](#project-architecture)
- [Database Design](#database-design)
- [Project Structure](#project-structure)
- [Installation and Setup](#installation-and-setup)
- [Configuration](#configuration)
- [Security](#security)
- [Deployment](#deployment)
- [Future Enhancements](#future-enhancements)
- [Contributing](#contributing)
- [Author](#author)

---

## Overview

Finding suitable accommodation near a university can be challenging for students, particularly when information about pricing, facilities, availability, and location is scattered across multiple sources.

MUJSTAYS addresses this problem through a centralized PG discovery platform.

The platform allows students to explore accommodation options, compare facilities and prices, save their preferred properties, submit booking requests, communicate with owners, and manage their accommodation journey.

At the same time, PG owners can manage their properties, handle booking requests, maintain their profiles, and communicate with students.

Administrators oversee the platform through a dedicated management dashboard.

**Project Type:** Full-Stack Web Application  
**Domain:** Accommodation / PG Discovery and Management  
**Target Audience:** Students and PG Owners around Manipal University Jaipur  
**Development Approach:** PHP-based server-rendered application with database-driven functionality.

---

## Problem Statement

Students relocating to Jaipur for higher education often face difficulties finding reliable and affordable accommodation near their university.

Common challenges include:

- Lack of centralized accommodation information.
- Difficulty comparing different PG properties.
- Unclear pricing and additional charges.
- Limited information about facilities and room availability.
- Difficulty communicating directly with accommodation owners.
- Lack of a structured booking and complaint management process.

MUJSTAYS aims to address these challenges by bringing students, property owners, and administrators together on a single platform.

---

## Objectives

1. Provide a centralized platform for discovering PG accommodations near MUJ.
2. Make accommodation comparison easier through structured property information.
3. Enable property owners to manage listings and booking requests.
4. Introduce role-based access for students, owners, and administrators.
5. Improve transparency through reviews, ratings, and property information.
6. Simplify communication between students and property owners.
7. Provide administrative controls for platform management.
8. Establish a foundation for secure online booking and payment processing.

---

## Key Features

### 1. Student Module

Students can use the platform to discover and manage accommodation options.

- Student registration and login.
- Browse available PG accommodations.
- Explore detailed PG information.
- View room types, pricing, and available facilities.
- Save favourite PG listings.
- Compare accommodation options.
- Submit booking requests.
- Track booking status.
- Make and track payments where payment integration is configured.
- Communicate with PG owners.
- Receive notifications.
- Submit reviews and ratings.
- Report problems through the complaint system.
- Manage account information.

### 2. PG Owner Module

Property owners have a dedicated dashboard for managing their accommodation listings.

- Owner registration and authentication.
- Owner profile management.
- KYC document submission.
- Property listing creation.
- Edit and manage PG information.
- Upload property photographs.
- Manage room types and pricing.
- Maintain room availability.
- Specify amenities and accommodation rules.
- Manage incoming booking requests.
- Confirm or reject bookings.
- Communicate with students.
- Respond to reviews.
- View relevant property and booking information.

### 3. Admin Module

Administrators have centralized control over platform activities.

- Admin authentication.
- Dashboard and platform overview.
- Student account management.
- PG owner management.
- Property listing moderation.
- Approve or reject PG listings.
- Review owner KYC submissions.
- Manage bookings and platform activities.
- Monitor payments and commission records.
- Review complaints and reported issues.
- Moderate reviews.
- Manage contact messages.
- Monitor notifications and platform information.

### 4. PG Discovery and Comparison

MUJSTAYS provides structured accommodation information to help students make informed decisions.

Property information includes:

- PG name and description.
- Location and address.
- Distance from Manipal University Jaipur.
- Monthly rental pricing.
- Security deposit.
- Room types.
- Gender preferences.
- Available facilities.
- Property photographs.
- Ratings and reviews.
- Accommodation rules.

### 5. Booking Management

The booking module maintains the interaction between students and property owners.

It supports:

- Booking requests.
- Move-in date selection.
- Booking duration.
- Room selection.
- Booking status tracking.
- Owner approval or rejection.
- Payment-related records.

### 6. Communication and Notifications

The platform includes communication features to facilitate interaction between students and owners.

- User-to-user messaging.
- Booking-related communication.
- Read/unread message tracking.
- Notification management.
- Contact form submissions.
- Email-based account workflows.

### 7. Reviews and Ratings

Students can share their accommodation experiences through ratings and written reviews.

The database also supports owner responses, review moderation, and review-related discussions.

### 8. Payment Management

The application includes Razorpay integration-related configuration and payment management structures.

Payment-related capabilities include:

- Payment records associated with bookings.
- Gateway order and payment identifiers.
- Payment status tracking.
- Payment methods.
- Platform commission tracking.
- Refund status records.

**Note:** Actual payment processing depends on valid Razorpay credentials and the configured payment environment. Test-mode transactions should not be considered real payments.

---

## User Roles

MUJSTAYS uses role-based access control (RBAC) to separate responsibilities.

| Role | Responsibilities |
|---|---|
| Student | Discover PGs, compare properties, book accommodation, message owners, and submit reviews. |
| Owner | Manage properties, upload KYC documents, manage bookings, and communicate with students. |
| Admin | Manage users, verify owners, moderate listings, monitor platform activities, and resolve complaints. |

Each role has access to its respective dashboard and authorized functionality.

---

## Technology Stack

| Technology | Purpose |
|---|---|
| PHP 8.0+ | Backend development and application logic |
| MySQL | Relational database management |
| PDO | Secure database connectivity |
| HTML5 | Webpage structure |
| CSS3 | Styling and responsive layouts |
| JavaScript | Client-side interactions |
| AJAX / Fetch | Asynchronous communication where implemented |
| Apache | Web server |
| XAMPP | Local development environment |
| Composer | PHP dependency management |
| PHPMailer | Email delivery |
| Razorpay | Payment gateway integration |
| Cloudinary | Optional cloud-based media storage |

### Backend

The backend is developed using PHP with PDO for database operations.

The application uses structured PHP files, reusable components, database-driven functionality, and role-based access controls.

### Database

MySQL stores application information, including:

- User accounts.
- PG listings.
- Room information.
- Bookings.
- Payments.
- Reviews.
- Messages.
- Notifications.
- KYC documents.
- Complaints.

### Frontend

The frontend uses HTML, CSS, and JavaScript to deliver an interactive web experience with responsive layouts.

---

## Project Architecture

MUJSTAYS follows a PHP and MySQL-based web application architecture.

```text
              USER / BROWSER
                    |
                    v
              APACHE SERVER
                    |
                    v
             PHP APPLICATION
                    |
          +---------+---------+
          |         |         |
          v         v         v
        STUDENT   OWNER     ADMIN
        MODULE    MODULE    MODULE
          |         |         |
          +---------+---------+
                    |
                    v
              APPLICATION
               LOGIC / API
                    |
                    v
                PDO LAYER
                    |
                    v
                MySQL DB
                    |
          +---------+---------+
          |         |         |
          v         v         v
       EMAIL     RAZORPAY   CLOUDINARY
```

External integrations are subject to their respective credentials and configuration.

---

## Database Design

The project includes a relational MySQL database with tables covering the main application modules.

| Table | Purpose |
|---|---|
| users | Student, owner, and administrator accounts |
| areas | Accommodation locations and distance information |
| pg_listings | PG property details |
| room_types | Room categories, pricing, and availability |
| pg_images | Property image references |
| bookings | Student accommodation requests |
| payments | Payment transaction records |
| reviews | Student ratings and reviews |
| review_replies | Replies and discussions on reviews |
| review_reply_votes | Votes on review replies |
| messages | Student-owner communication |
| notifications | User notifications |
| saved_pgs | Favourite PG listings |
| kyc_documents | Owner verification documents |
| complaints | Complaint and issue management |
| contact_messages | Website contact submissions |
| compare_sessions | Saved property comparison information |

The database uses primary keys, foreign keys, and relational constraints to maintain data integrity.

**Database installation file:** `install.sql`

---

## Project Structure

The repository is organized into modules based on functionality.

```text
MUJSTAYS/
│
├── admin/                  # Administrator dashboard and management
│
├── api/                    # Backend API endpoints
│
├── assets/                 # CSS, JavaScript, images and static assets
│
├── components/             # Reusable application components
│
├── config/                 # Application and database configuration
│
├── includes/               # Shared PHP files and database utilities
│
├── owner/                  # PG owner dashboard and functionality
│
├── uploads/                # User-uploaded files and property media
│
├── user/                   # Student dashboard and functionality
│
├── logs/                   # Application error logs
│
├── about.php               # About page
├── contact.php             # Contact page
├── explore.php             # PG discovery page
├── faq.php                 # Frequently asked questions
├── forgot-password.php     # Password recovery
├── index.php               # Homepage
├── login.php               # Login
├── logout.php              # Logout
├── pg-detail.php           # PG details
├── privacy.php             # Privacy policy
├── reset-password.php      # Password reset
├── signup.php              # Registration
├── terms.php               # Terms and conditions
│
├── install.sql             # Database installation script
├── composer.json           # PHP dependency configuration
├── Dockerfile              # Container configuration
├── .htaccess               # Apache configuration and access rules
└── README.md               # Project documentation
```

*This is a high-level overview; individual files and subdirectories may evolve as development continues.*

---

## Installation and Setup

Follow these instructions to run MUJSTAYS locally.

### Prerequisites

Install the following:

- PHP 8.0 or later.
- MySQL 5.7+ or a compatible MySQL/MariaDB version.
- Apache web server.
- Composer.
- XAMPP (recommended for Windows development).

### Step 1: Clone the Repository

```bash
git clone https://github.com/Hitesh04codebot/MUJSTAYS.git
```

Navigate into the project:

```bash
cd MUJSTAYS
```

### Step 2: Move the Project into XAMPP

Copy the project directory into:

```text
C:\xampp\htdocs\MUJSTAYS
```

### Step 3: Start Apache and MySQL

Open the XAMPP Control Panel.

Start:
- Apache
- MySQL

### Step 4: Create the Database

1. Open phpMyAdmin.
2. Create a database named:

```text
mujstays_db
```

3. Select the newly created database.
4. Import the `install.sql` file.

**Important:** The provided installation script drops and recreates its application tables. Do not import it into a database containing data you want to preserve.

### Step 5: Configure Database Connection

Open:

```text
config/config.php
```

Configure the database connection for your environment.

Example local configuration:

```php
DB_HOST=localhost
DB_NAME=mujstays_db
DB_USER=root
DB_PASS=
DB_PORT=3306
```

These values are illustrative. Configure the corresponding PHP settings or environment variables as required by your setup.

### Step 6: Install PHP Dependencies

Run:

```bash
composer install
```

This installs the dependencies declared in `composer.json`.

### Step 7: Configure External Services

Configure the credentials required by the integrations you intend to use:

- SMTP credentials for email delivery.
- Razorpay credentials for payment integration.
- Google Maps API key if map functionality is enabled.
- Cloudinary credentials if cloud media storage is enabled.

Never publish API keys, passwords, or private credentials in the repository.

### Step 8: Launch the Application

Open your browser and navigate to:

```text
http://localhost/MUJSTAYS/
```

The application should now be accessible locally.

---

## Configuration

The central configuration file is:

```text
config/config.php
```

It contains configuration for:

- Database connection.
- Application URL and paths.
- File upload limits.
- Session settings.
- OTP expiration.
- Platform commission.
- Razorpay.
- SMTP.
- Google Maps.
- Cloudinary.
- Debugging and error handling.

For production, use environment variables for sensitive credentials and disable debug output.

Suggested environment variables include:

```env
DB_HOST=your_database_host
DB_NAME=your_database_name
DB_USER=your_database_user
DB_PASS=your_database_password
DB_PORT=3306

SMTP_HOST=smtp.gmail.com
SMTP_USER=your_email
SMTP_PASS=your_app_password
SMTP_PORT=587
SMTP_SECURE=tls

RAZORPAY_KEY_ID=your_razorpay_key
RAZORPAY_KEY_SECRET=your_razorpay_secret

CLOUDINARY_URL=your_cloudinary_url

APP_DEBUG=false
```

Only configure the services you actually use. The application configuration must explicitly read the corresponding environment variables.

---

## Security

Security is an important part of MUJSTAYS.

The project includes security-related measures such as:

- PDO-based database connectivity.
- Password hashing.
- Role-based access control.
- Session management.
- Login attempt and lockout handling.
- Restricted access to sensitive configuration files.
- Protected KYC document access through an application endpoint.
- Server-side error logging.
- Production debug mode disabled through configuration.
- CLI-only restrictions on sensitive maintenance scripts.

### Security Recommendations

- Never commit `.env` files or credentials.
- Use strong passwords.
- Keep dependencies updated.
- Use HTTPS in production.
- Validate uploaded files.
- Restrict access to sensitive documents.
- Keep database backups.
- Use separate development and production credentials.

Security controls should be reviewed and tested whenever new features are introduced.

---

## Deployment

MUJSTAYS supports a PHP/MySQL hosting environment with Apache-compatible configuration.

The application has been prepared for deployment using a hosting environment with:

- PHP support.
- MySQL database support.
- Apache configuration.
- File upload support.
- SMTP configuration.
- Composer dependencies.

For production deployment:

1. Upload the application files to the hosting environment.
2. Configure the production database.
3. Import the database schema and required seed data.
4. Configure production credentials.
5. Install required Composer dependencies.
6. Verify upload directory permissions.
7. Configure HTTPS.
8. Test authentication, dashboards, booking workflows, email functionality, and database operations.

Always back up the production database and uploaded files before deploying updates.

---

## Future Enhancements

Potential improvements for future versions include:

- Advanced PG search and filtering.
- Enhanced map-based accommodation discovery.
- Real-time messaging.
- Improved booking lifecycle management.
- Automated payment reconciliation.
- Enhanced owner analytics.
- Automated owner payout workflows.
- More advanced fraud detection and listing verification.
- Improved notification delivery.
- Performance optimization and caching.
- Automated testing and continuous deployment.

---

## Contributing

Contributions, suggestions, and bug reports are welcome.

To contribute:

1. Fork the repository.
2. Create a feature branch.
3. Make your changes.
4. Test your changes locally.
5. Commit your changes.
6. Open a Pull Request describing your improvements.

Please avoid committing credentials, environment files, runtime logs, or private user data.

---

## Author

**Hitesh Kandari**

B.Tech – Computer Science and Engineering  
Manipal University Jaipur

- GitHub: https://github.com/Hitesh04codebot
- LinkedIn: https://www.linkedin.com/in/hiteshkandari2004/

---

## Project

**MUJSTAYS – Your Perfect PG Awaits**

A centralized accommodation discovery and management platform built to simplify the PG-finding experience for students around Manipal University Jaipur.

---

*Developed as a full-stack web development project using PHP, MySQL, HTML, CSS, and JavaScript.*
