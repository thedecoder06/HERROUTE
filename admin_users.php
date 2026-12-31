
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit();
}

$search = trim($_GET["search"] ?? "");

if ($search !== "") {
    $stmt = $conn->prepare(
        "SELECT id, full_name, email, phone, created_at
         FROM users
         WHERE full_name LIKE ? OR email LIKE ? OR phone LIKE ?
         ORDER BY id DESC"
    );

    $term = "%" . $search . "%";
    $stmt->bind_param("sss", $term, $term, $term);
    $stmt->execute();
    $users = $stmt->get_result();
} else {
    $users = $conn->query(
        "SELECT id, full_name, email, phone, created_at
         FROM users
         ORDER BY id DESC"
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>HERROUTE | User Management</title>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: #fff5f8;
    color: #333;
}

.container {
    max-width: 1100px;
    margin: auto;
}

h1 { color: #d63384; }

.subtitle { color: #777; }

.search-box {
    display: flex;
    gap: 10px;
    margin: 25px 0;
    flex-wrap: wrap;
}

input {
    flex: 1;
    min-width: 200px;
    padding: 13px;
    border: 1px solid #f0b6d0;
    border-radius: 8px;
    font-size: 15px;
}

button, .back {
    padding: 13px 20px;
    background: #e75491;
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    text-decoration: none;
}

.back {
    display: inline-block;
    background: #777;
    margin-bottom: 15px;
}

.table-box {
    background: white;
    padding: 20px;
    border-radius: 12px;
    overflow-x: auto;
    box-shadow: 0 3px 15px #eadce3;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    padding: 15px;
    border-bottom: 1px solid #f3e3eb;
    text-align: left;
}

th {
    background: #ffe3ef;
    color: #b52d6c;
}

.count {
    color: #d63384;
    font-weight: bold;
}
</style>
</head>

<body>

<div class="container">

<a href="admin_dashboard.php" class="back">← Back to Dashboard</a>

<h1>User Management</h1>
<p class="subtitle">View and search registered HERROUTE users.</p>

<form method="GET" class="search-box">
    <input
        type="text"
        name="search"
        placeholder="Search by name, email or phone..."
        value="<?php echo htmlspecialchars($search); ?>"
    >
    <button type="submit">Search</button>
</form>

<div class="table-box">

<p>Users found: <span class="count"><?php echo $users->num_rows; ?></span></p>

<table>
<thead>
<tr>
    <th>User ID</th>
    <th>Full Name</th>
    <th>Email Address</th>
    <th>Phone Number</th>
    <th>Registration Date</th>
</tr>
</thead>

<tbody>

<?php if ($users->num_rows > 0): ?>

<?php while ($user = $users->fetch_assoc()): ?>
<tr>
    <td><?php echo htmlspecialchars($user["id"]); ?></td>
    <td><?php echo htmlspecialchars($user["full_name"]); ?></td>
    <td><?php echo htmlspecialchars($user["email"]); ?></td>
    <td><?php echo htmlspecialchars($user["phone"] ?? "Not provided"); ?></td>
    <td><?php echo htmlspecialchars($user["created_at"] ?? "Not available"); ?></td>
</tr>
<?php endwhile; ?>

<?php else: ?>

<tr>
    <td colspan="5">No users found.</td>
</tr>

<?php endif; ?>

</tbody>
</table>

</div>
</div>

</body>
</html>
