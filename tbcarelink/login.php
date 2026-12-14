<?php
session_start();
include("includes/connection.php");

$error = "";

if (isset($_POST['login'])) {

    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $username = mysqli_real_escape_string($conn, $username);
    $password = mysqli_real_escape_string($conn, $password);

    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
    if (!$stmt) {
        die("Database Error: " . $conn->error);
    }
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    $passwordValid = false;
    if ($row) {
        $storedPassword = (string) $row['password'];
        if (password_verify($password, $storedPassword)) {
            $passwordValid = true;
        } elseif (strlen($storedPassword) === 32 && ctype_xdigit($storedPassword) && hash_equals($storedPassword, md5($password))) {
            $passwordValid = true;
        } elseif (hash_equals($storedPassword, $password)) {
            $passwordValid = true;
        }
    }

    if ($row && $passwordValid) {
        $role = trim((string) $row['role']);
        if ($role === '' || strcasecmp($role, 'Staff') === 0) {
            $role = 'Staff Nurse';
            $fixRole = $conn->prepare("UPDATE users SET role = 'Staff Nurse' WHERE id = ?");
            if ($fixRole) {
                $uid = (int) $row['id'];
                $fixRole->bind_param("i", $uid);
                $fixRole->execute();
                $fixRole->close();
            }
        }

        $_SESSION['user_id'] = $row['id'];
        $_SESSION['fullname'] = $row['fullname'];
        $_SESSION['role'] = $role;

        if ($role === "Administrator") {
            header("Location: dashboard.php");
            exit();

        } elseif ($role === "Staff Nurse") {
            header("Location: staff_dashboard.php");
            exit();

        } elseif ($role === "TB Patient") {
            header("Location: tb_patient/patient_dashboard.php");
            exit();

        } else {
            $error = "Invalid user role.";
        }

    } else {
        $error = "Invalid username or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>TB CareLink Login</title>

    <link rel="icon" type="image/png" href="images/logo1.png">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
    min-height: 100vh;
    margin: 0;
    font-family: Arial, sans-serif;
    background:
        linear-gradient(rgba(244, 246, 249, 0.25), rgba(244, 246, 249, 0.25)),
        url("images/login-bg.png") center center / cover no-repeat fixed;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}
        .login-box {
            width: 100%;
            max-width: 370px;
            background: rgba(255, 255, 255, 0.96);
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 8px 28px rgba(0, 0, 0, 0.22);
        }

        h2 {
            text-align: center;
            color: green;
        }

        input {
            width: 100%;
            padding: 11px;
            margin-top: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button {
            width: 100%;
            padding: 11px;
            background: green;
            color: white;
            border: none;
            border-radius: 5px;
            margin-top: 15px;
            cursor: pointer;
            font-size: 16px;
        }

        button:hover {
            background: #006400;
        }

        .error {
            color: red;
            text-align: center;
            margin-top: 10px;
        }
    </style>

</head>

<body>

    <div class="login-box">

        <div style="text-align:center;">
            <img src="images/logo.png"
                 alt="TB CareLink Logo"
                 width="120">
        </div>

        <h2>TB CareLink</h2>

        <p style="text-align:center;color:gray;margin-top:-10px;">
            GETAFE TB-DOTS Management System
        </p>

        <form method="POST">
            <input type="text" name="username" placeholder="Username" required>

            <input type="password" name="password" placeholder="Password" required>

            <button type="submit" name="login">Login</button>

            <div class="error">
                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        </form>

    </div>

</body>
</html>