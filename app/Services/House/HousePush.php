<?php

namespace App\Services\House;

use Throwable;

/**
 * Sends store rows to the inventory house. The house never calls this server to collect them.
 */
class HousePush
{
    private static bool $muted = false;

    public static function mute(): void
    {
        self::$muted = true;
    }

    public static function unmute(): void
    {
        self::$muted = false;
    }

    public static function sync(string $table, int $id): void
    {
        if (self::$muted || $id < 1 || self::url() === '') {
            return;
        }
        $db = db_connect();
        if ($table === 'order_items') {
            $row = $db->table('order_items')->select('order_id')->where('id', $id)->get()->getRowArray();
            self::sync('orders', (int) ($row['order_id'] ?? 0));

            return;
        }

        $payload = match ($table) {
            'products'          => ['kind' => 'product', 'row' => self::product($id)],
            'orders'            => ['kind' => 'order', 'row' => self::order($id), 'items' => self::items($id)],
            'users'             => ['kind' => 'user', 'row' => self::user($id)],
            'seller_profiles'   => ['kind' => 'seller', 'row' => self::seller($id)],
            'dukandar_profiles' => ['kind' => 'dukandar', 'row' => self::dukandar($id)],
            'returns_refunds'   => ['kind' => 'return', 'row' => self::returnRow($id)],
            default             => null,
        };
        if ($payload === null || ($payload['row'] ?? null) === null) {
            return;
        }
        self::post($payload);
    }

    public static function all(): array
    {
        $payload = [
            'kind'      => 'books',
            'products'  => self::listProducts(),
            'users'     => self::listUsers(),
            'sellers'   => self::listSellers(),
            'dukandars' => self::listDukandars(),
            'orders'    => self::listOrders(),
            'items'     => self::listItems(),
            'returns'   => self::listReturns(),
        ];
        self::post($payload, 90);

        return [
            'products'  => count($payload['products']),
            'users'     => count($payload['users']),
            'orders'    => count($payload['orders']),
            'sellers'   => count($payload['sellers']),
            'dukandars' => count($payload['dukandars']),
        ];
    }

    private static function post(array $payload, int $timeout = 8): void
    {
        $url = self::url();
        $key = trim((string) env('house.key'));
        if ($url === '' || $key === '') {
            return;
        }
        try {
            $ch = curl_init($url . '/house/inbox');
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($payload),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_HTTPHEADER     => [
                    'Accept: application/json',
                    'Content-Type: application/json',
                    'X-House-Key: ' . $key,
                ],
            ]);
            curl_exec($ch);
            curl_close($ch);
        } catch (Throwable $e) {
            log_message('error', 'House push failed: ' . $e->getMessage());
        }
    }

    private static function url(): string
    {
        return rtrim(trim((string) env('inventory.url')), '/');
    }

    private static function product(int $id): ?array
    {
        foreach (self::listProducts() as $row) {
            if ((int) $row['id'] === $id) {
                return $row;
            }
        }

        return null;
    }

    private static function listProducts(): array
    {
        $cost = self::has('products', 'product_cost') ? 'p.product_cost' : '0 AS product_cost';

        return self::rows(
            "SELECT p.id, p.sku, p.name, p.price, {$cost}, p.stock, p.status, p.seller_id,
                    c.name AS category_name, s.store_name
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             LEFT JOIN seller_profiles s ON s.user_id = p.seller_id
             WHERE p.deleted_at IS NULL"
        );
    }

    private static function order(int $id): ?array
    {
        $rows = self::rows(
            "SELECT o.id, o.order_number, o.user_id, o.total_amount, o.shipping_amount, o.final_payable,
                    o.status, o.tracking_number, o.courier, o.notes, o.created_at,
                    a.city, a.street_address, a.province
             FROM orders o
             LEFT JOIN addresses a ON a.id = o.address_id
             WHERE o.id = " . $id
        );

        return $rows[0] ?? null;
    }

    private static function listOrders(): array
    {
        return self::rows(
            "SELECT o.id, o.order_number, o.user_id, o.total_amount, o.shipping_amount, o.final_payable,
                    o.status, o.tracking_number, o.courier, o.notes, o.created_at,
                    a.city, a.street_address, a.province
             FROM orders o
             LEFT JOIN addresses a ON a.id = o.address_id
             ORDER BY o.id"
        );
    }

    private static function items(int $orderId): array
    {
        return self::rows(
            'SELECT id, order_id, product_id, price, quantity, subtotal FROM order_items WHERE order_id = ' . $orderId
        );
    }

    private static function listItems(): array
    {
        return self::rows('SELECT id, order_id, product_id, price, quantity, subtotal FROM order_items ORDER BY id');
    }

    private static function user(int $id): ?array
    {
        $rows = self::rows(
            "SELECT id, name, email, phone, role, status, city, province, created_at
             FROM users WHERE id = {$id} AND deleted_at IS NULL"
        );

        return $rows[0] ?? null;
    }

    private static function listUsers(): array
    {
        return self::rows(
            "SELECT id, name, email, phone, role, status, city, province, created_at
             FROM users WHERE deleted_at IS NULL ORDER BY id"
        );
    }

    private static function seller(int $id): ?array
    {
        $rows = self::rows(
            "SELECT s.store_name, s.city, s.business_address, s.approval_status, u.email, u.phone
             FROM seller_profiles s JOIN users u ON u.id = s.user_id WHERE s.id = {$id}"
        );

        return $rows[0] ?? null;
    }

    private static function listSellers(): array
    {
        return self::rows(
            "SELECT s.store_name, s.city, s.business_address, s.approval_status, u.email, u.phone
             FROM seller_profiles s JOIN users u ON u.id = s.user_id"
        );
    }

    private static function dukandar(int $id): ?array
    {
        $rows = self::rows(
            "SELECT shop_name, owner_name, phone, email, city, address, category, approval_status
             FROM dukandar_profiles WHERE id = {$id}"
        );

        return $rows[0] ?? null;
    }

    private static function listDukandars(): array
    {
        return self::rows(
            'SELECT shop_name, owner_name, phone, email, city, address, category, approval_status FROM dukandar_profiles'
        );
    }

    private static function returnRow(int $id): ?array
    {
        $rows = self::rows(
            "SELECT order_id, reason, customer_note, status, processed_at, created_at
             FROM returns_refunds WHERE id = {$id}"
        );

        return $rows[0] ?? null;
    }

    private static function listReturns(): array
    {
        return self::rows(
            'SELECT order_id, reason, customer_note, status, processed_at, created_at FROM returns_refunds ORDER BY id'
        );
    }

    private static function has(string $table, string $field): bool
    {
        try {
            return in_array($field, db_connect()->getFieldNames($table), true);
        } catch (Throwable $e) {
            return false;
        }
    }

    private static function rows(string $sql): array
    {
        try {
            $result = db_connect()->query($sql);

            return $result ? $result->getResultArray() : [];
        } catch (Throwable $e) {
            return [];
        }
    }
}
