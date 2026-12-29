<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'User';
$firstLetter = strtoupper(substr($userName, 0, 1));

$message = "";
$error = "";

if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}
if (isset($_SESSION['flash_error'])) {
    $error = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'categories'");
if ($table_check && mysqli_num_rows($table_check) > 0) {
    $admin_cats_query = "SELECT * FROM categories";
    $admin_res = mysqli_query($conn, $admin_cats_query);
    if ($admin_res && mysqli_num_rows($admin_res) > 0) {
        while ($ac = mysqli_fetch_assoc($admin_res)) {
            $ac_name = $ac['name'] ?? ($ac['category_name'] ?? '');
            $ac_type = $ac['type'] ?? ($ac['category_type'] ?? 'Expense');

            if (!empty($ac_name)) {
                $chk_sql = "SELECT category_id FROM categories_u WHERE user_id = ? AND category_name = ?";
                $chk_stmt = mysqli_prepare($conn, $chk_sql);
                if ($chk_stmt) {
                    mysqli_stmt_bind_param($chk_stmt, "is", $user_id, $ac_name);
                    mysqli_stmt_execute($chk_stmt);
                    mysqli_stmt_store_result($chk_stmt);
                    
                    if (mysqli_stmt_num_rows($chk_stmt) == 0) {
                        $ins_sql = "INSERT INTO categories_u (user_id, category_name, category_type, is_default) VALUES (?, ?, ?, 0)";
                        $ins_stmt = mysqli_prepare($conn, $ins_sql);
                        if ($ins_stmt) {
                            mysqli_stmt_bind_param($ins_stmt, "iss", $user_id, $ac_name, $ac_type);
                            mysqli_stmt_execute($ins_stmt);
                            mysqli_stmt_close($ins_stmt);
                        }
                    }
                    mysqli_stmt_close($chk_stmt);
                }
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $category_name = trim($_POST['category_name'] ?? '');
    $category_type = $_POST['category_type'] ?? '';

    if ($category_name == "") {
        $_SESSION['flash_error'] = "Please enter a category name.";
    } elseif ($category_type != "Income" && $category_type != "Expense") {
        $_SESSION['flash_error'] = "Please select a valid category type.";
    } else {
        $check_sql = "SELECT category_id FROM categories_u WHERE user_id = ? AND category_name = ? AND category_type = ?";
        $check_stmt = mysqli_prepare($conn, $check_sql);
        if ($check_stmt) {
            mysqli_stmt_bind_param($check_stmt, "iss", $user_id, $category_name, $category_type);
            mysqli_stmt_execute($check_stmt);
            mysqli_stmt_store_result($check_stmt);

            if (mysqli_stmt_num_rows($check_stmt) > 0) {
                $_SESSION['flash_error'] = "This category already exists.";
            } else {
                mysqli_stmt_close($check_stmt);
                $sql = "INSERT INTO categories_u (user_id, category_name, category_type, is_default) VALUES (?, ?, ?, 0)";
                $stmt = mysqli_prepare($conn, $sql);
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "iss", $user_id, $category_name, $category_type);
                    if (mysqli_stmt_execute($stmt)) {
                        $_SESSION['flash_message'] = "Category added successfully!";
                    } else {
                        $_SESSION['flash_error'] = "Error adding category: " . mysqli_error($conn);
                    }
                    mysqli_stmt_close($stmt);
                } else {
                    $_SESSION['flash_error'] = "Database error: " . mysqli_error($conn);
                }
            }
        }
    }
    header("Location: categories.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_category'])) {
    $category_id = intval($_POST['category_id']);
    $delete_sql = "DELETE FROM categories_u WHERE category_id = ? AND user_id = ?";
    $delete_stmt = mysqli_prepare($conn, $delete_sql);

    if ($delete_stmt) {
        mysqli_stmt_bind_param($delete_stmt, "ii", $category_id, $user_id);
        if (mysqli_stmt_execute($delete_stmt)) {
            $_SESSION['flash_message'] = "Category deleted successfully!";
        } else {
            $_SESSION['flash_error'] = "Error deleting category: " . mysqli_error($conn);
        }
        mysqli_stmt_close($delete_stmt);
    } else {
        $_SESSION['flash_error'] = "Database error: " . mysqli_error($conn);
    }
    header("Location: categories.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_transaction_from_cat'])) {
    $cat_id = intval($_POST['cat_id']);
    $cat_name = $_POST['cat_name'];
    $cat_type = $_POST['cat_type'];
    $amount = trim($_POST['amount'] ?? '');
    $date = trim($_POST['date'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (!empty($amount) && !empty($date)) {
        if (strcasecmp($cat_type, 'Income') == 0) {
            $stmt = mysqli_prepare($conn, "INSERT INTO income (user_id, source, amount, date, description) VALUES (?, ?, ?, ?, ?)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "isdss", $user_id, $cat_name, $amount, $date, $description);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $_SESSION['flash_message'] = "Income saved successfully under " . $cat_name . "!";
            }
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO expenses (user_id, title, amount, date, expense_date, category_id) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "isdssi", $user_id, $cat_name, $amount, $date, $date, $cat_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $_SESSION['flash_message'] = "Expense saved successfully under " . $cat_name . "!";
            }
        }
    } else {
        $_SESSION['flash_error'] = "Please fill in amount and date.";
    }
    header("Location: categories.php");
    exit();
}

$sql = "SELECT category_id, category_name, category_type, is_default FROM categories_u WHERE user_id = ? ORDER BY category_id ASC";
$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    die("CATEGORY SQL ERROR: " . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$categories = [];
$total_categories = 0;
$income_categories = 0;
$expense_categories = 0;
$custom_categories = 0;

while ($category = mysqli_fetch_assoc($result)) {
    $cat_id = $category['category_id'];
    $cat_name = $category['category_name'];
    $cat_type = $category['category_type'];
    $total_cat_amount = 0;

    if (strcasecmp($cat_type, 'Income') == 0) {
        $sum_q = mysqli_prepare($conn, "SELECT SUM(amount) as total FROM income WHERE user_id = ? AND source = ?");
        if ($sum_q) {
            mysqli_stmt_bind_param($sum_q, "is", $user_id, $cat_name);
            mysqli_stmt_execute($sum_q);
            $sum_res = mysqli_stmt_get_result($sum_q);
            if ($r = mysqli_fetch_assoc($sum_res)) {
                $total_cat_amount = $r['total'] ?? 0;
            }
            mysqli_stmt_close($sum_q);
        }
    } else {
        $sum_q = mysqli_prepare($conn, "SELECT SUM(amount) as total FROM expenses WHERE user_id = ? AND category_id = ?");
        if ($sum_q) {
            mysqli_stmt_bind_param($sum_q, "ii", $user_id, $cat_id);
            mysqli_stmt_execute($sum_q);
            $sum_res = mysqli_stmt_get_result($sum_q);
            if ($r = mysqli_fetch_assoc($sum_res)) {
                $total_cat_amount = $r['total'] ?? 0;
            }
            mysqli_stmt_close($sum_q);
        }
    }

    $category['total_amount'] = $total_cat_amount;
    $categories[] = $category;

    $total_categories++;
    if (strcasecmp($category['category_type'], "Income") == 0) {
        $income_categories++;
    } else {
        $expense_categories++;
    }
    if ($category['is_default'] == 0) {
        $custom_categories++;
    }
}
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ALORA | Categories</title>
    <link rel="stylesheet" href="categories.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet">
    <style>
        .category-card {
            cursor: pointer;
            transition: 0.2s ease;
        }
        .category-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(18,63,53,0.1);
        }
    </style>
</head>
<body>

<div class="bg-shape shape-one"></div>
<div class="bg-shape shape-two"></div>

<nav>
    <a href="dashboard.php" class="logo">ALORA</a>

    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="income.php">Income</a>
        <a href="expenses.php">Expenses</a>
        <a href="categories.php" class="active">Categories</a>
        <a href="savings.php">Savings</a>
        <a href="budget.php">Budget</a>
        <a href="reports.php">Reports</a>
    </div>

    <a href="profile.php" class="profile">
        <div class="avatar" id="navAvatar"><?php echo $firstLetter; ?></div>
        <span id="navName"><?php echo htmlspecialchars($userName); ?></span>
    </a>
</nav>

<main>

    <section class="page-heading">
        <div>
            <p class="eyebrow">ORGANIZE YOUR MONEY ✦</p>
            <h1>Categories</h1>
            <p>
                Click any category below to instantly add an amount, or manage your list.
            </p>
        </div>

        <button class="add-btn" onclick="openCategory()" type="button">
            + Add Category
        </button>
    </section>

    <?php if(!empty($message)): ?>
        <div style="background:#d1e7dd; color:#0f5132; padding:12px; border-radius:8px; margin-bottom:15px; text-align:center; font-size:13px; font-weight:500;"><?php echo $message; ?></div>
    <?php endif; ?>
    <?php if(!empty($error)): ?>
        <div style="background:#f8d7da; color:#842029; padding:12px; border-radius:8px; margin-bottom:15px; text-align:center; font-size:13px; font-weight:500;"><?php echo $error; ?></div>
    <?php endif; ?>

    <section class="summary">
        <div class="summary-card total">
            <div class="card-top">
                <span>Total Categories</span>
                <span class="icon">✦</span>
            </div>
            <h2 id="totalCategories"><?php echo $total_categories; ?></h2>
            <p>All categories</p>
        </div>

        <div class="summary-card income-card">
            <div class="card-top">
                <span>Income Categories</span>
                <span class="icon">↗</span>
            </div>
            <h2 id="incomeCategories"><?php echo $income_categories; ?></h2>
            <p>Used for income</p>
        </div>

        <div class="summary-card expense-card">
            <div class="card-top">
                <span>Expense Categories</span>
                <span class="icon">↘</span>
            </div>
            <h2 id="expenseCategories"><?php echo $expense_categories; ?></h2>
            <p>Used for expenses</p>
        </div>

        <div class="summary-card">
            <div class="card-top">
                <span>Custom Categories</span>
                <span class="icon">+</span>
            </div>
            <h2 id="customCategories"><?php echo $custom_categories; ?></h2>
            <p>Created by you</p>
        </div>
    </section>

    <section class="category-section">
        <div class="section-head">
            <div>
                <p class="small-title">MONEY CATEGORIES</p>
                <h3>Your Categories</h3>
            </div>

            <input
                type="text"
                id="search"
                placeholder="Search categories..."
                onkeyup="searchCategories()"
            >
        </div>

        <div class="category-grid" id="categoryList">
            <?php foreach($categories as $cat): ?>
                <div class="category-card" data-name="<?php echo strtolower(htmlspecialchars($cat['category_name'])); ?>">
                    
                    <div style="display:flex; align-items:center; width:100%;" onclick="openAmountModal(<?php echo $cat['category_id']; ?>, '<?php echo htmlspecialchars($cat['category_name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($cat['category_type'], ENT_QUOTES); ?>')">
                        <div class="category-icon <?php echo (strcasecmp($cat['category_type'], 'Income') == 0) ? 'income' : 'expense'; ?>">
                            <?php echo (strcasecmp($cat['category_type'], 'Income') == 0) ? '↗' : '◆'; ?>
                        </div>

                        <div class="category-info" style="margin-left: 12px; flex-grow:1;">
                            <strong><?php echo htmlspecialchars($cat['category_name']); ?></strong>
                            <span>
                                <?php echo htmlspecialchars($cat['category_type']); ?>
                                <em style="color:#71817b; font-size:9px;">(Click to add amount)</em>
                            </span>
                            <div style="margin-top: 4px; font-weight: 700; color: #123f35; font-size: 12px;">
                                Total: ₹<?php echo number_format($cat['total_amount'], 2); ?>
                            </div>
                        </div>
                    </div>

                    <form method="POST" style="display:inline; margin-left: 10px;" onsubmit="event.stopPropagation(); return confirm('Delete this category?');">
                        <input type="hidden" name="category_id" value="<?php echo $cat['category_id']; ?>">
                        <button type="submit" name="delete_category" onclick="event.stopPropagation();" style="background:none; border:none; color:#9b5c54; cursor:pointer; font-weight:600; font-size:11px; padding:5px;">Delete</button>
                    </form>

                </div>
            <?php endforeach; ?>
        </div>
    </section>

</main>

<footer>
    <span>ALORA</span>
    <p>
        Making your money feel a little more meaningful.
    </p>
</footer>

<div class="modal" id="categoryModal" style="display:none; position:fixed; inset:0; background:rgba(9,44,37,0.38); backdrop-filter:blur(7px); align-items:center; justify-content:center; z-index:100;">
    <div class="category-box" style="background:#fffdf7; padding:30px; border-radius:20px; width:400px; position:relative;">
        <button class="close-btn" onclick="closeCategory()" type="button" style="position:absolute; top:14px; right:18px; background:none; border:none; font-size:22px; cursor:pointer;">×</button>

        <p class="small-title" style="color:#c8ad72; font-size:10px; font-weight:700; letter-spacing:3px;">
            ORGANIZE YOUR MONEY ✦
        </p>

        <h2 style="font-family:'Playfair Display',serif; font-size:24px; color:#092c25; margin-top:5px;">Add Category</h2>

        <p class="modal-text" style="color:#71817b; font-size:10px; margin:7px 0 22px;">
            Create a category for your income or expenses.
        </p>

        <form method="POST" action="">
            <label style="display:block; color:#123f35; font-size:9px; font-weight:700; letter-spacing:1.5px; margin:14px 0 6px;">CATEGORY NAME</label>
            <input
                type="text"
                name="category_name"
                placeholder="e.g. Education"
                required
                style="width:100%; height:42px; padding:0 13px; border:1px solid rgba(18,63,53,.15); border-radius:10px; outline:none; background:#fffef9; color:#092c25; font-size:11px;"
            >

            <label style="display:block; color:#123f35; font-size:9px; font-weight:700; letter-spacing:1.5px; margin:14px 0 6px;">TYPE</label>
            <select name="category_type" required style="width:100%; height:42px; padding:0 13px; border:1px solid rgba(18,63,53,.15); border-radius:10px; outline:none; background:#fffef9; color:#092c25; font-size:11px;">
                <option value="">Select type</option>
                <option value="Income">Income</option>
                <option value="Expense">Expense</option>
            </select>

            <button
                type="submit"
                name="add_category"
                class="save-btn"
                style="width:100%; height:42px; border-radius:11px; background:#123f35; color:white; border:0; font-weight:600; cursor:pointer; margin-top:22px; font-size:10px;"
            >
                Add Category
            </button>

            <button
                type="button"
                class="cancel-btn"
                onclick="closeCategory()"
                style="width:100%; height:42px; border-radius:11px; background:transparent; color:#123f35; border:1px solid rgba(18,63,53,.16); font-weight:600; cursor:pointer; margin-top:8px; font-size:10px;"
            >
                Cancel
            </button>
        </form>
    </div>
</div>

<div class="modal" id="amountModal" style="display:none; position:fixed; inset:0; background:rgba(9,44,37,0.38); backdrop-filter:blur(7px); align-items:center; justify-content:center; z-index:100;">
    <div class="category-box" style="background:#fffdf7; padding:30px; border-radius:20px; width:400px; position:relative;">
        <button class="close-btn" onclick="closeAmountModal()" type="button" style="position:absolute; top:14px; right:18px; background:none; border:none; font-size:22px; cursor:pointer;">×</button>

        <p class="small-title" style="color:#c8ad72; font-size:10px; font-weight:700; letter-spacing:3px;">
            QUICK TRANSACTION ✦
        </p>

        <h2 id="modalCatTitle" style="font-family:'Playfair Display',serif; font-size:24px; color:#092c25; margin-top:5px;">Add Amount</h2>

        <form method="POST" action="">
            <input type="hidden" name="cat_id" id="modalCatId">
            <input type="hidden" name="cat_name" id="modalCatName">
            <input type="hidden" name="cat_type" id="modalCatType">

            <label style="display:block; color:#123f35; font-size:9px; font-weight:700; letter-spacing:1.5px; margin:14px 0 6px;">AMOUNT (₹)</label>
            <input
                type="number"
                step="0.01"
                name="amount"
                placeholder="Enter amount"
                required
                style="width:100%; height:42px; padding:0 13px; border:1px solid rgba(18,63,53,.15); border-radius:10px; outline:none; background:#fffef9; color:#092c25; font-size:11px;"
            >

            <label style="display:block; color:#123f35; font-size:9px; font-weight:700; letter-spacing:1.5px; margin:14px 0 6px;">DATE</label>
            <input
                type="date"
                name="date"
                value="<?php echo date('Y-m-d'); ?>"
                required
                style="width:100%; height:42px; padding:0 13px; border:1px solid rgba(18,63,53,.15); border-radius:10px; outline:none; background:#fffef9; color:#092c25; font-size:11px;"
            >

            <label style="display:block; color:#123f35; font-size:9px; font-weight:700; letter-spacing:1.5px; margin:14px 0 6px;">DESCRIPTION (Optional)</label>
            <input
                type="text"
                name="description"
                placeholder="Add a note..."
                style="width:100%; height:42px; padding:0 13px; border:1px solid rgba(18,63,53,.15); border-radius:10px; outline:none; background:#fffef9; color:#092c25; font-size:11px;"
            >

            <button
                type="submit"
                name="add_transaction_from_cat"
                class="save-btn"
                style="width:100%; height:42px; border-radius:11px; background:#123f35; color:white; border:0; font-weight:600; cursor:pointer; margin-top:22px; font-size:10px;"
            >
                Save Transaction
            </button>
        </form>
    </div>
</div>

<script>
    function openCategory() {
        document.getElementById("categoryModal").style.display = "flex";
    }

    function closeCategory() {
        document.getElementById("categoryModal").style.display = "none";
    }

    function openAmountModal(id, name, type) {
        document.getElementById("modalCatId").value = id;
        document.getElementById("modalCatName").value = name;
        document.getElementById("modalCatType").value = type;
        document.getElementById("modalCatTitle").textContent = "Add " + type + " for " + name;
        document.getElementById("amountModal").style.display = "flex";
    }

    function closeAmountModal() {
        document.getElementById("amountModal").style.display = "none";
    }

    function searchCategories() {
        let input = document.getElementById('search').value.toLowerCase();
        let cards = document.getElementsByClassName('category-card');
        
        for (let i = 0; i < cards.length; i++) {
            let name = cards[i].getAttribute('data-name');
            if (name.includes(input)) {
                cards[i].style.display = "";
            } else {
                cards[i].style.display = "none";
            }
        }
    }
    document.addEventListener("DOMContentLoaded", function () {

    // Load saved profile picture
    const savedBitmoji = localStorage.getItem("aloraBitmoji");

    const avatar = document.getElementById("navAvatar");

    if (savedBitmoji && avatar) {
        avatar.innerHTML = "";

        const img = document.createElement("img");
        img.src = savedBitmoji;
        img.alt = "Profile Picture";

        avatar.appendChild(img);
    }

});
</script>

</body>
</html>