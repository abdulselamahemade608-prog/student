<?php
session_start();

// እነዚህን መረጃዎች ከRailway Variable ክፍል ወስደህ እዚህ አስገባ
$host = "mysql.railway.internal"; 
$user = "root"; 
$pass = "SjofihxQMCDwyXLHQpFCEPjxTwhEuZBL"; 
$db   = "railway"; 
$port = 3306;

// ግንኙነቱን በዚህ መልኩ ያድርጉት
$conn = new mysqli($host, $user, $pass, $db, $port);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// 2. የሰራተኞች መግቢያ (Staff Login)
if (isset($_POST['staff_login'])) {
    $user = mysqli_real_escape_string($conn, $_POST['username']);
    $pass = mysqli_real_escape_string($conn, $_POST['password']);
    
    $result = $conn->query("SELECT * FROM users WHERE username = '$user' AND password = '$pass'");
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['role'] = $row['role']; 
        header("Location: index.php"); exit();
    } else { 
        $error = "Invalid Credentials!"; 
    }
}

// 3. ተጠቃሚ (User) መጨመር እና ማስተካከል 
if (isset($_POST['save_user'])) {
    if(isset($_SESSION['role']) && ($_SESSION['role'] == 'super_admin' || $_SESSION['role'] == 'mini_admin')){
        $username = mysqli_real_escape_string($conn, $_POST['new_username']);
        $password = mysqli_real_escape_string($conn, $_POST['new_password']);
        $role = mysqli_real_escape_string($conn, $_POST['new_role']);
        $assigned_class = mysqli_real_escape_string($conn, $_POST['assigned_class'] ?? ""); 
        $user_db_id = $_POST['user_db_id'] ?? "";

        if ($role == 'mini_admin' && $_SESSION['role'] != 'super_admin') {
            $error = "You don't have permission to add a Mini Admin.";
        } else {
            if ($user_db_id != "") {
                $sql = "UPDATE users SET username='$username', password='$password', role='$role', assigned_class='$assigned_class' WHERE id=$user_db_id";
                if ($conn->query($sql)) $success = "User updated successfully!";
            } else {
                $check = $conn->query("SELECT * FROM users WHERE username = '$username'");
                if ($check->num_rows > 0) { 
                    $error = "Username already exists!"; 
                } else {
                    $sql = "INSERT INTO users (username, password, role, assigned_class) VALUES ('$username', '$password', '$role', '$assigned_class')";
                    if ($conn->query($sql)) $success = "User added successfully!";
                }
            }
        }
    }
}

// 4. ተጠቃሚ (User) ማጥፋት
if (isset($_GET['delete_user'])) {
    if(isset($_SESSION['role']) && ($_SESSION['role'] == 'super_admin' || $_SESSION['role'] == 'mini_admin')){
        $id = intval($_GET['delete_user']);
        
        $check_role = $conn->query("SELECT role FROM users WHERE id = $id")->fetch_assoc();
        if($check_role['role'] == 'mini_admin' && $_SESSION['role'] != 'super_admin'){
             $error = "You don't have permission to delete a Mini Admin.";
        } else {
             $conn->query("DELETE FROM users WHERE id = $id");
             header("Location: index.php?msg=user_deleted"); exit();
        }
    }
}

