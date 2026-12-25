
<?php
require_once "db.php";

$message = "";
$messageType = "";

$fullname = "";
$student_id = "";
$department = "";
$year = "";
$email = "";
$phone = "";

function clean($value) {
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Collect form information
    $fullname = trim($_POST["fullname"] ?? "");
    $student_id = trim($_POST["student_id"] ?? "");
    $department = trim($_POST["department"] ?? "");
    $year = trim($_POST["year"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    // Validate required fields
    if (
        $fullname === "" ||
        $student_id === "" ||
        $department === "" ||
        $year === "" ||
        $email === "" ||
        $phone === "" ||
        $password === "" ||
        $confirm_password === ""
    ) {
        $message = "Please fill in all fields.";
        $messageType = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $messageType = "error";

    } elseif (!filter_var($year, FILTER_VALIDATE_INT) ||
              $year < 1 || $year > 5) {
        $message = "Please select a valid year of study.";
        $messageType = "error";

    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
        $messageType = "error";

    } elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";
        $messageType = "error";

    } else {

        // Securely hash the password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Prepare SQL statement
        $sql = "INSERT INTO students
                (fullname, student_id, department, year, email, phone, password)
                VALUES (?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        if ($stmt) {

            $year = (int)$year;

            $stmt->bind_param(
                "sssisss",
                $fullname,
                $student_id,
                $department,
                $year,
                $email,
                $phone,
                $hashed_password
            );

            if ($stmt->execute()) {
                $message = "Registration successful! Your account is pending admin approval.";
                $messageType = "success";

                // Clear form fields after successful registration
                $fullname = "";
                $student_id = "";
                $department = "";
                $year = "";
                $email = "";
                $phone = "";

            } elseif ($stmt->errno === 1062) {
                $message = "This Student ID or email address is already registered.";
                $messageType = "error";

            } else {
                $message = "Registration failed. Please try again.";
                $messageType = "error";
            }

            $stmt->close();

        } else {
            $message = "Unable to prepare registration. Please try again.";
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
    <title>Student Registration</title>

    <link rel="stylesheet" href="styles.css">
</head>

<body>

    <header>
        <h1>Ambo University Woliso Campus</h1>
        <p>Student Union & Election Management System</p>
    </header>

    <main>

        <div class="registration-container">

            <h2>Student Registration</h2>

            <?php if ($message !== ""): ?>
                <p style="color: <?php echo $messageType === "success" ? "green" : "red"; ?>;">
                    <?php echo clean($message); ?>
                </p>
            <?php endif; ?>

            <form action="" method="POST">

                <label for="fullname">Full Name</label>
                <input
                    type="text"
                    id="fullname"
                    name="fullname"
                    value="<?php echo clean($fullname); ?>"
                    required
                >

                <label for="student_id">Student ID</label>
                <input
                    type="text"
                    id="student_id"
                    name="student_id"
                    value="<?php echo clean($student_id); ?>"
                    required
                >

                <label for="department">Department</label>
                <input
                    type="text"
                    id="department"
                    name="department"
                    value="<?php echo clean($department); ?>"
                    required
                >

                <label for="year">Year of Study</label>
                <select id="year" name="year" required>
                    <option value="">Select Year</option>

                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <option value="<?php echo $i; ?>"
                            <?php echo ((string)$year === (string)$i) ? "selected" : ""; ?>>
                            Year <?php echo $i; ?>
                        </option>
                    <?php endfor; ?>

                </select>

                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?php echo clean($email); ?>"
                    required
                >

                <label for="phone">Phone</label>
                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    value="<?php echo clean($phone); ?>"
                    required
                >

                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                >

                <label for="confirm_password">Confirm Password</label>
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    required
                >

                <button type="submit">Register</button>

            </form>

            <p>
                Already have an account?
                <a href="login.php">Login here</a>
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
