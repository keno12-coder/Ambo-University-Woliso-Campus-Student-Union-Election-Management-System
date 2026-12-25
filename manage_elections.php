
<?php
session_start();
require_once "db.php";

// Only logged-in administrators can access this page.
if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit();
}

$message = "";

// Generate CSRF token.
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Process election creation.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request.");
    }

    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $start_date = $_POST["start_date"] ?? "";
    $end_date = $_POST["end_date"] ?? "";

    if ($title === "" || $start_date === "" || $end_date === "") {
        $message = "Please fill in all required fields.";

    } elseif (
        strtotime($start_date) === false ||
        strtotime($end_date) === false ||
        strtotime($end_date) <= strtotime($start_date)
    ) {
        $message = "Please enter valid dates. The ending date must be after the starting date.";

    } else {

        $sql = "INSERT INTO elections
                (title, description, start_date, end_date)
                VALUES (?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssss",
            $title,
            $description,
            $start_date,
            $end_date
        );

        if ($stmt->execute()) {
            $message = "Election created successfully!";
        } else {
            $message = "Could not create the election.";
        }

        $stmt->close();
    }
}

// Retrieve all elections.
$elections = $conn->query(
    "SELECT * FROM elections ORDER BY created_at DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Elections</title>

    <link rel="stylesheet" href="styles.css">
</head>

<body>

<header>
    <h1>Ambo University Woliso Campus</h1>
    <h2>Student Union & Election Management System</h2>
</header>

<main class="registration-container">

    <h2>Election Management</h2>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["admin_name"]); ?>!
    </p>

    <?php if ($message !== ""): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <h3>Create New Election</h3>

    <form method="POST" action="">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>"
        >

        <label>Election Title:</label>
        <input type="text" name="title" required>

        <label>Election Description:</label>
        <textarea name="description"></textarea>

        <label>Starting Date and Time:</label>
        <input type="datetime-local" name="start_date" required>

        <label>Ending Date and Time:</label>
        <input type="datetime-local" name="end_date" required>

        <button type="submit">Create Election</button>

    </form>

    <hr>

    <h3>Existing Elections</h3>

    <?php if ($elections && $elections->num_rows > 0): ?>

        <?php while ($election = $elections->fetch_assoc()): ?>

            <div class="student-card">

                <h3>
                    <?php echo htmlspecialchars($election["title"]); ?>
                </h3>

                <p>
                    <?php echo htmlspecialchars($election["description"] ?? ""); ?>
                </p>

                <p>
                    <strong>Start:</strong>
                    <?php echo htmlspecialchars($election["start_date"]); ?>
                </p>

                <p>
                    <strong>End:</strong>
                    <?php echo htmlspecialchars($election["end_date"]); ?>
                </p>

                <p>
                    <strong>Status:</strong>
                    <?php echo htmlspecialchars($election["status"]); ?>
                </p>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <p>No elections have been created yet.</p>

    <?php endif; ?>

    <p><a href="dashboard.php">Back to Admin Dashboard</a></p>

    <p><a href="admin_logout.php">Logout</a></p>

</main>

<footer>
    <p>&copy; 2026 Ambo University Woliso Campus</p>
</footer>

</body>
</html>
