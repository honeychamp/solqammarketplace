<?php

if (! function_exists('storefront_remember')) {
    /**
     * @template T
     * @param callable(): T $maker
     * @return T
     */
    function storefront_remember(string $key, int $ttl, callable $maker)
    {
        try {
            $cache = cache();
            $hit   = $cache->get($key);
            if ($hit !== null) {
                return $hit;
            }
            $value = $maker();
            $cache->save($key, $value, $ttl);

            return $value;
        } catch (\Throwable $e) {
            return $maker();
        }
    }
}

if (! function_exists('storefront_forget')) {
    function storefront_forget($keys): void
    {
        try {
            $cache = cache();
            foreach ((array) $keys as $key) {
                $cache->delete((string) $key);
            }
        } catch (\Throwable $e) {
        }
    }
}

if (!function_exists('category_tree')) {
    function category_tree(): array
    {
        return storefront_remember('sf_category_tree', 600, static function (): array {
            try {
                return (new \App\Models\CategoryModel())->getTree();
            } catch (\Throwable $e) {
                return [];
            }
        });
    }
}

if (! function_exists('header_nav_state')) {
    /**
     * @return array{user:?array, cartCount:int, wishlistCount:int, walletBalance:?float}
     */
    function header_nav_state(): array
    {
        $session = session();
        $user    = $session->get('user');
        if (! is_array($user) || empty($user['id'])) {
            $user = null;
        }
        $uid = (int) ($user['id'] ?? 0);
        $now = time();
        $cached = $session->get('nav_state');
        if (
            is_array($cached)
            && (int) ($cached['t'] ?? 0) > $now - 45
            && (int) ($cached['uid'] ?? -1) === $uid
            && ($cached['sid'] ?? '') === session_id()
        ) {
            return [
                'user'          => $user,
                'cartCount'     => (int) ($cached['cart'] ?? 0),
                'wishlistCount' => (int) ($cached['wl'] ?? 0),
                'walletBalance' => array_key_exists('wallet', $cached) ? $cached['wallet'] : null,
            ];
        }

        $cartCount = 0;
        $wishlist  = 0;
        $wallet    = null;
        try {
            $cartModel = new \App\Models\CartModel();
            $itemModel = new \App\Models\CartItemModel();
            $cart      = $uid > 0
                ? $cartModel->where('user_id', $uid)->first()
                : $cartModel->where('session_id', session_id())->first();
            if ($cart) {
                $cartCount = (int) $itemModel->where('cart_id', $cart['id'])->countAllResults();
            }
            if ($uid > 0) {
                $wishlist = (int) (new \App\Models\WishlistModel())->where('user_id', $uid)->countAllResults();
                try {
                    $wallet = (new \App\Services\Wallet\WalletService())->getBalance($uid);
                } catch (\Throwable $e) {
                    $wallet = 0.0;
                }
            }
        } catch (\Throwable $e) {
        }

        $session->set('nav_state', [
            't'      => $now,
            'uid'    => $uid,
            'sid'    => session_id(),
            'cart'   => $cartCount,
            'wl'     => $wishlist,
            'wallet' => $wallet,
        ]);

        return [
            'user'          => $user,
            'cartCount'     => $cartCount,
            'wishlistCount' => $wishlist,
            'walletBalance' => $wallet,
        ];
    }
}

if (!function_exists('wishlist_count')) {
    function wishlist_count(): int
    {
        return (int) (header_nav_state()['wishlistCount'] ?? 0);
    }
}

if (!function_exists('cashback_rate')) {
    function cashback_rate($source = null): float
    {
        if (is_array($source)) {
            if (isset($source['cashback_percent']) && $source['cashback_percent'] !== '' && $source['cashback_percent'] !== null) {
                return max(0.0, min(100.0, (float) $source['cashback_percent']));
            }
        } elseif ($source !== null && $source !== '') {
            return max(0.0, min(100.0, (float) $source));
        }

        return 0.0;
    }
}

if (!function_exists('cashback_percent_label')) {
    function cashback_percent_label($source = null): string
    {
        $rate = cashback_rate($source);
        $label = rtrim(rtrim(number_format($rate, 1, '.', ''), '0'), '.');

        return ($label === '' ? '0' : $label) . '%';
    }
}

if (!function_exists('delivery_hint')) {
    function delivery_hint(): array
    {
        return storefront_remember('sf_delivery_hint', 300, static function (): array {
            try {
                return (new \App\Services\Shipping\ShippingService())->publicHint();
            } catch (\Throwable $e) {
                return ['has_rates' => false, 'min_rate' => 0.0, 'max_rate' => 0.0, 'label' => 'At checkout'];
            }
        });
    }
}

if (!function_exists('delivery_tag_html')) {
    function delivery_tag_html(): string
    {
        $hint = delivery_hint();
        if (empty($hint['has_rates'])) {
            return '<span class="delivery-rate-tag">Delivery at checkout</span>';
        }

        return '<span class="delivery-rate-tag">' . esc($hint['label']) . ' delivery</span>';
    }
}

if (!function_exists('cashback_chip')) {
    function cashback_chip($source = null): string
    {
        return '<span class="cashback-chip">' . htmlspecialchars(cashback_percent_label($source), ENT_QUOTES, 'UTF-8') . ' Cashback</span>';
    }
}

