
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "db.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit();
}

// Statistics
$total = $conn->query("SELECT COUNT(*) AS total FROM bus_bookings")->fetch_assoc()["total"];
$pending = $conn->query("SELECT COUNT(*) AS total FROM bus_bookings WHERE booking_status='Pending'")->fetch_assoc()["total"];
$confirmed = $conn->query("SELECT COUNT(*) AS total FROM bus_bookings WHERE booking_status='Confirmed'")->fetch_assoc()["total"];
$cancelled = $conn->query("SELECT COUNT(*) AS total FROM bus_bookings WHERE booking_status='Cancelled'")->fetch_assoc()["total"];

// EXCEL XLSX EXPORT
if (isset($_GET["export"]) && $_GET["export"] === "excel") {

    if (!class_exists("ZipArchive")) {
        die("Enable the PHP Zip extension in XAMPP php.ini and restart Apache.");
    }

    $result = $conn->query(
        "SELECT b.id, u.full_name, u.email, b.pickup_point,
                b.to_city, b.travel_date, b.travel_time,
                b.passengers, b.care_kit, b.booking_status, b.created_at
         FROM bus_bookings b
         LEFT JOIN users u ON b.user_id = u.id
         ORDER BY b.id DESC"
    );

    $rows = [[
        "Booking ID", "Passenger Name", "Email", "Pickup Point",
        "Drop Location", "Travel Date", "Travel Time", "Passengers",
        "Care Kit", "Booking Status", "Booking Created"
    ]];

    while ($row = $result->fetch_assoc()) {
        $rows[] = [
            $row["id"],
            $row["full_name"] ?? "",
            $row["email"] ?? "",
            $row["pickup_point"] ?? "",
            $row["to_city"] ?? "",
            $row["travel_date"] ?? "",
            $row["travel_time"] ?? "",
            $row["passengers"],
            $row["care_kit"] ?? "",
            $row["booking_status"] ?? "",
            $row["created_at"] ?? ""
        ];
    }

    $sheetRows = "";

    foreach ($rows as $rowIndex => $row) {
        $sheetRows .= '<row r="' . ($rowIndex + 1) . '">';

        foreach ($row as $columnIndex => $value) {
            $column = "";
            $number = $columnIndex + 1;

            while ($number > 0) {
                $remainder = ($number - 1) % 26;
                $column = chr(65 + $remainder) . $column;
                $number = intdiv($number - 1, 26);
            }

            $cell = $column . ($rowIndex + 1);

            $sheetRows .= '<c r="' . $cell . '" t="inlineStr"><is><t xml:space="preserve">'
                . htmlspecialchars((string)$value, ENT_XML1 | ENT_QUOTES, "UTF-8")
                . '</t></is></c>';
        }

        $sheetRows .= '</row>';
    }

    $sheetXML = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
    <worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <sheetData>' . $sheetRows . '</sheetData>
    </worksheet>';

    $workbookXML = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
    <workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"
    xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
    <sheets><sheet name="HERROUTE Bookings" sheetId="1" r:id="rId1"/></sheets>
    </workbook>';

    $relsXML = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
    <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1"
    Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet"
    Target="worksheets/sheet1.xml"/>
    </Relationships>';

    $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
    <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1"
    Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument"
    Target="xl/workbook.xml"/>
    </Relationships>';

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
    <Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
    <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
    </Types>';

    $tempFile = tempnam(sys_get_temp_dir(), "herroute_");
    $zip = new ZipArchive();

    if ($zip->open($tempFile, ZipArchive::OVERWRITE) !== true) {
        die("Unable to create Excel file.");
    }

    $zip->addFromString("[Content_Types].xml", $contentTypes);
    $zip->addFromString("_rels/.rels", $rootRels);
    $zip->addFromString("xl/workbook.xml", $workbookXML);
    $zip->addFromString("xl/_rels/workbook.xml.rels", $relsXML);
    $zip->addFromString("xl/worksheets/sheet1.xml", $sheetXML);

    $zip->close();

    header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
    header("Content-Disposition: attachment; filename=HERROUTE_Booking_Report.xlsx");
    header("Content-Length: " . filesize($tempFile));

    readfile($tempFile);
    unlink($tempFile);
    exit();
}

