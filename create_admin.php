
<?php
require_once "db.php";

$username = "admin";
$password = "HerRoute@123";

$check = $conn->prepare("SELECT id FROM admins WHERE username = ?");
$check->bind_param("s", $username);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    echo "Admin account already exists!";
} else {
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare(
        "INSERT INTO admins (username, password) VALUES (?, ?)"
    );

    $stmt->bind_param("ss", $username, $hashedPassword);

    if ($stmt->execute()) {
        echo "Admin account created successfully!";
        echo "<br>Username: admin";
        echo "<br>Password: HerRoute@123";
    } else {
        echo "Error creating admin account.";
    }
}
?>