if (!function_exists('session_gets_cashback')) {
    function session_gets_cashback(): bool
    {
        try {
            return (bool) session()->get('user.isLoggedIn')
                && (string) session()->get('user.role') === 'customer';
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('cashback_amount')) {
    function cashback_amount(float $goodsTotal, $rate = null): float
    {
        return round($goodsTotal * (cashback_rate($rate) / 100), 2);
    }
}

if (!function_exists('cart_cashback_total')) {
    function cart_cashback_total(array $items): float
    {
        $total = 0.0;
        foreach ($items as $item) {
            $line = isset($item['subtotal'])
                ? (float) $item['subtotal']
                : ((float) ($item['unit_price'] ?? 0) * (int) ($item['quantity'] ?? 1));
            $total += cashback_amount($line, $item);
        }

        return round($total, 2);
    }
}

if (!function_exists('commission_rate')) {
    function commission_rate(?int $categoryId = null): float
    {
        try {
            $service = new \App\Services\Commission\CommissionService();

            return $categoryId
                ? $service->rateForCategory($categoryId)
                : $service->getCommissionRate();
        } catch (\Throwable $e) {
            return 10.0;
        }
    }
}

if (!function_exists('commission_amount')) {
    function commission_amount(float $goodsTotal, bool $isAdminSeller = false, ?float $rate = null): float
    {
        if ($isAdminSeller) {
            return 0.0;
        }

        $pct = $rate === null ? commission_rate() : max(0.0, min(50.0, $rate));

        return round($goodsTotal * ($pct / 100), 2);
    }
}

if (!function_exists('item_cashback')) {
    function item_cashback(array $item): float
    {
        if (array_key_exists('cashback_amount', $item) && $item['cashback_amount'] !== null && $item['cashback_amount'] !== '') {
            return round((float) $item['cashback_amount'], 2);
        }

        return cashback_amount((float) ($item['subtotal'] ?? 0));
    }
}

if (!function_exists('item_seller_net')) {
    function item_seller_net(array $item): float
    {
        $goods = (float) ($item['subtotal'] ?? 0) + (float) ($item['gift_wrap_fee'] ?? 0);
        $commission = (float) ($item['commission_amount'] ?? 0);

        return round(max(0.0, $goods - $commission - item_cashback($item)), 2);
    }
}

if (! function_exists('hub_stock_cell')) {
    function hub_stock_cell($stock): string
    {
        $n = (int) $stock;
        if ($n <= 0) {
            return '<span class="badge bg-danger">Out of stock</span><div class="small text-danger mt-1">Add stock so you can deliver pending orders</div>';
        }
        if ($n <= 5) {
            return '<span class="badge bg-warning text-dark">' . $n . ' low</span>';
        }

        return '<span class="badge bg-success-subtle text-success border border-success-subtle">' . $n . ' units</span>';
    }
}

if (!function_exists('is_online_gateway')) {
    function is_online_gateway(?string $method): bool
    {
        return in_array((string) $method, ['payfast', 'jazzcash', 'easypaisa', 'card', 'delivery_prepaid'], true);
    }
}

if (! function_exists('prepaid_full_discount_percent')) {
    function prepaid_full_discount_percent(): float
    {
        return 20.0;
    }
}

if (! function_exists('prepaid_delivery_gift_range')) {
    /** @return array{0:int,1:int} */
    function prepaid_delivery_gift_range(): array
    {
        return [300, 500];
    }
}

if (! function_exists('prepaid_full_discount_amount')) {
    function prepaid_full_discount_amount(float $goods): float
    {
        if ($goods <= 0) {
            return 0.0;
        }

        return round($goods * (prepaid_full_discount_percent() / 100), 2);
    }
}

if (! function_exists('payment_method_label')) {
    function payment_method_label(?string $method): string
    {
        return match ((string) $method) {
            'cod' => 'Cash on Delivery',
            'delivery_prepaid' => 'Delivery paid in advance',
            'payfast', 'jazzcash', 'easypaisa', 'card' => 'Pay online (PayFast)',
            'wallet' => 'Wallet',
            'pay_later' => 'Pay later',
            default => $method !== '' ? strtoupper($method) : 'Cash on Delivery',
        };
    }
}

if (!function_exists('sms_demo_mode')) {
    function sms_demo_mode(): bool
    {
        $v = strtolower((string) env('sms.demoBypass', 'false'));

        return in_array($v, ['1', 'true', 'yes', 'on'], true);
    }
}

if (! function_exists('pk_mobile_ten')) {
    /**
     * Pakistan mobile as 10 digits starting with 3 (3001234567).
     * Accepts 03XXXXXXXXX, 3XXXXXXXXX, +92 / 92, and guest oauth:g + digits.
     */
    function pk_mobile_ten(?string $phone): string
    {
        $raw = trim((string) $phone);
        if ($raw === '') {
            return '';
        }
        $lower = strtolower($raw);
        if (str_starts_with($lower, 'oauth:g') && preg_match('/(\d{10,})$/', $raw, $m)) {
            $raw = $m[1];
        } elseif (str_starts_with($lower, 'oauth:')) {
            return '';
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0092')) {
            $digits = substr($digits, 4);
        } elseif (str_starts_with($digits, '92') && strlen($digits) >= 12) {
            $digits = substr($digits, 2);
        }
        while (str_starts_with($digits, '0') && strlen($digits) > 10) {
            $digits = substr($digits, 1);
        }
        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $digits = substr($digits, 1);
        }
        if (strlen($digits) > 10) {
            $digits = substr($digits, -10);
        }
        if (strlen($digits) === 10 && str_starts_with($digits, '3')) {
            return $digits;
        }

        return '';
    }
}

if (! function_exists('pk_store_phone')) {
    /** Store / display as 03XXXXXXXXX. Empty if not a Pakistan mobile. */
    function pk_store_phone(?string $phone): string
    {
        $ten = pk_mobile_ten($phone);

        return $ten !== '' ? ('0' . $ten) : '';
    }
}

if (! function_exists('pk_local_phone')) {
    function pk_local_phone(?string $phone): string
    {
        return pk_store_phone($phone);
    }
}

if (! function_exists('account_phone_label')) {
    /**
     * Admin display. A real mobile stays as 03XXXXXXXXX.
     * Google / Facebook placeholders are stored as oauth:… and must not be shown.
     */
    function account_phone_label(?string $phone, ?string $fallback = null): string
    {
        $local = pk_local_phone($phone);
        if ($local !== '') {
            return $local;
        }
        $raw = trim((string) $phone);
        $placeholder = $raw === '' || str_starts_with(strtolower($raw), 'oauth:');
        if (! $placeholder) {
            return $raw;
        }
        if ($fallback !== null && trim($fallback) !== '' && trim($fallback) !== $raw) {
            return account_phone_label($fallback);
        }

        return 'Not added';
    }
}

if (! function_exists('account_phone_input')) {
    /** Form value. Google placeholders are left blank so the real mobile can be typed. */
    function account_phone_input(?string $phone): string
    {
        $local = pk_local_phone($phone);
        if ($local !== '') {
            return $local;
        }
        $raw = trim((string) $phone);
        if ($raw === '' || str_starts_with(strtolower($raw), 'oauth:')) {
            return '';
        }

        return $raw;
    }
}

if (! function_exists('account_email_label')) {
    /** Hide guest and review-seed addresses. A real inbox is shown as typed. */
    function account_email_label(?string $email, ?string $fallback = null): string
    {
        $email = trim((string) $email);
        $lower = strtolower($email);
        $placeholder = $email === ''
            || str_ends_with($lower, '@guest.solqam.local')
            || str_ends_with($lower, '@reviews.solqam.local')
            || str_starts_with($lower, 'oauth:');
        if (! $placeholder) {
            return $email;
        }
        if ($fallback !== null && trim($fallback) !== '' && strtolower(trim($fallback)) !== $lower) {
            return account_email_label($fallback);
        }

        return 'Not added';
    }
}

if (!function_exists('pk_msisdn')) {
    function pk_msisdn(string $phone): string
    {
        $ten = pk_mobile_ten($phone);

        return $ten !== '' ? ('92' . $ten) : (preg_replace('/\D+/', '', $phone) ?? '');
    }
}

if (!function_exists('seller_approval_status')) {
    function seller_approval_status(?int $userId = null): string
    {
        $userId = $userId ?? (int) (session()->get('user.id') ?? 0);
        if ($userId <= 0) {
            return '';
        }
        try {
            $profile = (new \App\Models\SellerProfileModel())->getByUserId($userId);

            return (string) ($profile['approval_status'] ?? '');
        } catch (\Throwable $e) {
            return (string) (session()->get('user.approval_status') ?? '');
        }
    }
}

if (!function_exists('seller_is_approved')) {
    function seller_is_approved(?int $userId = null): bool
    {
        return seller_approval_status($userId) === 'approved';
    }
}

if (! function_exists('footer_link_on')) {
    /**
     * Current storefront path for highlighting footer / legal nav.
     */
    function footer_link_on(string $path, ?string $queryKey = null, ?string $queryVal = null): bool
    {
        $uri  = trim((string) uri_string(), '/');
        $want = trim($path, '/');
        if ($uri !== $want) {
            return false;
        }
        if ($queryKey === null) {
            return true;
        }

        return (string) ($_GET[$queryKey] ?? '') === (string) $queryVal;
    }
}

if (! function_exists('footer_link_class')) {
    function footer_link_class(string $path, ?string $queryKey = null, ?string $queryVal = null): string
    {
        return footer_link_on($path, $queryKey, $queryVal) ? 'is-on' : '';
    }
}

if (!function_exists('register_keep')) {
    function register_keep(string $key): string
    {
        $draft = session()->get('register_draft') ?? [];
        $old   = old($key, '');
        $value = is_string($old) && trim(html_entity_decode($old, ENT_QUOTES)) !== ''
            ? html_entity_decode($old, ENT_QUOTES)
            : (string) ($draft[$key] ?? '');
        if ($key === 'phone') {
            $digits = preg_replace('/\D+/', '', $value) ?? '';
            if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
                $digits = substr($digits, 1);
            }
            $value = substr($digits, 0, 10);
        }

        return esc($value);
    }
}