// Search and filter
$search = trim($_GET["search"] ?? "");
$status = $_GET["status"] ?? "";
$date = $_GET["date"] ?? "";

$sql = "SELECT b.*, u.full_name, u.email
        FROM bus_bookings b
        LEFT JOIN users u ON b.user_id = u.id
        WHERE 1=1";

$params = [];
$types = "";

if ($search !== "") {
    $sql .= " AND (CAST(b.id AS CHAR) LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)";
    $term = "%" . $search . "%";
    $params = array_merge($params, [$term, $term, $term]);
    $types .= "sss";
}

if (in_array($status, ["Pending", "Confirmed", "Cancelled"], true)) {
    $sql .= " AND b.booking_status = ?";
    $params[] = $status;
    $types .= "s";
}

if ($date !== "") {
    $sql .= " AND b.travel_date = ?";
    $params[] = $date;
    $types .= "s";
}

$sql .= " ORDER BY b.id DESC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$bookings = $stmt->get_result();

function clean($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>HERROUTE | Booking Reports</title>

<style>
* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    margin: 0;
    background: #fff5f9;
    color: #40313a;
}

header {
    background: white;
    padding: 20px 5%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    box-shadow: 0 3px 15px #e8cbd8;
}

.logo {
    color: #d63384;
    font-size: 25px;
    font-weight: bold;
}

.header-link {
    background: #fff0f6;
    color: #c52d78;
    padding: 11px 16px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: bold;
}

.container {
    max-width: 1250px;
    margin: 30px auto;
    padding: 0 18px;
}

.heading {
    margin-bottom: 25px;
}

.heading h1 {
    color: #d63384;
    margin-bottom: 8px;
}

.heading p {
    color: #887681;
}

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 18px;
    margin-bottom: 28px;
}

.card {
    background: white;
    padding: 23px;
    border-radius: 15px;
    box-shadow: 0 4px 15px #e8cbd8;
    border: 1px solid #f8dce9;
}

.card p {
    color: #887681;
    margin: 0 0 12px;
}

.card h2 {
    margin: 0;
    font-size: 32px;
    color: #d63384;
}

