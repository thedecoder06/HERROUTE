
<?php
session_start();
require_once "db.php";

header("Content-Type: application/json; charset=utf-8");

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);
    exit();
}

$pickup = trim($_POST["pickup_point"] ?? "");
$drop = trim($_POST["drop_point"] ?? "");
$date = $_POST["travel_date"] ?? "";
$time = $_POST["travel_time"] ?? "";

if (!$pickup || !$drop || !$date || !$time || $pickup === $drop) {
    echo json_encode([
        "success" => false,
        "message" => "Please select all journey details."
    ]);
    exit();
}

$capacity = 30;

try {
    $stmt = $conn->prepare(
        "SELECT COALESCE(SUM(passengers), 0) AS booked
         FROM bus_bookings
         WHERE pickup_point = ?
         AND to_city = ?
         AND travel_date = ?
         AND travel_time = ?
         AND booking_status != 'Cancelled'"
    );

    if (!$stmt) {
        throw new Exception("Database query preparation failed.");
    }

    $stmt->bind_param("ssss", $pickup, $drop, $date, $time);

    if (!$stmt->execute()) {
        throw new Exception("Database query failed.");
    }

    $result = $stmt->get_result();

    if (!$result) {
        throw new Exception("Could not read booking records.");
    }

    $row = $result->fetch_assoc();

    $booked = (int)$row["booked"];
    $available = max(0, $capacity - $booked);

    echo json_encode([
        "success" => true,
        "capacity" => $capacity,
        "booked" => $booked,
        "available" => $available
    ]);

    $stmt->close();

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}

$conn->close();
?>