if (!function_exists('form_keep_raw')) {
    function form_keep_raw(string $bag, string $key): string
    {
        $draft = session()->get($bag) ?? [];
        $old   = old($key, '');
        if (is_string($old) && trim(html_entity_decode($old, ENT_QUOTES)) !== '') {
            return html_entity_decode($old, ENT_QUOTES);
        }

        return (string) ($draft[$key] ?? '');
    }
}

if (!function_exists('shipping_eta_label')) {
    function shipping_eta_label(?string $eta): string
    {
        $eta = trim((string) $eta);
        if ($eta === '') {
            return '';
        }
        if (stripos($eta, 'day') !== false) {
            return '(' . $eta . ')';
        }

        return '(' . $eta . ' days)';
    }
}

if (!function_exists('checkout_keep')) {
    function checkout_keep(string $key): string
    {
        return esc(form_keep_raw('checkout_draft', $key));
    }
}

if (!function_exists('media_url')) {
    function media_url(?string $path): string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return '';
        }
        if (str_starts_with($path, '//')) {
            $path = 'https:' . $path;
        }
        if (preg_match('#^https?://#i', $path)) {
            $rel = ltrim((string) (parse_url($path, PHP_URL_PATH) ?? ''), '/');
            if (preg_match('#(?:^|/)(uploads/.+)$#', $rel, $m)) {
                return base_url($m[1]);
            }

            return $path;
        }
        $path = ltrim(str_replace('\\', '/', $path), '/');
        if (str_starts_with($path, 'public/')) {
            $path = substr($path, 7);
        }

        return base_url($path);
    }
}

