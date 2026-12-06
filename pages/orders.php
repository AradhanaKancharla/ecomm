<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require __DIR__ . '/../includes/db.php';

$user_id = (int) $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT orders.id AS order_id, orders.total, orders.created_at, orders.status,
                               order_items.quantity, order_items.price,
                               products.name
                        FROM orders
                        JOIN order_items ON order_items.order_id = orders.id
                        LEFT JOIN products ON products.id = order_items.product_id
                        WHERE orders.user_id = ?
                        ORDER BY orders.id DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Group rows by order
$orders = [];
foreach ($rows as $row) {
    $id = $row['order_id'];
    if (!isset($orders[$id])) {
        $orders[$id] = [
            'total'      => $row['total'],
            'created_at' => $row['created_at'],
            'status'     => $row['status'],
            'items'      => []
        ];
    }
    $orders[$id]['items'][] = $row;
}

// Cart badge
$stmt = $conn->prepare("SELECT COALESCE(SUM(quantity), 0) FROM cart WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart_count = (int) $stmt->get_result()->fetch_row()[0];
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<header class="site-header">
    <div class="header-inner">
        <a href="../shop.php" class="brand">
            <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
            Bookstore
        </a>
        <nav class="nav">
            <a href="../shop.php" class="nav-link">
                <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/></svg>
                <span class="label">Shop</span>
            </a>
            <a href="cart.php" class="nav-link">
                <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
                <span class="label">Cart</span>
                <?php if ($cart_count > 0) : ?><span class="badge"><?= $cart_count; ?></span><?php endif; ?>
            </a>
            <a href="logout.php" class="nav-link">
                <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
                <span class="label">Logout</span>
            </a>
        </nav>
    </div>
</header>

<main class="page narrow">
    <div class="page-head">
        <div>
            <h2>My orders</h2>
            <p><?= count($orders); ?> order<?= count($orders) === 1 ? '' : 's'; ?></p>
        </div>
    </div>

    <?php if (empty($orders)) : ?>
        <div class="state-box">
            <div class="state-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13h6M9 17h6"/></svg>
            </div>
            <h3>No orders yet</h3>
            <p>Your purchases will show up here.</p>
            <a href="../shop.php" class="btn btn-primary">Browse books</a>
        </div>
    <?php else : ?>
        <?php foreach ($orders as $order_id => $order) : ?>
            <section class="order-card">
                <div class="order-head">
                    <div>
                        <div class="num">Order #<?= (int) $order_id; ?></div>
                        <div class="date"><?= date('d M Y, h:i A', strtotime($order['created_at'])); ?></div>
                    </div>
                    <span class="status"><?= htmlspecialchars($order['status']); ?></span>
                </div>

                <?php foreach ($order['items'] as $item) : ?>
                    <div class="order-line">
                        <div>
                            <div><?= htmlspecialchars($item['name'] ?? 'Book no longer available'); ?></div>
                            <div class="muted">$<?= number_format($item['price'], 2); ?> each</div>
                        </div>
                        <div class="qty-tag">&times; <?= (int) $item['quantity']; ?></div>
                        <strong>$<?= number_format($item['price'] * $item['quantity'], 2); ?></strong>
                    </div>
                <?php endforeach; ?>

                <div class="order-foot">
                    <span>Total</span>
                    <span>$<?= number_format($order['total'], 2); ?></span>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</main>

<footer class="site-footer">&copy; <?= date('Y'); ?> Bookstore. All rights reserved.</footer>

</body>
</html>