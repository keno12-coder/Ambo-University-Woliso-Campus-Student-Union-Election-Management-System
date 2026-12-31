
<?php
session_start();
require_once "db.php";

// Only administrators can update election status.
if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit();
}

// Accept only POST requests.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: manage_elections.php");
    exit();
}

// Verify CSRF token.
if (
    !isset($_POST["csrf_token"]) ||
    !isset($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
) {
    die("Invalid request.");
}

$election_id = (int)($_POST["election_id"] ?? 0);
$status = $_POST["status"] ?? "";

// Allow only these three statuses.
$allowed_statuses = ["draft", "active", "closed"];

if ($election_id <= 0 || !in_array($status, $allowed_statuses, true)) {
    die("Invalid election or status.");
}

// Check whether the election exists.
$check = $conn->prepare(
    "SELECT id, end_date FROM elections WHERE id = ?"
);

$check->bind_param("i", $election_id);
$check->execute();

$result = $check->get_result();

if ($result->num_rows === 0) {
    die("Election not found.");
}

$election = $result->fetch_assoc();
$check->close();

// Do not activate an election after its ending date.
if ($status === "active" && strtotime($election["end_date"]) <= time()) {
    die("This election has already passed its ending date.");
}

// Update election status.
$update = $conn->prepare(
    "UPDATE elections SET status = ? WHERE id = ?"
);

$update->bind_param("si", $status, $election_id);

if ($update->execute()) {
    header("Location: manage_elections.php");
    exit();
} else {
    echo "Unable to update election status.";
}

$update->close();
$conn->close();
?>