if (! function_exists('media_thumb_url')) {
    function media_thumb_url(?string $path, int $width = 480): string
    {
        try {
            return \App\Services\Catalog\MediaThumb::url($path, $width);
        } catch (\Throwable $e) {
            return media_url($path);
        }
    }
}

if (!function_exists('pk_datetime')) {
    /**
     * Order / ledger clock in Pakistan Standard Time.
     */
    function pk_datetime($value, string $format = 'd M Y, h:i A'): string
    {
        if ($value instanceof \DateTimeInterface) {
            return (new \DateTimeImmutable($value->format('Y-m-d H:i:s'), $value->getTimezone()))
                ->setTimezone(new \DateTimeZone('Asia/Karachi'))
                ->format($format);
        }
        $raw = trim((string) $value);
        if ($raw === '' || str_starts_with($raw, '0000-00-00')) {
            return '';
        }
        try {
            $dt = new \DateTimeImmutable($raw);

            return $dt->setTimezone(new \DateTimeZone('Asia/Karachi'))->format($format);
        } catch (\Throwable $e) {
            return $raw;
        }
    }
}

if (!function_exists('dash_delta')) {
    function dash_delta(float $now, float $prev): array
    {
        if ($now <= 0 && $prev <= 0) {
            return ['0%', 'flat'];
        }
        if ($prev <= 0) {
            return ['New', 'up'];
        }
        $pct = (int) round((($now - $prev) / $prev) * 100);

        return [($pct > 0 ? '+' : '') . $pct . '%', $pct > 0 ? 'up' : ($pct < 0 ? 'down' : 'flat')];
    }
}

if (! function_exists('hub_search_q')) {
    function hub_search_q(): string
    {
        return trim((string) (service('request')->getGet('q') ?? ''));
    }
}

if (! function_exists('hub_search_tokens')) {
    /**
     * @return list<string>
     */
    function hub_search_tokens(?string $q = null): array
    {
        $q = trim(preg_replace('/\s+/u', ' ', (string) ($q ?? hub_search_q())) ?? '');
        if ($q === '') {
            return [];
        }
        $parts = preg_split('/[\s,\/]+/u', $q) ?: [$q];
        $out   = [];
        foreach ($parts as $part) {
            $part = trim((string) $part);
            if (mb_strlen($part) >= 1) {
                $out[] = $part;
            }
        }

        return $out === [] ? [$q] : array_values(array_unique($out));
    }
}

if (! function_exists('hub_apply_search')) {
    /**
     * @param list<string> $fields
     */
    function hub_apply_search($builder, array $fields, ?string $idField = null): void
    {
        $tokens = hub_search_tokens();
        if ($tokens === [] || $fields === []) {
            return;
        }
        foreach ($tokens as $token) {
            $builder->groupStart();
            $first = true;
            foreach ($fields as $field) {
                if ($first) {
                    $builder->like($field, $token);
                    $first = false;
                } else {
                    $builder->orLike($field, $token);
                }
            }
            if ($idField && ctype_digit($token)) {
                $builder->orWhere($idField, (int) $token);
            }
            $builder->groupEnd();
        }
    }
}

if (! function_exists('hub_row_haystack')) {
    function hub_row_haystack(array $row): string
    {
        $bits = [];
        foreach ($row as $value) {
            if (is_array($value)) {
                $bits[] = hub_row_haystack($value);
            } elseif (is_scalar($value) && $value !== '' && $value !== null) {
                $bits[] = (string) $value;
            }
        }

        return strtolower((string) preg_replace('/[\s\-_]+/u', ' ', implode(' ', $bits)));
    }
}

if (! function_exists('hub_filter_rows')) {
    function hub_filter_rows(array $rows, ?string $q = null): array
    {
        $tokens = hub_search_tokens($q);
        if ($tokens === []) {
            return $rows;
        }
        $need = array_map(static fn ($t) => strtolower($t), $tokens);

        return array_values(array_filter($rows, static function ($row) use ($need) {
            $hay = hub_row_haystack(is_array($row) ? $row : (array) $row);
            foreach ($need as $token) {
                if ($token !== '' && ! str_contains($hay, $token)) {
                    return false;
                }
            }

            return true;
        }));
    }
}

