
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "db.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit();
}

$message = "";

// UPDATE BOOKING STATUS
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $booking_id = (int)($_POST["booking_id"] ?? 0);
    $new_status = $_POST["new_status"] ?? "";

    if (
        $booking_id > 0 &&
        in_array($new_status, ["Confirmed", "Cancelled"], true)
    ) {

        $stmt = $conn->prepare(
            "UPDATE bus_bookings
             SET booking_status = ?
             WHERE id = ? AND booking_status = 'Pending'"
        );

        $stmt->bind_param("si", $new_status, $booking_id);
        $stmt->execute();

        $message = $stmt->affected_rows > 0
            ? "Booking status updated successfully!"
            : "No change made. Check the booking status.";

        $stmt->close();
    }
}

// DASHBOARD STATISTICS

$totalUsers = $conn->query(
    "SELECT COUNT(*) AS total FROM users"
)->fetch_assoc()["total"];

$totalBookings = $conn->query(
    "SELECT COUNT(*) AS total FROM bus_bookings"
)->fetch_assoc()["total"];

$pendingBookings = $conn->query(
    "SELECT COUNT(*) AS total FROM bus_bookings
     WHERE booking_status='Pending'"
)->fetch_assoc()["total"];

$confirmedBookings = $conn->query(
    "SELECT COUNT(*) AS total FROM bus_bookings
     WHERE booking_status='Confirmed'"
)->fetch_assoc()["total"];

// REGISTERED USERS

$users = $conn->query(
    "SELECT id, full_name, email, phone, created_at
     FROM users
     ORDER BY id DESC"
);

// SEARCH AND FILTER VALUES

$search = trim($_GET["search"] ?? "");
$status = $_GET["status"] ?? "";
$travel_date = $_GET["travel_date"] ?? "";

$allowedStatuses = ["Pending", "Confirmed", "Cancelled"];

if (!in_array($status, $allowedStatuses, true)) {
    $status = "";
}

if (
    $travel_date !== "" &&
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $travel_date)
) {
    $travel_date = "";
}

// FILTERED BOOKINGS WITH CARE KIT DETAILS

$sql = "SELECT
            b.*,
            u.full_name,
            u.email,
            c.selected_items AS care_kit_items
        FROM bus_bookings b
        LEFT JOIN users u ON b.user_id = u.id
        LEFT JOIN user_care_kit c ON c.user_id = b.user_id
        WHERE (
            ? = ''
            OR CAST(b.id AS CHAR) LIKE CONCAT('%', ?, '%')
            OR u.full_name LIKE CONCAT('%', ?, '%')
            OR u.email LIKE CONCAT('%', ?, '%')
        )
        AND (? = '' OR b.booking_status = ?)
        AND (? = '' OR b.travel_date = ?)
        ORDER BY b.id DESC";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "ssssssss",
    $search,
    $search,
    $search,
    $search,
    $status,
    $status,
    $travel_date,
    $travel_date
);

$stmt->execute();
$bookings = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>HERROUTE Admin Dashboard</title>

<style>

* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    margin: 0;
    background: #fff5f9;
    color: #333;
}

/* HEADER */

header {
    background: #e83e8c;
    color: white;
    padding: 20px 30px;

    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.header-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.logout,
.manage-users,
.booking-reports {
    background: white;
    color: #d63384;
    padding: 11px 18px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: bold;
    display: inline-block;
}

/* MAIN CONTAINER */

.container {
    max-width: 1400px;
    margin: auto;
    padding: 25px;
}

/* STATISTICS */

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 18px;
    margin-bottom: 30px;
}

.stat-card,
.section {
    background: white;
    padding: 22px;
    border-radius: 14px;
    box-shadow: 0 3px 12px #0000000d;
}

.stat-card p {
    color: #777;
}

.stat-card h2 {
    color: #d63384;
    font-size: 30px;
}

.section {
    margin-bottom: 25px;
}

.section h2 {
    color: #d63384;
}

/* TABLE */

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 900px;
}

th,
td {
    padding: 13px;
    text-align: left;
    border-bottom: 1px solid #f1dce7;
    vertical-align: top;
}

th {
    background: #fff0f6;
    color: #b52b70;
}

/* CARE KIT */

.care-item {
    display: block;
    background: #fff0f6;
    color: #b52b70;
    padding: 6px 9px;
    border-radius: 6px;
    margin: 4px 0;
    font-size: 12px;
    font-weight: bold;
    width: fit-content;
}

.no-care {
    color: #999;
    font-size: 12px;
}

/* INPUTS AND BUTTONS */

input,
select {
    padding: 10px;
    border: 1px solid #e5c5d5;
    border-radius: 7px;
}

button {
    background: #e83e8c;
    color: white;
    padding: 10px 14px;
    border: none;
    border-radius: 7px;
    cursor: pointer;
}

button:hover {
    background: #c92d76;
}

.filter-form {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin: 18px 0;
}

.reset {
    color: #d63384;
    text-decoration: none;
    padding: 10px;
}

.message {
    padding: 13px;
    background: #ffe1ef;
    color: #a61e60;
    border-radius: 8px;
    margin-bottom: 20px;
}

/* MOBILE RESPONSIVE */

@media(max-width: 600px) {

    .container {
        padding: 12px;
    }

    header {
        padding: 16px;
    }

    .filter-form input,
    .filter-form select,
    .filter-form button {
        width: 100%;
    }

    .header-buttons a {
        font-size: 12px;
        padding: 9px;
    }

}

</style>

</head>

<body>

<!-- HEADER -->

