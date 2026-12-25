
<?php
session_start();
require_once "db.php";

// Protect the dashboard: only logged-in admins can access it.
if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit();
}

$message = "";

// Create a CSRF token for secure form submissions.
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Handle approve/reject actions.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request. Please return to the dashboard.");
    }

    $student_id = filter_input(INPUT_POST, "student_id", FILTER_VALIDATE_INT);
    $action = $_POST["action"] ?? "";

    if ($student_id && in_array($action, ["approved", "rejected"], true)) {

        $stmt = $conn->prepare(
            "UPDATE students SET status = ? WHERE id = ?"
        );

        $stmt->bind_param("si", $action, $student_id);

        if ($stmt->execute()) {
            $message = "Student status updated successfully.";
        } else {
            $message = "Could not update student status.";
        }

        $stmt->close();

    } else {
        $message = "Invalid student or action.";
    }
}

// Get all registered students.
$result = $conn->query(
    "SELECT id, fullname, student_id, department, year, email, status
     FROM students
     ORDER BY created_at DESC"
);

if (!$result) {
    die("Could not load students: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<header>
    <h1>Ambo University Woliso Campus</h1>
    <h2>Student Union & Election Management System</h2>
</header>

<main class="registration-container">

    <h2>Administrator Dashboard</h2>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["admin_name"]); ?>!
    </p>

    <p>Manage student registrations below.</p>

    <?php if ($message !== ""): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <h3>Registered Students</h3>

    <?php if ($result->num_rows > 0): ?>

        <?php while ($student = $result->fetch_assoc()): ?>

            <div class="student-card">

                <p>
                    <strong>Full Name:</strong>
                    <?php echo htmlspecialchars($student["fullname"]); ?>
                </p>

                <p>
                    <strong>Student ID:</strong>
                    <?php echo htmlspecialchars($student["student_id"]); ?>
                </p>

                <p>
                    <strong>Department:</strong>
                    <?php echo htmlspecialchars($student["department"]); ?>
                </p>

                <p>
                    <strong>Year:</strong>
                    <?php echo htmlspecialchars($student["year"]); ?>
                </p>

                <p>
                    <strong>Email:</strong>
                    <?php echo htmlspecialchars($student["email"]); ?>
                </p>

                <p>
                    <strong>Status:</strong>
                    <?php echo htmlspecialchars($student["status"]); ?>
                </p>

                <?php if ($student["status"] === "pending"): ?>

                    <form method="POST" action="">
                        <input type="hidden" name="student_id"
                               value="<?php echo (int)$student["id"]; ?>">

                        <input type="hidden" name="csrf_token"
                               value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                        <button type="submit" name="action"
                                value="approved">
                            Approve Student
                        </button>

                        <button type="submit" name="action"
                                value="rejected">
                            Reject Student
                        </button>
                    </form>

                <?php endif; ?>

            </div>

            <hr>

        <?php endwhile; ?>

    <?php else: ?>

        <p>No students have registered yet.</p>

    <?php endif; ?>

    <p>
        <a href="admin_logout.php">Logout</a>
    </p>

</main>

<footer>
    <p>&copy; 2026 Ambo University Woliso Campus</p>
</footer>

</body>
</html>