if (!function_exists('hub_paginate_array')) {
    /**
     * @return array{0: array, 1: \CodeIgniter\Pager\Pager}
     */
    function hub_paginate_array(array $rows, int $perPage = 25): array
    {
        $rows  = hub_filter_rows($rows);
        $page  = max(1, (int) (service('request')->getGet('page') ?: 1));
        $total = count($rows);
        $pager = service('pager');
        $pager->store('default', $page, $perPage, $total);
        $offset = ($page - 1) * $perPage;

        return [array_slice($rows, $offset, $perPage), $pager];
    }
}

if (! function_exists('catalog_content_id')) {
    /**
     * Meta catalog feed id — must match pixel content_ids.
     * Product without variants: "123". With a variant: "123_45".
     */
    function catalog_content_id(int $productId, $variantId = null): string
    {
        if ($productId < 1) {
            return '';
        }
        $variantId = (int) $variantId;

        return $variantId > 0 ? $productId . '_' . $variantId : (string) $productId;
    }
}

if (!function_exists('is_product_video')) {
    function is_product_video($path, $type = ''): bool
    {
        if (strtolower((string) $type) === 'video') {
            return true;
        }
        $path = strtolower((string) $path);

        return (bool) preg_match('/\.(mp4|webm|ogg|ogv|mov|m4v)(\?|#|$)/i', $path);
    }
}

if (!function_exists('nav_forget')) {
    function nav_forget($keys = null): void
    {
        try {
            $session = session();
            $keys    = $keys === null ? ['cart', 'wishlist', 'wallet'] : (array) $keys;
            foreach ($keys as $k) {
                $session->remove('nav_' . $k);
            }
            $session->remove('nav_state');
        } catch (\Throwable $e) {
            // session may be unavailable in CLI
        }
    }
}

if (! function_exists('is_customer_logged_in')) {
    function is_customer_logged_in(): bool
    {
        return (bool) session()->get('user.isLoggedIn') && session()->get('user.role') === 'customer';
    }
}

if (! function_exists('remember_guest_order')) {
    function remember_guest_order(int $orderId): void
    {
        if ($orderId < 1) {
            return;
        }
        $ids = array_map('intval', session()->get('guest_order_ids') ?? []);
        $ids[] = $orderId;
        session()->set('guest_order_ids', array_values(array_unique($ids)));
        session()->set('guest_mode', 1);
    }
}

if (! function_exists('guest_can_see_order')) {
    function guest_can_see_order(int $orderId): bool
    {
        return in_array($orderId, array_map('intval', session()->get('guest_order_ids') ?? []), true);
    }
}

