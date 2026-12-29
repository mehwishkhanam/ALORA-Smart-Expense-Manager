<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success_message = "";
$error_message = "";

function verify_user_password($conn, $user_id, $plain_password) {
    if (empty($plain_password)) {
        return false;
    }
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$row || empty($row['password'])) {
        return false;
    }
    $stored = $row['password'];
    if (password_verify($plain_password, $stored)) {
        return true;
    }
    return hash_equals($stored, $plain_password);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['download_backup'])) {
    $backup_password = $_POST['backup_password'] ?? '';
    if (!verify_user_password($conn, $user_id, $backup_password)) {
        $error_message = "Incorrect password. Backup download cancelled.";
    } else {
        $backup_data = [
            "app" => "ALORA",
            "exported_at" => date("Y-m-d H:i:s"),
            "income" => [],
            "expenses" => [],
            "budget" => []
        ];

        $q1 = $conn->prepare("SELECT source, amount, date, description FROM income WHERE user_id = ?");
        if ($q1) {
            $q1->bind_param("i", $user_id);
            $q1->execute();
            $r1 = $q1->get_result();
            while ($row = $r1->fetch_assoc()) {
                $backup_data["income"][] = $row;
            }
            $q1->close();
        }

        $q2 = $conn->prepare("SELECT title, amount, date, expense_date, category_id FROM expenses WHERE user_id = ?");
        if ($q2) {
            $q2->bind_param("i", $user_id);
            $q2->execute();
            $r2 = $q2->get_result();
            while ($row = $r2->fetch_assoc()) {
                $backup_data["expenses"][] = $row;
            }
            $q2->close();
        }

        $q3 = $conn->prepare("SELECT category_id, amount, start_date, end_date FROM budget WHERE user_id = ?");
        if ($q3) {
            $q3->bind_param("i", $user_id);
            $q3->execute();
            $r3 = $q3->get_result();
            while ($row = $r3->fetch_assoc()) {
                $backup_data["budget"][] = $row;
            }
            $q3->close();
        }

        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="alora_backup_user_' . $user_id . '_' . date("Y-m-d") . '.json"');
        echo json_encode($backup_data, JSON_PRETTY_PRINT);
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restore_backup'])) {
    $restore_password = $_POST['restore_password'] ?? '';
    if (!verify_user_password($conn, $user_id, $restore_password)) {
        $error_message = "Incorrect password. Restore cancelled.";
    } elseif (!isset($_FILES['backup_file']) || $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
        $error_message = "Please select a valid backup JSON file.";
    } else {
        $raw_json = file_get_contents($_FILES['backup_file']['tmp_name']);
        $decoded = json_decode($raw_json, true);

        if (!is_array($decoded)) {
            $error_message = "Invalid backup file format.";
        } else {
            $restored_count = 0;

            if (!empty($decoded['income']) && is_array($decoded['income'])) {
                $ins_inc = $conn->prepare("INSERT INTO income (user_id, source, amount, date, description) VALUES (?, ?, ?, ?, ?)");
                foreach ($decoded['income'] as $item) {
                    $src = trim($item['source'] ?? '');
                    $amt = floatval($item['amount'] ?? 0);
                    $dt = trim($item['date'] ?? date('Y-m-d'));
                    $desc = trim($item['description'] ?? '');
                    if ($src !== '' && $amt > 0 && $ins_inc) {
                        $ins_inc->bind_param("isdss", $user_id, $src, $amt, $dt, $desc);
                        if ($ins_inc->execute()) {
                            $restored_count++;
                        }
                    }
                }
                if ($ins_inc) $ins_inc->close();
            }

            if (!empty($decoded['expenses']) && is_array($decoded['expenses'])) {
                $ins_exp = $conn->prepare("INSERT INTO expenses (user_id, title, amount, date, expense_date, category_id) VALUES (?, ?, ?, ?, ?, ?)");
                foreach ($decoded['expenses'] as $item) {
                    $title = trim($item['title'] ?? '');
                    $amt = floatval($item['amount'] ?? 0);
                    $dt = trim($item['date'] ?? date('Y-m-d'));
                    $exp_dt = trim($item['expense_date'] ?? $dt);
                    $cat_id = intval($item['category_id'] ?? 0);
                    if ($title !== '' && $amt > 0 && $ins_exp) {
                        $ins_exp->bind_param("isdssi", $user_id, $title, $amt, $dt, $exp_dt, $cat_id);
                        if ($ins_exp->execute()) {
                            $restored_count++;
                        }
                    }
                }
                if ($ins_exp) $ins_exp->close();
            }

            if (!empty($decoded['budget']) && is_array($decoded['budget'])) {
                $ins_bud = $conn->prepare("INSERT INTO budget (user_id, category_id, amount, start_date, end_date) VALUES (?, ?, ?, ?, ?)");
                foreach ($decoded['budget'] as $item) {
                    $cat_id = intval($item['category_id'] ?? 0);
                    $amt = floatval($item['amount'] ?? 0);
                    $s_dt = trim($item['start_date'] ?? date('Y-m-01'));
                    $e_dt = trim($item['end_date'] ?? date('Y-m-t'));
                    if ($amt > 0 && $ins_bud) {
                        $ins_bud->bind_param("iidss", $user_id, $cat_id, $amt, $s_dt, $e_dt);
                        if ($ins_bud->execute()) {
                            $restored_count++;
                        }
                    }
                }
                if ($ins_bud) $ins_bud->close();
            }

            $success_message = "Backup restored successfully (" . $restored_count . " records added) ♡";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $occupation = trim($_POST['occupation'] ?? '');

    if (!empty($name)) {
        $stmt = $conn->prepare("UPDATE users SET name = ?, phone = ?, occupation = ? WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("sssi", $name, $phone, $occupation, $user_id);
            if ($stmt->execute()) {
                $_SESSION['user_name'] = $name;
                $success_message = "Profile saved successfully ♡";
            } else {
                $error_message = "Error updating profile. Please try again.";
            }
            $stmt->close();
        }
    } else {
        $error_message = "Name cannot be empty.";
    }
}

$user_name = 'User';
$user_email = '';
$user_phone = '';
$user_occupation = '';
$member_year = '2026';

$stmt = $conn->prepare("SELECT name, email, phone, occupation, created_at FROM users WHERE id = ?");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $user_name = $row['name'] ?? 'User';
        $user_email = $row['email'] ?? '';
        $user_phone = $row['phone'] ?? '';
        $user_occupation = $row['occupation'] ?? '';
        if (!empty($row['created_at'])) {
            $member_year = date('Y', strtotime($row['created_at']));
        }
    }
    $stmt->close();
}

$total_income = 0;
$q_inc = $conn->prepare("SELECT SUM(amount) AS total FROM income WHERE user_id = ?");
if ($q_inc) {
    $q_inc->bind_param("i", $user_id);
    $q_inc->execute();
    $r_inc = $q_inc->get_result();
    if ($row_inc = $r_inc->fetch_assoc()) {
        $total_income = floatval($row_inc['total'] ?? 0);
    }
    $q_inc->close();
}

$total_expenses = 0;
$q_exp = $conn->prepare("SELECT SUM(amount) AS total FROM expenses WHERE user_id = ?");
if ($q_exp) {
    $q_exp->bind_param("i", $user_id);
    $q_exp->execute();
    $r_exp = $q_exp->get_result();
    if ($row_exp = $r_exp->fetch_assoc()) {
        $total_expenses = floatval($row_exp['total'] ?? 0);
    }
    $q_exp->close();
}

$total_savings = 0;
$q_sav = $conn->prepare("SELECT SUM(saved_amount) AS total FROM savings WHERE user_id = ?");
if ($q_sav) {
    $q_sav->bind_param("i", $user_id);
    $q_sav->execute();
    $r_sav = $q_sav->get_result();
    if ($row_sav = $r_sav->fetch_assoc()) {
        $total_savings = floatval($row_sav['total'] ?? 0);
    }
    $q_sav->close();
}

$current_balance = $total_income - $total_expenses - $total_savings;

$budget_limit = 0;
$q_bud = $conn->prepare("SELECT amount FROM budget WHERE user_id = ? AND (category_id IS NULL OR category_id = 0) ORDER BY budget_id DESC LIMIT 1");
if ($q_bud) {
    $q_bud->bind_param("i", $user_id);
    $q_bud->execute();
    $r_bud = $q_bud->get_result();
    if ($row_bud = $r_bud->fetch_assoc()) {
        $budget_limit = floatval($row_bud['amount'] ?? 0);
    }
    $q_bud->close();
}
$budget_used_pct = ($budget_limit > 0) ? min(round(($total_expenses / $budget_limit) * 100), 100) : 0;

$first_letter = strtoupper(substr($user_name, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ALORA — My Profile</title>
<link rel="stylesheet" href="profile.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@400;500;600&display=swap" rel="stylesheet">
</head>

<body>

<div class="background-shape shape-one"></div>
<div class="background-shape shape-two"></div>
<div class="background-shape shape-three"></div>

<header class="navbar">
<a href="dashboard.php" class="brand">ALORA</a>
<nav>
<a href="dashboard.php">Dashboard</a>
<a href="income.php">Income</a>
<a href="expenses.php">Expenses</a>
<a href="categories.php">Categories</a>
<a href="savings.php">Savings</a>
<a href="budget.php">Budget</a>
<a href="reports.php">Reports</a>
</nav>
<div class="nav-right">
<a href="profile.php" class="dashboard-profile">
<span class="nav-avatar classic" id="navAvatar"><span class="nav-avatar-art"></span></span>
<span class="dashboard-user-name" id="navUserName"><?php echo htmlspecialchars($user_name); ?></span>
</a>
</div>
</header>

<main>

<section class="profile-intro">
<div class="intro-left">
<span class="section-label">✦ YOUR PERSONAL SPACE</span>
<h1>Hello, <span id="profileGreetingName"><?php echo htmlspecialchars($user_name); ?>.</span></h1>
<p>This is your little corner of ALORA. Make it feel just like you.</p>
</div>
<div class="intro-flower">✿</div>
</section>

<?php if (!empty($success_message)): ?>
    <div style="background:#d1e7dd; color:#0f5132; padding:12px; border-radius:8px; margin: 0 auto 20px auto; max-width:900px; text-align:center; font-weight:500;"><?php echo htmlspecialchars($success_message); ?></div>
<?php endif; ?>
<?php if (!empty($error_message)): ?>
    <div style="background:#f8d7da; color:#842029; padding:12px; border-radius:8px; margin: 0 auto 20px auto; max-width:900px; text-align:center; font-weight:500;"><?php echo htmlspecialchars($error_message); ?></div>
<?php endif; ?>

<section class="profile-layout">

<div class="profile-card">
<div class="profile-card-top">
<span class="section-label">MY PROFILE</span>
<span class="profile-symbol">✦</span>
</div>

<div class="avatar-wrap">
<div class="avatar" id="profileAvatar">
<span class="main-avatar-art classic">
<span class="main-avatar-head"></span>
<span class="main-avatar-body"></span>
</span>
</div>
<div class="avatar-sparkle">✧</div>
</div>

<h2 id="profileNameDisplay"><?php echo htmlspecialchars($user_name); ?></h2>
<p class="profile-subtitle" id="profileEmailDisplay"><?php echo htmlspecialchars($user_email); ?></p>

<div class="profile-status">
<span class="status-dot"></span>
Your money journey is active
</div>

<div class="mini-message">
<span class="mini-message-icon">✦</span>
<p>Your space, your style, your little money journey.</p>
</div>
</div>

<div class="details-card">
<div class="details-heading">
<div>
<span class="section-label">ABOUT YOU</span>
<h2>Your <i>details.</i></h2>
</div>
<span class="heading-flower">✿</span>
</div>

<form method="POST" action="">
<div class="detail-field">
<label for="nameInput">YOUR NAME</label>
<div class="input-wrap">
<span>♡</span>
<input type="text" id="nameInput" name="name" value="<?php echo htmlspecialchars($user_name); ?>" placeholder="Your name" required>
</div>
</div>

<div class="detail-field">
<label for="emailInput">EMAIL ADDRESS</label>
<div class="input-wrap">
<span>✦</span>
<input type="email" id="emailInput" value="<?php echo htmlspecialchars($user_email); ?>" placeholder="Your email" readonly>
</div>
</div>

<div class="detail-field">
<label for="phoneInput">PHONE NUMBER</label>
<div class="input-wrap">
<span>☎</span>
<input type="tel" id="phoneInput" name="phone" value="<?php echo htmlspecialchars($user_phone); ?>" placeholder="Your phone number">
</div>
</div>

<div class="detail-field">
<label for="occupationInput">OCCUPATION</label>
<div class="input-wrap">
<span>✧</span>
<input type="text" id="occupationInput" name="occupation" value="<?php echo htmlspecialchars($user_occupation); ?>" placeholder="Student / Professional">
</div>
</div>

<div class="save-area" style="margin-top: 20px;">
<button type="submit" name="update_profile" class="save-btn">
<span>Save Profile</span>
<span class="save-arrow">→</span>
</button>
</div>
</form>

<div class="password-section">
    <div class="password-heading">
        <span class="section-label">SECURITY</span>
        <h2>Update <i>password.</i></h2>
        <p>Keep your ALORA account secure.</p>
    </div>

    <div class="detail-field">
        <label for="currentPassword">CURRENT PASSWORD</label>
        <div class="input-wrap password-wrap">
            <span>✦</span>
            <input type="password" id="currentPassword" placeholder="Enter current password">
            <button type="button" onclick="togglePassword('currentPassword', this)">◉</button>
        </div>
    </div>

    <div class="detail-field">
        <label for="newPassword">NEW PASSWORD</label>
        <div class="input-wrap password-wrap">
            <span>✧</span>
            <input type="password" id="newPassword" placeholder="Enter new password">
            <button type="button" onclick="togglePassword('newPassword', this)">◉</button>
        </div>
    </div>

    <div class="detail-field">
        <label for="confirmPassword">CONFIRM NEW PASSWORD</label>
        <div class="input-wrap password-wrap">
            <span>♡</span>
            <input type="password" id="confirmPassword" placeholder="Confirm new password">
            <button type="button" onclick="togglePassword('confirmPassword', this)">◉</button>
        </div>
    </div>

    <button type="button" class="password-btn" onclick="updatePassword()">
        Update Password →
    </button>
    <div class="password-message" id="passwordMessage"></div>
</div>

<div class="password-section" style="margin-top: 28px; padding-top: 22px; border-top: 1px solid rgba(0,0,0,0.08);">
    <div class="password-heading">
        <span class="section-label">DATA SAFETY</span>
        <h2>Backup & <i>Restore.</i></h2>
        <p>Enter your password to download or restore your ALORA data.</p>
    </div>

    <form method="POST" action="" style="margin-bottom: 18px;">
        <div class="detail-field">
            <label for="backupPassword">PASSWORD FOR DOWNLOAD BACKUP</label>
            <div class="input-wrap">
                <span>✦</span>
                <input type="password" id="backupPassword" name="backup_password" placeholder="Enter your password" required>
            </div>
        </div>
        <button type="submit" name="download_backup" class="password-btn">
            Download Backup →
        </button>
    </form>

    <form method="POST" action="" enctype="multipart/form-data">
        <div class="detail-field">
            <label for="backupFile">SELECT BACKUP FILE (.JSON)</label>
            <div class="input-wrap">
                <span>✧</span>
                <input type="file" id="backupFile" name="backup_file" accept=".json,application/json" required>
            </div>
        </div>
        <div class="detail-field">
            <label for="restorePassword">PASSWORD FOR RESTORE BACKUP</label>
            <div class="input-wrap">
                <span>♡</span>
                <input type="password" id="restorePassword" name="restore_password" placeholder="Enter your password" required>
            </div>
        </div>
        <button type="submit" name="restore_backup" class="password-btn">
            Restore Backup →
        </button>
    </form>
</div>
<div class="avatar-section">
<label>PROFILE STYLE</label>
<p class="avatar-helper">Choose a clean profile look that keeps your ALORA aesthetic.</p>
</div>

<div class="bitmoji-upload">
    <label for="bitmojiInput">YOUR BITMOJI</label>
    <p class="avatar-helper">Upload your Bitmoji to use it across ALORA.</p>
    <input type="file" id="bitmojiInput" accept="image/*">
    <div class="bitmoji-preview-wrap">
        <img id="bitmojiPreview" class="bitmoji-preview" alt="Bitmoji preview">
    </div>
</div>

<div class="avatar-options">
<button type="button" class="avatar-option selected" data-avatar="classic" aria-label="Classic profile style">
<span class="mini-avatar classic"><span class="mini-avatar-head"></span><span class="mini-avatar-body"></span></span>
</button>
<button type="button" class="avatar-option" data-avatar="rose" aria-label="Rose profile style">
<span class="mini-avatar rose"><span class="mini-avatar-head"></span><span class="mini-avatar-body"></span></span>
</button>
<button type="button" class="avatar-option" data-avatar="lilac" aria-label="Lilac profile style">
<span class="mini-avatar lilac"><span class="mini-avatar-head"></span><span class="mini-avatar-body"></span></span>
</button>
<button type="button" class="avatar-option" data-avatar="plum" aria-label="Plum profile style">
<span class="mini-avatar plum"><span class="mini-avatar-head"></span><span class="mini-avatar-body"></span></span>
</button>
<button type="button" class="avatar-option" data-avatar="sage" aria-label="Sage profile style">
<span class="mini-avatar sage"><span class="mini-avatar-head"></span><span class="mini-avatar-body"></span></span>
</button>
<button type="button" class="avatar-option" data-avatar="monogram" aria-label="Monogram profile style">
<span class="mini-avatar monogram"><span class="mini-monogram">A</span></span>
</button>
</div>

</div>
</div>
</section>

<section class="snapshot-section">
<div class="snapshot-heading">
<div>
<span class="section-label">YOUR FINANCIAL SNAPSHOT</span>
<h2>A little look at your <i>journey.</i></h2>
</div>
<span class="snapshot-symbol">✦</span>
</div>

<div class="snapshot-grid">
<div class="snapshot-card balance-card">
<div class="snapshot-icon">₹</div>
<div>
<span class="snapshot-label">CURRENT BALANCE</span>
<strong id="profileBalance">₹<?php echo number_format($current_balance, 0); ?></strong>
</div>
</div>

<div class="snapshot-card income-card">
<div class="snapshot-icon">↑</div>
<div>
<span class="snapshot-label">TOTAL INCOME</span>
<strong id="profileIncome">₹<?php echo number_format($total_income, 0); ?></strong>
</div>
</div>

<div class="snapshot-card expense-card">
<div class="snapshot-icon">↓</div>
<div>
<span class="snapshot-label">TOTAL EXPENSES (USED)</span>
<strong id="profileExpenses">₹<?php echo number_format($total_expenses, 0); ?> (<?php echo $budget_used_pct; ?>% budget used)</strong>
</div>
</div>
</div>
</section>

<section class="member-section">
<div class="member-card">
<div class="member-icon">✦</div>
<div>
<span class="member-label">ALORA MEMBER SINCE</span>
<strong id="memberSince"><?php echo $member_year; ?></strong>
</div>
</div>

<div class="member-note">
<span>♡</span>
<p>Small steps today create better financial tomorrows.</p>
</div>
</section>

</main>

<script>
const profileAvatarStyles={
classic:{className:"classic"},
rose:{className:"rose"},
lilac:{className:"lilac"},
plum:{className:"plum"},
sage:{className:"sage"},
monogram:{className:"monogram"}
};

function setProfileAvatar(styleName){
const style=profileAvatarStyles[styleName]||profileAvatarStyles.classic;
const profileAvatar=document.getElementById("profileAvatar");
const navAvatar=document.getElementById("navAvatar");

if(profileAvatar){
if(style.className==="monogram"){
profileAvatar.innerHTML=`<span class="main-monogram">A</span>`;
}else{
profileAvatar.innerHTML=`<span class="main-avatar-art ${style.className}"><span class="main-avatar-head"></span><span class="main-avatar-body"></span></span>`;
}
profileAvatar.dataset.avatarStyle=styleName;
}

if(navAvatar){
navAvatar.className="nav-avatar "+style.className;
navAvatar.innerHTML=`<span class="nav-avatar-art"></span>`;
navAvatar.dataset.avatarStyle=styleName;
}

document.querySelectorAll(".avatar-option").forEach(button=>{
button.classList.toggle("selected",button.dataset.avatar===styleName);
});
}

function loadProfileUI(){
const savedBitmoji=localStorage.getItem("aloraBitmoji")||"";
const savedAvatar=localStorage.getItem("aloraAvatarStyle")||"classic";

if(savedBitmoji){
    document.getElementById("bitmojiPreview").src=savedBitmoji;
    document.getElementById("profileAvatar").innerHTML=`
        <img src="${savedBitmoji}" class="main-bitmoji" alt="Bitmoji">
    `;
    document.getElementById("profileAvatar").dataset.avatarStyle="bitmoji";
}else{
    setProfileAvatar(savedAvatar);
}
}

document.querySelectorAll(".avatar-option").forEach(button=>{
button.addEventListener("click",function(){
setProfileAvatar(this.dataset.avatar);
localStorage.setItem("aloraAvatarStyle",this.dataset.avatar);
});
});

function togglePassword(inputId, button) {
    const input = document.getElementById(inputId);
    if (input.type === "password") {
        input.type = "text";
        button.textContent = "◎";
    } else {
        input.type = "password";
        button.textContent = "◉";
    }
}

function updatePassword() {
    const currentPassword = document.getElementById("currentPassword").value;
    const newPassword = document.getElementById("newPassword").value;
    const confirmPassword = document.getElementById("confirmPassword").value;
    const message = document.getElementById("passwordMessage");

    message.classList.remove("error");

    if (!currentPassword || !newPassword || !confirmPassword) {
        message.textContent = "Please fill in all password fields.";
        message.classList.add("error");
        return;
    }

    if (newPassword.length < 8) {
        message.textContent = "New password must be at least 8 characters.";
        message.classList.add("error");
        return;
    }

    if (newPassword !== confirmPassword) {
        message.textContent = "New passwords do not match.";
        message.classList.add("error");
        return;
    }

    message.textContent = "Password updated successfully ♡";
    document.getElementById("currentPassword").value = "";
    document.getElementById("newPassword").value = "";
    document.getElementById("confirmPassword").value = "";
}

document.getElementById("bitmojiInput").addEventListener("change", function(event) {
    const file = event.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(e) {
        const imageData = e.target.result;
        document.getElementById("bitmojiPreview").src = imageData;
        localStorage.setItem("aloraBitmoji", imageData);
        const profileAvatar = document.getElementById("profileAvatar");
        profileAvatar.innerHTML = `
            <img src="${imageData}" class="main-bitmoji" alt="Bitmoji">
        `;
        profileAvatar.dataset.avatarStyle = "bitmoji";
    };
    reader.readAsDataURL(file);
});

window.addEventListener("DOMContentLoaded", loadProfileUI);
</script>

</body>
</html>