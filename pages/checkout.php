<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require __DIR__ . '/../includes/db.php';

$user_id  = (int) $_SESSION['user_id'];
$order_id = null;
$error    = "";

// Load cart
$stmt = $conn->prepare("SELECT products.id, products.name, products.price, cart.quantity
                        FROM cart
                        JOIN products ON cart.product_id = products.id
                        WHERE cart.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$total_cost = 0;
$total_qty  = 0;
foreach ($cart_items as $item) {
    $total_cost += $item['price'] * $item['quantity'];
    $total_qty  += $item['quantity'];
}

if (isset($_POST['place_order']) && !empty($cart_items)) {
    try {
        $conn->begin_transaction();

        $stmt = $conn->prepare("INSERT INTO orders (user_id, total) VALUES (?, ?)");
        $stmt->bind_param("id", $user_id, $total_cost);
        $stmt->execute();
        $order_id = $conn->insert_id;
        $stmt->close();

        $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        $dec  = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");

        foreach ($cart_items as $item) {
            // Reduce stock only if enough is left
            $dec->bind_param("iii", $item['quantity'], $item['id'], $item['quantity']);
            $dec->execute();
            if ($dec->affected_rows < 1) {
                throw new mysqli_sql_exception("Not enough stock for " . $item['name'] . ".");
            }

            $stmt->bind_param("iiid", $order_id, $item['id'], $item['quantity'], $item['price']);
            $stmt->execute();
        }
        $stmt->close();
        $dec->close();

        $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();

        $conn->commit();
        $cart_items = [];
    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        $order_id = null;
        $error = (strpos($e->getMessage(), 'Not enough stock') === 0)
            ? $e->getMessage() . " Please adjust your cart."
            : "Could not place the order. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout</title>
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
            </a>
            <a href="logout.php" class="nav-link">
                <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
                <span class="label">Logout</span>
            </a>
        </nav>
    </div>
</header>

<main class="page narrow">

    <?php if ($order_id) : ?>
        <div class="state-box">
            <div class="state-icon ok">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
            </div>
            <h3>Order #<?= (int) $order_id; ?> placed</h3>
            <p>Thank you for your purchase.</p>
            <a href="orders.php" class="btn btn-primary">View my orders</a>
            <a href="../shop.php" class="btn btn-secondary">Continue shopping</a>
        </div>

    <?php elseif (empty($cart_items)) : ?>
        <div class="state-box">
            <div class="state-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
            </div>
            <h3>Nothing to check out</h3>
            <p>Your cart is empty.</p>
            <a href="../shop.php" class="btn btn-primary">Browse books</a>
        </div>

    <?php else : ?>
        <div class="page-head">
            <div>
                <h2>Checkout</h2>
                <p>Review your order before placing it.</p>
            </div>
        </div>

        <?php if ($error) : ?>
            <div class="alert alert-error"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="cart-layout">
            <div class="cart-list">
                <?php foreach ($cart_items as $item) : ?>
                    <div class="mini-item">
                        <div>
                            <div><?= htmlspecialchars($item['name']); ?></div>
                            <div class="muted">$<?= number_format($item['price'], 2); ?> &times; <?= (int) $item['quantity']; ?></div>
                        </div>
                        <strong>$<?= number_format($item['price'] * $item['quantity'], 2); ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>

            <aside class="summary">
                <h3>Order summary</h3>
                <div class="sum-line"><span>Items</span><span><?= $total_qty; ?></span></div>
                <div class="sum-line"><span>Subtotal</span><span>$<?= number_format($total_cost, 2); ?></span></div>
                <div class="sum-total"><span>Total</span><span>$<?= number_format($total_cost, 2); ?></span></div>
                <form method="POST">
                    <button type="submit" name="place_order" class="btn btn-primary btn-block">Place order</button>
                </form>
                <a href="cart.php" class="btn btn-secondary btn-block">Back to cart</a>
            </aside>
        </div>
    <?php endif; ?>

</main>

<footer class="site-footer">&copy; <?= date('Y'); ?> Bookstore. All rights reserved.</footer>

</body>
</html>