// 5. ተማሪ መመዝገብ እና ማስተካከል 
if (isset($_POST['save_student']) && isset($_SESSION['role'])) {
    $sid = mysqli_real_escape_string($conn, $_POST['student_id']);
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $grade = $_POST['grade_level'];
    $student_class = mysqli_real_escape_string($conn, $_POST['student_class'] ?? ""); 
    $stream = mysqli_real_escape_string($conn, $_POST['stream'] ?? ""); 
    $semester = intval($_POST['semester']); 
    $current_user_id = $_SESSION['user_id']; 

    $fields = ['math','english','amharic','biology','chemistry','physics','geography','history','civics','it','hpe','economics','agriculture','sat'];
    $scores = [];
    foreach($fields as $f) { $scores[$f] = $_POST[$f] ?? 0; }

    $check_student = $conn->query("SELECT id, registered_by FROM students WHERE student_id = '$sid'");
    
    if ($check_student->num_rows > 0) {
        $existing_student = $check_student->fetch_assoc();
        $db_id = $existing_student['id'];

        if ($_SESSION['role'] == 'teacher' && $existing_student['registered_by'] != $current_user_id) {
            $error = "Error: You do not have permission to edit this student.";
            goto end_save;
        }

        $update_str = "";
        foreach($scores as $key => $val) { 
            $col_name = "sem" . $semester . "_" . $key;
            $update_str .= "$col_name='$val', "; 
        }
        $update_str = rtrim($update_str, ", ");
        
        $sql = "UPDATE students SET full_name='$full_name', grade_level='$grade', student_class='$student_class', stream='$stream', $update_str WHERE id=$db_id";
        if ($conn->query($sql)) $success = "Student scores updated successfully!";
    } else {
        $keys_str = ""; $vals_str = "";
        foreach($scores as $key => $val) { 
            $keys_str .= "sem" . $semester . "_" . $key . ", "; 
            $vals_str .= "'$val', "; 
        }
        $keys_str = rtrim($keys_str, ", ");
        $vals_str = rtrim($vals_str, ", ");
        
        $sql = "INSERT INTO students (full_name, student_id, grade_level, student_class, stream, registered_by, $keys_str) VALUES ('$full_name', '$sid', '$grade', '$student_class', '$stream', '$current_user_id', $vals_str)";
        if ($conn->query($sql)) $success = "New student saved successfully!";
    }
    end_save:
}

// 6. ተማሪን ማጥፋት
if (isset($_GET['delete_student']) && isset($_SESSION['role'])) {
    $id = intval($_GET['delete_student']);
    $current_user_id = $_SESSION['user_id'];

    if ($_SESSION['role'] == 'teacher') {
        $check_auth = $conn->query("SELECT registered_by FROM students WHERE id=$id")->fetch_assoc();
        if ($check_auth['registered_by'] != $current_user_id) {
            $error = "Error: You do not have permission to delete this student.";
            goto end_delete;
        }
    }

    $conn->query("DELETE FROM students WHERE id = $id");
    header("Location: index.php?msg=student_deleted"); exit();
    end_delete:
}

// 7. የተማሪ መግቢያ (Student Login)
if (isset($_POST['student_login'])) {
    $name = mysqli_real_escape_string($conn, $_POST['student_name']);
    $sid = mysqli_real_escape_string($conn, $_POST['id_number']);
    
    $result = $conn->query("SELECT * FROM students WHERE full_name = '$name' AND student_id = '$sid'");
    
    if ($result->num_rows > 0) { 
        $_SESSION['student_data'] = $result->fetch_assoc(); 
    } else { 
        $error = "Student details not found!"; 
    }
}

