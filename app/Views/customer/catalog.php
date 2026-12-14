<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container py-4 shop-page">
    <!-- Breadcrumb & Results Bar -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= site_url('/') ?>" class="text-decoration-none text-solqam">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= site_url('shop') ?>" class="text-decoration-none text-solqam">Shop</a></li>
            <?php foreach (($categoryPath ?? []) as $crumb): ?>
                <li class="breadcrumb-item"><a href="<?= site_url('shop?category=' . esc($crumb['slug'])) ?>" class="text-decoration-none text-solqam"><?= esc($crumb['name']) ?></a></li>
            <?php endforeach; ?>
            <?php if (empty($categoryPath)): ?>
                <li class="breadcrumb-item active" aria-current="page">Catalog</li>
            <?php endif; ?>
        </ol>
    </nav>

    <div class="row g-4">
        <!-- Desktop sidebar -->
        <div class="col-lg-3 d-none d-lg-block">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-3">
                <?= view('customer/_shop_filters', ['filterId' => 'desk', 'filters' => $filters, 'categories' => $categories, 'brands' => $brands ?? []]) ?>
            </div>
            <div class="card border-0 rounded-4 p-3 text-white shadow-sm" style="background: linear-gradient(135deg, #071C8A 0%, #0B30E6 100%);">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <i class="bi bi-wallet2 text-warning fs-4"></i>
                    <h6 class="fw-bold mb-0">Wallet cashback</h6>
                </div>
                <p class="small mb-0 text-white-50">Each product lists its own cashback %. Credited to your wallet after the order is delivered. Guests do not get cashback.</p>
            </div>
        </div>

        <div class="col-lg-9">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white mb-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="min-w-0">
                        <button type="button" class="btn btn-solqam-outline btn-sm rounded-pill d-lg-none mb-2" data-bs-toggle="offcanvas" data-bs-target="#shopFilterSheet">
                            <i class="bi bi-funnel me-1"></i> Filters
                        </button>
                        <div>
                        <span class="text-muted small">Showing results:</span>
                        <strong class="text-dark ms-1"><?= number_format((int) ($catalogTotal ?? count($products))) ?> Products Found</strong>
                        <?php if (!empty($filters['search'])): ?>
                            <span class="badge bg-light text-solqam border ms-2">Keyword: "<?= esc($filters['search']) ?>"</span>
                        <?php endif; ?>
                        <?php if (!empty($searchHint)): ?>
                            <div class="small text-muted mt-1">Showing close matches for “<?= esc($searchHint) ?>”</div>
                        <?php endif; ?>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="small text-muted d-none d-sm-inline">Verified Pakistani Vendors</span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                            <i class="bi bi-patch-check-fill me-1"></i> COD Available
                        </span>
                    </div>
                </div>
            </div>

            <?php if (empty($products)): ?>
                <div class="text-center py-5 bg-white rounded-4 shadow-sm border p-5">
                    <i class="bi bi-search fs-1 text-muted mb-3 d-block"></i>
                    <?php if (!empty($filters['search'])): ?>
                        <h5 class="fw-bold text-dark">No matches for “<?= esc($filters['search']) ?>”</h5>
                        <p class="text-muted small mb-4">Try a shorter word, brand name, or browse by category.</p>
                    <?php else: ?>
                        <h5 class="fw-bold text-dark">No products yet</h5>
                        <p class="text-muted small mb-4">Sellers can add products from Seller Hub. Shop will show them here.</p>
                    <?php endif; ?>
                    <a href="<?= site_url('shop') ?>" class="btn btn-solqam rounded-pill px-4">Browse Full Catalog</a>
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($products as $product): ?>
                        <?php
                        $origPrice = !empty($product['compare_at_price']) ? (float) $product['compare_at_price'] : (float) $product['price'];
                        ?>
                        <div class="col-6 col-md-4">
                            <div class="solqam-product-card">
                                <div class="card-media">
                                    <img src="<?= esc(! empty($product['primary_image']) ? media_thumb_url($product['primary_image'], 480) : base_url('assets/images/product-placeholder.svg')) ?>" alt="<?= esc($product['name']) ?>" loading="lazy" decoding="async">
                                    <?php if ((int) ($product['stock'] ?? 1) <= 0): ?>
                                    <span class="solqam-mall-badge" style="background:#DC2626;">Out of stock</span>
                                    <?php elseif (!empty($product['is_mall'])): ?>
                                    <span class="solqam-mall-badge">Mall</span>
                                    <?php endif; ?>
                                    <?= cashback_chip($product) ?>
                                    <?php if (!empty($product['is_sponsored'])): ?>
                                    <span class="discount-chip">Ad</span>
                                    <?php elseif (!empty($product['compare_at_price']) && $product['compare_at_price'] > $product['price']): ?>
                                    <span class="discount-chip">-<?= round((($product['compare_at_price'] - $product['price']) / $product['compare_at_price']) * 100) ?>%</span>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body">
                                    <span class="product-category-tag"><?= esc($product['category_name'] ?? 'General') ?></span>
                                    <a href="<?= site_url('product/' . $product['id']) ?>" class="product-title" title="<?= esc($product['name']) ?>">
                                        <?= esc($product['name']) ?>
                                    </a>

                                    <?= view('customer/_star_rating', ['product' => $product]) ?>

                                    <div class="small text-muted mb-2">
                                        <i class="bi bi-shop text-solqam me-1"></i> <?= esc($product['store_name'] ?? 'Vendor Store') ?>
                                    </div>

                                    <div class="price-row">
                                        <div>
                                            <div class="price-current">
                                                <span class="currency">Rs.</span><?= number_format($product['price'], 0) ?>
                                            </div>
                                            <?php if ($origPrice > (float) $product['price']): ?>
                                            <div class="price-original">
                                                Rs. <?= number_format($origPrice, 0) ?>
                                            </div>
                                            <?php endif; ?>
                                            <div class="small text-success fw-semibold mt-1"><?= esc(cashback_percent_label($product)) ?> cashback</div>
                                        </div>
                                        <div class="d-flex gap-1">
                                        <a href="<?= site_url('compare/toggle/' . $product['id']) ?>" class="btn btn-outline-secondary btn-sm p-2 rounded-circle d-none d-md-inline-flex" title="Compare" style="width: 38px; height: 38px;">
                                            <i class="bi bi-plus-slash-minus"></i>
                                        </a>
                                        <form action="<?= site_url('cart/add') ?>" method="POST" class="m-0">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                            <input type="hidden" name="quantity" value="1">
                                            <button type="submit" class="btn btn-solqam btn-sm p-2 rounded-circle" title="Add to Cart" style="width: 38px; height: 38px;">
                                                <i class="bi bi-cart-plus fs-6"></i>
                                            </button>
                                        </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php
                $catalogPages = (int) ($catalogPages ?? 1);
                $pageNow = (int) ($filters['page'] ?? 1);
                $qs = $filters;
                unset($qs['page'], $qs['limit'], $qs['category_ids']);
                $qs = array_filter($qs, static fn ($v) => $v !== null && $v !== '' && $v !== []);
                if ($catalogPages > 1):
                    $from = max(1, $pageNow - 4);
                    $to = min($catalogPages, $pageNow + 4);
                ?>
                <nav class="mt-4 d-flex justify-content-center">
                    <ul class="pagination flex-wrap">
                        <?php if ($pageNow > 1): ?>
                            <li class="page-item"><a class="page-link" href="<?= esc(site_url('shop') . '?' . http_build_query(array_merge($qs, ['page' => $pageNow - 1]))) ?>">Prev</a></li>
                        <?php endif; ?>
                        <?php for ($i = $from; $i <= $to; $i++): ?>
                            <li class="page-item <?= $i === $pageNow ? 'active' : '' ?>">
                                <a class="page-link" href="<?= esc(site_url('shop') . '?' . http_build_query(array_merge($qs, ['page' => $i]))) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <?php if ($pageNow < $catalogPages): ?>
                            <li class="page-item"><a class="page-link" href="<?= esc(site_url('shop') . '?' . http_build_query(array_merge($qs, ['page' => $pageNow + 1]))) ?>">Next</a></li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            <?php endif; ?>
            <?php if (!empty($recent)): ?>
            <div class="shop-recent mt-4">
                <h6 class="fw-bold">Recently viewed</h6>
                <div class="shop-recent-row">
                    <?php foreach ($recent as $r): ?>
                        <?php
                        $recentName = trim((string) ($r['name'] ?? ''));
                        if (function_exists('mb_strimwidth')) {
                            $recentName = mb_strimwidth($recentName, 0, 36, '…');
                        } elseif (strlen($recentName) > 36) {
                            $recentName = substr($recentName, 0, 33) . '…';
                        }
                        ?>
                        <a class="shop-recent-chip" href="<?= site_url('product/' . $r['id']) ?>" title="<?= esc($r['name'] ?? '') ?>"><?= esc($recentName) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<div class="offcanvas offcanvas-start" tabindex="-1" id="shopFilterSheet" aria-labelledby="shopFilterLabel">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title fw-bold" id="shopFilterLabel">Filters</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <?= view('customer/_shop_filters', ['filterId' => 'mob', 'filters' => $filters, 'categories' => $categories, 'brands' => $brands ?? []]) ?>
    </div>
</div>
<?= $this->endSection() ?>
