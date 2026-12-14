<?php

namespace App\Controllers\House;

use App\Controllers\BaseController;
use App\Services\Order\OrderService;

/**
 * Private bridge for the inventory house on its own hosting.
 * Header X-House-Key must match house.key. Passwords are never included.
 */
class BooksController extends BaseController
{
    public function index()
    {
        if ($deny = $this->refuse()) {
            return $deny;
        }

        $db = db_connect();
        $cost = $this->has($db, 'products', 'product_cost') ? 'p.product_cost' : '0 AS product_cost';

        return $this->response->setJSON([
            'status'    => 'success',
            'products'  => $this->rows(
                "SELECT p.id, p.sku, p.name, p.price, {$cost}, p.stock, p.status, p.seller_id,
                        c.name AS category_name, s.store_name
                 FROM products p
                 LEFT JOIN categories c ON c.id = p.category_id
                 LEFT JOIN seller_profiles s ON s.user_id = p.seller_id
                 WHERE p.deleted_at IS NULL
                 ORDER BY p.id"
            ),
            'users'     => $this->rows(
                "SELECT id, name, email, phone, role, status, city, province, created_at
                 FROM users WHERE deleted_at IS NULL ORDER BY id"
            ),
            'sellers'   => $this->rows(
                "SELECT s.store_name, s.city, s.business_address, s.approval_status, u.email, u.phone
                 FROM seller_profiles s JOIN users u ON u.id = s.user_id"
            ),
            'dukandars' => $this->rows(
                "SELECT shop_name, owner_name, phone, email, city, address, category, approval_status
                 FROM dukandar_profiles"
            ),
            'orders'    => $this->rows(
                "SELECT o.id, o.order_number, o.user_id, o.total_amount, o.shipping_amount, o.final_payable,
                        o.status, o.tracking_number, o.courier, o.notes, o.created_at,
                        a.city, a.street_address, a.province
                 FROM orders o
                 LEFT JOIN addresses a ON a.id = o.address_id
                 ORDER BY o.id"
            ),
            'items'     => $this->rows(
                "SELECT order_id, product_id, price, quantity, subtotal FROM order_items ORDER BY id"
            ),
            'returns'   => $this->rows(
                "SELECT order_id, reason, customer_note, status, processed_at, created_at FROM returns_refunds ORDER BY id"
            ),
        ]);
    }

    public function apply()
    {
        if ($deny = $this->refuse()) {
            return $deny;
        }
        $body = $this->request->getJSON(true) ?? [];
        $row  = $body['row'] ?? null;
        if (($body['kind'] ?? '') !== 'product' || ! is_array($row)) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => 'Product row is required.',
            ]);
        }
        $id = (int) ($row['id'] ?? 0);
        if ($id < 1) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => 'Product id is required.',
            ]);
        }
        $data = [
            'name'   => mb_substr((string) ($row['name'] ?? ''), 0, 255),
            'price'  => (float) ($row['sale_price'] ?? $row['price'] ?? 0),
            'stock'  => (int) ($row['stock_qty'] ?? $row['stock'] ?? 0),
            'status' => (($row['status'] ?? 'active') === 'active') ? 'active' : 'inactive',
        ];
        if (! empty($row['sku'])) {
            $data['sku'] = mb_substr((string) $row['sku'], 0, 100);
        }
        \App\Services\House\HousePush::mute();
        try {
            db_connect()->table('products')->where('id', $id)->update($data);
        } finally {
            \App\Services\House\HousePush::unmute();
        }

        return $this->response->setJSON(['status' => 'success']);
    }

    public function orderStatus()
    {
        if ($deny = $this->refuse()) {
            return $deny;
        }

        $map = [
            'pending'    => 'placed',
            'confirmed'  => 'confirmed',
            'packing'    => 'confirmed',
            'packed'     => 'confirmed',
            'ready'      => 'confirmed',
            'dispatched' => 'shipped',
            'in_transit' => 'shipped',
            'delivered'  => 'delivered',
            'returned'   => 'returned',
            'cancelled'  => 'cancelled',
            'backorder'  => 'placed',
        ];
        $id     = (int) $this->request->getPost('id');
        $status = $map[(string) $this->request->getPost('status')] ?? '';
        if ($id < 1 || $status === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => 'Order and status are required.',
            ]);
        }

        try {
            (new OrderService())->updateOrderStatus($id, $status, 'Updated from the inventory house');
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ]);
        }

        return $this->response->setJSON(['status' => 'success']);
    }

    private function refuse()
    {
        $key  = trim((string) env('house.key'));
        $sent = trim($this->request->getHeaderLine('X-House-Key'));
        if ($key === '' || $sent === '' || ! hash_equals($key, $sent)) {
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => 'House key refused.',
            ]);
        }

        return null;
    }

    private function has($db, string $table, string $field): bool
    {
        try {
            return in_array($field, $db->getFieldNames($table), true);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** @return list<array<string, mixed>> */
    private function rows(string $sql): array
    {
        try {
            $result = db_connect()->query($sql);
            if ($result === false) {
                return [];
            }

            return $result->getResultArray();
        } catch (\Throwable $e) {
            return [];
        }
    }
}