.card.total { border-top: 5px solid #d63384; }
.card.pending { border-top: 5px solid #f0ad4e; }
.card.confirmed { border-top: 5px solid #28a879; }
.card.cancelled { border-top: 5px solid #dc596e; }

.panel {
    background: white;
    padding: 24px;
    border-radius: 15px;
    box-shadow: 0 4px 15px #e8cbd8;
    margin-bottom: 25px;
}

.panel h2 {
    color: #c52d78;
    margin-top: 0;
}

.filters {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
}

input, select {
    padding: 12px;
    border: 1px solid #edc7d9;
    border-radius: 8px;
    outline: none;
    background: #fffafd;
    min-width: 150px;
}

input:focus, select:focus {
    border-color: #d63384;
}

.btn {
    border: none;
    padding: 12px 17px;
    border-radius: 8px;
    cursor: pointer;
    text-decoration: none;
    font-weight: bold;
    display: inline-block;
    font-size: 14px;
}

.search-btn, .export-btn {
    background: #d63384;
    color: white;
}

.reset-btn {
    background: #f2e8ee;
    color: #7b5267;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 1050px;
    border-collapse: collapse;
}

th {
    background: #ffe6f0;
    color: #ad286a;
    padding: 15px 12px;
    text-align: left;
    font-size: 13px;
}

td {
    padding: 14px 12px;
    border-bottom: 1px solid #f5e5ed;
    font-size: 13px;
}

tr:hover td {
    background: #fff9fc;
}

.status {
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.Pending {
    background: #fff0d4;
    color: #a56a00;
}

.Confirmed {
    background: #dff7eb;
    color: #168052;
}

.Cancelled {
    background: #ffe2e5;
    color: #c43e50;
}

.empty {
    text-align: center;
    padding: 30px;
    color: #887681;
}

.footer {
    text-align: center;
    color: #a58c9a;
    padding: 20px;
    font-size: 13px;
}

@media(max-width: 600px) {
    .container {
        margin-top: 20px;
    }

    .panel {
        padding: 16px;
    }

    header {
        padding: 16px;
    }
}
</style>
</head>

<body>

<header>
    <div class="logo">♡ HERROUTE</div>
    <a href="admin_dashboard.php" class="header-link">
        ← Admin Dashboard
    </a>
</header>

<div class="container">

    <div class="heading">
        <h1>Booking Reports</h1>
        <p>Manage and review HERROUTE shuttle booking records.</p>
    </div>

    <div class="stats">

        <div class="card total">
            <p>Total Bookings</p>
            <h2><?php echo (int)$total; ?></h2>
        </div>

        <div class="card pending">
            <p>Pending Bookings</p>
            <h2><?php echo (int)$pending; ?></h2>
        </div>

        <div class="card confirmed">
            <p>Confirmed Bookings</p>
            <h2><?php echo (int)$confirmed; ?></h2>
        </div>

        <div class="card cancelled">
            <p>Cancelled Bookings</p>
            <h2><?php echo (int)$cancelled; ?></h2>
        </div>

    </div>

    <div class="panel">
        <h2>Find Booking Records</h2>

        <form method="GET" class="filters">

            <input type="text" name="search"
                placeholder="Booking ID, name or email"
                value="<?php echo clean($search); ?>">

            <select name="status">
                <option value="">All Statuses</option>
                <option value="Pending" <?php if($status==="Pending") echo "selected"; ?>>Pending</option>
                <option value="Confirmed" <?php if($status==="Confirmed") echo "selected"; ?>>Confirmed</option>
                <option value="Cancelled" <?php if($status==="Cancelled") echo "selected"; ?>>Cancelled</option>
            </select>

            <input type="date" name="date" value="<?php echo clean($date); ?>">

            <button type="submit" class="btn search-btn">Search</button>

            <a href="admin_booking_report.php" class="btn reset-btn">Reset</a>

        </form>
    </div>

    <div class="panel">

        <h2>All Booking Records</h2>

        <a href="admin_booking_report.php?export=excel" class="btn export-btn">
            ↓ Download Excel Report (.xlsx)
        </a>

        <br><br>

        <div class="table-wrap">

            <table>
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Passenger</th>
                        <th>Email</th>
                        <th>Pickup</th>
                        <th>Drop</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Passengers</th>
                        <th>Care Kit</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($bookings->num_rows > 0): ?>

                    <?php while ($booking = $bookings->fetch_assoc()): ?>

                    <tr>
                        <td>#<?php echo (int)$booking["id"]; ?></td>
                        <td><?php echo clean($booking["full_name"] ?? "Unknown"); ?></td>
                        <td><?php echo clean($booking["email"] ?? ""); ?></td>
                        <td><?php echo clean($booking["pickup_point"] ?? ""); ?></td>
                        <td><?php echo clean($booking["to_city"] ?? ""); ?></td>
                        <td><?php echo clean($booking["travel_date"] ?? ""); ?></td>
                        <td><?php echo clean($booking["travel_time"] ?? ""); ?></td>
                        <td><?php echo (int)$booking["passengers"]; ?></td>
                        <td><?php echo clean($booking["care_kit"] ?? ""); ?></td>
                        <td>
                            <span class="status <?php echo clean($booking["booking_status"]); ?>">
                                <?php echo clean($booking["booking_status"]); ?>
                            </span>
                        </td>
                    </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="10" class="empty">
                            No booking records found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>

    </div>

</div>

<div class="footer">
    HERROUTE © 2026 | Your Journey, Your Comfort.
</div>

</body>
</html>
