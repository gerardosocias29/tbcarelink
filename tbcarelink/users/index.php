<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

/* Administrator only */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== "Administrator") {
    header("Location: ../dashboard.php");
    exit();
}

include("../includes/connection.php");

$result = mysqli_query(
    $conn,
    "SELECT * FROM users ORDER BY id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>User Management | TB CareLink</title>

    <link rel="icon" type="image/png" href="../images/logo.png">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f4f6f9;
        }

        .page-title {
            font-weight: 700;
        }

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,.1);
        }

        .role-badge {
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

    </style>

</head>

<body>

<!-- Reusable Sidebar -->
<?php include("../includes/sidebar.php"); ?>


<!-- Main Content -->
<div class="main-content">


    <!-- PAGE HEADER -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2 class="page-title">
                👤 User Management
            </h2>

            <p class="text-muted mb-0">
                Manage TB CareLink system user accounts.
            </p>

        </div>


        <div class="d-flex gap-2">
            <a
                href="test_fcm.php"
                class="btn btn-outline-success"
            >
                🔔 Test Push
            </a>
            <a
                href="add_user.php"
                class="btn btn-success"
            >
                ➕ Add User
            </a>
        </div>

    </div>


    <!-- USER TABLE -->

    <div class="card p-4">

        <div class="table-responsive">

            <table class="table table-bordered table-striped align-middle">

                <thead class="table-success">

                    <tr>

                        <th>ID</th>

                        <th>Full Name</th>

                        <th>Username</th>

                        <th>Role</th>

                        <th width="220">
                            Action
                        </th>

                    </tr>

                </thead>


                <tbody>

                <?php if (mysqli_num_rows($result) > 0) { ?>


                    <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                        <tr>

                            <td>
                                <?php echo $row['id']; ?>
                            </td>


                            <td>
                                <?php echo htmlspecialchars($row['fullname']); ?>
                            </td>


                            <td>
                                <?php echo htmlspecialchars($row['username']); ?>
                            </td>


                            <td>

                                <?php

                                if ($row['role'] === "Administrator") {

                                    echo '<span class="badge bg-danger">
                                            Administrator
                                          </span>';

                                } elseif ($row['role'] === "Staff Nurse") {

                                    echo '<span class="badge bg-success">
                                            Staff Nurse
                                          </span>';

                                } elseif ($row['role'] === "TB Patient") {

                                    echo '<span class="badge bg-primary">
                                            TB Patient
                                          </span>';

                                } else {

                                    echo htmlspecialchars($row['role']);

                                }

                                ?>

                            </td>


                            <td>

                                <a
                                    href="userview.php?id=<?php echo $row['id']; ?>"
                                    class="btn btn-primary btn-sm"
                                >
                                    View
                                </a>


                                <a
                                    href="useredit.php?id=<?php echo $row['id']; ?>"
                                    class="btn btn-warning btn-sm"
                                >
                                    Edit
                                </a>


                                <?php if ($row['id'] != $_SESSION['user_id']) { ?>

                                    <a
                                        href="delete.php?id=<?php echo $row['id']; ?>"
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('Are you sure you want to delete this user?');"
                                    >
                                        Delete
                                    </a>

                                <?php } ?>

                            </td>

                        </tr>

                    <?php } ?>


                <?php } else { ?>

                    <tr>

                        <td
                            colspan="5"
                            class="text-center text-muted"
                        >
                            No user accounts found.
                        </td>

                    </tr>

                <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>

</html>