if (! function_exists('gift_wrap_enabled')) {
    function gift_wrap_enabled(): bool
    {
        if (! class_exists(\App\Services\Checkout\GiftWrapService::class)) {
            return false;
        }
        try {
            return \App\Services\Checkout\GiftWrapService::enabled();
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (! function_exists('gift_wrap_fee')) {
    function gift_wrap_fee(): float
    {
        if (! class_exists(\App\Services\Checkout\GiftWrapService::class)) {
            return 150.0;
        }
        try {
            return \App\Services\Checkout\GiftWrapService::unitFee();
        } catch (\Throwable $e) {
            return 150.0;
        }
    }
}

if (! function_exists('order_status_url')) {
    function order_status_url(int $orderId): string
    {
        return site_url('order/thanks/' . $orderId);
    }
}

if (! function_exists('merchant_url')) {
    function merchant_url(string $path = ''): string
    {
        $path = ltrim($path, '/');

        return site_url('merchant' . ($path !== '' ? '/' . $path : ''));
    }
}

if (! function_exists('merchant_admin_url')) {
    function merchant_admin_url(string $path = ''): string
    {
        $path = ltrim($path, '/');

        return site_url('admin/merchants' . ($path !== '' ? '/' . $path : ''));
    }
}

if (! function_exists('merchant_hub_key')) {
    function merchant_hub_key(): string
    {
        $uri = trim((string) uri_string(), '/');
        foreach (['merchant/', 'dukandar/'] as $prefix) {
            if ($uri === rtrim($prefix, '/')) {
                return '';
            }
            if (str_starts_with($uri, $prefix)) {
                return substr($uri, strlen($prefix));
            }
        }

        return $uri;
    }
}

if (! function_exists('is_merchant_intent')) {
    function is_merchant_intent($intent = null): bool
    {
        $intent = $intent ?? session()->get('login_intent');

        return in_array((string) $intent, ['dukandar', 'dukandaar', 'merchant'], true);
    }
}

if (! function_exists('merchant_receipt')) {
    function merchant_receipt($id): string
    {
        return 'SQM-' . str_pad((string) (int) $id, 6, '0', STR_PAD_LEFT);
    }
}

if (! function_exists('merchant_scan_pan')) {
    function merchant_scan_pan(array $row): string
    {
        $pan = (string) ($row['pan'] ?? '');
        if ($pan !== '') {
            return \App\Services\Card\SolqamCardNumber::display($pan);
        }

        return (string) ($row['card_code'] ?? '');
    }
}

if (! function_exists('merchant_program_mark')) {
    function merchant_program_mark(?string $tier): array
    {
        $meta = \App\Services\Card\MerchantProgram::tierMeta($tier);
        $icons = [
            'navy'     => 'bi-shop',
            'silver'   => 'bi-award-fill',
            'gold'     => 'bi-star-fill',
            'diamond'  => 'bi-gem',
            'platinum' => 'bi-patch-check-fill',
        ];
        $tone = (string) ($meta['tone'] ?? 'navy');

        return [
            'code'  => (string) ($meta['code'] ?? 'solqam'),
            'tone'  => $tone,
            'short' => (string) ($meta['short'] ?? 'Solqam'),
            'label' => (string) ($meta['label'] ?? 'Solqam Merchant'),
            'icon'  => $icons[$tone] ?? 'bi-shop',
        ];
    }
}

if (! function_exists('merchant_program_badge')) {
    function merchant_program_badge(?string $tier, ?int $benefitPercent = null): string
    {
        $meta = \App\Services\Card\MerchantProgram::tierMeta($tier);
        $tone = (string) ($meta['tone'] ?? 'navy');
        $styles = [
            'navy'     => 'background:linear-gradient(135deg,#0B30E6,#07176E);color:#fff;',
            'silver'   => 'background:linear-gradient(135deg,#94A3B8,#64748B);color:#fff;',
            'gold'     => 'background:linear-gradient(135deg,#F59E0B,#B45309);color:#111;',
            'diamond'  => 'background:linear-gradient(135deg,#67E8F9,#0284C7);color:#042F2E;',
            'platinum' => 'background:linear-gradient(135deg,#E2E8F0,#94A3B8);color:#0F172A;',
        ];
        $style = $styles[$tone] ?? $styles['navy'];
        $mark  = merchant_program_mark($tier);
        $label = esc($meta['label'] ?? 'SOLQAM Merchant');
        $pct   = $benefitPercent !== null
            ? ' · ' . (int) $benefitPercent . '% benefit'
            : '';

        return '<span class="badge rounded-pill px-3 py-2" style="' . $style . '"><i class="bi ' . esc($mark['icon']) . ' me-1"></i>' . $label . $pct . '</span>';
    }
}

if (! function_exists('merchant_read_location')) {
    /**
     * Shop pin from the current-location button and/or a Google Maps link.
     *
     * @return array{lat:?float,lng:?float,location_url:?string,error:?string,provided:bool}
     */
    function merchant_read_location($latRaw, $lngRaw, $urlRaw, bool $required = true): array
    {
        $url = trim((string) $urlRaw);
        $lat = is_numeric($latRaw) ? round((float) $latRaw, 7) : null;
        $lng = is_numeric($lngRaw) ? round((float) $lngRaw, 7) : null;
        $empty = [
            'lat'          => null,
            'lng'          => null,
            'location_url' => null,
            'error'        => null,
            'provided'     => false,
        ];
        if ($url !== '') {
            $looksMaps = (bool) preg_match('#^https://#i', $url)
                && preg_match('#(google\.[^/\s]+/maps|maps\.app\.goo\.gl|goo\.gl/maps|maps\.google)#i', $url);
            if (! $looksMaps) {
                $empty['error'] = 'Paste a Google Maps link, or use your current location.';

                return $empty;
            }
            if (strlen($url) > 500) {
                $empty['error'] = 'Location link is too long.';

                return $empty;
            }
            if (preg_match('#@(-?\d{1,3}\.\d+),(-?\d{1,3}\.\d+)#', $url, $m)
                || preg_match('#[?&](?:q|query|ll|destination)=(-?\d{1,3}\.\d+),\s*(-?\d{1,3}\.\d+)#', $url, $m)) {
                if ($lat === null) {
                    $lat = round((float) $m[1], 7);
                }
                if ($lng === null) {
                    $lng = round((float) $m[2], 7);
                }
            }
        }
        $hasPin = $lat !== null && $lng !== null
            && ($lat !== 0.0 || $lng !== 0.0)
            && $lat >= -90 && $lat <= 90
            && $lng >= -180 && $lng <= 180;
        if (($lat !== null || $lng !== null) && ! $hasPin) {
            $empty['error'] = 'Shop location coordinates are not valid.';

            return $empty;
        }
        if (! $hasPin && $url === '') {
            if ($required) {
                $empty['error'] = 'Shop location is required. Use your current location or paste a Google Maps link.';
            }

            return $empty;
        }

        return [
            'lat'          => $hasPin ? $lat : null,
            'lng'          => $hasPin ? $lng : null,
            'location_url' => $url !== '' ? $url : null,
            'error'        => null,
            'provided'     => true,
        ];
    }
}

if (! function_exists('merchant_address_query')) {
    function merchant_address_query(string $address, string $area = '', string $city = '', string $province = ''): string
    {
        $parts = array_filter([
            trim($address),
            trim($area),
            trim($city),
            trim($province),
            'Pakistan',
        ], static fn (string $part): bool => $part !== '');

        return implode(', ', $parts);
    }
}

if (! function_exists('merchant_geocode_address')) {
    /**
     * Pin a Pakistan address. Returns lat, lng, and a Google Maps link.
     * A search link is still returned when the pin service is busy.
     *
     * @return array{lat:?float,lng:?float,location_url:string}
     */
    function merchant_geocode_address(string $address, string $area = '', string $city = '', string $province = ''): array
    {
        $query  = merchant_address_query($address, $area, $city, $province);
        $search = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($query);
        $empty  = ['lat' => null, 'lng' => null, 'location_url' => $search];
        if (strlen(trim($address)) < 8) {
            return $empty;
        }

        $clean = trim((string) preg_replace('/\bnear\b.*$/i', '', $address));
        $clean = trim($clean, " ,.");
        $tries = [];
        foreach ([
            $query,
            merchant_address_query($clean, $area, $city, $province),
            merchant_address_query('', $area, $city, $province),
            merchant_address_query('', '', $city, $province),
        ] as $try) {
            $try = trim($try);
            if ($try !== '' && $try !== 'Pakistan' && ! in_array($try, $tries, true)) {
                $tries[] = $try;
            }
        }

        foreach ($tries as $i => $try) {
            if ($i > 0) {
                usleep(1100000);
            }
            $hit = merchant_nominatim_point($try);
            if ($hit === null) {
                continue;
            }

            return [
                'lat'          => $hit['lat'],
                'lng'          => $hit['lng'],
                'location_url' => $search,
            ];
        }

        return $empty;
    }
}

if (! function_exists('merchant_nominatim_point')) {
    /** @return array{lat:float,lng:float}|null */
    function merchant_nominatim_point(string $query): ?array
    {
        if (! function_exists('curl_init') || trim($query) === '') {
            return null;
        }
        $endpoint = 'https://nominatim.openstreetmap.org/search?' . http_build_query([
            'format'       => 'jsonv2',
            'limit'        => 1,
            'countrycodes' => 'pk',
            'q'            => $query,
        ]);
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_HTTPHEADER     => [
                'User-Agent: SolqamMarketplace/1.0 (merchant shop location)',
                'Accept: application/json',
            ],
        ]);
        $body = curl_exec($ch);
        curl_close($ch);
        if (! is_string($body) || $body === '') {
            return null;
        }
        $rows = json_decode($body, true);
        if (! is_array($rows) || ! isset($rows[0]['lat'], $rows[0]['lon'])) {
            return null;
        }
        $lat = round((float) $rows[0]['lat'], 6);
        $lng = round((float) $rows[0]['lon'], 6);
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || ($lat === 0.0 && $lng === 0.0)) {
            return null;
        }

        return ['lat' => $lat, 'lng' => $lng];
    }
}

