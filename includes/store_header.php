<?php
// Shared storefront header.
// Set before including: $base = '' (files in ecomm/) or '../' (files in pages/)
// Optional: $show_search = true; $q = 'search text';
$logged_in   = isset($_SESSION['user_id']);
$p           = ($base === '') ? 'pages/' : '';
$show_search = $show_search ?? false;
$q           = $q ?? '';
$hdr_cart    = 0;

if ($logged_in) {
    $hdr_uid  = (int) $_SESSION['user_id'];
    $hdr_stmt = $conn->prepare("SELECT COALESCE(SUM(quantity), 0) FROM cart WHERE user_id = ?");
    $hdr_stmt->bind_param("i", $hdr_uid);
    $hdr_stmt->execute();
    $hdr_cart = (int) $hdr_stmt->get_result()->fetch_row()[0];
    $hdr_stmt->close();
}
?>
<header class="site-header">
    <div class="header-inner">
        <a href="<?= $base; ?>shop.php" class="brand">
            <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
            Bookstore
        </a>

        <?php if ($show_search) : ?>
        <form class="search" method="GET" action="<?= $base; ?>shop.php">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
            <input type="text" name="q" value="<?= htmlspecialchars($q); ?>" placeholder="Search books">
        </form>
        <?php endif; ?>

        <nav class="nav">
            <?php if ($logged_in) : ?>
                <a href="<?= $p; ?>wishlist.php" class="nav-link">
                    <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>
                    <span class="label">Wishlist</span>
                </a>
                <a href="<?= $p; ?>orders.php" class="nav-link">
                    <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13h6M9 17h6"/></svg>
                    <span class="label">Orders</span>
                </a>
                <a href="<?= $p; ?>cart.php" class="nav-link">
                    <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
                    <span class="label">Cart</span>
                    <?php if ($hdr_cart > 0) : ?><span class="badge"><?= $hdr_cart; ?></span><?php endif; ?>
                </a>
                <a href="<?= $p; ?>account.php" class="nav-link">
                    <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span class="label">Account</span>
                </a>
                <a href="<?= $p; ?>logout.php" class="nav-link">
                    <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
                    <span class="label">Logout</span>
                </a>
            <?php else : ?>
                <a href="<?= $p; ?>login.php" class="nav-link">
                    <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/></svg>
                    <span class="label">Login</span>
                </a>
                <a href="<?= $p; ?>register.php" class="btn btn-primary btn-sm">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>