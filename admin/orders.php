<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
require __DIR__ . '/../includes/db.php';

$allowed = ['Placed', 'Processing', 'Shipped', 'Delivered'];

// Update order status
if (isset($_POST['update_status'])) {
    $oid = (int) $_POST['order_id'];
    $st  = $_POST['status'] ?? '';
    if (in_array($st, $allowed, true)) {
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $st, $oid);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: orders.php" . (!empty($_POST['filter']) ? '?status=' . urlencode($_POST['filter']) : ''));
    exit();
}

$filter = in_array($_GET['status'] ?? '', $allowed, true) ? $_GET['status'] : '';

$sql = "SELECT orders.id AS order_id, orders.total, orders.created_at, orders.status, users.email,
               order_items.quantity, order_items.price, products.name
        FROM orders
        JOIN users ON users.id = orders.user_id
        JOIN order_items ON order_items.order_id = orders.id
        LEFT JOIN products ON products.id = order_items.product_id";
if ($filter !== '') {
    $sql .= " WHERE orders.status = ?";
}
$sql .= " ORDER BY orders.id DESC";

$stmt = $conn->prepare($sql);
if ($filter !== '') {
    $stmt->bind_param("s", $filter);
}
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$orders  = [];
$revenue = 0;
foreach ($rows as $r) {
    $id = $r['order_id'];
    if (!isset($orders[$id])) {
        $orders[$id] = ['email' => $r['email'], 'total' => $r['total'], 'created_at' => $r['created_at'], 'status' => $r['status'], 'items' => []];
        $revenue += $r['total'];
    }
    $orders[$id]['items'][] = $r;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>

<header class="topbar">
    <div class="topbar-inner">
        <a href="dashboard.php" class="brand">
            <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
            Bookstore Admin
        </a>
        <nav class="top-actions">
            <a href="dashboard.php" class="nav-link">
                <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/></svg>
                <span>Dashboard</span>
            </a>
            <a href="manage_products.php" class="nav-link">
                <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                <span>Books</span>
            </a>
            <a href="orders.php" class="nav-link active">
                <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13h6M9 17h6"/></svg>
                <span>Orders</span>
            </a>
            <a href="logout.php" class="nav-link">
                <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
                <span>Logout</span>
            </a>
        </nav>
    </div>
</header>

<main class="page">
    <div class="page-head">
        <div>
            <h2>Orders</h2>
            <p><?= count($orders); ?> order<?= count($orders) === 1 ? '' : 's'; ?> &middot; $<?= number_format($revenue, 2); ?> total</p>
        </div>
    </div>

    <div class="pills">
        <a href="orders.php" class="pill <?= $filter === '' ? 'on' : ''; ?>">All</a>
        <?php foreach ($allowed as $s) : ?>
            <a href="orders.php?status=<?= urlencode($s); ?>" class="pill <?= $filter === $s ? 'on' : ''; ?>"><?= $s; ?></a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($orders)) : ?>
        <p class="empty">No orders found.</p>
    <?php else : ?>
        <?php foreach ($orders as $oid => $order) : ?>
            <section class="order-card">
                <div class="order-head">
                    <div>
                        <div class="num">Order #<?= (int) $oid; ?></div>
                        <div class="sub"><?= htmlspecialchars($order['email']); ?> &middot; <?= date('d M Y, h:i A', strtotime($order['created_at'])); ?></div>
                    </div>
                    <form method="POST" class="status-form">
                        <input type="hidden" name="order_id" value="<?= (int) $oid; ?>">
                        <input type="hidden" name="filter" value="<?= htmlspecialchars($filter); ?>">
                        <select name="status">
                            <?php foreach ($allowed as $s) : ?>
                                <option value="<?= $s; ?>" <?= $order['status'] === $s ? 'selected' : ''; ?>><?= $s; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="update_status" class="btn btn-secondary">Update</button>
                    </form>
                </div>

                <?php foreach ($order['items'] as $item) : ?>
                    <div class="order-line">
                        <div>
                            <div><?= htmlspecialchars($item['name'] ?? 'Book no longer available'); ?></div>
                            <div class="muted">$<?= number_format($item['price'], 2); ?> each</div>
                        </div>
                        <div class="muted">&times; <?= (int) $item['quantity']; ?></div>
                        <strong>$<?= number_format($item['price'] * $item['quantity'], 2); ?></strong>
                    </div>
                <?php endforeach; ?>

                <div class="order-foot"><span>Total</span><span>$<?= number_format($order['total'], 2); ?></span></div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</main>

</body>
</html>