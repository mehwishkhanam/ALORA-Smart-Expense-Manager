<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include('db.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'User';
$firstLetter = strtoupper(substr($user_name, 0, 1));

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_expense'])) {
    $title = trim($_POST['expenseName'] ?? '');
    $amount = trim($_POST['expenseAmount'] ?? '');
    $category_id = intval($_POST['expenseCategory'] ?? 0);
    $date = trim($_POST['expenseDate'] ?? '');

    if (!empty($title) && !empty($amount) && $category_id > 0 && !empty($date)) {
        $stmt = mysqli_prepare($conn, "INSERT INTO expenses (user_id, title, amount, date, expense_date, category_id) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "isdssi", $user_id, $title, $amount, $date, $date, $category_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            header("Location: expenses.php");
            exit();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_expense'])) {
    $expense_id = intval($_POST['expense_id'] ?? 0);
    $title = trim($_POST['expenseName'] ?? '');
    $amount = trim($_POST['expenseAmount'] ?? '');
    $category_id = intval($_POST['expenseCategory'] ?? 0);
    $date = trim($_POST['expenseDate'] ?? '');

    if ($expense_id > 0 && !empty($title) && !empty($amount) && $category_id > 0 && !empty($date)) {
        $up_stmt = mysqli_prepare($conn, "UPDATE expenses SET title = ?, amount = ?, category_id = ?, date = ?, expense_date = ? WHERE id = ? AND user_id = ?");
        if ($up_stmt) {
            mysqli_stmt_bind_param($up_stmt, "sdisiii", $title, $amount, $category_id, $date, $date, $expense_id, $user_id);
            mysqli_stmt_execute($up_stmt);
            mysqli_stmt_close($up_stmt);

            header("Location: expenses.php");
            exit();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_expense'])) {
    $expense_id = intval($_POST['expense_id'] ?? 0);
    $del_stmt = mysqli_prepare($conn, "DELETE FROM expenses WHERE id = ? AND user_id = ?");
    if ($del_stmt) {
        mysqli_stmt_bind_param($del_stmt, "ii", $expense_id, $user_id);
        mysqli_stmt_execute($del_stmt);
        mysqli_stmt_close($del_stmt);
    }
    header("Location: expenses.php");
    exit();
}

$query_total = "SELECT SUM(amount) as total FROM expenses WHERE user_id = ?";
$stmt_t = mysqli_prepare($conn, $query_total);
mysqli_stmt_bind_param($stmt_t, "i", $user_id);
mysqli_stmt_execute($stmt_t);
$res_t = mysqli_stmt_get_result($stmt_t);
$row_t = mysqli_fetch_assoc($res_t);
$total_expense = $row_t['total'] ?? 0;

$history_query = "SELECT e.*, c.category_name FROM expenses e LEFT JOIN categories_u c ON e.category_id = c.category_id WHERE e.user_id = ? ORDER BY e.date DESC";
$stmt_h = mysqli_prepare($conn, $history_query);
mysqli_stmt_bind_param($stmt_h, "i", $user_id);
mysqli_stmt_execute($stmt_h);
$history_result = mysqli_stmt_get_result($stmt_h);

$count_query = "SELECT COUNT(DISTINCT category_id) as cat_count FROM expenses WHERE user_id = ?";
$stmt_c = mysqli_prepare($conn, $count_query);
mysqli_stmt_bind_param($stmt_c, "i", $user_id);
mysqli_stmt_execute($stmt_c);
$res_c = mysqli_stmt_get_result($stmt_c);
$row_c = mysqli_fetch_assoc($res_c);
$active_categories = $row_c['cat_count'] ?? 0;

$categories_list = [];
$cat_query = "SELECT category_id, category_name FROM categories_u WHERE user_id = ? ORDER BY category_name ASC";
$stmt_cat = mysqli_prepare($conn, $cat_query);
if ($stmt_cat) {
    mysqli_stmt_bind_param($stmt_cat, "i", $user_id);
    mysqli_stmt_execute($stmt_cat);
    $cat_res = mysqli_stmt_get_result($stmt_cat);
    while ($c_row = mysqli_fetch_assoc($cat_res)) {
        $categories_list[] = $c_row;
    }
    mysqli_stmt_close($stmt_cat);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ALORA | Expenses</title>
<link rel="stylesheet" href="expenses.css">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet">
<style>
    nav {
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
        align-items: flex-start;
    }
    .nav-links {
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        gap: 8px;
        width: 100%;
    }
    .profile {
        margin-top: auto;
        width: 100%;
        border-top: 1px solid rgba(255, 255, 255, 0.15);
        padding-top: 15px;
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
        <a href="expenses.php" class="active">Expenses</a>
        <a href="categories.php">Categories</a>
        <a href="savings.php">Savings</a>
        <a href="budget.php">Budget</a>
        <a href="reports.php">Reports</a>
    </div>

    <a href="profile.php" class="profile">
        <div class="avatar" id="navAvatar">
            <?php echo $firstLetter; ?>
        </div>
       <span id="navName"><?php echo htmlspecialchars($user_name); ?></span>
    </a>
</nav>

<main>
<section class="page-heading">
    <div>
        <p class="eyebrow">YOUR MONEY OUT ✦</p>
        <h1>Expenses</h1>
        <p>Keep track of everything going out of your account.</p>
    </div>
    <button class="add-btn" onclick="openExpense()">+ Add Expense</button>
</section>

<section class="summary">
    <div class="summary-card total">
        <div class="card-top">
            <span>Total Expenses</span>
            <span class="icon">↘</span>
        </div>
        <h2>₹<?php echo number_format($total_expense); ?></h2>
        <p>All recorded expenses</p>
    </div>

    <div class="summary-card month">
        <div class="card-top">
            <span>This Month</span>
            <span class="icon">♡</span>
        </div>
        <h2>₹<?php echo number_format($total_expense); ?></h2>
        <p><?php echo date("F Y"); ?></p>
    </div>

    <div class="summary-card year">
        <div class="card-top">
            <span>This Year</span>
            <span class="icon">✦</span>
        </div>
        <h2>₹<?php echo number_format($total_expense); ?></h2>
        <p>January – <?php echo date("F"); ?></p>
    </div>

    <div class="summary-card categories">
        <div class="card-top">
            <span>Categories</span>
            <span class="icon">◌</span>
        </div>
        <h2><?php echo $active_categories; ?></h2>
        <p>Active categories</p>
    </div>
</section>

<section class="expense-section">
    <div class="section-head">
        <div>
            <p class="small-title">EXPENSE HISTORY</p>
            <h3>Recent Expenses</h3>
        </div>
        <div class="filters">
            <input type="text" id="search" placeholder="Search expenses...">
            <select id="filter">
                <option value="all">All Categories</option>
                <option value="food">Food</option>
                <option value="transport">Transport</option>
                <option value="shopping">Shopping</option>
                <option value="bills">Bills</option>
                <option value="other">Other</option>
            </select>
        </div>
    </div>

    <div class="expense-list" id="expenseList">
        <?php if ($history_result && mysqli_num_rows($history_result) > 0): ?>
            <?php while($exp = mysqli_fetch_assoc($history_result)): ?>
                <div class="expense-row">
                    <div class="expense-icon food">♡</div>
                    <div class="expense-details">
                        <strong><?php echo htmlspecialchars($exp['title']); ?></strong>
                        <span><?php echo htmlspecialchars($exp['category_name'] ?? 'General'); ?> · Recorded · <?php echo date("M d, Y", strtotime($exp['date'])); ?></span>
                    </div>
                    <strong class="amount">− ₹<?php echo number_format($exp['amount']); ?></strong>
                    <div class="actions">
                        <button type="button" onclick="openEditExpense('<?php echo $exp['id']; ?>', '<?php echo htmlspecialchars($exp['title'], ENT_QUOTES); ?>', '<?php echo $exp['amount']; ?>', '<?php echo intval($exp['category_id'] ?? 0); ?>', '<?php echo $exp['date']; ?>')">Edit</button>
                        
                        <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Delete this expense record?');">
                            <input type="hidden" name="expense_id" value="<?php echo $exp['id']; ?>">
                            <button type="submit" name="delete_expense" style="background:transparent; border:1px solid rgba(155,92,84,.22); color:#9b5c54; padding:6px 10px; border-radius:9px; font-size:9px; cursor:pointer;">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="padding: 30px; text-align: center; color: #888;">
                No expense records found for your account yet. Click "+ Add Expense" to add one!
            </div>
        <?php endif; ?>
    </div>
</section>
</main>

<footer>
    <span>ALORA ✦</span>
    <p>Making your money feel a little more meaningful.</p>
</footer>

<div class="modal" id="expenseModal" style="display:none;">
    <div class="expense-box">
        <button class="close-btn" onclick="closeExpense()">×</button>
        
        <form method="POST" action="">
            <p class="small-title">ADD TO YOUR MONEY OUT ✦</p>
            <h2>Add Expense</h2>
            <p class="modal-text">Record a new expense.</p>

            <label>EXPENSE NAME</label>
            <input type="text" id="expenseName" name="expenseName" placeholder="e.g. Groceries" required>

            <label>AMOUNT</label>
            <input type="number" step="0.01" id="expenseAmount" name="expenseAmount" placeholder="₹ Enter amount" required>

            <label>CATEGORY</label>
            <select id="expenseCategory" name="expenseCategory" required>
                <option value="">Select category</option>
                <?php if (!empty($categories_list)): ?>
                    <?php foreach($categories_list as $cat): ?>
                        <option value="<?php echo $cat['category_id']; ?>"><?php echo htmlspecialchars($cat['category_name']); ?></option>
                    <?php endforeach; ?>
                <?php else: ?>
                    <option value="1">General</option>
                <?php endif; ?>
            </select>

            <label>DATE</label>
            <input type="date" id="expenseDate" name="expenseDate" required>

            <label>DESCRIPTION</label>
            <textarea id="expenseDescription" name="expenseDescription" placeholder="Add a short note..."></textarea>

            <button type="submit" name="add_expense" class="save-btn">Add Expense</button>
            <button type="button" class="cancel-btn" onclick="closeExpense()" style="margin-top: 10px; width: 100%; border: none; background: #f3f4f6; padding: 12px; border-radius: 10px; cursor: pointer;">Cancel</button>
        </form>
    </div>
</div>

<div class="modal" id="editExpenseModal" style="display:none;">
    <div class="expense-box">
        <button class="close-btn" onclick="closeEditExpense()">×</button>
        
        <form method="POST" action="">
            <input type="hidden" id="editExpenseId" name="expense_id">
            <p class="small-title">UPDATE YOUR EXPENSE ✦</p>
            <h2>Edit Expense</h2>
            <p class="modal-text">Modify your expense record.</p>

            <label>EXPENSE NAME</label>
            <input type="text" id="editExpenseName" name="expenseName" required>

            <label>AMOUNT</label>
            <input type="number" step="0.01" id="editExpenseAmount" name="expenseAmount" required>

            <label>CATEGORY</label>
            <select id="editExpenseCategory" name="expenseCategory" required>
                <option value="">Select category</option>
                <?php if (!empty($categories_list)): ?>
                    <?php foreach($categories_list as $cat_e): ?>
                        <option value="<?php echo $cat_e['category_id']; ?>"><?php echo htmlspecialchars($cat_e['category_name']); ?></option>
                    <?php endforeach; ?>
                <?php else: ?>
                    <option value="1">General</option>
                <?php endif; ?>
            </select>

            <label>DATE</label>
            <input type="date" id="editExpenseDate" name="expenseDate" required>

            <button type="submit" name="update_expense" class="save-btn">Update Expense</button>
            <button type="button" class="cancel-btn" onclick="closeEditExpense()" style="margin-top: 10px; width: 100%; border: none; background: #f3f4f6; padding: 12px; border-radius: 10px; cursor: pointer;">Cancel</button>
        </form>
    </div>
</div>

<script>
function openExpense() {
    document.getElementById("expenseModal").style.display = "flex";
}

function closeExpense() {
    document.getElementById("expenseModal").style.display = "none";
}

function openEditExpense(id, title, amount, category_id, date) {
    document.getElementById("editExpenseId").value = id;
    document.getElementById("editExpenseName").value = title;
    document.getElementById("editExpenseAmount").value = amount;
    document.getElementById("editExpenseDate").value = date;

    const catSelect = document.getElementById("editExpenseCategory");
    catSelect.value = String(category_id);
    if (!catSelect.value && catSelect.options.length > 1) {
        catSelect.selectedIndex = 1;
    }

    document.getElementById("editExpenseModal").style.display = "flex";
}

function closeEditExpense() {
    document.getElementById("editExpenseModal").style.display = "none";
}

document.getElementById("search").addEventListener("input", function() {
    const value = this.value.toLowerCase();
    document.querySelectorAll(".expense-row").forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(value) ? "grid" : "none";
    });
});

document.getElementById("filter").addEventListener("change", function() {
    const value = this.value.toLowerCase();
    document.querySelectorAll(".expense-row").forEach(row => {
        if (value === "all") {
            row.style.display = "grid";
        } else {
            row.style.display = row.innerText.toLowerCase().includes(value) ? "grid" : "none";
        }
    });
});
</script>
<script src="profile-sync.js"></script>
</body>
</html>