if (isset($_GET['logout'])) { session_destroy(); header("Location: index.php"); exit(); }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart-School | Premium Portal</title>
    <link rel="shortcut icon" href="logo.png" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>   
        :root {
            --primary: #4e73df;
            --dark: #224abe; 
            --bg: #f8f9fc;
            --success: #1cc88a; 
            --danger: #e74a3b; 
            --warning: #f6c23e;
        }
        body { 
            font-family: 'Poppins', sans-serif; 
            background: var(--bg); 
            margin: 0; 
            color: #5a5c69;
        }
        nav { 
            background: linear-gradient(135deg, var(--primary), var(--dark));
            padding: 15px 5%; 
            display: flex; 
            justify-content: space-between;
            align-items: center;
            color: white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .hero { 
            background: linear-gradient(rgba(78,115,223,0.8), rgba(34,74,190,0.8)), url('https://source.unsplash.com/1600x900/?school'); 
            background-size: cover;
            padding: 60px 20px;
            text-align: center;
            color: white;
            border-bottom-left-radius: 30px; 
            border-bottom-right-radius: 30px; 
        }
        .container { 
            max-width: 1200px;
            margin: -30px auto 50px;
            padding: 0 20px;
        }
        .card {
            background: white; 
            border-radius: 15px; 
            border: none;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            padding: 30px;
            margin-bottom: 25px;
            transition: 0.3s;
        }
        input, select { 
            width: 100%; 
            padding: 12px;
            margin: 10px 0;
            border: 1px solid #d1d3e2; 
            border-radius: 8px; 
            outline: none;
            box-sizing: border-box;
        }
        .btn { 
            padding: 12px 25px;
            border-radius: 8px; 
            border: none;
            font-weight: bold;
            color: white; 
            cursor: pointer; 
            transition: 0.3s;
            width: 100%; 
        }
        .btn-blue { background: var(--primary); } 
        .btn-green { background: var(--success); }
        .btn-warning { background: var(--warning); color: #333; }
        .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        .score-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 10px; margin-top: 15px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: var(--primary); color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #eee; }
        .badge { padding: 5px 10px; border-radius: 5px; color: white; text-decoration: none; font-size: 12px; margin-right: 5px; }
        .role-badge { display: inline-block; padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: bold; }
        .role-super { background: #ffeeba; color: #856404; }
        .role-mini { background: #d1ecf1; color: #0c5460; }
        .role-teacher { background: #d4edda; color: #155724; }
        
        .table-container {
            position: relative;
            width: 100%;
            overflow-x: auto;
        }
        .watermark-stamp {
            position: absolute;
            top: 60%; 
            left: 55%; 
            transform: translate(-50%, -50%);
            width: 150px; 
            opacity: 0.35; 
            pointer-events: none;
            z-index: 1;
        }
        .report-table {
            position: relative;
            z-index: 2;
            background: transparent;
        }
        footer {
            margin-top: 40px;
            padding: 20px;
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            text-align: center;
            font-size: 14px;
        }
    </style>
</head>
<body>

<nav>
    <div style="display: flex; align-items: center; gap: 10px;">
        <img src="logo.png?v=1" alt="Logo" style="height: 45px; width: 45px; background: white; border-radius: 50%; padding: 2px;">
        <div style="font-size: 22px; font-weight: bold;">SMART-SCHOOL</div>
    </div>
    
    <div>
        <?php if(isset($_SESSION['role'])): ?>
            <span style="margin-right: 15px; font-size: 14px;">
                Welcome, <strong><?= $_SESSION['username'] ?></strong> 
                (<?= str_replace('_', ' ', strtoupper($_SESSION['role'])) ?>)
            </span>
            <a href="?logout=1" style="color: white; text-decoration: none; border: 1px solid white; padding: 5px 15px; border-radius: 5px;">LOGOUT</a>
        <?php elseif(isset($_SESSION['student_data'])): ?>
            <a href="?logout=1" style="color: white; text-decoration: none; border: 1px solid white; padding: 5px 15px; border-radius: 5px;">LOGOUT</a>
        <?php endif; ?>
    </div>
</nav>

<?php if(!isset($_SESSION['role']) && !isset($_SESSION['student_data'])): ?>
<div class="hero">
    <h1>Welcome to Our School Website</h1>
    <p>Efficiently manage and access academic results online.</p>
</div>
<?php endif; ?>

<div class="container">
    <?php if($error) echo "<div class='card' style='color: red; border-left: 5px solid red;'>$error</div>"; ?>
    <?php if($success || isset($_GET['msg'])) {
        $msg = $success ? $success : "Operation Successful!";
        echo "<div class='card' style='color: green; border-left: 5px solid green;'>$msg</div>"; 
    } ?>

    <?php if(!isset($_SESSION['role']) && !isset($_SESSION['student_data'])): ?>
        <div class="grid-2">
            <div class="card">
                <h2 style="color: var(--primary);">Staff Login</h2>
                <p style="font-size: 12px; color: #777;">For Super Admin, Mini Admin & Teachers</p>
                <form method="POST">
                    <input type="text" name="username" placeholder="Username" required>
                    <input type="password" name="password" placeholder="Password" required>
                    <button name="staff_login" class="btn btn-blue">Login</button>
                </form>
            </div>
            <div class="card">
                <h2 style="color: var(--success);">Student Login</h2>
                <form method="POST">
                    <input type="text" name="student_name" placeholder="Full Student Name" required>
                    <input type="text" name="id_number" placeholder="Student ID Number" required>
                    <button name="student_login" class="btn btn-green">View My Results</button>
                </form>
            </div>
        </div>

        <div class="card" style="border-top: 4px solid var(--success);">
            <h2 style="color: var(--dark); text-align: center; margin-bottom: 20px;">🏆 Top 10 Highest-Achieving Students</h2>
            <div style="overflow-x: auto;">
                <table>
                    <tr style="background: linear-gradient(135deg, var(--primary), var(--dark)); color: white;">
                        <th style="padding: 12px; text-align: center; width: 60px;">Rank</th>
                        <th>Student Name</th>
                        <th>ID Number</th>
                        <th>Grade & Class</th>
                        <th style="text-align: right;">Average Score</th>
                    </tr>
                    <?php
                    $all_students = $conn->query("SELECT * FROM students");
                    $ranked_students = [];

                    while($row = $all_students->fetch_assoc()) {
                        if ($row['grade_level'] <= 10) {
                            $subs = ['math','english','amharic','biology','chemistry','physics','geography','history','civics','it','hpe','economics','agriculture'];
                        } else {
                            if (isset($row['stream']) && $row['stream'] == 'Social') {
                                $subs = ['math','english','civics','geography','history','economics','sat'];
                            } else {
                                $subs = ['math','english','civics','physics','chemistry','biology','sat'];
                            }
                        }

                        $total_score = 0;
                        $count = count($subs);
                        foreach($subs as $v) {
                            $total_score += isset($row['sem1_'.$v]) ? $row['sem1_'.$v] : 0;
                            $total_score += isset($row['sem2_'.$v]) ? $row['sem2_'.$v] : 0;
                        }
                        
                        $avg = ($count > 0) ? ($total_score / ($count * 2)) : 0;
                        $row['computed_average'] = $avg;
                        $ranked_students[] = $row;
                    }

                    usort($ranked_students, function($a, $b) {
                        return $b['computed_average'] <=> $a['computed_average'];
                    });

                    $top_10 = array_slice($ranked_students, 0, 10);
                    $rank = 1;

                    if (!empty($top_10)):
                        foreach($top_10 as $student):
                    ?>
                        <tr>
                            <td style="text-align: center; font-weight: bold; color: var(--primary);">#<?= $rank++ ?></td>
                            <td><strong><?= htmlspecialchars($student['full_name']) ?></strong></td>
                            <td><?= htmlspecialchars($student['student_id']) ?></td>
                            <td>Grade <?= htmlspecialchars($student['grade_level']) ?> (<?= htmlspecialchars(strtoupper($student['student_class'])) ?>)</td>
                            <td style="text-align: right; font-weight: bold; color: var(--success);"><?= number_format($student['computed_average'], 2) ?>%</td>
                        </tr>
                    <?php 
                        endforeach;
                    else:
                    ?>
                        <tr><td colspan="5" style="text-align: center;">No student records found.</td></tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <footer>
            <strong>Developer Information:</strong> Built and engineered for high performance. <br>
            Those who want to talk about the mother's telegram, chat with us: 
            <a href="https://t.me/Abdu_your_owner" target="_blank" style="color: var(--primary); font-weight: bold; text-decoration: none;">@Abdu_your_owner</a>
        </footer>
    <?php endif; ?>

    <?php if(isset($_SESSION['role'])): ?>
        <?php 
        if($_SESSION['role'] == 'super_admin' || $_SESSION['role'] == 'mini_admin'): 
            $edit_user = null;
            if(isset($_GET['edit_user'])){
                $edit_user = $conn->query("SELECT * FROM users WHERE id=".intval($_GET['edit_user']))->fetch_assoc();
            }
        ?>
            <div class="card" style="border-top: 4px solid var(--warning);">
                <h2 style="color: var(--warning);"><?= $edit_user ? "Edit User" : "Add New User" ?></h2>
                <form method="POST">
                    <input type="hidden" name="user_db_id" value="<?= $edit_user['id'] ?? '' ?>">
                    <div class="grid-2">
                        <input type="text" name="new_username" placeholder="Username" value="<?= $edit_user['username'] ?? '' ?>" required>
                        <input type="password" name="new_password" placeholder="Password" value="<?= $edit_user['password'] ?? '' ?>" required>
                        <select name="new_role" required>
                            <option value="">-- Select Role --</option>
                            <?php if($_SESSION['role'] == 'super_admin'): ?>
                                <option value="super_admin" <?= (isset($edit_user) && $edit_user['role'] == 'super_admin') ? 'selected' : '' ?>>Super Admin</option>
                                <option value="mini_admin" <?= (isset($edit_user) && $edit_user['role'] == 'mini_admin') ? 'selected' : '' ?>>Mini Admin</option>
                            <?php endif; ?>
                            <option value="teacher" <?= (isset($edit_user) && $edit_user['role'] == 'teacher') ? 'selected' : '' ?>>Teacher</option>
                        </select>
                        <input type="text" name="assigned_class" placeholder="Assigned Class (e.g. 9a)" value="<?= $edit_user['assigned_class'] ?? '' ?>">
                    </div>
                    <button name="save_user" class="btn btn-warning" style="margin-top:10px; width: auto;">Save User</button>
                </form>
            </div>
        <?php endif; ?>

        <?php 
            $edit = null;
            if(isset($_GET['edit'])){
                $edit = $conn->query("SELECT * FROM students WHERE id=".intval($_GET['edit']))->fetch_assoc();
            }
        ?>
        <div class="card" style="border-top: 4px solid var(--primary);">
            <h2 style="color: var(--primary);"><?= $edit ? "Edit Student Record" : "Register New Student / Add Grades" ?></h2>
            <form method="POST">
                <div class="grid-2">
                    <input type="text" name="full_name" placeholder="Student Full Name" value="<?= $edit['full_name'] ?? '' ?>" required>
                    <input type="text" name="student_id" placeholder="Student ID" value="<?= $edit['student_id'] ?? '' ?>" required <?= $edit ? 'readonly' : '' ?>>
                    <input type="text" name="student_class" placeholder="Student Class (e.g. 9a, 9b, 12c)" value="<?= $edit['student_class'] ?? '' ?>" required>
                    
                    <select name="semester" id="semester_select" onchange="loadFields()" required style="border: 2px solid var(--primary); font-weight: bold;">
                        <option value="">-- Select Semester to Input Grades --</option>
                        <option value="1">Semester 1</option>
                        <option value="2">Semester 2</option>
                    </select>
                </div>

                <select name="grade_level" id="grade" onchange="loadFields()" required>
                    <option value="">-- Select Grade --</option>
                    <option value="9" <?= (isset($edit) && $edit['grade_level'] == 9) ? 'selected' : '' ?>>Grade 9/10 (13 Subjects)</option>
                    <option value="11" <?= (isset($edit) && $edit['grade_level'] == 11) ? 'selected' : '' ?>>Grade 11/12</option>
                </select>
                
                <select name="stream" id="stream" onchange="loadFields()" style="display: <?= (isset($edit) && $edit['grade_level'] == 11) ? 'block' : 'none' ?>;">
                    <option value="">-- Select Stream (Mandatory for Grade 11/12) --</option>
                    <option value="Natural" <?= (isset($edit) && ($edit['stream'] ?? '') == 'Natural') ? 'selected' : '' ?>>Natural Science</option>
                    <option value="Social" <?= (isset($edit) && ($edit['stream'] ?? '') == 'Social') ? 'selected' : '' ?>>Social Science</option>
                </select>
                
                <h3 style="margin-top: 20px; font-size: 16px;">Academic Scores <span id="sem_label" style="color: var(--primary);"></span></h3>
                <div id="subject_container" class="score-grid"></div>
                
                <button name="save_student" class="btn btn-blue" style="margin-top:20px;">Save Student Record</button>
            </form>
        </div>

        <div class="card">
            <h2>Manage Students</h2>
            <div style="overflow-x: auto;">
                <table>
                    <tr><th>Full Name</th><th>ID</th><th>Grade/Class</th><th>Actions</th></tr>
                    <?php 
                    if ($_SESSION['role'] == 'teacher') {
                        $current_teacher_id = $_SESSION['user_id'];
                        $list = $conn->query("SELECT * FROM students WHERE registered_by = '$current_teacher_id' ORDER BY id DESC");
                    } else {
                        $list = $conn->query("SELECT * FROM students ORDER BY id DESC");
                    }
                    while($row = $list->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($row['full_name']) ?></strong></td>
                        <td><?= htmlspecialchars($row['student_id']) ?></td>
                        <td>Grade <?= htmlspecialchars($row['grade_level']) ?> (<?= htmlspecialchars(strtoupper($row['student_class'])) ?>) <?= !empty($row['stream']) ? "<br><small>".htmlspecialchars($row['stream'])."</small>" : "" ?></td>
                        <td>
                            <a href="?edit=<?= $row['id'] ?>" class="badge" style="background: var(--primary);">Edit Profile / Grades</a>
                            <a href="?delete_student=<?= $row['id'] ?>" class="badge" style="background: var(--danger);" onclick="if(confirm('Delete student entirely?')) return true; else return false;">Delete</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <?php 
    if(isset($_SESSION['student_data'])): 
        $s = $_SESSION['student_data']; 
        
        if ($s['grade_level'] <= 10) {
            $subs = ['math','english','amharic','biology','chemistry','physics','geography','history','civics','it','hpe','economics','agriculture'];
        } else {
            if (isset($s['stream']) && $s['stream'] == 'Social') {
                $subs = ['math','english','civics','geography','history','economics','sat'];
            } else {
                $subs = ['math','english','civics','physics','chemistry','biology','sat'];
            }
        }

        $sem1_total = 0;
        $sem2_total = 0;
        $count = count($subs);
        
        foreach($subs as $v) { 
            $sem1_total += isset($s['sem1_'.$v]) ? $s['sem1_'.$v] : 0; 
            $sem2_total += isset($s['sem2_'.$v]) ? $s['sem2_'.$v] : 0; 
        }

        $grand_total = $sem1_total + $sem2_total;
        
        $max_possible_score = $count * 200; 
        $computed_average = ($grand_total / ($count * 2));

        $passing_threshold_combined = $count * 100; 
        $status_text = ($grand_total >= $passing_threshold_combined) ? "<span style='color:green; font-weight:bold;'>PASS</span>" : "<span style='color:red; font-weight:bold;'>FAIL</span>";
    ?>

        <div class="card" id="transcript_card" style="padding: 40px;">
            <div style="text-align: center; margin-bottom: 20px;">
                <img src="logo.png?v=1" alt="Logo" style="height: 80px; margin-bottom: 10px;">
                <h1 style="color: var(--primary); margin: 0;">SMART-SCHOOL ACADEMY</h1>
                <p style="letter-spacing: 3px; font-weight: bold; color: #777;">OFFICIAL ACADEMIC REPORT</p>
                <div style="border-bottom: 4px double var(--primary); margin: 15px 0;"></div>
            </div>
            <div class="grid-2" style="margin-bottom: 20px; font-size: 15px;">
                <p><strong>Name:</strong> <?= htmlspecialchars($s['full_name']) ?></p>
                <p><strong>Student ID:</strong> <?= htmlspecialchars($s['student_id']) ?></p>
                <p><strong>Grade & Class:</strong> Grade <?= htmlspecialchars($s['grade_level']) ?> (<?= htmlspecialchars(strtoupper($s['student_class'])) ?>) <?= !empty($s['stream']) ? " - " . htmlspecialchars($s['stream']) . " Science" : "" ?></p>
                <p><strong>Date:</strong> <?= date("d-M-Y") ?></p>
            </div>
            
            <div class="table-container">
                <img src="stamp_signature.png?v=1" alt="Stamp & Signature" class="watermark-stamp">
                <table class="report-table">
                    <tr style="background: var(--primary); color: white;">
                        <th>Subject</th>
                        <th>Semester 1 (100)</th>
                        <th>Semester 2 (100)</th>
                        <th>Total (200)</th>
                    </tr>
                    <?php 
                    foreach($subs as $v) { 
                        $score1 = isset($s['sem1_'.$v]) ? $s['sem1_'.$v] : 0; 
                        $score2 = isset($s['sem2_'.$v]) ? $s['sem2_'.$v] : 0; 
                        $sub_total = $score1 + $score2;
                        echo "<tr>
                                <td style='text-transform:capitalize;'>$v</td>
                                <td>$score1</td>
                                <td>$score2</td>
                                <td><strong>$sub_total</strong></td>
                              </tr>"; 
                    }
                    ?>
                </table>
            </div>
            
            <div style="margin-top: 25px; background: #f1f3f9; padding: 20px; border-radius: 10px; display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; text-align: center; border-left: 5px solid var(--primary);">
                <div>
                    <p style="margin:0; font-size:11px; color:#666; font-weight:600;">FIRST SEMESTER RESULT</p>
                    <h3 style="margin:5px 0 0 0; color:#333;"><?= $sem1_total ?> / <?= $count*100 ?></h3>
                </div>
                <div style="border-left: 1px solid #d1d3e2;">
                    <p style="margin:0; font-size:11px; color:#666; font-weight:600;">SECOND SEMESTER RESULT</p>
                    <h3 style="margin:5px 0 0 0; color:#333;"><?= $sem2_total ?> / <?= $count*100 ?></h3>
                </div>
                <div style="border-left: 1px solid #d1d3e2;">
                    <p style="margin:0; font-size:11px; color:#666; font-weight:600;">TOTAL</p>
                    <h3 style="margin:5px 0 0 0; color:var(--dark); font-weight:bold;"><?= $grand_total ?> / <?= $max_possible_score ?></h3>
                </div>
                <div style="border-left: 1px solid #d1d3e2;">
                    <p style="margin:0; font-size:11px; color:#666; font-weight:600;">AVERAGE</p>
                    <h3 style="margin:5px 0 0 0; color:#333;"><?= number_format($computed_average, 2) ?>%</h3>
                </div>
                <div style="border-left: 1px solid #d1d3e2;">
                    <p style="margin:0; font-size:11px; color:#666; font-weight:600;">STATUS</p>
                    <h3 style="margin:5px 0 0 0;"><?= $status_text ?></h3>
                </div>
            </div>
        </div>
        <button onclick="downloadTranscript()" class="btn btn-blue" style="width: auto; margin: 0 auto; display: block;">📥 Download the PDF file with full information</button>
    <?php endif; ?>
</div>

<script>
const editData = <?= json_encode($edit ?? []) ?>;

function loadFields() {
    const grade = document.getElementById('grade').value;
    const sem = document.getElementById('semester_select').value;
    const streamSelect = document.getElementById('stream');
    const stream = streamSelect ? streamSelect.value : '';
    const box = document.getElementById('subject_container');
    const semLabel = document.getElementById('sem_label');
    
    box.innerHTML = "";
    if(!grade || !sem) {
        if(streamSelect) streamSelect.style.display = 'none';
        semLabel.innerHTML = "";
        return;
    }
    
    semLabel.innerHTML = "(Entering for Semester " + sem + ")";

    if(grade == "11") {
        if(streamSelect) {
            streamSelect.style.display = 'block';
            streamSelect.setAttribute('required', 'required');
        }
    } else {
        if(streamSelect) {
            streamSelect.style.display = 'none';
            streamSelect.removeAttribute('required');
            streamSelect.value = '';
        }
    }
    
    let subjects = [];
    if (grade == "9") {
        subjects = ["Math", "English", "Amharic", "Biology", "Chemistry", "Physics", "Geography", "History", "Civics", "IT", "HPE", "Economics", "Agriculture"];
    } else if (grade == "11") {
        if (stream == "Natural") {
            subjects = ["Math", "English", "Civics", "Physics", "Chemistry", "Biology", "SAT"];
        } else if (stream == "Social") {
            subjects = ["Math", "English", "Civics", "Geography", "History", "Economics", "SAT"];
        }
    }
        
    subjects.forEach(s => {
        let db_col_name = 'sem' + sem + '_' + s.toLowerCase();
        let val = editData[db_col_name] || 0;
        box.innerHTML += `
            <div>
                <label style="font-size:11px; font-weight:bold;">${s}</label>
                <input type="number" name="${s.toLowerCase()}" value="${val}" min="0" max="100" style="margin-top:2px;" required>
            </div>`;
    });
}

if(editData && editData.id) {
    loadFields();
}

function downloadTranscript() {
    const element = document.getElementById('transcript_card');
    
    const opt = {
        margin:       10,
        filename:     'Academic_Report_Card.pdf',
        image:        { type: 'jpeg', quality: 0.98 },
        html2canvas:  { 
            scale: 2, 
            useCORS: true,
            logging: false,
            letterRendering: true
        },
        jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
    };
    
    html2pdf().from(element).set(opt).save();
}
</script>
</body>
</html>
