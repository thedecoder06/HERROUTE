
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit();
}

require_once "db.php";

$user_id = (int) $_SESSION["user_id"];
$message = "";

// SAVE PERIOD DETAILS
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $period_start = $_POST["period_start"] ?? "";
    $cycle_length = (int) ($_POST["cycle_length"] ?? 28);
    $period_length = (int) ($_POST["period_length"] ?? 5);

    $date = DateTime::createFromFormat("!Y-m-d", $period_start);

    if (
        !$date ||
        $date->format("Y-m-d") !== $period_start ||
        $date > new DateTime("today") ||
        $cycle_length < 21 ||
        $cycle_length > 45 ||
        $period_length < 1 ||
        $period_length > 10
    ) {
        $message = "Please enter valid period details.";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO period_records
            (user_id, period_start, cycle_length, period_length)
            VALUES (?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "isii",
            $user_id,
            $period_start,
            $cycle_length,
            $period_length
        );

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: period_tracker.php?saved=1");
            exit();
        } else {
            $message = "Unable to save your details. Please try again.";
            $stmt->close();
        }
    }
}

// SUCCESS MESSAGE
if (isset($_GET["saved"])) {
    $message = "Your period details have been saved successfully! ♡";
}

// GET LATEST PERIOD RECORD
$stmt = $conn->prepare(
    "SELECT period_start, cycle_length, period_length
     FROM period_records
     WHERE user_id = ?
     ORDER BY period_start DESC, id DESC
     LIMIT 1"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$latest = $result->fetch_assoc();

$stmt->close();

// CYCLE SUMMARY CALCULATIONS
$nextDate = null;
$nextPeriod = null;
$cycleDay = 0;
$progress = 0;
$daysRemaining = null;

if ($latest) {

    $lastDate = new DateTime($latest["period_start"]);

    $nextDate = clone $lastDate;
    $nextDate->modify(
        "+" . (int)$latest["cycle_length"] . " days"
    );

    $nextPeriod = $nextDate->format("d M Y");

    $today = new DateTime("today");

    $cycleDay = (int)$lastDate->diff($today)->format("%a") + 1;

    $progress = min(
        100,
        max(
            0,
            round(($cycleDay / (int)$latest["cycle_length"]) * 100)
        )
    );

    $daysRemaining = (int)$today->diff($nextDate)->format("%r%a");
}

// CALENDAR MONTH
$calendarMonth = $_GET["month"] ?? date("Y-m");

if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $calendarMonth)) {
    $calendarMonth = date("Y-m");
}

$calendarDate = DateTime::createFromFormat("!Y-m", $calendarMonth);

$daysInMonth = (int)$calendarDate->format("t");
$firstDay = (int)$calendarDate->format("w");

$previousMonth = (clone $calendarDate)
    ->modify("-1 month")
    ->format("Y-m");

$nextMonth = (clone $calendarDate)
    ->modify("+1 month")
    ->format("Y-m");

// GET USER'S RECORDED PERIODS
$periodDays = [];

$historyStmt = $conn->prepare(
    "SELECT period_start, period_length
     FROM period_records
     WHERE user_id = ?
     ORDER BY period_start ASC"
);

$historyStmt->bind_param("i", $user_id);
$historyStmt->execute();

$historyResult = $historyStmt->get_result();

while ($record = $historyResult->fetch_assoc()) {

    $start = new DateTime($record["period_start"]);

    for ($i = 0; $i < (int)$record["period_length"]; $i++) {

        $day = (clone $start)
            ->modify("+$i days")
            ->format("Y-m-d");

        $periodDays[$day] = true;
    }
}

$historyStmt->close();

// ESTIMATE UPCOMING PERIOD DAYS
$predictedDays = [];

