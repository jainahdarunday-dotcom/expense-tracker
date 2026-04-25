<?php
// Database connection
$conn = new mysqli("localhost", "root", "", "expense_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Add expense
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["add"])) {
    $description = $_POST["description"];
    $amount = $_POST["amount"];
    $date = $_POST["date"];
    $conn->query("INSERT INTO expenses (description, amount, date) VALUES ('$description', $amount, '$date')");
    header("Location: " . $_SERVER["PHP_SELF"]);
    exit();
}

// Update expense
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["update"])) {
    $id = $_POST["id"];
    $description = $_POST["description"];
    $amount = $_POST["amount"];
    $date = $_POST["date"];
    $conn->query("UPDATE expenses SET description='$description', amount=$amount, date='$date' WHERE id=$id");
    header("Location: " . $_SERVER["PHP_SELF"]);
    exit();
}

// Delete expense
if (isset($_GET["delete"])) {
    $id = $_GET["delete"];
    $conn->query("DELETE FROM expenses WHERE id = $id");
    header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
    exit();
}

// Get filters
$search = isset($_GET["search"]) ? $_GET["search"] : "";
$month_filter = isset($_GET["month"]) ? $_GET["month"] : "";

// Build SQL query with filters
$sql = "SELECT * FROM expenses WHERE 1=1";
if ($search != "") {
    $sql .= " AND description LIKE '%$search%'";
}
if ($month_filter != "") {
    $sql .= " AND DATE_FORMAT(date, '%Y-%m') = '$month_filter'";
}
$sql .= " ORDER BY date DESC";

$result = $conn->query($sql);

// Get expense for editing
$edit_id = "";
$edit_desc = "";
$edit_amount = "";
$edit_date = "";
$is_editing = false;

