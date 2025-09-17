<?php
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $initial_deposit = floatval($_POST['initial_deposit']);

    // Validate input
    if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->rowCount() > 0) {
            $error = "Email already registered.";
        } else {
            // Create new user
            $account_number = generateAccountNumber();
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password, account_number, balance) VALUES (?, ?, ?, ?, ?, ?)");

            if ($stmt->execute([$first_name, $last_name, $email, $hashed_password, $account_number, $initial_deposit])) {
                $user_id = $pdo->lastInsertId();

                // Record initial deposit if any
                if ($initial_deposit > 0) {
                    $stmt = $pdo->prepare("INSERT INTO transactions (user_id, type, amount, description) VALUES (?, 'deposit', ?, 'Initial deposit')");
                    $stmt->execute([$user_id, $initial_deposit]);
                }

                $_SESSION['user_id'] = $user_id;
                header('Location: dashboard.html');
                exit;
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adinkra Bank - Registration Result</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>
    <div class="container">
        <div class="register-form">
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <a href="register.html" class="btn btn-primary">Try Again</a>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>