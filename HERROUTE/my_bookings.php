
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit();
}

$user_id = $_SESSION["user_id"];

$stmt = $conn->prepare(
    "SELECT * FROM bus_bookings
     WHERE user_id = ?
     ORDER BY travel_date DESC, travel_time DESC"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>HERROUTE | My Bookings</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #fff5f8;
    color: #333;
}

.navbar {
    background: white;
    padding: 18px 8%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 12px rgba(0,0,0,0.05);
}

.logo {
    color: #e75480;
    font-size: 25px;
    font-weight: bold;
}

.navbar a {
    text-decoration: none;
    color: #e75480;
    font-weight: bold;
}

.container {
    max-width: 950px;
    margin: 45px auto;
    padding: 20px;
}

.heading {
    text-align: center;
    margin-bottom: 30px;
}

.heading h1 {
    color: #d6336c;
    margin-bottom: 10px;
}

.heading p {
    color: #888;
}

.booking-card {
    background: white;
    padding: 25px;
    margin-bottom: 20px;
    border-radius: 18px;
    box-shadow: 0 5px 20px rgba(214,51,108,0.08);
    border-left: 5px solid #e75480;
}

.route {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 22px;
}

.location h3 {
    color: #d6336c;
    margin-bottom: 6px;
}

.location p {
    color: #888;
    font-size: 13px;
}

.arrow {
    font-size: 25px;
    color: #e75480;
}

.details {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
    border-top: 1px solid #f5dce5;
    padding-top: 18px;
}

.detail {
    font-size: 14px;
    color: #666;
}

.detail strong {
    display: block;
    color: #333;
    margin-top: 5px;
}

.status {
    display: inline-block;
    margin-top: 18px;
    padding: 7px 15px;
    border-radius: 20px;
    background: #fff0d9;
    color: #a46100;
    font-size: 13px;
    font-weight: bold;
}

.empty {
    background: white;
    padding: 45px 20px;
    text-align: center;
    border-radius: 18px;
    color: #888;
}

.book-btn {
    display: inline-block;
    margin-top: 20px;
    padding: 12px 25px;
    background: #e75480;
    color: white;
    text-decoration: none;
    border-radius: 10px;
}

@media(max-width: 600px) {
    .details {
        grid-template-columns: 1fr;
    }

    .booking-card {
        padding: 20px;
    }
}
.cancel-btn {
    margin-top: 18px;
    padding: 11px 20px;
    background: #fff0f2;
    color: #d6336c;
    border: 1px solid #f2b8c8;
    border-radius: 9px;
    font-weight: bold;
    cursor: pointer;
}

.cancel-btn:hover {
    background: #d6336c;
    color: white;
}
</style>
</head>

<body>

<div class="navbar">
    <div class="logo">HERROUTE ♡</div>
    <a href="dashboard.php">← Dashboard</a>
</div>

<div class="container">

    <div class="heading">
        <h1>My Bookings ♡</h1>
        <p>All your journeys, together in one place.</p>
    </div>

    <?php if ($result->num_rows > 0): ?>

        <?php while ($booking = $result->fetch_assoc()): ?>

            <div class="booking-card">

                <div class="route">

                    <div class="location">
                        <h3><?php echo htmlspecialchars($booking["pickup_point"]); ?></h3>
                        <p>Pickup Location</p>
                    </div>

                    <div class="arrow">→</div>

                    <div class="location">
                        <h3><?php echo htmlspecialchars($booking["to_city"]); ?></h3>
                        <p>Drop Location</p>
                    </div>

                </div>

                <div class="details">

                    <div class="detail">
                        Travel Date
                        <strong>
                            <?php echo date("d M Y", strtotime($booking["travel_date"])); ?>
                        </strong>
                    </div>

                    <div class="detail">
                        Departure Time
                        <strong>
                            <?php echo date("h:i A", strtotime($booking["travel_time"])); ?>
                        </strong>
                    </div>

                    <div class="detail">
                        Passengers
                        <strong>
                            <?php echo (int)$booking["passengers"]; ?>
                        </strong>
                    </div>

                    <div class="detail">
                        HERROUTE Care Kit
                        <strong>
                            <?php echo $booking["care_kit"] ? "Added ♡" : "Not Added"; ?>
                        </strong>
                    </div>

                </div>

                <span class="status">
    <?php echo htmlspecialchars($booking["booking_status"]); ?>
</span>

<?php if ($booking["booking_status"] === "Pending"): ?>
<form action="cancel_booking.php" method="POST"
onsubmit="return confirm('Are you sure you want to cancel?');">

    <input type="hidden" name="booking_id"
    value="<?php echo (int)$booking['id']; ?>">

    <button type="submit" class="cancel-btn">
        Cancel Booking
    </button>

</form>
<?php endif; ?>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty">
            <h2>No bookings yet ♡</h2>
            <p>Your shuttle bookings will appear here.</p>

            <a href="bus_booking.php" class="book-btn">
                Book Your Shuttle
            </a>
        </div>

    <?php endif; ?>

</div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
