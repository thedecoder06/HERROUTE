# 🌸 HERROUTE – Your Journey, Your Care

<p align="center">

**A Smart Menstrual Wellness & Journey Assistance Platform**

*Empowering women through technology, menstrual awareness, and personalized travel care.*

</p>

---

## 📌 About The Project

**HERROUTE** is a women-centric web-based platform designed to combine menstrual health management with convenient and comfortable journey planning.

The platform focuses on making travel easier for women, particularly during menstruation, by providing period tracking, journey assistance, bus booking facilities, and personalized menstrual care kits.

HERROUTE aims to create a supportive travel experience where women can plan their journeys while considering their menstrual cycle and individual care requirements.

The main idea behind HERROUTE is simple:

**"Your Journey, Your Care."**

## 🎯 Project Objectives

- To provide a simple menstrual cycle tracking system.
- To help users plan journeys according to their menstrual cycle.
- To provide a convenient bus booking facility.
- To offer personalized menstrual care products.
- To promote menstrual hygiene and awareness.
- To improve women's comfort and confidence while travelling.
- To integrate technology with women's everyday healthcare needs.

## ✨ Key Features

### 1. 👤 User Registration & Login

- Secure user registration.
- Individual user accounts.
- Login and logout functionality.
- Session-based authentication.
- Personalized user dashboard.

### 2. 🌷 Menstrual Cycle Tracker

The menstrual cycle tracking module allows users to:

- Enter their last period start date.
- Set their average menstrual cycle length.
- Record menstrual cycle information.
- View estimated upcoming period dates.
- Access personalized cycle information.

The system uses the information provided by users to estimate their upcoming menstrual dates.

*Note: Cycle predictions are estimates and are not medical diagnoses.*

### 3. 🚌 Smart Bus Booking System

HERROUTE includes a journey booking module designed to make travel more convenient.

Features include:

- Selection of boarding points.
- Selection of destination stops.
- Journey date selection.
- Bus seat selection.
- Booking confirmation.
- Booking information management.
- Seat availability management.

**Demo bus capacity:** 30 seats.

### 4. 💗 Personalized Menstrual Care Kit

One of the unique features of HERROUTE is its personalized menstrual care kit.

Users can explore different menstrual hygiene products and choose products according to their preferences.

**Available product categories:**

- Sanitary Pads
- Menstrual Cups
- Tampons
- Disposable Period Panties

**Additional care options:**

- Period-friendly healthy snacks.
- Menstrual comfort essentials.
- Company and brand preferences.
- Product-wise market price information.
- A complimentary ₹10 dark chocolate with the care kit.

The objective is to make essential menstrual care products more accessible during journeys.

### 5. 👩‍💼 Admin Panel

The administrative module provides management functionality.

Features include:

- Admin login authentication.
- User and booking management.
- Administrative dashboard.
- Access to relevant booking information.
- Management of platform operations.

### 6. 🔐 Security & Data Management

- PHP session-based authentication.
- User-specific data handling.
- MySQL database integration.
- Form validation.
- Database connection management.
- Restricted access to protected pages.

---

## 🛠️ Technologies Used

| Technology | Purpose |
|---|---|
| HTML5 | Website structure |
| CSS3 | Styling and responsive design |
| JavaScript | Client-side interactivity |
| PHP | Backend development |
| MySQL | Database management |
| XAMPP | Local development environment |
| Visual Studio Code | Code editor |
| Git & GitHub | Version control and source code hosting |

## 🏗️ System Architecture

HERROUTE follows a client-server architecture.

**Frontend:** HTML, CSS and JavaScript are used to create the user interface.

**Backend:** PHP handles server-side operations, authentication, booking processes and application logic.

**Database:** MySQL stores user information, menstrual cycle records and booking-related information.

**Development Environment:** XAMPP provides the local Apache server and MySQL database environment.

### Application Workflow

1. A user visits the HERROUTE website.
2. The user registers or logs into their account.
3. The user accesses their personalized dashboard.
4. The user can enter menstrual cycle information.
5. The user can explore journey booking facilities.
6. The user can select available journey options.
7. The user can explore personalized menstrual care kits.
8. The system processes and stores relevant information in the database.

---

## 🗄️ Database

**Database Name:** `herroute_db`

The application uses MySQL to manage its data.

Database operations are handled through PHP and MySQL connectivity.

The database supports the application's user authentication, menstrual tracking, journey booking and related management functionalities.

---

## 💻 Installation & Setup

Follow these steps to run HERROUTE locally.

### Prerequisites

Install the following software:

- XAMPP
- Visual Studio Code
- Web browser
- Git (optional)

### Step 1: Clone the Repository

```bash
git clone https://github.com/thedecoder06/HERROUTE.git
```

### Step 2: Move Project Files

Copy the project folder into the XAMPP `htdocs` directory.

Example:

```text
C:\xampp\htdocs\HERROUTE
```

### Step 3: Start XAMPP

Open XAMPP Control Panel and start:

- Apache
- MySQL

### Step 4: Create the Database

1. Open phpMyAdmin.
2. Create a database named `herroute_db`.
3. Import the project's SQL database file if one is included.

### Step 5: Configure Database Connection

Check the `db.php` file and configure the database credentials.

Example local configuration:

```php
<?php

$host = "localhost";
$username = "root";
$password = "";
$database = "herroute_db";

$conn = new mysqli(
    $host,
    $username,
    $password,
    $database
);

if ($conn->connect_error) {
    die("Database connection failed: "
        . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

?>
```

### Step 6: Run the Website

Open your browser and visit:

```text
http://localhost/HERROUTE/
```

The application should now run on your local XAMPP server.

---

## 📂 Project Repository

**GitHub Repository:**

https://github.com/thedecoder06/HERROUTE

## 🚀 Future Enhancements

HERROUTE has the potential to be developed further with the following features:

- AI-based menstrual cycle insights.
- More advanced personalized journey recommendations.
- Online payment integration.
- Real-time bus tracking.
- Digital booking tickets.
- SMS and email notifications.
- More advanced menstrual health resources.
- Expanded menstrual care product catalogue.
- Integration with verified bus operators.
- Mobile-friendly progressive web application.
- Cloud-based deployment.

## 🌍 Social Impact

HERROUTE aims to contribute towards:

- Better menstrual health awareness.
- Improved accessibility to menstrual hygiene products.
- More comfortable travel experiences for women.
- Technology-driven women's empowerment.
- Reducing the inconvenience associated with menstruation during travel.

## 🎓 Project Information

| Details | Information |
|---|---|
| Project Name | HERROUTE |
| Project Type | Web-Based Application |
| Domain | Women's Wellness & Travel Technology |
| Development Approach | Full-Stack Web Development |
| Frontend | HTML, CSS, JavaScript |
| Backend | PHP |
| Database | MySQL |
| Local Server | XAMPP |
| Code Editor | Visual Studio Code |
| Version Control | Git & GitHub |

## 👩‍💻 Developer

**Developed by:** Shibangi Sarkar

**Project:** HERROUTE – Your Journey, Your Care

**GitHub:** [@thedecoder06](https://github.com/thedecoder06)

---

## ❤️ Our Vision

We believe that menstruation should never become a barrier to travelling, exploring, learning or living freely.

HERROUTE is an initiative to combine menstrual wellness with smart travel assistance and create a more comfortable journey for women.

**HERROUTE – Your Journey, Your Care.** 🌸

---

<p align="center">

**Made with ❤️ for Women's Comfort, Care & Confidence.**

</p>
