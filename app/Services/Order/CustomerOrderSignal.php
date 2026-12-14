<?php

namespace App\Services\Order;

use Config\Database;

/**
 * Marks marketplace orders as new, repeat, or duplicate, and stores a red/green flag on the phone.
 * A red flag cancels still-open orders and blocks the next checkout from that number.
 */
class CustomerOrderSignal
{
    /** @var list<string> */
    private const OPEN = ['placed', 'confirmed'];

    public static function ensure(): void
    {
        static $ready = false;
        if ($ready) {
            return;
        }
        $ready = true;
        $marker = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'schema_heal_customer_flags';
        $db = Database::connect();
        if (is_file($marker) && $db->tableExists('customer_phone_flags')) {
            return;
        }
        if (! $db->tableExists('customer_phone_flags')) {
            $forge = Database::forge();
            $forge->addField([
                'phone'      => ['type' => 'VARCHAR', 'constraint' => 15],
                'flag'       => ['type' => 'VARCHAR', 'constraint' => 8, 'default' => 'green'],
                'note'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'set_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('phone', true);
            $forge->createTable('customer_phone_flags', true);
        }
        $dir = dirname($marker);
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        @file_put_contents($marker, (string) time());
    }

    /**
     * Counts for the admin or one seller's orders.
     *
     * @return array{new:int,repeat:int,duplicate:int,red:int}
     */
    public static function tallyOrders(?int $sellerId = null): array
    {
        $empty = ['new' => 0, 'repeat' => 0, 'duplicate' => 0, 'red' => 0];
        try {
            self::ensure();
            $db = Database::connect();
            $builder = $db->table('orders o');
            $builder->select("o.id, o.user_id, o.status, COALESCE(NULLIF(TRIM(a.phone), ''), NULLIF(TRIM(u.phone), '')) AS customer_phone", false);
            $builder->join('users u', 'u.id = o.user_id', 'left');
            $builder->join('addresses a', 'a.id = o.address_id', 'left');
            $builder->where('o.status !=', 'cancelled');
            if ($sellerId !== null && $sellerId > 0) {
                $builder->where(
                    'o.id IN (SELECT order_id FROM order_items WHERE seller_id = ' . (int) $sellerId . ')',
                    null,
                    false
                );
            }
            $rows = self::attachOrders($builder->get()->getResultArray());
        } catch (\Throwable $e) {
            return $empty;
        }

        $seenRed = [];
        foreach ($rows as $row) {
            $signal = (string) ($row['order_signal'] ?? 'new');
            if (isset($empty[$signal])) {
                $empty[$signal]++;
            }
            $phone = (string) ($row['flag_phone'] ?? '');
            if ($phone !== '' && ($row['phone_flag'] ?? '') === 'red') {
                $seenRed[$phone] = true;
            }
        }
        $empty['red'] = count($seenRed);

        return $empty;
    }

    public static function blocked(?string $phone): bool
    {
        $phone = pk_store_phone($phone);
        if ($phone === '') {
            return false;
        }
        try {
            self::ensure();
            $row = Database::connect()->table('customer_phone_flags')->where('phone', $phone)->get()->getRowArray();
        } catch (\Throwable $e) {
            return false;
        }

        return ($row['flag'] ?? '') === 'red';
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public static function attachOrders(array $rows): array
    {
        if ($rows === []) {
            return $rows;
        }
        self::ensure();
        $phones = [];
        $userIds = [];
        foreach ($rows as $row) {
            $phone = self::rowPhone($row);
            if ($phone !== '') {
                $phones[$phone] = true;
            }
            $uid = self::rowUser($row);
            if ($uid > 0) {
                $userIds[$uid] = true;
            }
        }
        $grouped = self::groupOrders(array_keys($phones), array_keys($userIds));
        $flags = self::flagMap(array_keys($phones));
        foreach ($rows as &$row) {
            $phone = self::rowPhone($row);
            $uid = self::rowUser($row);
            $list = $phone !== '' ? ($grouped[$phone] ?? []) : ($grouped['user:' . $uid] ?? []);
            $id = (int) ($row['id'] ?? $row['order_id'] ?? 0);
            $row['order_signal'] = self::signal($id, $list);
            $row['order_count'] = count($list);
            $row['phone_flag'] = $flags[$phone] ?? '';
            $row['flag_phone'] = $phone;
            $row['visit_mark'] = false;
        }
        unset($row);

        return $rows;
    }

    /**
     * Merchant scan ledger: first visit is new, another visit is a returning customer.
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public static function attachVisits(array $rows): array
    {
        if ($rows === []) {
            return $rows;
        }
        self::ensure();
        $phones = [];
        foreach ($rows as $row) {
            $phone = pk_store_phone($row['customer_phone'] ?? '');
            if ($phone !== '') {
                $phones[$phone] = true;
            }
        }
        $flags = self::flagMap(array_keys($phones));
        foreach ($rows as &$row) {
            $visits = (int) ($row['visits'] ?? 0);
            $phone = pk_store_phone($row['customer_phone'] ?? '');
            $row['order_signal'] = $visits > 1 ? 'repeat' : 'new';
            $row['order_count'] = $visits;
            $row['phone_flag'] = $flags[$phone] ?? '';
            $row['flag_phone'] = $phone;
            $row['visit_mark'] = true;
        }
        unset($row);

        return $rows;
    }

    /**
     * @return array{phone:string,cancelled:int}
     */
    public static function setFlag(string $phone, string $flag, int $adminId): array
    {
        self::ensure();
        $phone = pk_store_phone($phone);
        if ($phone === '' || ! in_array($flag, ['red', 'green'], true)) {
            throw new \RuntimeException('A valid mobile number and flag are required.');
        }
        $db = Database::connect();
        $now = date('Y-m-d H:i:s');
        $existing = $db->table('customer_phone_flags')->where('phone', $phone)->get()->getRowArray();
        $payload = [
            'flag'       => $flag,
            'note'       => $flag === 'red' ? 'Blocked from new orders' : 'Allowed to order',
            'set_by'     => $adminId > 0 ? $adminId : null,
            'updated_at' => $now,
        ];
        if ($existing) {
            $db->table('customer_phone_flags')->where('phone', $phone)->update($payload);
        } else {
            $db->table('customer_phone_flags')->insert($payload + ['phone' => $phone]);
        }

        $cancelled = 0;
        if ($flag === 'red') {
            $orders = new OrderService();
            foreach (self::groupOrders([$phone], [])[$phone] ?? [] as $order) {
                if (! in_array((string) ($order['status'] ?? ''), self::OPEN, true)) {
                    continue;
                }
                try {
                    $orders->updateOrderStatus((int) $order['id'], 'cancelled', 'Red flag — this number is blocked');
                    $cancelled++;
                } catch (\Throwable $e) {
                    log_message('error', 'Red flag cancel ' . ($order['id'] ?? '') . ': ' . $e->getMessage());
                }
            }
        }

        return ['phone' => $phone, 'cancelled' => $cancelled];
    }

    /**
     * @param list<array<string, mixed>> $orders
     */
    private static function signal(int $orderId, array $orders): string
    {
        $earlier = 0;
        $otherOpen = 0;
        foreach ($orders as $order) {
            $id = (int) ($order['id'] ?? 0);
            if ($id === $orderId) {
                continue;
            }
            if ($id < $orderId || $orderId === 0) {
                $earlier++;
            }
            if (in_array((string) ($order['status'] ?? ''), self::OPEN, true)) {
                $otherOpen++;
            }
        }
        if ($otherOpen > 0) {
            return 'duplicate';
        }
        if ($earlier > 0) {
            return 'repeat';
        }

        return 'new';
    }

    /**
     * @param list<string> $phones
     * @param list<int> $userIds
     * @return array<string, list<array<string, mixed>>>
     */
    private static function groupOrders(array $phones, array $userIds): array
    {
        $rows = self::loadOrders($phones, $userIds);
        $grouped = [];
        foreach ($rows as $row) {
            $phone = pk_store_phone($row['phone'] ?? '');
            $keys = [];
            if ($phone !== '') {
                $keys[] = $phone;
            }
            $uid = (int) ($row['user_id'] ?? 0);
            if ($uid > 0) {
                $keys[] = 'user:' . $uid;
            }
            foreach ($keys as $key) {
                $grouped[$key][(int) $row['id']] = $row;
            }
        }
        foreach ($grouped as $key => $set) {
            $grouped[$key] = array_values($set);
        }

        return $grouped;
    }

    /**
     * @param list<string> $phones
     * @param list<int> $userIds
     * @return list<array<string, mixed>>
     */
    private static function loadOrders(array $phones, array $userIds): array
    {
        if ($phones === [] && $userIds === []) {
            return [];
        }
        $db = Database::connect();
        $builder = $db->table('orders o');
        $builder->select("o.id, o.user_id, o.status, COALESCE(NULLIF(TRIM(a.phone), ''), NULLIF(TRIM(u.phone), '')) AS phone", false);
        $builder->join('users u', 'u.id = o.user_id', 'left');
        $builder->join('addresses a', 'a.id = o.address_id', 'left');
        $builder->where('o.status !=', 'cancelled');
        $builder->groupStart();
        $opened = false;
        if ($userIds !== []) {
            $builder->whereIn('o.user_id', $userIds);
            $opened = true;
        }
        foreach ($phones as $phone) {
            $ten = substr(pk_store_phone($phone), -10);
            if ($ten === '') {
                continue;
            }
            if ($opened) {
                $builder->orLike('a.phone', $ten, 'before');
            } else {
                $builder->like('a.phone', $ten, 'before');
                $opened = true;
            }
            $builder->orLike('u.phone', $ten, 'before');
        }
        $builder->groupEnd();
        if (! $opened) {
            return [];
        }

        return $builder->get()->getResultArray();
    }

    /**
     * @param list<string> $phones
     * @return array<string, string>
     */
    private static function flagMap(array $phones): array
    {
        $phones = array_values(array_filter($phones));
        if ($phones === []) {
            return [];
        }
        try {
            $rows = Database::connect()->table('customer_phone_flags')->whereIn('phone', $phones)->get()->getResultArray();
        } catch (\Throwable $e) {
            return [];
        }
        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['phone']] = (string) ($row['flag'] ?? '');
        }

        return $map;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function rowPhone(array $row): string
    {
        return pk_store_phone((string) ($row['customer_phone'] ?? $row['recipient_phone'] ?? $row['phone'] ?? ''));
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function rowUser(array $row): int
    {
        return (int) ($row['customer_id'] ?? $row['user_id'] ?? 0);
    }
}