if (isset($_GET["edit"])) {
    $is_editing = true;
    $edit_id = $_GET["edit"];
    $edit_result = $conn->query("SELECT * FROM expenses WHERE id = $edit_id");
    if ($edit_row = $edit_result->fetch_assoc()) {
        $edit_desc = $edit_row["description"];
        $edit_amount = $edit_row["amount"];
        $edit_date = $edit_row["date"];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expense Tracker</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1100px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }

        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
            font-size: 2em;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: bold;
        }

        input, select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }

        button {
            background: #667eea;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            width: 100%;
        }

        button:hover {
            background: #5a67d8;
        }

        .filters-section {
            background: #f7fafc;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .filter-group {
            flex: 1;
            min-width: 200px;
        }

        .filter-group label {
            font-size: 14px;
            margin-bottom: 5px;
        }

        .filter-group input, .filter-group select {
            padding: 8px;
        }

        .filter-group button {
            margin-top: 23px;
            padding: 8px 15px;
        }

        .clear-filters {
            background: #718096;
            margin-top: 23px;
        }

        .clear-filters:hover {
            background: #4a5568;
        }

        table {
            width: 100%;
            margin-top: 30px;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background: #667eea;
            color: white;
        }

        tr:hover {
            background: #f5f5f5;
        }

        .delete-btn {
            background: #e53e3e;
            color: white;
            padding: 5px 10px;
            text-decoration: none;
            border-radius: 3px;
            font-size: 12px;
            display: inline-block;
        }

        .edit-btn {
            background: #48bb78;
            color: white;
            padding: 5px 10px;
            text-decoration: none;
            border-radius: 3px;
            font-size: 12px;
            margin-right: 5px;
            display: inline-block;
        }

        .edit-btn:hover {
            background: #38a169;
        }

        .delete-btn:hover {
            background: #c53030;
        }

        .total {
            margin-top: 20px;
            text-align: right;
            font-size: 18px;
            font-weight: bold;
            color: #333;
        }

        .edit-form {
            background: #f7fafc;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 1px solid #e2e8f0;
        }

        .edit-form h3 {
            margin-bottom: 15px;
            color: #2d3748;
        }

        .cancel-btn {
            background: #718096;
            margin-top: 10px;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
        }

        .no-results {
            text-align: center;
            padding: 20px;
            color: #718096;
        }

        .filter-summary {
            margin: 10px 0 0 0;
            padding: 10px;
            background: #e2e8f0;
            border-radius: 5px;
            font-size: 14px;
            color: #2d3748;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>💰 Expense Tracker</h1>

        <!-- FILTERS SECTION (Search + Month Filter together) -->
        <div class="filters-section">
            <div class="filter-group">
                <label>🔍 Search by Description</label>
                <input type="text" id="search_input" placeholder="e.g., coffee, lunch..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <div class="filter-group">
                <label>📅 Filter by Month</label>
                <input type="month" id="month_input" value="<?php echo htmlspecialchars($month_filter); ?>">
            </div>
            
            <div class="filter-group">
                <button onclick="applyFilters()">Apply Filters</button>
                <button onclick="clearFilters()" class="clear-filters" style="margin-top: 5px;">Clear All</button>
            </div>
        </div>

        <!-- Filter Summary -->
        <?php if ($search != "" || $month_filter != ""): ?>
        <div class="filter-summary">
            📌 Active filters: 
            <?php if ($search != ""): ?>🔍 "<?php echo htmlspecialchars($search); ?>" <?php endif; ?>
            <?php if ($month_filter != ""): ?>📅 <?php echo htmlspecialchars($month_filter); ?> <?php endif; ?>
            <a href="?" style="float: right; color: #667eea;">Remove all filters</a>
        </div>
        <?php endif; ?>

        <!-- EDIT FORM (shown only when editing) -->
        <?php if ($is_editing): ?>
        <div class="edit-form">
            <h3>✏️ Edit Expense</h3>
            <form method="POST">
                <input type="hidden" name="id" value="<?php echo $edit_id; ?>">
                <div class="form-group">
                    <label>Description</label>
                    <input type="text" name="description" value="<?php echo htmlspecialchars($edit_desc); ?>" required>
                </div>
                <div class="form-group">
                    <label>Amount (₱)</label>
                    <input type="number" step="0.01" name="amount" value="<?php echo $edit_amount; ?>" required>
                </div>
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="date" value="<?php echo $edit_date; ?>" required>
                </div>
                <button type="submit" name="update">💾 Save Changes</button>
                <a href="?" style="text-decoration: none;">
                    <button type="button" class="cancel-btn">❌ Cancel</button>
                </a>
            </form>
        </div>
        <?php endif; ?>

        <!-- ADD EXPENSE FORM (hidden when editing) -->
        <?php if (!$is_editing): ?>
        <form method="POST">
            <div class="form-group">
                <label>Description</label>
                <input type="text" name="description" required placeholder="e.g., Groceries, Coffee, Rent">
            </div>
            <div class="form-group">
                <label>Amount (₱)</label>
                <input type="number" step="0.01" name="amount" required placeholder="0.00">
            </div>
            <div class="form-group">
                <label>Date</label>
                <input type="date" name="date" required>
            </div>
            <button type="submit" name="add">➕ Add Expense</button>
        </form>
        <?php endif; ?>

        <!-- EXPENSES TABLE -->
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Description</th>
                    <th>Amount</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $total = 0;
                if ($result && $result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        $total += $row["amount"];
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row["date"]) . "</td>";
                        echo "<td>" . htmlspecialchars($row["description"]) . "</td>";
                        echo "<td>₱" . number_format($row["amount"], 2) . "</td>";
                        echo "<td class='action-buttons'>";
                        echo "<a href='?edit=" . $row["id"] . "' class='edit-btn'>Edit</a>";
                        echo "<a href='?delete=" . $row["id"] . "' class='delete-btn' onclick='return confirm(\"Delete this expense?\")'>Delete</a>";
                        echo "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='4' class='no-results'>📭 No expenses found. Add one above!</td></tr>";
                }
                ?>
            </tbody>
        </table>

        <div class="total">
            <strong>Total Expenses: ₱<?php echo number_format($total, 2); ?></strong>
        </div>
    </div>

    <script>
        function applyFilters() {
            var search = document.getElementById('search_input').value;
            var month = document.getElementById('month_input').value;
            var url = '?';
            if (search) url += 'search=' + encodeURIComponent(search) + '&';
            if (month) url += 'month=' + encodeURIComponent(month);
            window.location.href = url;
        }
        
        function clearFilters() {
            window.location.href = '?';
        }
        
        // Allow Enter key in search input
        document.getElementById('search_input').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                applyFilters();
            }
        });
        
        // Allow Enter key in month input
        document.getElementById('month_input').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                applyFilters();
            }
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>