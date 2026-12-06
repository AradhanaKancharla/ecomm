<?php
session_start();
require __DIR__ . '/includes/db.php';

$q = trim($_GET['q'] ?? '');

if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt = $conn->prepare("SELECT * FROM products WHERE name LIKE ? OR description LIKE ? ORDER BY id DESC");
    $stmt->bind_param("ss", $like, $like);
    $stmt->execute();
    $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $products = $conn->query("SELECT * FROM products ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);
}

// Books this user has saved
$wished = [];
if (isset($_SESSION['user_id'])) {
    $uid  = (int) $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT product_id FROM wishlist WHERE user_id = ?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $wished = array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'product_id'));
    $stmt->close();
}

$base = '';
$show_search = true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Bookstore</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include __DIR__ . '/includes/store_header.php'; ?>

<main class="page">
    <div class="page-head">
        <div>
            <h2><?= $q !== '' ? 'Results for "' . htmlspecialchars($q) . '"' : 'All books'; ?></h2>
            <p><?= count($products); ?> title<?= count($products) === 1 ? '' : 's'; ?></p>
        </div>
        <?php if ($q !== '') : ?><a href="shop.php" class="clear-search">Clear search</a><?php endif; ?>
    </div>

    <?php if (empty($products)) : ?>
        <p class="empty"><?= $q !== '' ? 'No books match your search.' : 'No books available yet.'; ?></p>
    <?php else : ?>
        <div class="book-grid">
            <?php foreach ($products as $product) : ?>
                <?php
                    $pid   = (int) $product['id'];
                    $stock = (int) $product['stock'];
                    $liked = in_array($pid, $wished, true);
                ?>
                <article class="book-card">
                    <div class="cover">
                        <a href="book.php?id=<?= $pid; ?>">
                            <?php if (!empty($product['image'])) : ?>
                                <img src="images/<?= htmlspecialchars($product['image']); ?>" alt="<?= htmlspecialchars($product['name']); ?>" loading="lazy">
                            <?php endif; ?>
                        </a>
                        <form class="heart-form" method="POST" action="pages/wishlist.php">
                            <input type="hidden" name="product_id" value="<?= $pid; ?>">
                            <input type="hidden" name="back" value="shop">
                            <button type="submit" name="toggle_wish" class="heart <?= $liked ? 'on' : ''; ?>" title="<?= $liked ? 'Remove from wishlist' : 'Add to wishlist'; ?>" aria-label="Wishlist">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>
                            </button>
                        </form>
                    </div>
                    <div class="book-body">
                        <h3 class="book-title"><a href="book.php?id=<?= $pid; ?>"><?= htmlspecialchars($product['name']); ?></a></h3>
                        <p class="book-desc"><?= htmlspecialchars($product['description']); ?></p>

                        <?php if ($stock <= 0) : ?>
                            <span class="tag tag-out">Out of stock</span>
                        <?php elseif ($stock <= 5) : ?>
                            <span class="tag tag-low">Only <?= $stock; ?> left</span>
                        <?php endif; ?>

                        <div class="book-footer">
                            <span class="price">$<?= number_format($product['price'], 2); ?></span>
                            <?php if ($stock > 0) : ?>
                                <form method="POST" action="pages/cart.php">
                                    <input type="hidden" name="product_id" value="<?= $pid; ?>">
                                    <button type="submit" name="add_to_cart" class="btn btn-primary btn-sm">
                                        <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                                        Add
                                    </button>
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