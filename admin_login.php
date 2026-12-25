
<?php
session_start();

require_once "db.php";

$message = "";
$username = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {

        $message = "Please enter your username and password.";

    } else {

        $sql = "SELECT id, fullname, username, password
                FROM admins
                WHERE username = ?
                LIMIT 1";

        $stmt = $conn->prepare($sql);

        if ($stmt) {

            $stmt->bind_param("s", $username);
            $stmt->execute();

            $result = $stmt->get_result();

            if ($result->num_rows === 1) {

                $admin = $result->fetch_assoc();

                if (password_verify($password, $admin["password"])) {

                    // Regenerate session ID after successful login
                    session_regenerate_id(true);

                    // Store administrator information
                    $_SESSION["admin_id"] = $admin["id"];
                    $_SESSION["admin_name"] = $admin["fullname"];
                    $_SESSION["admin_username"] = $admin["username"];

                    // Redirect to admin dashboard
                    header("Location: dashboard.php");
                    exit();

                } else {

                    $message = "Invalid username or password.";
                }

            } else {

                $message = "Invalid username or password.";
            }

            $stmt->close();

        } else {

            $message = "Something went wrong. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Administrator Login</title>

    <link rel="stylesheet" href="styles.css">
</head>

<body>

<header>
    <h1>Ambo University Woliso Campus</h1>
    <p>Student Union & Election Management System</p>
</header>

<main>

    <div class="registration-container">

        <h2>Administrator Login</h2>

        <?php if ($message !== ""): ?>

            <p style="color: red;">
                <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
            </p>

        <?php endif; ?>

        <form method="POST" action="">

            <label for="username">Admin Username</label>

            <input
                type="text"
                id="username"
                name="username"
                value="<?php echo htmlspecialchars($username, ENT_QUOTES, "UTF-8"); ?>"
                required
            >

            <label for="password">Password</label>

            <input
                type="password"
                id="password"
                name="password"
                required
            >

            <button type="submit">Admin Login</button>

        </form>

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
