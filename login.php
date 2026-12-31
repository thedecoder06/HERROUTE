
<?php
session_start();
require_once "db.php";

// DISPLAY FRIENDLY LOGIN ERROR
function showLoginError($message) {
    $safeMessage = htmlspecialchars($message, ENT_QUOTES, "UTF-8");

    echo "
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>HERROUTE | Login Error</title>

        <style>
            * {
                box-sizing: border-box;
            }

            body {
                margin: 0;
                min-height: 100vh;
                display: flex;
                justify-content: center;
                align-items: center;
                padding: 20px;
                font-family: Arial, sans-serif;
                background: #fff5fa;
            }

            .box {
                background: white;
                width: 100%;
                max-width: 420px;
                padding: 35px 25px;
                border-radius: 16px;
                text-align: center;
                box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            }

            h1 {
                color: #d63384;
                margin-bottom: 8px;
            }

            h2 {
                color: #a61e63;
                font-size: 21px;
            }

            .error {
                background: #ffe8ee;
                color: #a61e45;
                padding: 15px;
                border-radius: 9px;
                margin: 20px 0;
                line-height: 1.5;
            }

            a {
                display: inline-block;
                background: #d63384;
                color: white;
                padding: 13px 25px;
                border-radius: 8px;
                text-decoration: none;
                font-weight: bold;
            }

            a:hover {
                background: #b9256e;
            }

            p {
                color: #777;
                line-height: 1.5;
            }
        </style>
    </head>

    <body>

        <div class='box'>

            <h1>HERROUTE</h1>

            <h2>Login Unsuccessful</h2>

            <div class='error'>
                {$safeMessage}
            </div>

            <p>Please check your details and try again.</p>

            <a href='login.html'>Back to Login</a>

        </div>

    </body>
    </html>
    ";

    exit();
}


// CHECK REQUEST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.html");
    exit();
}


// GET DETAILS
$email = strtolower(trim($_POST["email"] ?? ""));
$password = $_POST["password"] ?? "";


// VALIDATION
if ($email === "" || $password === "") {
    showLoginError("Please enter your email and password.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    showLoginError("Please enter a valid email address.");
}


// FIND USER
$stmt = $conn->prepare(
    "SELECT id, full_name, email, password_hash
     FROM users
     WHERE email = ?
     LIMIT 1"
);

$stmt->bind_param("s", $email);
$stmt->execute();

$result = $stmt->get_result();


// VERIFY LOGIN
if ($result->num_rows === 1) {

    $user = $result->fetch_assoc();

    if (password_verify($password, $user["password_hash"])) {

        session_regenerate_id(true);

        $_SESSION["user_id"] = $user["id"];
        $_SESSION["user_name"] = $user["full_name"];
        $_SESSION["user_email"] = $user["email"];

        $stmt->close();
        $conn->close();

        header("Location: dashboard.php");
        exit();
    }
}


// INVALID CREDENTIALS
$stmt->close();
$conn->close();

showLoginError("Invalid email or password. Please check your details and try again.");

?>
