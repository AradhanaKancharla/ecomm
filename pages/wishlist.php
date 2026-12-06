<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require __DIR__ . '/../includes/db.php';

$user_id = (int) $_SESSION['user_id'];

// Heart button: add or remove
if (isset($_POST['toggle_wish'])) {
    $pid = (int) $_POST['product_id'];

    $stmt = $conn->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $user_id, $pid);
    $stmt->execute();
    $exists = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($exists) {
        $stmt = $conn->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
    } else {
        $stmt = $conn->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
    }
    $stmt->bind_param("ii", $user_id, $pid);
    $stmt->execute();
    $stmt->close();

    $targets = [
        'shop'     => '../shop.php',
        'book'     => '../book.php?id=' . $pid,
        'wishlist' => 'wishlist.php',
    ];
    header("Location: " . ($targets[$_POST['back'] ?? ''] ?? 'wishlist.php'));
    exit();
}

$stmt = $conn->prepare("SELECT products.* FROM wishlist
                        JOIN products ON products.id = wishlist.product_id
                        WHERE wishlist.user_id = ?
                        ORDER BY wishlist.id DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$base = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<?php include __DIR__ . '/../includes/store_header.php'; ?>

<main class="page">
    <div class="page-head">
        <div>
            <h2>My wishlist</h2>
            <p><?= count($items); ?> saved book<?= count($items) === 1 ? '' : 's'; ?></p>
        </div>
    </div>

    <?php if (empty($items)) : ?>
        <div class="state-box">
            <div class="state-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>
            </div>
            <h3>Your wishlist is empty</h3>
            <p>Tap the heart on any book to save it here.</p>
            <a href="../shop.php" class="btn btn-primary">Browse books</a>
        </div>
    <?php else : ?>
        <div class="book-grid">
            <?php foreach ($items as $item) : ?>
                <?php $pid = (int) $item['id']; $stock = (int) $item['stock']; ?>
                <article class="book-card">
                    <div class="cover">
                        <a href="../book.php?id=<?= $pid; ?>">
                            <?php if (!empty($item['image'])) : ?>
                                <img src="../images/<?= htmlspecialchars($item['image']); ?>" alt="<?= htmlspecialchars($item['name']); ?>" loading="lazy">
                            <?php endif; ?>
                        </a>
                        <form class="heart-form" method="POST">
                            <input type="hidden" name="product_id" value="<?= $pid; ?>">
                            <input type="hidden" name="back" value="wishlist">
                            <button type="submit" name="toggle_wish" class="heart on" title="Remove from wishlist" aria-label="Remove from wishlist">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>
                            </button>
                        </form>
                    </div>
                    <div class="book-body">
                        <h3 class="book-title"><a href="../book.php?id=<?= $pid; ?>"><?= htmlspecialchars($item['name']); ?></a></h3>
                        <?php if ($stock <= 0) : ?><span class="tag tag-out">Out of stock</span><?php endif; ?>
                        <div class="book-footer">
                            <span class="price">$<?= number_format($item['price'], 2); ?></span>
                            <?php if ($stock > 0) : ?>
                                <form method="POST" action="cart.php">
                                    <input type="hidden" name="product_id" value="<?= $pid; ?>">
                                    <button type="submit" name="add_to_cart" class="btn btn-primary btn-sm">Add</button>
                                </form>
                            <?php else : ?>
                                <button class="btn btn-secondary btn-sm" disabled>Sold out</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<footer class="site-footer">&copy; <?= date('Y'); ?> Bookstore. All rights reserved.</footer>

</body>
</html>