if (! function_exists('merchant_location_for_shop')) {
    /**
     * Keep a pin or Maps link the merchant already set.
     * Otherwise pin the complete address and fill the Maps URL.
     *
     * @return array{lat:?float,lng:?float,location_url:?string,error:?string,provided:bool}
     */
    function merchant_location_for_shop($latRaw, $lngRaw, $urlRaw, string $address, string $area = '', string $city = '', string $province = '', bool $required = true): array
    {
        $location = merchant_read_location($latRaw, $lngRaw, $urlRaw, false);
        if ($location['error']) {
            return $location;
        }
        $hasPin = $location['lat'] !== null && $location['lng'] !== null;
        $hasUrl = trim((string) ($location['location_url'] ?? '')) !== '';
        if ($hasPin) {
            if (! $hasUrl) {
                $location['location_url'] = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($location['lat'] . ',' . $location['lng']);
            }
            $location['provided'] = true;

            return $location;
        }
        if (strlen(trim($address)) < 8) {
            if ($required && ! $hasUrl) {
                $location['error'] = 'Enter the complete shop address. The map pin and link are filled from that address.';
            }
            $location['provided'] = $hasUrl;

            return $location;
        }
        $found = merchant_geocode_address($address, $area, $city, $province);
        if ($found['lat'] !== null && $found['lng'] !== null) {
            $location['lat'] = $found['lat'];
            $location['lng'] = $found['lng'];
        }
        if (! $hasUrl) {
            $location['location_url'] = $found['location_url'];
        }
        $location['error']    = null;
        $location['provided'] = true;

        return $location;
    }
}

if (! function_exists('merchant_maps_url')) {
    function merchant_maps_url(array $shop): string
    {
        $saved = trim((string) ($shop['location_url'] ?? ''));
        if ($saved !== '' && preg_match('#^https://#i', $saved)) {
            return $saved;
        }
        $lat = (float) ($shop['lat'] ?? 0);
        $lng = (float) ($shop['lng'] ?? 0);
        if ($lat !== 0.0 || $lng !== 0.0) {
            return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($lat . ',' . $lng);
        }
        $q = trim(implode(', ', array_filter([
            (string) ($shop['shop_name'] ?? ''),
            (string) ($shop['address'] ?? ''),
            (string) ($shop['area'] ?? ''),
            (string) ($shop['city'] ?? ''),
            (string) ($shop['province'] ?? ''),
            'Pakistan',
        ])));

        return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($q !== '' ? $q : 'Pakistan');
    }
}

if (! function_exists('merchant_shop_photos')) {
    /** @return list<string> */
    function merchant_shop_photos(?array $shop): array
    {
        if (! $shop) {
            return [];
        }
        $paths = [];
        $raw   = $shop['shop_gallery'] ?? '';
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                foreach ($decoded as $path) {
                    $path = trim((string) $path);
                    if ($path !== '' && preg_match('#^uploads/dukandar/[A-Za-z0-9._-]+$#', $path)) {
                        $paths[] = $path;
                    }
                }
            }
        }
        foreach (['shop_image', 'shop_image_in'] as $key) {
            $path = trim((string) ($shop[$key] ?? ''));
            if ($path !== '' && ! in_array($path, $paths, true) && preg_match('#^uploads/dukandar/[A-Za-z0-9._/-]+$#', $path)) {
                $paths[] = $path;
            }
        }

        return array_values(array_unique($paths));
    }
}

