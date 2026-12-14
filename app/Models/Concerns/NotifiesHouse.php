<?php

namespace App\Models\Concerns;

use App\Services\House\HousePush;

trait NotifiesHouse
{
    protected function pushHouse(array $data)
    {
        try {
            $ids = $data['id'] ?? [];
            if (! is_array($ids)) {
                $ids = [$ids];
            }
            foreach ($ids as $id) {
                HousePush::sync((string) $this->table, (int) $id);
            }
        } catch (\Throwable $e) {
            log_message('error', 'House push failed: ' . $e->getMessage());
        }

        return $data;
    }
}
