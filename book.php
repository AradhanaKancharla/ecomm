<?php
session_start();
require __DIR__ . '/includes/db.php';

$id   = (int) ($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$book = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$book) {
    header("Location: shop.php");
    exit();
}

$stock = (int) $book['stock'];
$liked = false;
if (isset($_SESSION['user_id'])) {
    $uid  = (int) $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $uid, $id);
    $stmt->execute();
    $liked = (bool) $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$base = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($book['name']); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include __DIR__ . '/includes/store_header.php'; ?>

<main class="page">
    <div class="crumbs"><a href="shop.php">All books</a> / <?= htmlspecialchars($book['name']); ?></div>

    <div class="detail">
        <div class="detail-cover">
            <?php if (!empty($book['image'])) : ?>
                <img src="images/<?= htmlspecialchars($book['image']); ?>" alt="<?= htmlspecialchars($book['name']); ?>">
            <?php endif; ?>
        </div>

        <div>
            <h1><?= htmlspecialchars($book['name']); ?></h1>

            <?php if ($stock <= 0) : ?>
                <span class="tag tag-out">Out of stock</span>
            <?php elseif ($stock <= 5) : ?>
                <span class="tag tag-low">Only <?= $stock; ?> left</span>
            <?php else : ?>
                <span class="tag tag-in">In stock</span>
            <?php endif; ?>

            <div class="price">$<?= number_format($book['price'], 2); ?></div>
            <div class="desc"><?= htmlspecialchars($book['description']); ?></div>

            <div class="detail-actions">
                <?php if ($stock > 0) : ?>
                    <form method="POST" action="pages/cart.php" class="detail-actions">
                        <input type="hidden" name="product_id" value="<?= $id; ?>">
                        <input type="number" name="quantity" class="qty-input" value="1" min="1" max="<?= $stock; ?>">
                        <button type="submit" name="add_to_cart" class="btn btn-primary">
                            <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
                            Add to cart
                        </button>
                    </form>
                <?php else : ?>
                    <button class="btn btn-secondary" disabled>Sold out</button>
                <?php endif; ?>

                <form method="POST" action="pages/wishlist.php">
                    <input type="hidden" name="product_id" value="<?= $id; ?>">
                    <input type="hidden" name="back" value="book">
                    <button type="submit" name="toggle_wish" class="btn btn-secondary">
                        <svg class="i" viewBox="0 0 24 24" fill="<?= $liked ? 'currentColor' : 'none'; ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="<?= $liked ? 'color:#e11d48' : ''; ?>"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>
                        <?= $liked ? 'Saved' : 'Save'; ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</main>

<footer class="site-footer">&copy; <?= date('Y'); ?> Bookstore. All rights reserved.</footer>

</body>
</html>