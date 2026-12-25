
<?php
session_start();

require_once "db.php";

$message = "";
$messageType = "";
$student_id = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $student_id = trim($_POST["student_id"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($student_id === "" || $password === "") {

        $message = "Please enter your Student ID and password.";
        $messageType = "error";

    } else {

        // Find the student using their Student ID
        $sql = "SELECT id, fullname, student_id, password, status
                FROM students
                WHERE student_id = ?
                LIMIT 1";

        $stmt = $conn->prepare($sql);

        if ($stmt) {

            $stmt->bind_param("s", $student_id);
            $stmt->execute();

            $result = $stmt->get_result();

            if ($result->num_rows === 1) {

                $student = $result->fetch_assoc();

                // Verify the entered password
                if (password_verify($password, $student["password"])) {

                    if ($student["status"] === "pending") {

                        $message = "Your account is waiting for admin approval.";
                        $messageType = "error";

                    } elseif ($student["status"] === "rejected") {

                        $message = "Your registration has been rejected. Please contact the administrator.";
                        $messageType = "error";

                    } elseif ($student["status"] === "approved") {

                        // Create a student session
                        session_regenerate_id(true);

                        $_SESSION["student_id"] = $student["id"];
                        $_SESSION["fullname"] = $student["fullname"];
                        $_SESSION["student_number"] = $student["student_id"];

                        // Go to the student dashboard
                        header("Location: student_dashboard.php");
                        exit();

                    }

                } else {

                    $message = "Invalid Student ID or password.";
                    $messageType = "error";
                }

            } else {

                $message = "Invalid Student ID or password.";
                $messageType = "error";
            }

            $stmt->close();

        } else {

            $message = "Something went wrong. Please try again.";
            $messageType = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Login</title>

    <link rel="stylesheet" href="styles.css">
</head>

<body>

    <header>
        <h1>Ambo University Woliso Campus</h1>
        <p>Student Union & Election Management System</p>
    </header>

    <main>

        <div class="registration-container">

            <h2>Student Login</h2>

            <?php if ($message !== ""): ?>

                <p style="color: red;">
                    <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
                </p>

            <?php endif; ?>

            <form action="" method="POST">

                <label for="student_id">Student ID</label>

                <input
                    type="text"
                    id="student_id"
                    name="student_id"
                    value="<?php echo htmlspecialchars($student_id, ENT_QUOTES, "UTF-8"); ?>"
                    required
                >

                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                >

                <button type="submit">Login</button>

            </form>

            <p>
                Don't have an account?
                <a href="register.php">Register here</a>
            </p>

            <p>
                <a href="index.php">Back to Home</a>
            </p>

        </div>

    </main>

    <footer>
        <p>&copy; 2026 Ambo University Woliso Campus</p>
    </footer>

</body>

</html>
