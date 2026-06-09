<?php
// ==============================================================================
// EXAMINATION RESULTS MANAGEMENT SYSTEM (ALL-IN-ONE BUNDLE)
// Jina la Faili: index.php
// ==============================================================================

session_start();

// 1. DATABASE CONFIGURATION & AUTOMATIC SETUP
$host = "localhost";
$user = "root";
$pass = ""; 
$dbname = "shule_results";

// Unganisha na MySQL bila kuchagua database kwanza ili kama haipo aitengeneze
$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("<div style='color:red; padding:20px; font-family:Arial;'>Muunganisho wa Database Umefeli: " . $conn->connect_error . "</div>");
}

// Tengeneza Database isipokuwa tayari ipo
$conn->query("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
$conn->select_db($dbname);

// Tengeneza Jedwali la Admin isipokuwa tayari lipo
$conn->query("CREATE TABLE IF NOT EXISTS `admin` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL
) ENGINE=InnoDB;");

// Weka Admin wa kuanzia kama jedwali lipo tupu (Username: admin, Password: admin123)
$checkAdmin = $conn->query("SELECT * FROM `admin` LIMIT 1");
if ($checkAdmin->num_rows == 0) {
    $default_hash = password_hash('admin123', PASSWORD_DEFAULT);
    $conn->query("INSERT INTO `admin` (`username`, `password`) VALUES ('admin', '$default_hash')");
}

// Tengeneza Jedwali la Wanafunzi isipokuwa tayari lipo
$conn->query("CREATE TABLE IF NOT EXISTS `students` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `reg_number` VARCHAR(50) NOT NULL UNIQUE,
    `fullname` VARCHAR(100) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `form` ENUM('Form Five', 'Form Six') NOT NULL,
    `physics` INT DEFAULT NULL,
    `chemistry` INT DEFAULT NULL,
    `biology` INT DEFAULT NULL,
    `mathematics` INT DEFAULT NULL
) ENGINE=InnoDB;");


// 2. LOGIC YA LOGOUT (KUFUTA SESSION)
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    session_destroy();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}


// 3. LOGIC YA LOGIN (ADMIN & MWANAFUNZI)
$login_error = "";
if (isset($_POST['login'])) {
    $role = $_POST['role'];
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if ($role == 'admin') {
        $stmt = $conn->prepare("SELECT * FROM `admin` WHERE `username` = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['password'])) {
                $_SESSION['admin'] = $row['username'];
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
            }
        }
    } else {
        $stmt = $conn->prepare("SELECT * FROM `students` WHERE `reg_number` = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['password'])) {
                $_SESSION['student'] = $row['reg_number'];
                $_SESSION['student_name'] = $row['fullname'];
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
            }
        }
    }
    $login_error = "Mtumiaji au Neno la Siri sio sahihi!";
}


