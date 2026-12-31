
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit();
}

$userName = htmlspecialchars($_SESSION["user_name"] ?? "User");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>HERROUTE | My Dashboard</title>

    <link rel="stylesheet" href="style.css">

    <style>
        .dashboard {
            max-width: 1100px;
            margin: 60px auto;
            padding: 25px;
        }

        .welcome-card {
            background: linear-gradient(135deg, #ffe0ed, #fff5f9);
            padding: 40px;
            border-radius: 22px;
            margin-bottom: 30px;
        }

        .welcome-card h1 {
            color: #d94f86;
            margin-bottom: 12px;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .dashboard-card {
            display: block;
            background: white;
            border: 1px solid #f5d5e2;
            border-radius: 18px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            text-decoration: none;
            transition: 0.3s ease;
        }

        .dashboard-card h3 {
            color: #d94f86;
            margin-bottom: 12px;
        }

        .dashboard-card p {
            color: #666;
            line-height: 1.6;
        }

        .dashboard-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 10px 25px rgba(217,79,134,0.15);
            border-color: #e85d93;
        }

        .card-link {
            display: inline-block;
            margin-top: 12px;
            color: #d94f86;
            font-weight: 600;
        }

        .logout-btn {
            display: inline-block;
            margin-top: 25px;
            padding: 12px 25px;
            background: #e85d93;
            color: white;
            text-decoration: none;
            border-radius: 25px;
        }

        @media (max-width: 600px) {
            .dashboard {
                margin: 25px auto;
                padding: 15px;
            }

            .welcome-card {
                padding: 25px;
            }
        }
    </style>
</head>

<body class="auth-page">

    <header class="navbar">

        <a href="index.html" class="brand">
            <div>
                <h2>HERROUTE</h2>
                <span>Your Journey, Your Care ♡</span>
            </div>
        </a>

        <a href="logout.php" class="back-home">
            Logout
        </a>

    </header>

    <main class="dashboard">

        <section class="welcome-card">

            <h1>Welcome, <?php echo $userName; ?>! ♡</h1>

            <p>
                Your HERROUTE journey starts here.
                Travel comfortably, safely and confidently.
            </p>

        </section>

        <section class="dashboard-grid">

            <!-- PERIOD TRACKER -->
            <a href="period_tracker.php" class="dashboard-card">

                <h3>♡ Period Tracker</h3>

                <p>
                    Keep track of your cycle and important dates.
                </p>

                <span class="card-link">Open Tracker →</span>

            </a>

            <!-- BUS BOOKING -->
            <div class="dashboard-card">

                <h3>🚌 Bus Booking</h3>

                <p>Book your comfortable local shuttle.</p>

                <a href="bus_booking.php" class="card-link">
                    Book a Shuttle →
                </a>

                <br><br>

                <a href="my_bookings.php" class="card-link">
                    My Bookings →
                </a>

            </div>

            <!-- CARE KIT -->
            <a href="care_kit.php" class="dashboard-card">

                <h3>✿ Care Kit</h3>

                <p>
                    Select and save your preferred travel
                    and period-care essentials.
                </p>

                <span class="card-link">
                    Open Care Kit →
                </span>

            </a>

            <!-- MY PROFILE -->
            <a href="my_profile.php" class="dashboard-card">

                <h3>♡ My Profile</h3>

                <p>
                    View and manage your personal information,
                    password and account details.
                </p>

                <span class="card-link">
                    Manage Profile →
                </span>

            </a>

        </section>

        <a href="logout.php" class="logout-btn">
            Logout →
        </a>

    </main>

</body>
</html>
