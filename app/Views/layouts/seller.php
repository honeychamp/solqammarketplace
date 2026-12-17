<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= esc($title ?? 'Seller Hub — Solqam Marketplace') ?></title>
    <?= view('partials/favicon') ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/solqam-premium.css') ?>?v=20261201n">
    <link rel="stylesheet" href="<?= base_url('assets/css/solqam-responsive.css') ?>?v=20261216b">
</head>
<body class="hub-app seller-hub">
<div class="d-flex flex-column flex-lg-row">
    <aside class="solqam-sidebar">
        <div class="sidebar-head">
        <a href="<?= site_url('seller/dashboard') ?>" class="d-flex align-items-center gap-2 text-decoration-none px-3 pt-2 pb-3">
            <img src="<?= base_url('assets/images/solqam-logo-light.svg') ?>?v=20261005c" alt="Solqam Marketplace" style="height: 56px; width: auto;">
        </a>
        <div class="px-3 mb-2">
            <span class="badge rounded-pill px-3 py-2" style="background: linear-gradient(135deg,#0B30E6,#F59E0B); color: #fff; border: 1px solid rgba(240,20,47,.4);">Seller Hub</span>
        </div>

        <?php $sellerApproved = seller_is_approved(); ?>
        <div class="hub-store-card">
            <div class="small text-white fw-semibold mb-1">Your store</div>
            <div class="fw-bold text-white text-truncate"><i class="bi bi-shop me-1 text-warning"></i><?= esc(session()->get('user.store_name') ?? 'Vendor Store') ?></div>
            <div class="mt-2 small fw-semibold" style="color: <?= $sellerApproved ? '#6EE7B7' : '#FCD34D' ?>;">
                <?php if ($sellerApproved): ?>
                    <i class="bi bi-patch-check-fill me-1"></i>Approved partner
                <?php else: ?>
                    <i class="bi bi-hourglass-split me-1"></i><?= seller_approval_status() === 'rejected' ? 'Not approved' : 'Pending approval' ?>
                <?php endif; ?>
            </div>
        </div>
        </div>

        <?= view('partials/hub_nav_search') ?>
        <div class="sidebar-scroll">
            <div class="hub-nav-label">Workspace</div>
        <ul class="nav nav-pills flex-column mb-auto">
            <li class="nav-item">
                <a href="<?= site_url('seller/dashboard') ?>" class="nav-link <?= uri_string() === 'seller/dashboard' ? 'active' : '' ?>">
                    <span class="nav-ico"><i class="bi bi-grid-1x2-fill"></i></span><span class="label">Dashboard</span>
                </a>
            </li>
            <?php if ($sellerApproved): ?>
            <li class="nav-item">
                <a href="<?= site_url('seller/products') ?>" class="nav-link <?= uri_string() === 'seller/products' || (strpos(uri_string(), 'seller/products/') === 0 && strpos(uri_string(), 'out-of-stock') === false) ? 'active' : '' ?>">
                    <span class="nav-ico"><i class="bi bi-box-seam"></i></span><span class="label">Products</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= site_url('seller/products/out-of-stock') ?>" class="nav-link <?= strpos(uri_string(), 'seller/products/out-of-stock') !== false ? 'active' : '' ?>">
                    <span class="nav-ico"><i class="bi bi-exclamation-octagon"></i></span><span class="label">Out of stock</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= site_url('seller/inventory') ?>" class="nav-link <?= strpos(uri_string(), 'seller/inventory') !== false ? 'active' : '' ?>">
                    <span class="nav-ico"><i class="bi bi-clipboard-data"></i></span><span class="label">Inventory</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= site_url('seller/orders') ?>" class="nav-link <?= strpos(uri_string(), 'seller/orders') !== false ? 'active' : '' ?>">
                    <span class="nav-ico"><i class="bi bi-bag-check"></i></span><span class="label">Orders</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= site_url('seller/customers') ?>" class="nav-link <?= strpos(uri_string(), 'seller/customers') !== false ? 'active' : '' ?>">
                    <span class="nav-ico"><i class="bi bi-people"></i></span><span class="label">Buyers 360</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= site_url('seller/performance') ?>" class="nav-link <?= uri_string() === 'seller/performance' ? 'active' : '' ?>">
                    <span class="nav-ico"><i class="bi bi-graph-up-arrow"></i></span><span class="label">Performance</span>
                </a>
            </li>
            <?php else: ?>
            <li class="nav-item"><span class="nav-link disabled opacity-50"><span class="nav-ico"><i class="bi bi-box-seam"></i></span><span class="label">Products</span></span></li>
            <li class="nav-item"><span class="nav-link disabled opacity-50"><span class="nav-ico"><i class="bi bi-clipboard-data"></i></span><span class="label">Inventory</span></span></li>
            <li class="nav-item"><span class="nav-link disabled opacity-50"><span class="nav-ico"><i class="bi bi-bag-check"></i></span><span class="label">Orders</span></span></li>
            <li class="nav-item"><span class="nav-link disabled opacity-50"><span class="nav-ico"><i class="bi bi-people"></i></span><span class="label">Buyers 360</span></span></li>
            <li class="nav-item"><span class="nav-link disabled opacity-50"><span class="nav-ico"><i class="bi bi-graph-up-arrow"></i></span><span class="label">Performance</span></span></li>
            <?php endif; ?>
        </ul>
        <div class="hub-nav-label">Buyers</div>
        <ul class="nav nav-pills flex-column mb-auto">
            <?php if ($sellerApproved): ?>
            <li class="nav-item">
                <a href="<?= site_url('seller/questions') ?>" class="nav-link <?= strpos(uri_string(), 'seller/questions') !== false ? 'active' : '' ?>">
                    <span class="nav-ico"><i class="bi bi-chat-left-text"></i></span><span class="label">Q&amp;A</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= site_url('seller/messages') ?>" class="nav-link <?= strpos(uri_string(), 'seller/messages') !== false ? 'active' : '' ?>">
                    <span class="nav-ico"><i class="bi bi-chat-dots"></i></span><span class="label">Chat</span>
                </a>
            </li>
            <?php else: ?>
            <li class="nav-item"><span class="nav-link disabled opacity-50"><span class="nav-ico"><i class="bi bi-chat-left-text"></i></span><span class="label">Q&amp;A</span></span></li>
            <li class="nav-item"><span class="nav-link disabled opacity-50"><span class="nav-ico"><i class="bi bi-chat-dots"></i></span><span class="label">Chat</span></span></li>
            <?php endif; ?>
        </ul>
        <div class="hub-nav-label">Money</div>
        <ul class="nav nav-pills flex-column mb-auto">
            <?php if ($sellerApproved): ?>
            <li class="nav-item">
                <a href="<?= site_url('seller/campaigns') ?>" class="nav-link <?= strpos(uri_string(), 'seller/campaigns') !== false ? 'active' : '' ?>">
                    <span class="nav-ico"><i class="bi bi-lightning-charge"></i></span><span class="label">Campaigns</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= site_url('seller/payouts') ?>" class="nav-link <?= strpos(uri_string(), 'seller/payouts') !== false ? 'active' : '' ?>">
                    <span class="nav-ico"><i class="bi bi-wallet2"></i></span><span class="label">Payouts</span>
                </a>
            </li>
            <?php else: ?>
            <li class="nav-item"><span class="nav-link disabled opacity-50"><span class="nav-ico"><i class="bi bi-lightning-charge"></i></span><span class="label">Campaigns</span></span></li>
            <li class="nav-item"><span class="nav-link disabled opacity-50"><span class="nav-ico"><i class="bi bi-wallet2"></i></span><span class="label">Payouts</span></span></li>
            <?php endif; ?>
            <?php if ($sellerApproved || seller_approval_status() === 'suspended'): ?>
            <li class="nav-item">
                <a href="<?= site_url('seller/dues') ?>" class="nav-link <?= strpos(uri_string(), 'seller/dues') !== false ? 'active' : '' ?>">
                    <span class="nav-ico"><i class="bi bi-cash-stack"></i></span><span class="label">Pay Solqam</span>
                </a>
            </li>
            <?php else: ?>
            <li class="nav-item"><span class="nav-link disabled opacity-50"><span class="nav-ico"><i class="bi bi-cash-stack"></i></span><span class="label">Pay Solqam</span></span></li>
            <?php endif; ?>
            <li class="nav-item">
                <a href="<?= session()->get('user.dukandar_status') ? merchant_url('dashboard') : merchant_url('join') ?>" class="nav-link">
                    <span class="nav-ico"><i class="bi bi-qr-code-scan"></i></span><span class="label">Merchant Hub</span>
                </a>
            </li>
            <li class="nav-item mt-3">
                <a href="<?= site_url('store/' . (int) session()->get('user.id')) ?>" target="_blank" class="nav-link">
                    <span class="nav-ico"><i class="bi bi-shop-window"></i></span><span class="label">View storefront</span>
                </a>
            </li>
        </ul>
        </div>

        <div class="dropdown sidebar-foot px-2 pt-3">
            <a href="#" class="hub-user-chip dropdown-toggle" data-bs-toggle="dropdown">
                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:36px;height:36px;background:linear-gradient(135deg,#0B30E6,#F59E0B);">
                    <i class="bi bi-person-fill"></i>
                </div>
                <div class="text-truncate" style="max-width: 150px;">
                    <strong class="d-block small"><?= esc(session()->get('user.name')) ?></strong>
                    <small class="text-white">Merchant</small>
                </div>
            </a>
            <ul class="dropdown-menu dropdown-menu-dark text-small shadow-lg rounded-3 border-0 mt-2">
                <li><a class="dropdown-item" href="<?= site_url('/') ?>"><i class="bi bi-shop me-2"></i> Storefront</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="<?= site_url('logout') ?>"><i class="bi bi-box-arrow-right me-2"></i> Sign out</a></li>
            </ul>
        </div>
    </aside>
    <?= view('partials/hub_sidebar_scroll') ?>

    <main class="hub-main content-area flex-grow-1 min-vh-100 d-flex flex-column">
        <header class="hub-topbar navbar navbar-expand px-4 py-3 sticky-top">
            <div class="container-fluid p-0">
                <div class="d-flex align-items-center min-w-0">
                    <?= view('partials/hub_nav_toggle') ?>
                    <div class="min-w-0">
                    <div class="small text-muted fw-semibold text-uppercase" style="letter-spacing:.12em;">Solqam Marketplace</div>
                    <h5 class="mb-0 fw-bold text-truncate"><?= esc($title ?? 'Seller Hub') ?></h5>
                    </div>
                </div>
                <?= view('partials/hub_page_tools') ?>
                <div class="ms-auto d-flex align-items-center gap-2">
                    <?php if ($sellerApproved): ?>
                    <a href="<?= site_url('seller/products/create') ?>" class="btn btn-solqam btn-sm px-3">
                        <i class="bi bi-plus-lg me-1"></i><span class="d-none d-sm-inline"> Add product</span>
                    </a>
                    <a href="<?= site_url('seller/orders') ?>" class="btn btn-light border btn-sm rounded-pill px-3" title="Orders">
                        <i class="bi bi-bell"></i>
                    </a>
                    <?php else: ?>
                    <span class="badge bg-warning text-dark rounded-pill px-3 py-2">Awaiting admin approval</span>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <div class="hub-content flex-grow-1">
            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> <?= session()->getFlashdata('success') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= session()->getFlashdata('error') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($hubErrors = session()->getFlashdata('errors')): ?>
                <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
                    <ul class="mb-0 small">
                        <?php foreach ((array) $hubErrors as $err): ?>
                            <li><?= esc($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?= $this->renderSection('content') ?>
        </div>

        <footer class="px-4 py-3 text-center text-muted small">
            &copy; <?= date('Y') ?> Solqam Marketplace · Seller Hub
        </footer>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= base_url('assets/js/solqam-hub-tools.js') ?>?v=20261201n"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
