
<?php
session_start();
require_once "db.php";

// Protect this page: only administrators can access it.
if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit();
}

$message = "";

// Create CSRF token.
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Process candidate registration.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request.");
    }

    $election_id = (int)($_POST["election_id"] ?? 0);
    $fullname = trim($_POST["fullname"] ?? "");
    $student_id = trim($_POST["student_id"] ?? "");
    $department = trim($_POST["department"] ?? "");
    $position = trim($_POST["position"] ?? "");
    $manifesto = trim($_POST["manifesto"] ?? "");

    if (
        $election_id <= 0 ||
        $fullname === "" ||
        $student_id === "" ||
        $department === "" ||
        $position === ""
    ) {
        $message = "Please fill in all required fields.";

    } else {
        // Confirm that the selected election exists.
        $check = $conn->prepare(
            "SELECT id FROM elections WHERE id = ?"
        );
        $check->bind_param("i", $election_id);
        $check->execute();
        $election = $check->get_result();

        if ($election->num_rows === 0) {
            $message = "Please select a valid election.";
        } else {
            $sql = "INSERT INTO candidates
                    (election_id, fullname, student_id,
                     department, position, manifesto)
                    VALUES (?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                "isssss",
                $election_id,
                $fullname,
                $student_id,
                $department,
                $position,
                $manifesto
            );

            if ($stmt->execute()) {
                $message = "Candidate added successfully!";
            } else {
                $message = "Could not add the candidate.";
            }

            $stmt->close();
        }

        $check->close();
    }
}

// Get all elections for the selection list.
$elections = $conn->query(
    "SELECT id, title FROM elections ORDER BY created_at DESC"
);

// Get all registered candidates.
$candidates = $conn->query(
    "SELECT candidates.*, elections.title
     FROM candidates
     INNER JOIN elections
     ON candidates.election_id = elections.id
     ORDER BY candidates.created_at DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Candidates</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>

<header>
    <h1>Ambo University Woliso Campus</h1>
    <h2>Student Union & Election Management System</h2>
</header>

<main class="registration-container">

    <h2>Candidate Management</h2>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["admin_name"]); ?>!
    </p>

    <?php if ($message !== ""): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <h3>Add New Candidate</h3>

    <form method="POST" action="">

        <input type="hidden" name="csrf_token"
        value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

        <label>Select Election:</label>
        <select name="election_id" required>
            <option value="">-- Select Election --</option>

            <?php while ($election = $elections->fetch_assoc()): ?>
                <option value="<?php echo $election["id"]; ?>">
                    <?php echo htmlspecialchars($election["title"]); ?>
                </option>
            <?php endwhile; ?>

        </select>

        <label>Candidate Full Name:</label>
        <input type="text" name="fullname" required>

        <label>Student ID:</label>
        <input type="text" name="student_id" required>

        <label>Department:</label>
        <input type="text" name="department" required>

        <label>Position:</label>
        <input type="text" name="position"
        placeholder="Example: President" required>

        <label>Manifesto:</label>
        <textarea name="manifesto"
        placeholder="Candidate's plans and promises"></textarea>

        <button type="submit">Add Candidate</button>

    </form>

    <hr>

    <h3>Registered Candidates</h3>

    <?php if ($candidates && $candidates->num_rows > 0): ?>

        <?php while ($candidate = $candidates->fetch_assoc()): ?>

            <div class="student-card">

                <h3>
                    <?php echo htmlspecialchars($candidate["fullname"]); ?>
                </h3>

                <p>
                    <strong>Election:</strong>
                    <?php echo htmlspecialchars($candidate["title"]); ?>
                </p>

                <p>
                    <strong>Student ID:</strong>
                    <?php echo htmlspecialchars($candidate["student_id"]); ?>
                </p>

                <p>
                    <strong>Department:</strong>
                    <?php echo htmlspecialchars($candidate["department"]); ?>
                </p>

                <p>
                    <strong>Position:</strong>
                    <?php echo htmlspecialchars($candidate["position"]); ?>
                </p>

                <p>
                    <strong>Manifesto:</strong>
                    <?php echo nl2br(htmlspecialchars($candidate["manifesto"] ?? "")); ?>
                </p>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <p>No candidates have been added yet.</p>

    <?php endif; ?>

    <p><a href="dashboard.php">Back to Admin Dashboard</a></p>
    <p><a href="manage_elections.php">Back to Election Management</a></p>
    <p><a href="admin_logout.php">Logout</a></p>

</main>

<footer>
    <p>&copy; 2027 Ambo University Woliso Campus</p>
</footer>

</body>
</html>
