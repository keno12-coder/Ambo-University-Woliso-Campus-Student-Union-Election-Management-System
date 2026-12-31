
<?php
session_start();
require_once "db.php";

// Only logged-in students can vote.
if (!isset($_SESSION["student_id"])) {
    header("Location: login.php");
    exit();
}

$student_id = (int) $_SESSION["student_id"];
$message = "";

// Confirm that the student is approved.
$student_check = $conn->prepare(
    "SELECT id FROM students
     WHERE id = ? AND status = 'approved'"
);
$student_check->bind_param("i", $student_id);
$student_check->execute();

if ($student_check->get_result()->num_rows === 0) {
    session_destroy();
    header("Location: login.php");
    exit();
}
$student_check->close();

// Create CSRF token.
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Process submitted vote.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request.");
    }

    $election_id = (int)($_POST["election_id"] ?? 0);
    $candidate_id = (int)($_POST["candidate_id"] ?? 0);

    if ($election_id <= 0 || $candidate_id <= 0) {
        $message = "Please select a candidate.";

    } else {
        // Check that the election is active and within its dates.
        $election_check = $conn->prepare(
            "SELECT id FROM elections
             WHERE id = ?
             AND status = 'active'
             AND NOW() BETWEEN start_date AND end_date"
        );

        $election_check->bind_param("i", $election_id);
        $election_check->execute();

        $active_election = $election_check->get_result();

        if ($active_election->num_rows === 0) {
            $message = "This election is not currently open.";
        } else {
            // Confirm candidate belongs to the selected election.
            $candidate_check = $conn->prepare(
                "SELECT id FROM candidates
                 WHERE id = ? AND election_id = ?"
            );

            $candidate_check->bind_param(
                "ii",
                $candidate_id,
                $election_id
            );

            $candidate_check->execute();

            if ($candidate_check->get_result()->num_rows === 0) {
                $message = "Invalid candidate selection.";
            } else {
                // Save the vote.
                $vote = $conn->prepare(
                    "INSERT INTO votes
                     (election_id, candidate_id, student_id)
                     VALUES (?, ?, ?)"
                );

                $vote->bind_param(
                    "iii",
                    $election_id,
                    $candidate_id,
                    $student_id
                );

                if ($vote->execute()) {
                    $message = "Your vote has been submitted successfully!";
                } elseif ($vote->errno === 1062) {
                    $message = "You have already voted in this election.";
                } else {
                    $message = "Unable to submit your vote. Please try again.";
                }

                $vote->close();
            }

            $candidate_check->close();
        }

        $election_check->close();
    }
}

// Get elections that are currently open.
$elections = $conn->query(
    "SELECT id, title, description, start_date, end_date
     FROM elections
     WHERE status = 'active'
     AND NOW() BETWEEN start_date AND end_date
     ORDER BY start_date ASC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Voting</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>

<header>
    <h1>Ambo University Woliso Campus</h1>
    <h2>Student Union & Election Management System</h2>
</header>

<main class="registration-container">

    <h2>Student Voting Page</h2>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["fullname"]); ?>!
    </p>

    <?php if ($message !== ""): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <h3>Available Elections</h3>

    <?php if ($elections && $elections->num_rows > 0): ?>

        <?php while ($election = $elections->fetch_assoc()): ?>

            <?php
            $check_vote = $conn->prepare(
                "SELECT id FROM votes
                 WHERE election_id = ? AND student_id = ?"
            );

            $check_vote->bind_param(
                "ii",
                $election["id"],
                $student_id
            );

            $check_vote->execute();

            $already_voted =
                $check_vote->get_result()->num_rows > 0;

            $check_vote->close();

            $candidate_query = $conn->prepare(
                "SELECT id, fullname, student_id,
                        department, position, manifesto
                 FROM candidates
                 WHERE election_id = ?
                 ORDER BY fullname ASC"
            );

            $candidate_query->bind_param("i", $election["id"]);
            $candidate_query->execute();

            $candidates = $candidate_query->get_result();
            ?>

            <div class="student-card">

                <h3>
                    <?php echo htmlspecialchars($election["title"]); ?>
                </h3>

                <p>
                    <?php echo htmlspecialchars($election["description"] ?? ""); ?>
                </p>

                <p>
                    <strong>Starting:</strong>
                    <?php echo htmlspecialchars($election["start_date"]); ?>
                </p>

                <p>
                    <strong>Ending:</strong>
                    <?php echo htmlspecialchars($election["end_date"]); ?>
                </p>

                <?php if ($already_voted): ?>

                    <p>You have already voted in this election.</p>

                <?php elseif ($candidates->num_rows === 0): ?>

                    <p>No candidates are registered for this election.</p>

                <?php else: ?>

                    <form method="POST" action="">

                        <input type="hidden" name="csrf_token"
                        value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                        <input type="hidden" name="election_id"
                        value="<?php echo (int)$election["id"]; ?>">

                        <h4>Select your candidate:</h4>

                        <?php while ($candidate = $candidates->fetch_assoc()): ?>

                            <label>
                                <input type="radio"
                                name="candidate_id"
                                value="<?php echo (int)$candidate["id"]; ?>"
                                required>

                                <strong>
                                    <?php echo htmlspecialchars($candidate["fullname"]); ?>
                                </strong>
                            </label>

                            <p>
                                Department:
                                <?php echo htmlspecialchars($candidate["department"]); ?>
                            </p>

                            <p>
                                Position:
                                <?php echo htmlspecialchars($candidate["position"]); ?>
                            </p>

                            <p>
                                Manifesto:
                                <?php echo nl2br(htmlspecialchars($candidate["manifesto"] ?? "")); ?>
                            </p>

                            <hr>

                        <?php endwhile; ?>

                        <button type="submit">Submit My Vote</button>

                    </form>

                <?php endif; ?>

            </div>

            <?php $candidate_query->close(); ?>

        <?php endwhile; ?>

    <?php else: ?>

        <p>There are no active elections available at the moment.</p>

    <?php endif; ?>

    <p><a href="student_dashboard.php">Back to Student Dashboard</a></p>
    <p><a href="student_logout.php">Logout</a></p>

</main>

<footer>
    <p>&copy; 2026 Ambo University Woliso Campus</p>
</footer>

</body>
</html>
