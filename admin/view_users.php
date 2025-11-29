<?php
session_start();
include "../php/db_connect.php";

// Check if user is logged in and is admin
if(!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../php/login.php");
    exit();
}

// Fetch all users
$users = [];
$stmt = $conn->prepare("SELECT id, fullname, email, username, role FROM users ORDER BY id DESC");
$stmt->execute();
$result = $stmt->get_result();
while($row = $result->fetch_assoc()){
    $users[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View All Users</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f8f8f8;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 1000px;
            margin: 40px auto;
            background: #fff;
            padding: 25px 20px;
            border-radius: 10px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.1);
        }

        h2 {
            color: #0056b3;
            margin-bottom: 20px;
            text-align: center;
        }

        .back-link {
            margin-bottom: 20px;
        }

        .back-link a {
            color: #0056b3;
            text-decoration: none;
            font-weight: bold;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        table th {
            background: #0056b3;
            color: white;
            padding: 12px;
            text-align: left;
        }

        table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }

        table tr:hover {
            background: #f9f9f9;
        }

        .role-admin { background: #f44336; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px; }
        .role-employer { background: #2196f3; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px; }
        .role-applicant { background: #4caf50; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px; }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #f0f0f0;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            border-left: 4px solid #0056b3;
        }

        .stat-card h3 {
            margin: 0;
            color: #0056b3;
            font-size: 28px;
        }

        .stat-card p {
            margin: 5px 0 0;
            color: #666;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="back-link"><a href="../admin/admin.php">← Back to Dashboard</a></div>
    <h2>All Registered Users</h2>

    <?php 
    $admin_count = count(array_filter($users, function($u){ return $u['role'] === 'admin'; }));
    $employer_count = count(array_filter($users, function($u){ return $u['role'] === 'employer'; }));
    $applicant_count = count(array_filter($users, function($u){ return $u['role'] === 'applicant'; }));
    ?>

    <div class="stats">
        <div class="stat-card">
            <h3><?php echo $admin_count; ?></h3>
            <p>Admins</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $employer_count; ?></h3>
            <p>Employers</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $applicant_count; ?></h3>
            <p>Applicants</p>
        </div>
        <div class="stat-card">
            <h3><?php echo count($users); ?></h3>
            <p>Total Users</p>
        </div>
    </div>

    <?php if(count($users) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Username</th>
                    <th>Role</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $user): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($user['fullname']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                        <td>
                            <span class="role-<?php echo strtolower($user['role']); ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div style="text-align: center; color: #999; padding: 40px;">
            <p>No users registered yet.</p>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
