
<?php
require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    exit("Invalid request.");
}

// GET REGISTRATION DETAILS
$full_name = trim($_POST["full_name"] ?? "");
$email = strtolower(trim($_POST["email"] ?? ""));
$phone = trim($_POST["phone"] ?? "");
$password = $_POST["password"] ?? "";
$confirm_password = $_POST["confirm_password"] ?? "";

// VALIDATION
if (
    $full_name === "" ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    !preg_match('/^[0-9]{10}$/', $phone) ||
    strlen($password) < 8
) {
    exit("Please enter valid registration details.");
}

// CHECK PASSWORD
if ($password !== $confirm_password) {
    exit("Passwords do not match.");
}

// CHECK IF EMAIL ALREADY EXISTS
$checkStmt = $conn->prepare(
    "SELECT id FROM users WHERE email = ? LIMIT 1"
);

$checkStmt->bind_param("s", $email);
$checkStmt->execute();

$existingUser = $checkStmt->get_result()->fetch_assoc();

$checkStmt->close();

if ($existingUser) {
    exit(
        "This email address is already registered. "
        . "Please login or use a different email address."
    );
}

// HASH PASSWORD
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// INSERT NEW USER
try {

    $stmt = $conn->prepare(
        "INSERT INTO users (full_name, email, phone, password_hash)
         VALUES (?, ?, ?, ?)"
    );

    $stmt->bind_param(
        "ssss",
        $full_name,
        $email,
        $phone,
        $password_hash
    );

    $stmt->execute();

    $stmt->close();

    echo "
    <!DOCTYPE html>
    <html>
    <head>
        <title>HERROUTE Registration</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                background: #fff5fa;
                text-align: center;
                padding: 80px 20px;
            }
            .box {
                background: white;
                max-width: 450px;
                margin: auto;
                padding: 35px;
                border-radius: 15px;
                box-shadow: 0 3px 15px rgba(0,0,0,0.08);
            }
            h2 { color: #d63384; }
            a {
                display: inline-block;
                background: #d63384;
                color: white;
                padding: 12px 25px;
                border-radius: 8px;
                text-decoration: none;
                margin-top: 15px;
            }
        </style>
    </head>
    <body>
        <div class='box'>
            <h2>Registration Successful!</h2>
            <p>Welcome to HERROUTE. Your account has been created.</p>
            <a href='login.html'>Login Now</a>
        </div>
    </body>
    </html>
    ";

} catch (mysqli_sql_exception $e) {

    if ((int)$e->getCode() === 1062) {
        exit("This email or phone number is already registered.");
    }

    error_log($e->getMessage());
    exit("Registration failed. Please try again later.");
}

$conn->close();
?>
