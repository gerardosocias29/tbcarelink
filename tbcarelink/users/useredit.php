<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

include("../includes/connection.php");

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $conn->prepare("SELECT id, fullname, username, role FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    die("User not found.");
}

$error = "";
$allowedRoles = ['Administrator', 'Staff Nurse', 'TB Patient'];

if (isset($_POST['update'])) {
    $fullname = trim($_POST['fullname'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = trim($_POST['role'] ?? '');

    if ($fullname === '' || $username === '') {
        $error = "Full name and username are required.";
    } elseif (!in_array($role, $allowedRoles, true)) {
        $error = "Please select a valid role.";
    } else {
        if ($password !== '') {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $upd = $conn->prepare("UPDATE users SET fullname = ?, username = ?, password = ?, role = ? WHERE id = ?");
            $upd->bind_param("ssssi", $fullname, $username, $hashedPassword, $role, $id);
        } else {
            $upd = $conn->prepare("UPDATE users SET fullname = ?, username = ?, role = ? WHERE id = ?");
            $upd->bind_param("sssi", $fullname, $username, $role, $id);
        }

        if ($upd->execute()) {
            $upd->close();
            echo "<script>alert('User Updated Successfully!');window.location='index.php';</script>";
            exit();
        } else {
            $error = "Error updating user: " . $upd->error;
            $upd->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User | TB CareLink</title>
    <link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<?php include("../includes/header.php"); ?>

<div class="container mt-5">
    <div class="card shadow">
        <div class="card-header bg-warning">
            <h3 class="mb-0">Edit User</h3>
        </div>
        <div class="card-body">
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="fullname" class="form-control"
                           value="<?= htmlspecialchars($row['fullname'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control"
                           value="<?= htmlspecialchars($row['username'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">New Password</label>
                    <input type="password" name="password" class="form-control"
                           placeholder="Leave blank to keep current password" autocomplete="new-password">
                    <small class="text-muted">Only enter a password if you want to change it.</small>
                </div>

                <div class="mb-3">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-select" required>
                        <?php foreach ($allowedRoles as $roleOption): ?>
                            <option value="<?= htmlspecialchars($roleOption, ENT_QUOTES, 'UTF-8') ?>"
                                <?= ($row['role'] === $roleOption) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($roleOption, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" name="update" class="btn btn-warning">Update User</button>
                <a href="index.php" class="btn btn-secondary">Back</a>
            </form>
        </div>
    </div>
</div>

</body>
</html>
