
<?php
session_start();
require_once "db.php";

// Check whether the student is logged in.
if (!isset($_SESSION["student_id"])) {
    header("Location: login.php");
    exit();
}

// Get the database ID saved during login.
$student_id = $_SESSION["student_id"];

// Get the student's latest information.
$stmt = $conn->prepare(
    "SELECT fullname, student_id, department, year, status
     FROM students
     WHERE id = ? AND status = 'approved'
     LIMIT 1"
);

$stmt->bind_param("i", $student_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

$student = $result->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<header>
    <h1>Ambo University Woliso Campus</h1>
    <h2>Student Union & Election Management System</h2>
</header>

<main class="registration-container">

    <h2>Student Dashboard</h2>

    <h3>
        Welcome,
        <?php echo htmlspecialchars($student["fullname"]); ?>!
    </h3>

    <h3>Your Student Information</h3>

    <p><strong>Full Name:</strong>
        <?php echo htmlspecialchars($student["fullname"]); ?>
    </p>

    <p><strong>Student ID:</strong>
        <?php echo htmlspecialchars($student["student_id"]); ?>
    </p>

    <p><strong>Department:</strong>
        <?php echo htmlspecialchars($student["department"]); ?>
    </p>

    <p><strong>Year of Study:</strong>
        <?php echo htmlspecialchars($student["year"]); ?>
    </p>

    <p><strong>Account Status:</strong>
        <?php echo htmlspecialchars($student["status"]); ?>
    </p>

    <p>Your account has been approved successfully.</p>

    <p><a href="student_logout.php">Logout</a></p>

</main>

<footer>
    <p>&copy; 2026 Ambo University Woliso Campus</p>
</footer>

</body>
</html>