<header>

    <h2>HERROUTE Admin Panel</h2>

    <div class="header-buttons">

        <a href="admin_users.php" class="manage-users">
            Manage Users
        </a>

        <a href="admin_booking_report.php" class="booking-reports">
            Booking Reports
        </a>

        <a href="admin_logout.php" class="logout">
            Logout
        </a>

    </div>

</header>


<div class="container">

    <h2>Welcome, Administrator!</h2>

    <p>Manage your HERROUTE platform here.</p>


    <!-- SUCCESS MESSAGE -->

    <?php if ($message): ?>

        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>


    <!-- DASHBOARD STATISTICS -->

    <div class="stats">

        <div class="stat-card">
            <p>Total Registered Users</p>
            <h2><?php echo (int)$totalUsers; ?></h2>
        </div>

        <div class="stat-card">
            <p>Total Shuttle Bookings</p>
            <h2><?php echo (int)$totalBookings; ?></h2>
        </div>

        <div class="stat-card">
            <p>Pending Bookings</p>
            <h2><?php echo (int)$pendingBookings; ?></h2>
        </div>

        <div class="stat-card">
            <p>Confirmed Bookings</p>
            <h2><?php echo (int)$confirmedBookings; ?></h2>
        </div>

    </div>


    <!-- REGISTERED USERS -->

    <div class="section">

        <h2>Registered Users</h2>

        <div class="table-wrapper">

            <table>

                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Joined</th>
                </tr>

                <?php while ($user = $users->fetch_assoc()): ?>

                <tr>

                    <td><?php echo (int)$user["id"]; ?></td>

                    <td>
                        <?php echo htmlspecialchars($user["full_name"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($user["email"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($user["phone"] ?? ""); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($user["created_at"]); ?>
                    </td>

                </tr>

                <?php endwhile; ?>

            </table>

        </div>

    </div>


    <!-- SHUTTLE BOOKING MANAGEMENT -->

    <div class="section">

        <h2>Shuttle Booking Management</h2>

        <form method="GET" class="filter-form">

            <input
                type="text"
                name="search"
                placeholder="Search name, email or booking ID"
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <select name="status">

                <option value="">All Booking Statuses</option>

                <option value="Pending"
                    <?php if ($status === "Pending") echo "selected"; ?>>
                    Pending
                </option>

                <option value="Confirmed"
                    <?php if ($status === "Confirmed") echo "selected"; ?>>
                    Confirmed
                </option>

                <option value="Cancelled"
                    <?php if ($status === "Cancelled") echo "selected"; ?>>
                    Cancelled
                </option>

            </select>

            <input
                type="date"
                name="travel_date"
                value="<?php echo htmlspecialchars($travel_date); ?>"
            >

            <button type="submit">
                Search / Filter
            </button>

            <a href="admin_dashboard.php" class="reset">
                Reset
            </a>

        </form>


        <div class="table-wrapper">

            <table>

                <tr>
                    <th>Booking ID</th>
                    <th>User</th>
                    <th>Route</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Passengers</th>
                    <th>Care Kit</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>


                <?php if ($bookings->num_rows > 0): ?>

                    <?php while ($booking = $bookings->fetch_assoc()): ?>

                    <tr>

                        <td>
                            <?php echo (int)$booking["id"]; ?>
                        </td>

                        <td>

                            <?php echo htmlspecialchars($booking["full_name"] ?? "Unknown"); ?>

                            <br>

                            <small>
                                <?php echo htmlspecialchars($booking["email"] ?? ""); ?>
                            </small>

                        </td>

                        <td>

                            <?php echo htmlspecialchars($booking["pickup_point"]); ?>

                            →

                            <?php echo htmlspecialchars($booking["to_city"]); ?>

                        </td>

                        <td>
                            <?php echo htmlspecialchars($booking["travel_date"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($booking["travel_time"]); ?>
                        </td>

                        <td>
                            <?php echo (int)$booking["passengers"]; ?>
                        </td>

                        <!-- CARE KIT DETAILS -->

                        <td>

                            <?php

                            $careItems = json_decode(
                                $booking["care_kit_items"] ?? "[]",
                                true
                            );

                            if (
                                is_array($careItems) &&
                                count($careItems) > 0
                            ):

                            ?>

                                <?php foreach ($careItems as $item): ?>

                                    <span class="care-item">
                                        <?php echo htmlspecialchars($item); ?>
                                    </span>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <span class="no-care">
                                    No preferences saved
                                </span>

                            <?php endif; ?>

                        </td>


                        <!-- BOOKING STATUS -->

                        <td>
                            <?php echo htmlspecialchars($booking["booking_status"]); ?>
                        </td>


                        <!-- ACTIONS -->

                        <td>

                            <a
                                href="admin_booking_details.php?id=<?php echo (int)$booking['id']; ?>"
                                style="
                                    display:inline-block;
                                    background:#e83e8c;
                                    color:white;
                                    padding:9px 12px;
                                    border-radius:7px;
                                    text-decoration:none;
                                    margin-bottom:8px;
                                "
                            >
                                View Details
                            </a>


                            <?php if ($booking["booking_status"] === "Pending"): ?>

                            <form method="POST">

                                <input
                                    type="hidden"
                                    name="booking_id"
                                    value="<?php echo (int)$booking["id"]; ?>"
                                >

                                <select name="new_status">

                                    <option value="Confirmed">
                                        Confirm
                                    </option>

                                    <option value="Cancelled">
                                        Cancel
                                    </option>

                                </select>

                                <button type="submit">
                                    Update
                                </button>

                            </form>

                            <?php else: ?>

                                <p>No action</p>

                            <?php endif; ?>

                        </td>

                    </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="9">
                            No matching bookings found.
                        </td>

                    </tr>

                <?php endif; ?>

            </table>

        </div>

    </div>

</div>

</body>
</html>

<?php
$stmt->close();
?>