if (! function_exists('merchant_save_shop_gallery')) {
    /**
     * Keep existing shop photos, drop the ones marked for removal, and add new gallery files.
     *
     * @return array{shop_gallery:string,shop_image:?string,shop_image_in:?string}
     */
    function merchant_save_shop_gallery($request, ?array $existing = null): array
    {
        $keep = $existing ? merchant_shop_photos($existing) : [];
        $remove = array_map('strval', (array) $request->getPost('remove_shop_photo'));
        $keep = array_values(array_filter($keep, static fn ($path) => ! in_array($path, $remove, true)));

        $files = $request->getFileMultiple('shop_gallery');
        if (! is_array($files)) {
            $one = $request->getFile('shop_gallery');
            $files = $one ? [$one] : [];
        }
        $incoming = [];
        foreach ($files as $img) {
            if (! $img || $img->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if (! $img->isValid() || $img->hasMoved()) {
                throw new \RuntimeException('A shop photo could not be uploaded.');
            }
            if ($img->getSize() > 4 * 1024 * 1024) {
                throw new \RuntimeException('Each shop photo must be under 4 MB.');
            }
            $ext  = strtolower((string) $img->getExtension());
            $mime = strtolower((string) $img->getMimeType());
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)
                || ! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                throw new \RuntimeException('Shop photos must be JPG, PNG or WEBP.');
            }
            $incoming[] = $img;
        }
        if (count($keep) + count($incoming) > 8) {
            throw new \RuntimeException('You can add up to 8 shop photos.');
        }
        $dir = FCPATH . 'uploads/dukandar';
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        foreach ($incoming as $img) {
            $name = 'shop_' . $img->getRandomName();
            $img->move($dir, $name);
            $keep[] = 'uploads/dukandar/' . $name;
        }
        $keep = array_values(array_unique($keep));

        return [
            'shop_gallery'  => json_encode($keep, JSON_UNESCAPED_SLASHES),
            'shop_image'    => $keep[0] ?? null,
            'shop_image_in' => $keep[1] ?? null,
        ];
    }
}

if (! function_exists('merchant_unpaid_with_pending')) {
    /** Unpaid still includes money already sent with a screenshot until Admin approves it. */
    function merchant_unpaid_with_pending(float $stillToSend, float $waitingAdmin): float
    {
        return round(max(0, $stillToSend) + max(0, $waitingAdmin), 2);
    }
}

if (! function_exists('merchant_pending_approval_note')) {
    function merchant_pending_approval_note(float $waitingAdmin, float $stillToSend = 0): string
    {
        if ($waitingAdmin <= 0) {
            return '';
        }
        $html = '<div class="small text-warning">Is mein Rs. ' . number_format($waitingAdmin, 0) . ' pending hai. Admin approve karega, phir release karega.</div>';
        if ($stillToSend > 0) {
            $html .= '<div class="small text-muted">Abhi bhejna Rs. ' . number_format($stillToSend, 0) . '</div>';
        }

        return $html;
    }
}

if (! function_exists('merchant_status_badge')) {
    function merchant_status_badge(string $status): string
    {
        $map = [
            'pending_payment' => ['Awaiting pay', 'warning'],
            'processing'      => ['Pending · Admin approve, then release', 'warning'],
            'released'        => ['Released', 'success'],
            'rejected'        => ['Rejected', 'danger'],
            'pending'         => ['Pending review', 'warning'],
            'approved'        => ['Approved', 'success'],
            'suspended'       => ['Suspended', 'danger'],
        ];
        $row = $map[$status] ?? [ucfirst(str_replace('_', ' ', $status)), 'secondary'];

        return '<span class="badge rounded-pill text-bg-' . $row[1] . '">' . esc($row[0]) . '</span>';
    }
}

if (! function_exists('merchant_occupancy_label')) {
    function merchant_occupancy_label(?string $type): string
    {
        $v = strtolower(trim((string) $type));
        if ($v === 'owner' || $v === 'owned') {
            return 'Owner';
        }
        if ($v === 'rent' || $v === 'rented' || $v === 'rental' || $v === 'tenant') {
            return 'Rent';
        }

        return $type ? ucfirst($type) : '—';
    }
}

if (! function_exists('merchant_business_years')) {
    function merchant_business_years(): array
    {
        $years = [];
        $now   = (int) date('Y');
        for ($y = $now; $y >= 1950; $y--) {
            $years[] = $y;
        }

        return $years;
    }
}

if (! function_exists('customer_max_line_qty')) {
    /** Customer may place only this many units per product. Staff can raise qty after the confirmation call. */
    function customer_max_line_qty(): int
    {
        return 1;
    }
}

if (! function_exists('clamp_customer_line_qty')) {
    function clamp_customer_line_qty(int $qty): int
    {
        if ($qty <= 0) {
            return 0;
        }

        return min($qty, customer_max_line_qty());
    }
}