// 4. LOGIC YA ADMIN (KUSAJILI NA KUWEKA ALAMA)
$admin_msg = "";
$admin_err = "";
if (isset($_SESSION['admin'])) {
    // Kusajili mwanafunzi
    if (isset($_POST['register_student'])) {
        $reg = strtoupper(trim($_POST['reg_number']));
        $name = ucwords(trim($_POST['fullname']));
        $form = $_POST['form'];
        $s_pass = password_hash($_POST['password'], PASSWORD_DEFAULT);

        if(!empty($reg) && !empty($name) && !empty($_POST['password'])) {
            $stmt = $conn->prepare("INSERT INTO `students` (`reg_number`, `fullname`, `password`, `form`) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $reg, $name, $s_pass, $form);
            if ($stmt->execute()) {
                $admin_msg = "Mwanafunzi " . htmlspecialchars($name) . " amesajiliwa kikamilifu!";
            } else {
                $admin_err = "Hitilafu: Namba hiyo ya usajili ($reg) imeshajisajili tayari!";
            }
            $stmt->close();
        } else {
            $admin_err = "Tafadhali jaza nafasi zote kwa usahihi!";
        }
    }

    // Kusasisha Alama za Masomo
    if (isset($_POST['update_marks'])) {
        $id = intval($_POST['student_id']);
        $p = ($_POST['physics'] !== '') ? intval($_POST['physics']) : null;
        $c = ($_POST['chemistry'] !== '') ? intval($_POST['chemistry']) : null;
        $b = ($_POST['biology'] !== '') ? intval($_POST['biology']) : null;
        $m = ($_POST['math'] !== '') ? intval($_POST['math']) : null;

        $stmt = $conn->prepare("UPDATE `students` SET `physics`=?, `chemistry`=?, `biology`=?, `mathematics`=? WHERE `id`=?");
        $stmt->bind_param("iiiii", $p, $c, $b, $m, $id);
        if($stmt->execute()) {
            $admin_msg = "Alama za masomo zimesasishwa kikamilifu!";
        } else {
            $admin_err = "Imeshindwa kusasisha alama. Jaribu tena.";
        }
        $stmt->close();
    }
}


// Helper function ya kupata madaraja (Grades)
function calculateGrade($marks) {
    if ($marks === null || $marks === '') return "N/A";
    if ($marks >= 80 && $marks <= 100) return "A";
    if ($marks >= 70 && $marks < 80) return "B";
    if ($marks >= 60 && $marks < 70) return "C";
    if ($marks >= 50 && $marks < 60) return "D";
    if ($marks >= 40 && $marks < 50) return "E";
    if ($marks >= 0 && $marks < 40) return "F";
    return "N/A";
}
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Examination Results Management System</title>
    <style>
        :root {
            --primary-color: #007bff;
            --secondary-color: #6c757d;
            --success-color: #28a745;
            --danger-color: #dc3545;
            --dark-color: #343a40;
            --light-color: #f8f9fa;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f1f3f6; color: #333; line-height: 1.6; }
        
        /* Navbar */
        .navbar { background-color: var(--dark-color); color: #fff; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 5px rgba(0,0,0,0.2); }
        .navbar h1 { font-size: 20px; font-weight: 600; }
        .navbar a { color: #fff; text-decoration: none; background-color: var(--danger-color); padding: 8px 15px; border-radius: 4px; font-size: 14px; transition: 0.3s; }
        .navbar a:hover { background-color: #c82333; }

        /* Login Interface */
        .login-wrapper { display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        .login-container { background: #fff; width: 100%; max-width: 400px; padding: 30px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .login-container h2 { text-align: center; margin-bottom: 25px; color: var(--dark-color); }
        .tabs { display: flex; margin-bottom: 20px; border-bottom: 2px solid #ddd; }
        .tab { flex: 1; text-align: center; padding: 12px; cursor: pointer; font-weight: bold; color: var(--secondary-color); transition: 0.3s; }
        .tab.active { color: var(--primary-color); border-bottom: 3px solid var(--primary-color); }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 14px; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; }
        .form-group input:focus, .form-group select:focus { border-color: var(--primary-color); outline: none; }
        .btn-block { width: 100%; padding: 12px; background-color: var(--primary-color); color: white; border: none; border-radius: 4px; font-size: 16px; font-weight: bold; cursor: pointer; transition: 0.3s; }
        .btn-block:hover { background-color: #0056b3; }
        .alert { padding: 12px; border-radius: 4px; margin-bottom: 15px; font-size: 14px; font-weight: 500; text-align: center; }
        .alert-danger { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .alert-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }

        /* Dashboard Layouts */
        .main-container { padding: 30px; max-width: 1300px; margin: 0 auto; }
        .dashboard-grid { display: grid; grid-template-columns: 320px 1fr; gap: 25px; }
        @media (max-width: 900px) { .dashboard-grid { grid-template-columns: 1fr; } }
        
        .card { background: #fff; padding: 25px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .card h3 { margin-bottom: 20px; color: var(--dark-color); border-bottom: 2px solid #f1f3f6; padding-bottom: 10px; font-size: 18px; }
        
        /* Tables */
        .table-responsive { overflow-x: auto; margin-top: 15px; }
        table { width: 100%; border-collapse: collapse; min-width: 600px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #e9ecef; font-size: 14px; }
        th { background-color: var(--light-color); color: var(--dark-color); font-weight: 600; }
        tr:hover { background-color: #fdfdfd; }
        
        /* Mini inputs inside table */
        .input-marks { width: 65px; padding: 6px; border: 1px solid #ccc; border-radius: 4px; text-align: center; }
        .btn-save { background-color: var(--success-color); color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: 600; }
        .btn-save:hover { background-color: #218838; }

        /* Student View Card */
        .student-card { max-width: 700px; margin: 40px auto; background: white; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); overflow: hidden; }
        .student-header { background-color: var(--primary-color); color: white; padding: 25px; text-align: center; }
        .student-body { padding: 30px; }
        .student-meta { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 25px; background: var(--light-color); padding: 15px; border-radius: 6px; }
        .student-meta p { font-size: 15px; }
        
        /* Badges for grades */
        .badge { display: inline-block; padding: 4px 8px; border-radius: 4px; font-weight: bold; font-size: 12px; }
        .badge-a { background-color: #d4edda; color: #155724; }
        .badge-f { background-color: #f8d7da; color: #721c24; }
        .badge-normal { background-color: #e2e3e5; color: #383d41; }
    </style>
</head>
<body>

<?php
// ==============================================================================
// 1. MUONEKANO WA ADMIN DASHBOARD
// ==============================================================================
if (isset($_SESSION['admin'])): 
?>
    <div class="navbar">
        <h1>Mfumo wa Matokeo — Panel ya Mwalimu / Admin</h1>
        <a href="?action=logout">Ondoka kwenye Mfumo</a>
    </div>

    <div class="main-container">
        <?php if(!empty($admin_msg)) echo "<div class='alert alert-success'>$admin_msg</div>"; ?>
        <?php if(!empty($admin_err)) echo "<div class='alert alert-danger'>$admin_err</div>"; ?>

        <div class="dashboard-grid">
            <div>
                <div class="card">
                    <h3>Sajili Mwanafunzi Mpya</h3>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label>Namba ya Usajili (Reg Number)</label>
                            <input type="text" name="reg_number" required placeholder="Mfano: S0101/0001/2026" autocomplete="off">
                        </div>
                        <div class="form-group">
                            <label>Jina Kamili la Mwanafunzi</label>
                            <input type="text" name="fullname" required placeholder="Mfano: Juma Hamisi">
                        </div>
                        <div class="form-group">
                            <label>Ngazi / Darasa</label>
                            <select name="form" required>
                                <option value="Form Five">Form Five</option>
                                <option value="Form Six">Form Six</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Neno la Siri la Mwanafunzi (Password)</label>
                            <input type="password" name="password" required placeholder="Neno la siri la kuloginia">
                        </div>
                        <button type="submit" name="register_student" class="btn-block" style="background-color: var(--success-color);">Kamilisha Usajili</button>
                    </form>
                </div>
            </div>

            <div>
                <div class="card">
                    <h3>Matokeo na Alama za Wanafunzi — FORM FIVE</h3>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Reg No</th>
                                    <th>Jina Kamili</th>
                                    <th>Physics</th>
                                    <th>Chemistry</th>
                                    <th>Biology</th>
                                    <th>Advanced Math</th>
                                    <th>Kitendo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $f5_query = $conn->query("SELECT * FROM `students` WHERE `form`='Form Five' ORDER BY `fullname` ASC");
                                if ($f5_query->num_rows == 0) {
                                    echo "<tr><td colspan='7' style='text-align:center; color:gray;'>Hakuna mwanafunzi wa Form Five aliyesajiliwa bado.</td></tr>";
                                } else {
                                    while($row = $f5_query->fetch_assoc()) {
                                        ?>
                                        <form method="POST" action="">
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($row['reg_number']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($row['fullname']); ?></td>
                                                <td><input type="number" name="physics" min="0" max="100" class="input-marks" value="<?php echo $row['physics']; ?>"></td>
                                                <td><input type="number" name="chemistry" min="0" max="100" class="input-marks" value="<?php echo $row['chemistry']; ?>"></td>
                                                <td><input type="number" name="biology" min="0" max="100" class="input-marks" value="<?php echo $row['biology']; ?>"></td>
                                                <td><input type="number" name="math" min="0" max="100" class="input-marks" value="<?php echo $row['mathematics']; ?>"></td>
                                                <td>
                                                    <input type="hidden" name="student_id" value="<?php echo $row['id']; ?>">
                                                    <button type="submit" name="update_marks" class="btn-save">Hifadhi</button>
                                                </td>
                                            </tr>
                                        </form>
                                        <?php
                                    }
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <h3>Matokeo na Alama za Wanafunzi — FORM SIX</h3>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Reg No</th>
                                    <th>Jina Kamili</th>
                                    <th>Physics</th>
                                    <th>Chemistry</th>
                                    <th>Biology</th>
                                    <th>Advanced Math</th>
                                    <th>Kitendo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $f6_query = $conn->query("SELECT * FROM `students` WHERE `form`='Form Six' ORDER BY `fullname` ASC");
                                if ($f6_query->num_rows == 0) {
                                    echo "<tr><td colspan='7' style='text-align:center; color:gray;'>Hakuna mwanafunzi wa Form Six aliyesajiliwa bado.</td></tr>";
                                } else {
                                    while($row = $f6_query->fetch_assoc()) {
                                        ?>
                                        <form method="POST" action="">
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($row['reg_number']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($row['fullname']); ?></td>
                                                <td><input type="number" name="physics" min="0" max="100" class="input-marks" value="<?php echo $row['physics']; ?>"></td>
                                                <td><input type="number" name="chemistry" min="0" max="100" class="input-marks" value="<?php echo $row['chemistry']; ?>"></td>
                                                <td><input type="number" name="biology" min="0" max="100" class="input-marks" value="<?php echo $row['biology']; ?>"></td>
                                                <td><input type="number" name="math" min="0" max="100" class="input-marks" value="<?php echo $row['mathematics']; ?>"></td>
                                                <td>
                                                    <input type="hidden" name="student_id" value="<?php echo $row['id']; ?>">
                                                    <button type="submit" name="update_marks" class="btn-save">Hifadhi</button>
                                                </td>
                                            </tr>
                                        </form>
                                        <?php
                                    }
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php 
// ==============================================================================
// 2. MUONEKANO WA DASHBOARD YA MWANAFUNZI (STUDENT VIEW)
// ==============================================================================
elseif (isset($_SESSION['student'])): 
    // Vuta matokeo mapya ya mwanafunzi aliyelogin
    $stmt = $conn->prepare("SELECT * FROM `students` WHERE `reg_number` = ?");
    $stmt->bind_param("s", $_SESSION['student']);
    $stmt->execute();
    $student_data = $stmt->get_result()->fetch_assoc();
    $stmt->close();
?>
    <div class="navbar">
        <h1>Portal ya Mwanafunzi — Angalia Matokeo</h1>
        <a href="?action=logout">Ondoka (Logout)</a>
    </div>

    <div class="main-container">
        <div class="student-card">
            <div class="student-header">
                <h2>RIPOTI YA MATOKEO YA MTIHANI</h2>
            </div>
            <div class="student-body">
                <div class="student-meta">
                    <div><strong>Jina Kamili:</strong> <?php echo htmlspecialchars($student_data['fullname']); ?></div>
                    <div><strong>Namba ya Usajili:</strong> <?php echo htmlspecialchars($student_data['reg_number']); ?></div>
                    <div><strong>Darasa / Ngazi:</strong> <span style="color: var(--primary-color); font-weight: bold;"><?php echo htmlspecialchars($student_data['form']); ?></span></div>
                    <div><strong>Tarehe ya Kuangalia:</strong> <?php echo date("d-m-Y H:i"); ?></div>
                </div>

                <h3>Alama Zilizorekodiwa kwenye Mfumo</h3>
                <div class="table-responsive">
                    <table style="min-width: 100%;">
                        <thead>
                            <tr>
                                <th>Somo</th>
                                <th style="text-align: center;">Alama (Marks)</th>
                                <th style="text-align: center;">Daraja (Grade)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Physics</td>
                                <td style="text-align: center; font-weight: bold;"><?php echo ($student_data['physics'] !== null) ? $student_data['physics'] : '<span style="color:gray; font-weight:normal;">Muda si mrefu</span>'; ?></td>
                                <td style="text-align: center;">
                                    <?php 
                                    $g = calculateGrade($student_data['physics']);
                                    $b_class = ($g == 'A' || $g == 'B') ? 'badge-a' : (($g == 'F') ? 'badge-f' : 'badge-normal');
                                    echo "<span class='badge $b_class'>$g</span>";
                                    ?>
                                </td>
                            </tr>
                            <tr>
                                <td>Chemistry</td>
                                <td style="text-align: center; font-weight: bold;"><?php echo ($student_data['chemistry'] !== null) ? $student_data['chemistry'] : '<span style="color:gray; font-weight:normal;">Muda si mrefu</span>'; ?></td>
                                <td style="text-align: center;">
                                    <?php 
                                    $g = calculateGrade($student_data['chemistry']);
                                    $b_class = ($g == 'A' || $g == 'B') ? 'badge-a' : (($g == 'F') ? 'badge-f' : 'badge-normal');
                                    echo "<span class='badge $b_class'>$g</span>";
                                    ?>
                                </td>
                            </tr>
                            <tr>
                                <td>Biology</td>
                                <td style="text-align: center; font-weight: bold;"><?php echo ($student_data['biology'] !== null) ? $student_data['biology'] : '<span style="color:gray; font-weight:normal;">Muda si mrefu</span>'; ?></td>
                                <td style="text-align: center;">
                                    <?php 
                                    $g = calculateGrade($student_data['biology']);
                                    $b_class = ($g == 'A' || $g == 'B') ? 'badge-a' : (($g == 'F') ? 'badge-f' : 'badge-normal');
                                    echo "<span class='badge $b_class'>$g</span>";
                                    ?>
                                </td>
                            </tr>
                            <tr>
                                <td>Advanced Mathematics</td>
                                <td style="text-align: center; font-weight: bold;"><?php echo ($student_data['mathematics'] !== null) ? $student_data['mathematics'] : '<span style="color:gray; font-weight:normal;">Muda si mrefu</span>'; ?></td>
                                <td style="text-align: center;">
                                    <?php 
                                    $g = calculateGrade($student_data['mathematics']);
                                    $b_class = ($g == 'A' || $g == 'B') ? 'badge-a' : (($g == 'F') ? 'badge-f' : 'badge-normal');
                                    echo "<span class='badge $b_class'>$g</span>";
                                    ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <p style="margin-top:25px; font-size:12px; color:gray; text-align:center; font-style:italic;">
                    * Ripoti hii imezalishwa kiotomatiki na mfumo wa shule. Ikiwa una swali lolote wasiliana na utawala.
                </p>
            </div>
        </div>
    </div>

<?php 
// ==============================================================================
// 3. MUONEKANO WA FOMU YA LOGIN (UNIFIED LOGIN VIA JAVASCRIPT SWITCH)
// ==============================================================================
else: 
?>
    <div class="login-wrapper">
        <div class="login-container">
            <h2>Shule Results Portal</h2>
            
            <div class="tabs">
                <div class="tab active" id="adminTab" onclick="switchRole('admin')">Admin / Teacher</div>
                <div class="tab" id="studentTab" onclick="switchRole('student')">Mwanafunzi</div>
            </div>

            <?php if(!empty($login_error)) echo "<div class='alert alert-danger'>$login_error</div>"; ?>

            <form method="POST" action="">
                <input type="hidden" name="role" id="role" value="admin">
                
                <div class="form-group">
                    <label id="userLabel">Username ya Admin</label>
                    <input type="text" name="username" placeholder="Ingiza jina au namba ya usajili" required autocomplete="off">
                </div>
                
                <div class="form-group">
                    <label>Neno la Siri (Password)</label>
                    <input type="password" name="password" placeholder="********" required>
                </div>
                
                <button type="submit" name="login" class="btn-block">Ingia Kwenye Mfumo</button>
            </form>
        </div>
    </div>

    <script>
        function switchRole(role) {
            document.getElementById('role').value = role;
            const adminTab = document.getElementById('adminTab');
            const studentTab = document.getElementById('studentTab');
            const userLabel = document.getElementById('userLabel');

            if(role === 'admin') {
                adminTab.classList.add('active');
                studentTab.classList.remove('active');
                userLabel.innerText = "Username ya Admin";
            } else {
                studentTab.classList.add('active');
                adminTab.classList.remove('active');
                userLabel.innerText = "Namba ya Usajili (Reg Number)";
            }
        }
    </script>
<?php endif; ?>

</body>
</html>
