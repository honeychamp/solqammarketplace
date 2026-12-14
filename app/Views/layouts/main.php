<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= esc($title ?? 'Solqam Marketplace') ?></title>
    <?= view('partials/favicon') ?>
    <?= view('partials/pwa') ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="dns-prefetch" href="https://cdn.jsdelivr.net">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/solqam-premium.css') ?>?v=20261212k">
    <link rel="stylesheet" href="<?= base_url('assets/css/solqam-responsive.css') ?>?v=20261212i">
    <?php if (is_file(APPPATH . 'Views/partials/marketing_tags.php')): ?>
        <?= view('partials/marketing_tags') ?>
    <?php endif; ?>
</head>
<?php
$tabUriEarly = trim((string) uri_string(), '/');
$showMobileTab = $tabUriEarly !== 'checkout' && ! str_starts_with($tabUriEarly, 'checkout');
?>
<body class="d-flex flex-column min-vh-100<?= $showMobileTab ? ' has-m-tab' : '' ?>">
    <?php if (is_file(APPPATH . 'Views/partials/marketing_noscript.php')): ?>
        <?= view('partials/marketing_noscript') ?>
    <?php endif; ?>

    <!-- Top Announcement Bar (Daraz Style) -->
    <div class="solqam-topbar py-2 px-3">
        <div class="container d-flex justify-content-between align-items-center flex-wrap">
            <div class="d-none d-md-flex align-items-center gap-3">
                <span><i class="bi bi-truck text-warning me-1"></i> Express Delivery to 150+ Cities in Pakistan</span>
                <span class="d-none d-lg-inline text-white-50">|</span>
                <span class="d-none d-lg-inline"><i class="bi bi-shield-check text-success me-1"></i> 100% Genuine Products &amp; Doorstep COD</span>
            </div>
            <div class="solqam-topbar-links mt-0">
                <a href="<?= site_url('card') ?>" class="text-warning fw-semibold">
                    <i class="bi bi-credit-card-2-front me-1"></i> Solqam Card
                </a>
                <span class="text-white-50 solqam-topbar-sep">|</span>
                <a href="<?= site_url('track') ?>">Track My Order</a>
                <span class="text-white-50 solqam-topbar-sep">|</span>
                <a href="<?= site_url('help') ?>">Help &amp; Support</a>
            </div>
        </div>
    </div>

    <!-- Main Navigation Header (Daraz Class) -->
    <header class="solqam-main-nav sticky-top py-2">
        <div class="container">
        <div class="sf-header-row d-flex gap-2 gap-lg-3">
                <!-- Brand Logo: SOLQAM -->
                <div class="flex-shrink-0 sf-header-brand">
                    <a class="brand-badge-logo" href="<?= site_url('/') ?>" title="Solqam Marketplace">
                        <img src="<?= base_url('assets/images/solqam-logo.svg') ?>?v=20261005c" alt="Solqam Marketplace" class="d-none d-sm-block">
                        <img src="<?= base_url('assets/images/solqam-logo.svg') ?>?v=20261005c" alt="Solqam Marketplace" class="d-sm-none">
                    </a>
                </div>

                <!-- Grand Marketplace Search Bar -->
                <div class="flex-grow-1 min-w-0">
                    <div class="solqam-search-container mx-auto">
                        <form action="<?= site_url('shop') ?>" method="GET" class="m-0" role="search">
                            <div class="solqam-search-input-group">
                                <i class="bi bi-search ms-3 text-muted"></i>
                                <input class="solqam-search-input" type="search" name="q" placeholder="Search products, brands..." value="<?= esc($filters['search'] ?? ($_GET['q'] ?? '')) ?>" autocomplete="off" maxlength="80" enterkeyhint="search">
                                <button class="solqam-search-btn" type="submit" aria-label="Search">
                                    <i class="bi bi-search"></i>
                                    <span>Search</span>
                                </button>
                            </div>
                        </form>
                        <div class="quick-tags d-none d-lg-flex">
                            <span class="fw-bold text-dark">Trending:</span>
                            <a href="<?= site_url('shop?q=Smartphones') ?>">Smartphones</a>
                            <a href="<?= site_url('shop?q=Wireless+Earbuds') ?>">Earbuds</a>
                            <a href="<?= site_url('shop?q=Watches') ?>">Watches</a>
                            <a href="<?= site_url('shop?q=Laptops') ?>">Laptops</a>
                            <a href="<?= site_url('shop?q=Fashion') ?>">Fashion Deals</a>
                        </div>
                    </div>
                </div>

                <!-- User Actions & Cart -->
                <div class="flex-shrink-0 sf-header-actions">
                    <?php
                    $nav = header_nav_state();
                    $user = $nav['user'];
                    $cartCount = (int) $nav['cartCount'];
                    $walletBalance = $nav['walletBalance'];
                    $wl = (int) $nav['wishlistCount'];
                    ?>

                    <div class="d-flex align-items-center gap-2">
                        <!-- Wallet Pill for Logged-in Users -->
                        <?php if ($user): ?>
                            <a href="<?= site_url('account/wallet') ?>" class="wallet-badge-pill d-none d-md-inline-flex" title="Solqam Instant Cashback Wallet">
                                <i class="bi bi-coin text-warning fs-6"></i>
                                <span>Rs. <?= ((float) $walletBalance) < 0 ? '−' : '' ?><?= number_format(abs((float) $walletBalance), 0) ?></span>
                            </a>
                        <?php endif; ?>

                        <a href="<?= site_url('compare') ?>" class="header-action-btn d-none d-lg-inline-flex" title="Compare">
                            <i class="bi bi-sliders2-vertical fs-5 text-solqam"></i>
                            <span class="d-none d-xxl-inline fw-bold">Compare</span>
                        </a>
                        <a href="<?= site_url('account/wishlist') ?>" class="header-action-btn position-relative" title="Wishlist">
                            <i class="bi bi-heart fs-5 text-solqam"></i>
                            <?php if ($wl > 0): ?>
                                <span class="cart-badge-counter"><?= $wl ?></span>
                            <?php endif; ?>
                            <span class="d-none d-xxl-inline fw-bold">Wishlist</span>
                        </a>

                        <!-- Cart Button with Counter -->
                        <a href="<?= site_url('cart') ?>" class="header-action-btn position-relative" title="Shopping Cart">
                            <div class="cart-icon-wrapper text-solqam">
                                <i class="bi bi-cart3"></i>
                                <?php if ($cartCount > 0): ?>
                                    <span class="cart-badge-counter"><?= $cartCount ?></span>
                                <?php endif; ?>
                            </div>
                            <span class="d-none d-xxl-inline fw-bold">Cart</span>
                        </a>

                        <!-- Account Dropdown / Auth Buttons -->
                        <?php if ($user): ?>
                            <div class="dropdown">
                                <a class="header-action-btn dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-person-circle fs-5 text-solqam"></i>
                                    <span class="d-none d-xxl-inline"><?= esc(explode(' ', $user['name'])[0]) ?></span>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 mt-2 p-2" style="min-width: 240px;">
                                    <li class="px-3 py-2 border-bottom mb-2 bg-light rounded-3">
                                        <div class="fw-bold text-dark"><?= esc($user['name']) ?></div>
                                        <div class="small text-muted text-capitalize"><i class="bi bi-person-badge me-1"></i> Role: <?= esc($user['role']) ?></div>
                                    </li>
                                    <?php if ($user['role'] === 'customer'): ?>
                                        <li><a class="dropdown-item rounded-3 py-2" href="<?= site_url('account/orders') ?>"><i class="bi bi-box-seam text-solqam me-2"></i> My Orders</a></li>
                                        <li><a class="dropdown-item rounded-3 py-2" href="<?= site_url('messages') ?>"><i class="bi bi-chat-dots text-solqam me-2"></i> Messages</a></li>
                                        <li><a class="dropdown-item rounded-3 py-2" href="<?= site_url('help') ?>"><i class="bi bi-life-preserver text-solqam me-2"></i> Help Center</a></li>
                                        <li><a class="dropdown-item rounded-3 py-2" href="<?= site_url('account/wishlist') ?>"><i class="bi bi-heart text-danger me-2"></i> Wishlist</a></li>
                                        <li><a class="dropdown-item rounded-3 py-2" href="<?= site_url('track') ?>"><i class="bi bi-truck text-info me-2"></i> Track Order</a></li>
                                        <li><a class="dropdown-item rounded-3 py-2" href="<?= site_url('account/wallet') ?>"><i class="bi bi-wallet2 text-warning me-2"></i> Wallet Cashback Ledger</a></li>
                                        <li><a class="dropdown-item rounded-3 py-2" href="<?= site_url('account/addresses') ?>"><i class="bi bi-geo-alt text-danger me-2"></i> Shipping Addresses</a></li>
                                    <?php elseif ($user['role'] === 'seller'): ?>
                                        <li><a class="dropdown-item rounded-3 py-2 fw-bold text-solqam" href="<?= site_url('seller/dashboard') ?>"><i class="bi bi-speedometer2 me-2"></i> Seller Hub Dashboard</a></li>
                                        <li><a class="dropdown-item rounded-3 py-2" href="<?= site_url('seller/products') ?>"><i class="bi bi-box me-2"></i> Manage Inventory</a></li>
                                        <li><a class="dropdown-item rounded-3 py-2" href="<?= site_url('seller/orders') ?>"><i class="bi bi-receipt me-2"></i> Incoming Orders</a></li>
                                    <?php elseif ($user['role'] === 'admin'): ?>
                                        <li><a class="dropdown-item rounded-3 py-2 fw-bold text-danger" href="<?= site_url('admin/dashboard') ?>"><i class="bi bi-shield-lock me-2"></i> Admin Console</a></li>
                                        <li><a class="dropdown-item rounded-3 py-2" href="<?= site_url('admin/sellers') ?>"><i class="bi bi-shop me-2"></i> Seller Approvals</a></li>
                                        <li><a class="dropdown-item rounded-3 py-2" href="<?= site_url('admin/reports') ?>"><i class="bi bi-graph-up me-2"></i> Analytics &amp; GMV</a></li>
                                    <?php endif; ?>
                                    <li><hr class="dropdown-divider my-2"></li>
                                    <li><a class="dropdown-item rounded-3 py-2 text-danger fw-semibold" href="<?= site_url('logout') ?>"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
                                </ul>
                            </div>
                        <?php else: ?>
                            <a href="<?= site_url('login') ?>" class="btn btn-solqam-outline btn-sm px-3 d-none d-md-inline-flex">Sign In</a>
                            <a href="<?= site_url('register') ?>" class="btn btn-solqam btn-sm px-3 d-none d-md-inline-flex">Join Solqam</a>
                            <a href="<?= site_url('guest') ?>" class="btn btn-light border btn-sm px-3 d-none d-xl-inline-flex">Guest</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <?= view('partials/mega_menu') ?>

    <!-- Flash Alerts -->
    <div class="container mt-3">
        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center shadow-sm rounded-3 border-0 bg-success text-white" role="alert">
                <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                <div class="fw-semibold"><?= session()->getFlashdata('success') ?></div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center shadow-sm rounded-3 border-0 bg-danger text-white" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                <div class="fw-semibold"><?= session()->getFlashdata('error') ?></div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('info')): ?>
            <div class="alert alert-primary alert-dismissible fade show d-flex align-items-center shadow-sm rounded-3 border-0 bg-solqam text-white" role="alert">
                <i class="bi bi-info-circle-fill me-2 fs-5"></i>
                <div class="fw-semibold"><?= session()->getFlashdata('info') ?></div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Main View Content -->
    <main class="flex-grow-1">
        <?= $this->renderSection('content') ?>
    </main>

    <!-- Daraz Class Footer -->
    <footer class="solqam-footer">
        <div class="container">
            <div class="row g-4 mb-5">
                <div class="col-lg-4 col-md-6">
                    <div class="mb-3">
                        <a href="<?= site_url('/') ?>" class="text-decoration-none d-inline-block">
                            <img src="<?= base_url('assets/images/solqam-logo-light.svg') ?>?v=20261005c" alt="Solqam Marketplace" style="height: 62px; width: auto;">
                        </a>
                    </div>
                    <p class="footer-blurb mb-3 pe-lg-4">
                        Pakistan's premier multi-vendor eCommerce marketplace. Genuine brands nationwide, wallet cashback, Cash on Delivery, and PayFast online pay (JazzCash, EasyPaisa, Visa, Mastercard).
                    </p>
                    <p class="small mb-3"><a href="mailto:info@solqam.com" class="text-decoration-none text-white-50">info@solqam.com</a></p>
                    <div class="d-flex align-items-center gap-3 footer-trust small">
                        <span><i class="bi bi-patch-check-fill text-info me-1"></i> SECP Registered</span>
                        <span><i class="bi bi-shield-lock-fill text-success me-1"></i> 256-Bit SSL Secured</span>
                    </div>
                    <div class="footer-play">
                        <p>Solqam app is on Google Play.</p>
                        <a class="play-badge" href="https://play.google.com/store/apps/details?id=com.solqam.marketplace" target="_blank" rel="noopener noreferrer">
                            <img src="<?= base_url('assets/images/google-play-badge.png') ?>?v=20261212h" alt="Get the Solqam app on Google Play" width="180" height="53">
                        </a>
                    </div>
                </div>

                <div class="col-6 col-lg-2 col-md-3">
                    <h6>Customer Care</h6>
                    <ul class="list-unstyled mb-0">
                        <li><a href="<?= site_url('help') ?>" class="<?= footer_link_class('help') ?>">Help Center</a></li>
                        <li><a href="<?= site_url('track') ?>" class="<?= footer_link_class('track') ?>">Track Your Order</a></li>
                        <li><a href="<?= site_url('account/wallet') ?>" class="<?= footer_link_class('account/wallet') ?>">Solqam Wallet</a></li>
                        <li><a href="<?= site_url('returns-policy') ?>" class="<?= footer_link_class('returns-policy') ?>">Returns &amp; Refunds</a></li>
                        <li><a href="<?= site_url('shipping-info') ?>" class="<?= footer_link_class('shipping-info') ?>">Shipping &amp; Delivery</a></li>
                        <li><a href="<?= site_url('terms') ?>" class="<?= footer_link_class('terms') ?>">Terms &amp; Conditions</a></li>
                        <li><a href="<?= site_url('privacy') ?>" class="<?= footer_link_class('privacy') ?>">Privacy Policy</a></li>
                    </ul>
                </div>

                <div class="col-6 col-lg-2 col-md-3">
                    <h6>Sell on Solqam</h6>
                    <ul class="list-unstyled mb-0">
                        <li><a href="<?= site_url('register/customer') ?>" class="<?= footer_link_class('register/customer') ?>">Customer Registration</a></li>
                        <li><a href="<?= site_url('register/seller') ?>" class="<?= footer_link_class('register/seller') ?>">Seller Registration</a></li>
                        <li><a href="<?= site_url('merchant') ?>" class="<?= footer_link_class('merchant') ?>">Merchant Program</a></li>
                        <li><a href="<?= site_url(session()->get('user.isLoggedIn') ? 'merchant/join' : 'register/merchant') ?>" class="<?= footer_link_class('register/merchant') ?>">Merchant Registration</a></li>
                        <li><a href="<?= site_url('login') ?>" class="<?= footer_link_class('login') ?>">Seller Hub Login</a></li>
                        <li><a href="<?= site_url('commission') ?>" class="<?= footer_link_class('commission') ?>">Commission Structure</a></li>
                        <li><a href="<?= site_url('seller-policies') ?>" class="<?= footer_link_class('seller-policies') ?>">Seller Policies</a></li>
                        <li><a href="<?= site_url('fulfillment') ?>" class="<?= footer_link_class('fulfillment') ?>">Fulfillment by Solqam</a></li>
                    </ul>
                </div>

                <div class="col-lg-4 col-md-6">
                    <h6>Safe Payments &amp; Logistics</h6>
                    <div class="payment-badge-grid mb-3">
                        <span class="payment-chip"><i class="bi bi-cash-coin"></i> Cash on Delivery</span>
                        <span class="payment-chip"><i class="bi bi-phone"></i> JazzCash</span>
                        <span class="payment-chip"><i class="bi bi-phone"></i> EasyPaisa</span>
                        <span class="payment-chip"><i class="bi bi-credit-card-2-front"></i> Visa</span>
                        <span class="payment-chip"><i class="bi bi-credit-card"></i> Mastercard</span>
                        <span class="payment-chip"><i class="bi bi-bank"></i> UnionPay</span>
                        <span class="payment-chip"><i class="bi bi-qr-code"></i> PayPak</span>
                        <span class="payment-chip"><i class="bi bi-wallet2"></i> Solqam Wallet</span>
                    </div>
                    <div class="footer-note mb-2">Nationwide logistics:</div>
                    <div class="d-flex gap-2 flex-wrap">
                        <span class="logistics-chip">TCS Express</span>
                        <span class="logistics-chip">Leopard Courier</span>
                        <span class="logistics-chip">Trax Logistics</span>
                        <span class="logistics-chip">Pakistan Post</span>
                    </div>
                </div>
            </div>

            <hr class="border-secondary opacity-25">
            <div class="d-flex justify-content-between align-items-center flex-column flex-sm-row footer-copy pt-2">
                <div>&copy; <?= date('Y') ?> Solqam Marketplace. All rights reserved.</div>
                <div class="mt-2 mt-sm-0">Multi-vendor marketplace for Pakistan.</div>
            </div>
        </div>
    </footer>

    <?= $this->renderSection('modals') ?>
    <?= view('partials/mobile_tabbar') ?>

    <div id="solqam-pwa-install" role="dialog" aria-label="Install Solqam app">
        <img src="<?= base_url('assets/images/solqam-pwa-192.png') ?>" alt="">
        <div class="pwa-copy">
            <strong>Install Solqam</strong>
            <span class="pwa-hint">Home screen pe Solqam kholo</span>
        </div>
        <button type="button" class="btn-pwa" id="solqam-pwa-btn">Install</button>
        <button type="button" class="btn-pwa-x" id="solqam-pwa-close" aria-label="Close">&times;</button>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= base_url('assets/js/solqam-pwa.js') ?>?v=20261022a" defer></script>
    <script>
    (() => {
        const wrap = document.querySelector('.mega-wrap');
        if (!wrap) return;
        const activate = (slug) => {
            if (!slug) return;
            wrap.querySelectorAll('.mega-l1-item').forEach((el) => {
                el.classList.toggle('is-active', el.dataset.mega === slug);
            });
            wrap.querySelectorAll('.mega-l2-grid').forEach((el) => {
                el.classList.toggle('is-active', el.dataset.mega === slug);
            });
        };
        wrap.querySelectorAll('.mega-l1-item, .mega-strip-l1').forEach((item) => {
            item.addEventListener('mouseenter', () => activate(item.dataset.mega));
        });

        const track = wrap.querySelector('.mega-strip-track');
        const prev = wrap.querySelector('.mega-strip-arrow.is-prev');
        const next = wrap.querySelector('.mega-strip-arrow.is-next');
        if (!track || !prev || !next) return;

        const step = () => {
            const item = track.querySelector('.mega-strip-l1');
            return item ? item.getBoundingClientRect().width + 4 : 140;
        };
        const syncArrows = () => {
            const max = Math.max(0, track.scrollWidth - track.clientWidth - 1);
            prev.disabled = track.scrollLeft <= 1;
            next.disabled = track.scrollLeft >= max;
            prev.hidden = next.hidden = max <= 0;
        };
        prev.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            track.scrollBy({ left: -step(), behavior: 'smooth' });
            prev.blur();
        });
        next.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            track.scrollBy({ left: step(), behavior: 'smooth' });
            next.blur();
        });
        track.addEventListener('scroll', syncArrows, { passive: true });
        window.addEventListener('resize', syncArrows);
        syncArrows();
    })();
    </script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>