if ($latest) {

    $prediction = new DateTime($latest["period_start"]);

    $prediction->modify(
        "+" . (int)$latest["cycle_length"] . " days"
    );

    for ($i = 0; $i < 3; $i++) {

        for ($j = 0; $j < (int)$latest["period_length"]; $j++) {

            $day = (clone $prediction)
                ->modify("+$j days")
                ->format("Y-m-d");

            $predictedDays[$day] = true;
        }

        $prediction->modify(
            "+" . (int)$latest["cycle_length"] . " days"
        );
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>HERROUTE | Period Tracker</title>

<link rel="stylesheet" href="style.css">

<style>

/* MAIN PAGE */

.tracker-container {
    max-width: 1000px;
    margin: 45px auto;
    padding: 20px;
}

.tracker-heading {
    text-align: center;
    color: #bd3975;
    font-size: 32px;
    margin-bottom: 35px;
}

.tracker-card {
    background: #ffffff;
    padding: 30px;
    border-radius: 24px;
    border: 1px solid #f7d9e6;
    box-shadow: 0 8px 30px rgba(174, 72, 119, 0.07);
    margin-bottom: 28px;
}

.tracker-card h2 {
    color: #bd3975;
    margin-bottom: 22px;
}

/* FORM */

.tracker-card label {
    display: block;
    margin: 16px 0 8px;
    color: #51404a;
    font-weight: 600;
}

.tracker-card input {
    width: 100%;
    padding: 14px;
    border: 1px solid #edc6d8;
    border-radius: 12px;
    box-sizing: border-box;
    font-size: 15px;
    background: #fffafd;
}

.tracker-btn {
    margin-top: 24px;
    padding: 14px 28px;
    background: linear-gradient(135deg, #e85d93, #c43b79);
    color: white;
    border: none;
    border-radius: 30px;
    cursor: pointer;
    font-size: 15px;
    font-weight: 600;
    transition: 0.3s;
}

.tracker-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 7px 15px rgba(196, 59, 121, 0.2);
}

.tracker-message {
    background: #fff0f6;
    color: #b93670;
    padding: 16px;
    border-radius: 12px;
    margin-bottom: 22px;
}

/* PREMIUM CYCLE SUMMARY */

.summary-card {
    position: relative;
    overflow: hidden;
    background: linear-gradient(145deg, #fffafd, #fff0f6);
    padding: 30px;
    border-radius: 26px;
    border: 1px solid #f5d4e2;
    box-shadow: 0 10px 35px rgba(174, 72, 119, 0.08);
    margin-bottom: 28px;
}

.summary-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.summary-top h2 {
    color: #a9366c;
    margin: 0;
    font-size: 23px;
}

.summary-label {
    color: #95677d;
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.summary-flower {
    font-size: 35px;
    color: #df77a4;
}

.next-period-panel {
    background: linear-gradient(125deg, #d94f86, #b83272);
    color: white;
    padding: 27px;
    border-radius: 22px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    box-shadow: 0 10px 22px rgba(185, 55, 115, 0.17);
}

.next-period-panel .summary-label {
    color: #ffe5f0;
}

.next-period-date {
    font-size: 32px;
    font-weight: 750;
    margin-top: 10px;
    letter-spacing: 0.3px;
}

.countdown-text {
    font-size: 14px;
    margin-top: 9px;
    color: #ffe6f0;
}

.progress-circle {
    width: 112px;
    height: 112px;
    flex-shrink: 0;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    background: conic-gradient(
        #ffffff <?php echo $progress; ?>%,
        rgba(255,255,255,0.25) <?php echo $progress; ?>%
    );
    position: relative;
}

.progress-circle::before {
    content: "";
    position: absolute;
    width: 88px;
    height: 88px;
    border-radius: 50%;
    background: #c4437d;
}

.progress-content {
    position: relative;
    z-index: 1;
    text-align: center;
}

.progress-content strong {
    display: block;
    font-size: 23px;
}

.progress-content span {
    font-size: 10px;
    color: #ffe7f0;
}

/* STAT CARDS */

.summary-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
    margin-top: 20px;
}

.stat-card {
    background: #ffffff;
    border: 1px solid #f4dce7;
    border-radius: 18px;
    padding: 20px 15px;
    transition: 0.3s;
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 20px rgba(174, 72, 119, 0.08);
}

.stat-icon {
    width: 42px;
    height: 42px;
    border-radius: 13px;
    background: #fff0f6;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
    margin-bottom: 13px;
}

.stat-value {
    color: #a9366c;
    font-size: 21px;
    font-weight: 750;
    margin-top: 5px;
}

.stat-name {
    color: #927486;
    font-size: 13px;
}

/* SUMMARY NOTE */

.summary-note {
    background: #fff0f6;
    border-left: 4px solid #e85d93;
    padding: 16px 18px;
    border-radius: 12px;
    margin-top: 22px;
    color: #81516a;
    font-size: 13px;
    line-height: 1.7;
}

.empty-summary {
    padding: 30px 20px;
    text-align: center;
    background: #fff5f9;
    border-radius: 18px;
    color: #8f6078;
}

/* CALENDAR */

.period-calendar {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 8px;
    text-align: center;
    margin-top: 25px;
}

.calendar-day {
    padding: 13px 2px;
    border-radius: 10px;
    background: #fff7fa;
    color: #555;
}

.calendar-heading {
    font-weight: bold;
    color: #d94f86;
    padding: 10px 0;
}

.actual-period {
    background: #e85d93;
    color: white;
    font-weight: bold;
}

.predicted-period {
    background: #ffd5e5;
    color: #b93670;
    font-weight: bold;
}

.today-date {
    outline: 2px solid #d94f86;
    outline-offset: -2px;
}

.calendar-navigation {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-top: 15px;
}

.calendar-navigation a {
    color: #d94f86;
    text-decoration: none;
    font-weight: bold;
}

.calendar-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    margin-top: 22px;
    font-size: 13px;
}

.tracker-note {
    color: #927486;
    font-size: 13px;
    line-height: 1.7;
    margin-top: 20px;
}

.back-link {
    color: #d94f86;
    text-decoration: none;
}

/* RESPONSIVE DESIGN */

@media (max-width: 600px) {

    .tracker-container {
        padding: 12px;
        margin-top: 25px;
    }

    .tracker-card,
    .summary-card {
        padding: 20px;
    }

    .tracker-heading {
        font-size: 25px;
    }

    .summary-top h2 {
        font-size: 20px;
    }

    .next-period-panel {
        padding: 20px;
        gap: 10px;
    }

    .next-period-date {
        font-size: 23px;
    }

    .progress-circle {
        width: 85px;
        height: 85px;
    }

    .progress-circle::before {
        width: 66px;
        height: 66px;
    }

    .progress-content strong {
        font-size: 18px;
    }

    .summary-stats {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }

    .stat-card {
        padding: 15px 12px;
    }

    .period-calendar {
        gap: 4px;
    }

    .calendar-day {
        padding: 11px 1px;
        font-size: 12px;
    }

}

@media (max-width: 360px) {

    .next-period-panel {
        flex-direction: column;
        align-items: flex-start;
    }

}

</style>

</head>

<body class="auth-page">

<header class="navbar">

    <a href="dashboard.php" class="brand">
        <div>
            <h2>HERROUTE</h2>
            <span>Your Journey, Your Care ♡</span>
        </div>
    </a>

    <a href="dashboard.php" class="back-home">
        ← Dashboard
    </a>

</header>

<main class="tracker-container">

    <h1 class="tracker-heading">
        ♡ Your Period Tracker
    </h1>

    <?php if ($message !== ""): ?>
        <div class="tracker-message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- PERIOD ENTRY -->

    <section class="tracker-card">

        <h2>♡ Track Your Cycle</h2>

        <form method="POST" action="period_tracker.php">

            <label>Last Period Start Date</label>

            <input
                type="date"
                name="period_start"
                max="<?php echo date('Y-m-d'); ?>"
                required
            >

            <label>Average Cycle Length (days)</label>

            <input
                type="number"
                name="cycle_length"
                value="28"
                min="21"
                max="45"
                required
            >

            <label>Period Duration (days)</label>

            <input
                type="number"
                name="period_length"
                value="5"
                min="1"
                max="10"
                required
            >

            <button type="submit" class="tracker-btn">
                Save My Details ♡
            </button>

        </form>

    </section>

    <!-- REDESIGNED CYCLE SUMMARY -->

    <section class="summary-card">

        <div class="summary-top">

            <h2>♡ My Cycle Summary</h2>

            <span class="summary-flower">✿</span>

        </div>

        <?php if ($latest): ?>

            <div class="next-period-panel">

                <div>

                    <div class="summary-label">
                        Your next estimated period
                    </div>

                    <div class="next-period-date">
                        <?php echo htmlspecialchars($nextPeriod); ?>
                    </div>

                    <div class="countdown-text">

                        <?php
                        if ($daysRemaining > 0) {
                            echo "Approximately " . $daysRemaining . " days away ♡";
                        } elseif ($daysRemaining === 0) {
                            echo "Estimated to start today ♡";
                        } else {
                            echo "The estimated date has passed. Update your records if needed.";
                        }
                        ?>

                    </div>

                </div>

                <div class="progress-circle">

                    <div class="progress-content">

                        <strong>
                            <?php echo $progress; ?>%
                        </strong>

                        <span>cycle progress</span>

                    </div>

                </div>

            </div>

            <div class="summary-stats">

                <div class="stat-card">

                    <div class="stat-icon">🩷</div>

                    <div class="stat-name">
                        Last period
                    </div>

                    <div class="stat-value">
                        <?php
                        echo htmlspecialchars(
                            date("d M Y", strtotime($latest["period_start"]))
                        );
                        ?>
                    </div>

                </div>

                <div class="stat-card">

                    <div class="stat-icon">🔄</div>

                    <div class="stat-name">
                        Cycle length
                    </div>

                    <div class="stat-value">
                        <?php echo (int)$latest["cycle_length"]; ?> days
                    </div>

                </div>

                <div class="stat-card">

                    <div class="stat-icon">🌸</div>

                    <div class="stat-name">
                        Period duration
                    </div>

                    <div class="stat-value">
                        <?php echo (int)$latest["period_length"]; ?> days
                    </div>

                </div>

            </div>

            <div class="summary-note">

                ♡ <strong>A gentle reminder</strong><br>

                Your cycle day is currently estimated as day
                <?php echo $cycleDay; ?>.
                Period predictions are estimates based on the
                information you enter. They may vary, especially
                with irregular cycles.

            </div>

        <?php else: ?>

            <div class="empty-summary">

                <div style="font-size:40px; margin-bottom:12px;">
                    🌷
                </div>

                <h3>Your cycle journey starts here</h3>

                <p>
                    Save your first period details above to see
                    your personal cycle summary.
                </p>

            </div>

        <?php endif; ?>

    </section>

    <!-- MONTHLY CALENDAR -->

    <section class="tracker-card">

        <h2>♡ My Monthly Calendar</h2>

        <div class="calendar-navigation">

            <a href="?month=<?php echo $previousMonth; ?>">
                ← Previous
            </a>

            <strong>
                <?php echo $calendarDate->format("F Y"); ?>
            </strong>

            <a href="?month=<?php echo $nextMonth; ?>">
                Next →
            </a>

        </div>

        <div class="period-calendar">

            <?php

            $weekdays = [
                "Sun", "Mon", "Tue",
                "Wed", "Thu", "Fri", "Sat"
            ];

            foreach ($weekdays as $weekday) {

                echo '<div class="calendar-heading">'
                    . $weekday .
                    '</div>';
            }

            // EMPTY SPACES BEFORE FIRST DAY

            for ($i = 0; $i < $firstDay; $i++) {
                echo '<div></div>';
            }

            // CALENDAR DATES

            for ($day = 1; $day <= $daysInMonth; $day++) {

                $dateKey = $calendarDate->format("Y-m-")
                    . str_pad($day, 2, "0", STR_PAD_LEFT);

                $classes = "calendar-day";

                if (isset($periodDays[$dateKey])) {
                    $classes .= " actual-period";

                } elseif (isset($predictedDays[$dateKey])) {
                    $classes .= " predicted-period";
                }

                if ($dateKey === date("Y-m-d")) {
                    $classes .= " today-date";
                }

                echo '<div class="' . $classes . '">'
                    . $day .
                    '</div>';
            }

            ?>

        </div>

        <div class="calendar-legend">

            <span>🩷 Recorded period</span>

            <span>🌸 Estimated period</span>

            <span>⭕ Today</span>

        </div>

        <p class="tracker-note">
            Pink dates show recorded periods. Light pink dates
            show estimated upcoming periods. Predictions may
            change with cycle variations.
        </p>

    </section>

    <a href="dashboard.php" class="back-link">
        ← Back to Dashboard
    </a>

</main>

</body>
</html>
