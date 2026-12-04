# 🌸 Piwonie od Pawła – Online Roots Shop

**Piwonie od Pawła** is an e-commerce web application dedicated exclusively to selling peony roots. The project was developed using PHP and MySQL, with a focus on clean application architecture, security, and user experience.

The application includes both a customer-facing online store for browsing and purchasing peony roots and an administrative panel for managing products, users, and orders.

## 📋 Table of Contents

- [Project Overview](#-project-overview)
- [Features](#-features)
- [Technologies](#-technologies)
- [Application Architecture](#-application-architecture)
- [Requirements](#-requirements)
- [Installation and Configuration](#-installation-and-configuration)
- [Tests](#-tests)
- [Security](#-security)
- [Author](#-author)

## 🌷 Project Overview

The goal of this project was to develop a functional online store that allows customers to browse products, place orders, and manage their accounts.

The application was designed using a custom MVC-inspired architecture, with responsibilities separated across different application layers.

The project follows Object-Oriented Programming (OOP) principles and uses repositories and managers to handle data access and business logic.

## ✨ Features

### 👤 User Account

- User registration and login.
- Session management.
- Password reset functionality.
- Account information management.
- Order history.

### 🛒 Online Store

- Browsing available products.
- Viewing product details.
- Filtering products by color.
- Product sorting.
- Shopping cart.
- Multi-currency support (PLN and EUR).
- Order placement for both registered users and guests.

### 📦 Order Management

- Placing orders.
- Support for multiple payment methods.
- Delivery method selection.
- Automatic delivery cost calculation.
- Order status management.
- Payment information management.

### ⚙️ Administration Panel

- Product management.
- Adding and editing products.
- Product availability management.
- User management.
- Order management.
- Order status control.

### 🌍 Additional Features

- Polish and English language support.
- Multi-currency support.
- Email notifications.
- PDF document generation.
- Integration with Google services.

## 💻 Technologies

| Technology | Purpose |
|---|---|
| PHP | Backend logic and application development |
| MySQL | Relational database |
| HTML5 | Page structure |
| CSS3 | Styling and layout |
| JavaScript | Frontend interactivity |
| Composer | Dependency management |
| PHPMailer | Email communication |
| TCPDF | PDF document generation |
| Google API Client | Integration with Google services |
| Git / GitHub | Version control |

## 🏗️ Application Architecture

The project uses a custom application architecture based on Object-Oriented Programming (OOP) and separation of concerns.

The main components include:

- **Core** – fundamental application mechanisms, including the dependency container, kernel, and page handling.
- **Router** – handles HTTP request routing.
- **Middleware** – handles request processing, language, currency, and user context.
- **Managers** – contain business logic and coordinate application operations.
- **Repositories** – responsible for database communication and data operations.
- **Config** – application and database configuration.
- **Views** – presentation layer.

This structure makes the application easier to maintain, extend, and develop further.

## 🛠️ Requirements

To run the application, you need:

- PHP version compatible with the project dependencies.
- MySQL.
- Composer.
- A web server (e.g. Apache).
- PHP extensions required by the installed dependencies.

## 🚀 Installation and Configuration

### 1. Clone the repository

```bash
git clone https://github.com/03sjakub/PiwonieOdPawla2.0.git
```

Navigate to the project directory:

```bash
cd PiwonieOdPawla2.0
```

### 2. Install dependencies

```bash
composer install
```

### 3. Configure the database

Create a MySQL/MariaDB database and import the table structure from `database/schema.sql`, for example:

```bash
mysql -u root -p piwonie_od_pawla < database/schema.sql
```

or use the Import tab in phpMyAdmin.

### 4. Configure environment variables

Create a `.env` file in the project's root directory.

Example configuration:

```env
DB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME=piwonie_od_pawla
FURGONETKA_MAP_KEY=
```

Make sure to provide all other required configuration values, including email credentials and settings for external service integrations.

### 5. Run the application

Configure Apache to point to the project directory and open the application in your web browser.

## 🧪 Tests

The project uses PHPUnit. Install it once as a development dependency:

```bash
composer require --dev phpunit/phpunit
```

Run the tests:

```bash
composer test
```

The tests do not need a database. They cover form validation, delivery costs and cash on delivery fees, cart validation, language and currency selection, routing, helper functions and page descriptions. They also check that Polish and English translations have the same keys and that every view and asset referenced in the code exists.

## 🔐 Security

The application uses PHP session management and session cookie security settings, including `HttpOnly`, `Secure`, and `SameSite`.

Credentials for external services should be stored in environment variables. The `.env` file must not be committed to the public repository.

## 👨‍💻 Author

Developed and maintained independently by **Jakub Szymański**.

GitHub: [@03sjakub](https://github.com/03sjakub)

---

*Piwonie od Pawła – an online store dedicated to peonies.*