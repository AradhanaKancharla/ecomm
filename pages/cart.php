<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require __DIR__ . '/../includes/db.php';

$user_id = (int) $_SESSION['user_id'];

function get_stock($conn, $pid) {
    $s = $conn->prepare("SELECT stock FROM products WHERE id = ?");
    $s->bind_param("i", $pid);
    $s->execute();
    $r = $s->get_result()->fetch_assoc();
    $s->close();
    return $r ? (int) $r['stock'] : 0;
}

// Add to cart (from the shop / book page / wishlist)
if (isset($_POST['add_to_cart'])) {
    $product_id = (int) $_POST['product_id'];
    $quantity   = isset($_POST['quantity']) ? max(1, (int) $_POST['quantity']) : 1;
    $stock      = get_stock($conn, $product_id);

    if ($stock > 0) {
        $stmt = $conn->prepare("SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $user_id, $product_id);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $new_qty = min(($existing ? (int) $existing['quantity'] : 0) + $quantity, $stock);

        if ($existing) {
            $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
            $stmt->bind_param("iii", $new_qty, $user_id, $product_id);
        } else {
            $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
            $stmt->bind_param("iii", $user_id, $product_id, $new_qty);
        }
        $stmt->execute();
        $stmt->close();
    }

    header("Location: cart.php");
    exit();
}

// Change quantity (+ / -). Below 1 removes the item; above stock is capped.
if (isset($_POST['update_quantity'])) {
    $product_id = (int) $_POST['product_id'];
    $quantity   = min((int) $_POST['quantity'], get_stock($conn, $product_id));

    if ($quantity < 1) {
        $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $user_id, $product_id);
    } else {
        $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("iii", $quantity, $user_id, $product_id);
    }
    $stmt->execute();
    $stmt->close();

    header("Location: cart.php");
    exit();
}
// Remove item
if (isset($_POST['remove_from_cart'])) {
    $product_id = (int) $_POST['product_id'];
    $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $stmt->close();

    header("Location: cart.php");
    exit();
}

// Load cart
$stmt = $conn->prepare("SELECT products.id, products.name, products.price, products.image, cart.quantity
                        FROM cart
                        JOIN products ON cart.product_id = products.id
                        WHERE cart.user_id = ?
                        ORDER BY cart.id DESC");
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart</title>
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
            <a href="orders.php" class="nav-link">
                <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13h6M9 17h6"/></svg>
                <span class="label">Orders</span>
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
            <h2>Your cart</h2>
            <p><?= $total_qty; ?> item<?= $total_qty === 1 ? '' : 's'; ?></p>
        </div>
    </div>

    <?php if (empty($cart_items)) : ?>
        <div class="state-box">
            <div class="state-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
            </div>
            <h3>Your cart is empty</h3>
            <p>Browse the store and add a few books.</p>
            <a href="../shop.php" class="btn btn-primary">Browse books</a>
        </div>
    <?php else : ?>
        <div class="cart-layout">

            <div class="cart-list">
                <?php foreach ($cart_items as $item) : ?>
                    <?php $qty = (int) $item['quantity']; $pid = (int) $item['id']; ?>
                    <div class="cart-row">
                        <div class="cart-thumb">
                            <?php if (!empty($item['image'])) : ?>
                                <img src="../images/<?= htmlspecialchars($item['image']); ?>" alt="">
                            <?php endif; ?>
                        </div>

                        <div class="cart-info">
                            <div class="name"><?= htmlspecialchars($item['name']); ?></div>
                            <div class="unit">$<?= number_format($item['price'], 2); ?> each</div>
                        </div>

                        <div class="qty">
                            <form method="POST">
                                <input type="hidden" name="product_id" value="<?= $pid; ?>">
                                <input type="hidden" name="quantity" value="<?= $qty - 1; ?>">
                                <button type="submit" name="update_quantity" aria-label="Decrease">&minus;</button>
                            </form>
                            <span class="num"><?= $qty; ?></span>
                            <form method="POST">
                                <input type="hidden" name="product_id" value="<?= $pid; ?>">
                                <input type="hidden" name="quantity" value="<?= $qty + 1; ?>">
                                <button type="submit" name="update_quantity" aria-label="Increase">+</button>
                            </form>
                        </div>

                        <div class="line-total">$<?= number_format($item['price'] * $qty, 2); ?></div>

                        <form method="POST">
                            <input type="hidden" name="product_id" value="<?= $pid; ?>">
                            <button type="submit" name="remove_from_cart" class="icon-btn" title="Remove" aria-label="Remove">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>

            <aside class="summary">
                <h3>Order summary</h3>
                <div class="sum-line"><span>Items</span><span><?= $total_qty; ?></span></div>
                <div class="sum-line"><span>Subtotal</span><span>$<?= number_format($total_cost, 2); ?></span></div>
                <div class="sum-total"><span>Total</span><span>$<?= number_format($total_cost, 2); ?></span></div>
                <a href="checkout.php" class="btn btn-primary btn-block">Proceed to checkout</a>
                <a href="../shop.php" class="btn btn-secondary btn-block">Continue shopping</a>
            </aside>

        </div>
    <?php endif; ?>
</main>

<footer class="site-footer">&copy; <?= date('Y'); ?> Bookstore. All rights reserved.</footer>

</body>
</html>