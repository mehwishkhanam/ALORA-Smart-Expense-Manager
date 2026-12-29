<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include 'db.php';

$message = "";
$error = "";

// Handle adding new category
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_category'])) {
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? '';
    
    if (!empty($name)) {
        $stmt = mysqli_prepare($conn, "INSERT INTO categories (name, type) VALUES (?, ?)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ss", $name, $type);
            if (mysqli_stmt_execute($stmt)) {
                $message = "Category added successfully!";
            } else {
                $error = "Error: " . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = "Database query error.";
        }
    } else {
        $error = "Category name cannot be empty.";
    }
}

// Handle deleting category
if (isset($_POST['delete_category'])) {
    $cat_id = intval($_POST['category_id']);
    $del_stmt = mysqli_prepare($conn, "DELETE FROM categories WHERE id = ?");
    if ($del_stmt) {
        mysqli_stmt_bind_param($del_stmt, "i", $cat_id);
        if (mysqli_stmt_execute($del_stmt)) {
            $message = "Category deleted successfully!";
        } else {
            $error = "Error deleting category: " . mysqli_error($conn);
        }
        mysqli_stmt_close($del_stmt);
    }
}

// Fetch existing categories from database
$categories = [];
$query = "SELECT * FROM categories ORDER BY id DESC";
$result = mysqli_query($conn, $query);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $categories[] = $row;
    }
}
$total_categories_count = count($categories);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ALORA | Manage Categories</title>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet">

    <style>
        :root {
            --emerald:#123f35;
            --emerald-dark:#092c25;
            --emerald-soft:#1d5a4c;
            --champagne:#c8ad72;
            --champagne-light:#e4d3a7;
            --ivory:#f7f3e8;
            --ivory-card:#fffdf7;
            --text:#19352f;
            --muted:#71817b;
            --danger:#9b5c54;
        }

        * {
            margin:0;
            padding:0;
            box-sizing:border-box;
        }

        body {
            min-height:100vh;
            background:
                radial-gradient(circle at 8% 10%, rgba(200,173,114,.16), transparent 28%),
                radial-gradient(circle at 92% 90%, rgba(29,90,76,.12), transparent 30%),
                var(--ivory);
            color:var(--text);
            font-family:"DM Sans",sans-serif;
        }

        nav {
            height:76px;
            padding:0 6%;
            display:flex;
            align-items:center;
            justify-content:space-between;
            border-bottom:1px solid rgba(18,63,53,.12);
            background:rgba(255,253,247,.86);
            backdrop-filter:blur(16px);
            position:relative;
            z-index:2;
        }

        .logo {
            color:var(--emerald);
            font-family:"Playfair Display",serif;
            font-size:25px;
            letter-spacing:2px;
            text-decoration:none;
        }

        .admin-label {
            color:var(--champagne);
            font-size:10px;
            font-weight:700;
            letter-spacing:2.5px;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .nav-links a {
            color: var(--emerald);
            text-decoration: none;
            font-size: 11px;
            font-weight: 600;
            transition: .25s;
            padding: 8px 14px;
            border-radius: 10px;
        }

        .nav-links a:hover, .nav-links a.active {
            color: var(--emerald-dark);
            background: rgba(18,63,53,.08);
        }

        .logout-btn {
            background: var(--emerald) !important;
            color: white !important;
            padding: 8px 18px !important;
            border-radius: 12px !important;
        }

        .logout-btn:hover {
            background: var(--emerald-dark) !important;
        }

        main {
            width:88%;
            max-width:1250px;
            margin:42px auto;
        }

        .page-heading {
            display:flex;
            justify-content:space-between;
            align-items:end;
            margin-bottom:30px;
        }

        .eyebrow {
            color:var(--champagne);
            font-size:10px;
            font-weight:700;
            letter-spacing:3px;
            margin-bottom:7px;
        }

        h1 {
            font-family:"Playfair Display",serif;
            font-size:38px;
            font-weight:600;
            color:var(--emerald-dark);
            letter-spacing:-.4px;
        }

        .subtitle {
            color:var(--muted);
            font-size:12px;
            margin-top:7px;
        }

        .heading-actions {
            display:flex;
            gap:10px;
        }

        .search {
            width:210px;
            height:42px;
            padding:0 15px;
            border:1px solid rgba(18,63,53,.16);
            border-radius:12px;
            outline:none;
            background:var(--ivory-card);
            color:var(--emerald-dark);
            font-family:"DM Sans",sans-serif;
            font-size:11px;
            transition:.25s;
        }

        .search:focus {
            border-color:var(--champagne);
            box-shadow:0 0 0 3px rgba(200,173,114,.12);
        }

        .add-btn {
            height:42px;
            padding:0 20px;
            border:1px solid var(--emerald);
            border-radius:12px;
            background:var(--emerald);
            color:white;
            font-family:"DM Sans",sans-serif;
            font-size:10px;
            font-weight:600;
            cursor:pointer;
            transition:.3s;
        }

        .add-btn:hover {
            background:var(--emerald-dark);
            border-color:var(--emerald-dark);
            transform:translateY(-2px);
            box-shadow:0 8px 18px rgba(9,44,37,.18);
        }

        .category-box {
            padding:30px;
            border-radius:22px;
            background:rgba(255,253,247,.82);
            border:1px solid rgba(18,63,53,.11);
            box-shadow:0 18px 45px rgba(18,63,53,.08);
        }

        .box-heading {
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:25px;
        }

        .box-heading h2 {
            font-family:"Playfair Display",serif;
            font-size:25px;
            font-weight:600;
            color:var(--emerald-dark);
        }

        .category-count {
            color:var(--champagne);
            font-size:10px;
            font-weight:700;
            letter-spacing:1px;
        }

        .category-grid {
            display:grid;
            grid-template-columns:repeat(3,1fr);
            gap:17px;
        }

        .category-card {
            padding:22px;
            border-radius:17px;
            border:1px solid rgba(18,63,53,.11);
            background:var(--ivory-card);
            transition:.3s;
            position:relative;
            overflow:hidden;
        }

        .category-card::before {
            content:"";
            position:absolute;
            top:0;
            left:0;
            width:100%;
            height:3px;
            background:var(--champagne);
            transform:scaleX(0);
            transform-origin:left;
            transition:.3s;
        }

        .category-card:hover {
            transform:translateY(-5px);
            border-color:rgba(200,173,114,.55);
            box-shadow:0 15px 30px rgba(18,63,53,.10);
        }

        .category-card:hover::before {
            transform:scaleX(1);
        }

        .category-top {
            display:flex;
            align-items:center;
            justify-content:space-between;
        }

        .category-icon {
            width:44px;
            height:44px;
            border-radius:13px;
            display:grid;
            place-items:center;
            background:var(--emerald);
            color:var(--champagne-light);
            font-size:17px;
            box-shadow:0 7px 15px rgba(18,63,53,.14);
        }

        .delete-btn {
            border:1px solid rgba(155,92,84,.22);
            background:transparent;
            color:var(--danger);
            padding:6px 10px;
            border-radius:9px;
            font-size:9px;
            cursor:pointer;
            transition:.25s;
        }

        .delete-btn:hover {
            background:var(--danger);
            border-color:var(--danger);
            color:white;
        }

        .category-card h3 {
            color:var(--emerald-dark);
            font-size:14px;
            margin-top:16px;
            font-weight:700;
        }

        .type {
            display:inline-block;
            margin-top:8px;
            padding:5px 10px;
            border-radius:8px;
            font-size:8px;
            font-weight:700;
            letter-spacing:.7px;
        }

        .income {
            background:rgba(29,90,76,.11);
            color:var(--emerald-soft);
        }

        .expense {
            background:rgba(200,173,114,.18);
            color:#876f38;
        }

        .empty {
            text-align:center;
            padding:40px;
            color:var(--muted);
            font-size:11px;
            display:none;
        }

        .modal {
            display:none;
            position:fixed;
            inset:0;
            z-index:100;
            align-items:center;
            justify-content:center;
            background:rgba(9,44,37,.38);
            backdrop-filter:blur(7px);
        }

        .modal-box {
            width:400px;
            padding:30px;
            border-radius:20px;
            background:var(--ivory-card);
            border:1px solid rgba(200,173,114,.35);
            box-shadow:0 25px 70px rgba(9,44,37,.25);
            position:relative;
        }

        .close {
            position:absolute;
            top:14px;
            right:18px;
            border:0;
            background:none;
            color:var(--muted);
            font-size:22px;
            cursor:pointer;
            transition:.2s;
        }

        .close:hover {
            color:var(--emerald);
        }

        .modal-box h2 {
            font-family:"Playfair Display",serif;
            font-size:27px;
            font-weight:600;
            color:var(--emerald-dark);
        }

        .modal-text {
            color:var(--muted);
            font-size:10px;
            margin:7px 0 22px;
        }

        label {
            display:block;
            color:var(--emerald);
            font-size:9px;
            font-weight:700;
            letter-spacing:1.5px;
            margin:14px 0 6px;
        }

        input,
        select {
            width:100%;
            height:42px;
            padding:0 13px;
            border:1px solid rgba(18,63,53,.15);
            border-radius:10px;
            outline:none;
            background:#fffef9;
            color:var(--emerald-dark);
            font-family:"DM Sans",sans-serif;
            font-size:11px;
            transition:.25s;
        }

        input:focus,
        select:focus {
            border-color:var(--champagne);
            box-shadow:0 0 0 3px rgba(200,173,114,.12);
        }

        .save-btn,
        .cancel-btn {
            width:100%;
            height:42px;
            border-radius:11px;
            font-family:"DM Sans",sans-serif;
            font-size:10px;
            cursor:pointer;
            transition:.25s;
        }

        .save-btn {
            border:0;
            background:var(--emerald);
            color:white;
            margin-top:22px;
            font-weight:600;
        }

        .save-btn:hover {
            background:var(--emerald-dark);
            transform:translateY(-1px);
        }

        .cancel-btn {
            border:1px solid rgba(18,63,53,.16);
            background:transparent;
            color:var(--emerald);
            margin-top:8px;
        }

        .cancel-btn:hover {
            background:rgba(18,63,53,.05);
        }

        footer {
            width:88%;
            max-width:1250px;
            margin:0 auto 30px;
            padding-top:20px;
            border-top:1px solid rgba(18,63,53,.10);
            display:flex;
            justify-content:space-between;
            color:var(--muted);
            font-size:9px;
        }

        footer span {
            color:var(--emerald);
            font-family:"Playfair Display",serif;
            font-size:15px;
        }

        @media(max-width:900px) {
            .category-grid {
                grid-template-columns:repeat(2,1fr);
            }

            .page-heading {
                gap:20px;
            }

            .heading-actions {
                flex-direction:column;
            }
        }

        @media(max-width:650px) {
            .admin-label {
                display:none;
            }

            .page-heading {
                display:block;
            }

            .heading-actions {
                margin-top:20px;
            }

            .search {
                width:100%;
            }

            .category-grid {
                grid-template-columns:1fr;
            }

            .category-box {
                padding:20px;
            }

            footer {
                width:92%;
                flex-direction:column;
                gap:8px;
            }

            .modal-box {
                width:90%;
            }
        }
    </style>
</head>

<body>

    <nav>
        <a href="admin_dashboard.php" class="logo">ALORA</a>

        <div class="nav-links">
            <a href="admin_dashboard.php">Dashboard</a>
            <a href="admin_users.php">Manage Users</a>
            <a href="admin_categories.php" class="active">Categories</a>
            <a href="admin_reports.php">Reports</a>
        </div>

        <a href="logout.php" class="logout-btn">Logout</a>
    </nav>

    <main>

        <section class="page-heading">

            <div>
                <p class="eyebrow">CATEGORY MANAGEMENT</p>

                <h1>Manage Categories</h1>

                <p class="subtitle">
                    Manage income and expense categories.
                </p>
            </div>

            <div class="heading-actions">

                <input
                    type="text"
                    id="searchCategory"
                    class="search"
                    placeholder="Search categories..."
                >

                <button class="add-btn" onclick="openModal()">
                    + Add Category
                </button>

            </div>

        </section>

        <?php if(!empty($message)): ?>
            <div style="background:#d1fae5; color:#065f46; padding:12px 18px; border-radius:10px; margin-bottom:20px; font-size:13px;"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if(!empty($error)): ?>
            <div style="background:#fff1f2; color:#be123c; padding:12px 18px; border-radius:10px; margin-bottom:20px; font-size:13px;"><?php echo $error; ?></div>
        <?php endif; ?>

        <section class="category-box">

            <div class="box-heading">

                <h2>All Categories</h2>

                <span class="category-count" id="categoryCount">
                    <?php echo $total_categories_count; ?> CATEGORIES
                </span>

            </div>

            <div class="category-grid" id="categoryGrid">

                <?php if (count($categories) > 0): ?>
                    <?php foreach ($categories as $cat): ?>
                        <div class="category-card" data-name="<?php echo strtolower(htmlspecialchars($cat['name'])); ?>">

                            <div class="category-top">
                                <div class="category-icon"><?php echo (strcasecmp($cat['type'], 'Income') == 0) ? '↗' : '◆'; ?></div>

                                <form method="POST" onsubmit="return confirm('Are you sure you want to delete this category?');" style="display:inline;">
                                    <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                                    <button type="submit" name="delete_category" class="delete-btn">Delete</button>
                                </form>
                            </div>

                            <h3><?php echo htmlspecialchars($cat['name']); ?></h3>

                            <span class="type <?php echo (strcasecmp($cat['type'], 'Income') == 0) ? 'income' : 'expense'; ?>">
                                <?php echo strtoupper(htmlspecialchars($cat['type'])); ?>
                            </span>

                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

            </div>

            <div class="empty" id="emptyMessage" style="<?php echo count($categories) == 0 ? 'display:block;' : 'display:none;'; ?>">
                No categories found.
            </div>

        </section>

    </main>

    <footer>
        <span>ALORA</span>
        <p>Admin Management Panel</p>
    </footer>


    <!-- Add Category Modal -->
    <div class="modal" id="categoryModal">

        <div class="modal-box">

            <button class="close" onclick="closeModal()">×</button>

            <h2>Add Category</h2>

            <p class="modal-text">
                Create a new income or expense category.
            </p>

            <form method="POST" action="">
                <label for="categoryName">
                    CATEGORY NAME
                </label>

                <input
                    type="text"
                    id="categoryName"
                    name="name"
                    placeholder="Enter category name"
                    required
                >

                <label for="categoryType">
                    CATEGORY TYPE
                </label>

                <select id="categoryType" name="type">
                    <option value="Income">Income</option>
                    <option value="Expense">Expense</option>
                </select>

                <button type="submit" name="add_category" class="save-btn">
                    Save Category
                </button>
            </form>

            <button class="cancel-btn" onclick="closeModal()">
                Cancel
            </button>

        </div>

    </div>


    <script>

        const modal = document.getElementById("categoryModal");
        const categoryGrid = document.getElementById("categoryGrid");
        const categoryCount = document.getElementById("categoryCount");
        const emptyMessage = document.getElementById("emptyMessage");
        const searchCategory = document.getElementById("searchCategory");

        function openModal() {
            modal.style.display = "flex";
        }

        function closeModal() {
            modal.style.display = "none";
            document.getElementById("categoryName").value = "";
            document.getElementById("categoryType").value = "Income";
        }

        function updateCount() {
            const cards = categoryGrid.querySelectorAll(".category-card");
            let visibleCards = 0;
            cards.forEach(card => {
                if(card.style.display !== "none") visibleCards++;
            });
            
            categoryCount.textContent =
                cards.length + (cards.length === 1
                    ? " CATEGORY"
                    : " CATEGORIES");

            emptyMessage.style.display =
                cards.length === 0 ? "block" : "none";
        }

        searchCategory.addEventListener("input", function() {
            const searchText = searchCategory.value.toLowerCase();
            const cards = categoryGrid.querySelectorAll(".category-card");
            let visibleCount = 0;

            cards.forEach(function(card) {
                const name = card.dataset.name;
                if (name.includes(searchText)) {
                    card.style.display = "";
                    visibleCount++;
                } else {
                    card.style.display = "none";
                }
            });

            emptyMessage.style.display =
                visibleCount === 0 ? "block" : "none";
        });

        window.addEventListener("click", function(event) {
            if (event.target === modal) {
                closeModal();
            }
        });

    </script>

</body>
</html>