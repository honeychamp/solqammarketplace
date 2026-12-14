<?php

namespace App\Models;

use CodeIgniter\Model;

class DukandarProfileModel extends Model
{
    use \App\Models\Concerns\NotifiesHouse;
    protected $table         = 'dukandar_profiles';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $protectFields = true;
    protected $allowedFields = [
        'user_id',
        'owner_name',
        'shop_name',
        'phone',
        'email',
        'city',
        'province',
        'whatsapp',
        'opening_hours',
        'merchant_code',
        'area',
        'address',
        'category',
        'category_code',
        'shop_image',
        'shop_image_in',
        'shop_gallery',
        'occupancy_type',
        'business_year',
        'lat',
        'lng',
        'location_url',
        'program_tier',
        'benefit_percent',
        'mbf_balance',
        'mbf_pending',
        'marketing_balance',
        'marketing_pending',
        'net_turnover_balance',
        'approval_status',
        'payment_blocked',
        'payment_blocked_at',
        'payment_block_reason',
        'rejection_reason',
        'accepts_card',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowCallbacks = true;
    protected $afterInsert    = ['pushHouse'];
    protected $afterUpdate    = ['pushHouse'];

    public function getByUserId(int $userId): ?array
    {
        if ($userId < 1) {
            return null;
        }

        return $this->where('user_id', $userId)->first();
    }

    public function publicDirectory(array $filters = []): array
    {
        $builder = $this->where('approval_status', 'approved')
            ->where('accepts_card', 1)
            ->where('payment_blocked', 0);
        $q       = trim((string) ($filters['q'] ?? ''));
        $city    = trim((string) ($filters['city'] ?? ''));
        $cat     = trim((string) ($filters['category'] ?? ''));
        $tier    = trim((string) ($filters['program_tier'] ?? ''));
        if ($q !== '') {
            $builder->groupStart()
                ->like('shop_name', $q)
                ->orLike('owner_name', $q)
                ->orLike('area', $q)
                ->orLike('address', $q)
                ->orLike('city', $q)
                ->orLike('phone', $q)
                ->orLike('whatsapp', $q)
                ->orLike('merchant_code', $q)
                ->orLike('category', $q)
                ->orLike('province', $q)
                ->groupEnd();
        }
        if ($city !== '') {
            $builder->like('city', $city);
        }
        if ($cat !== '') {
            $builder->groupStart()
                ->where('category', $cat)
                ->orWhere('category_code', $cat)
                ->groupEnd();
        }
        if ($tier !== '') {
            $builder->where('program_tier', \App\Services\Card\MerchantProgram::normalizeTier($tier));
        }

        $rows = $builder->orderBy('shop_name', 'ASC')->findAll(300);
        $lat  = isset($filters['lat']) ? (float) $filters['lat'] : 0.0;
        $lng  = isset($filters['lng']) ? (float) $filters['lng'] : 0.0;
        $nearCity = strtolower(trim((string) ($filters['near_city'] ?? '')));
        foreach ($rows as &$row) {
            $shopCity = strtolower(trim((string) ($row['city'] ?? '')));
            $row['near_city'] = $nearCity !== '' && $shopCity !== ''
                && ($shopCity === $nearCity || str_contains($shopCity, $nearCity) || str_contains($nearCity, $shopCity));
            $slat = (float) ($row['lat'] ?? 0);
            $slng = (float) ($row['lng'] ?? 0);
            if ($lat === 0.0 && $lng === 0.0) {
                $row['distance_km'] = null;
                continue;
            }
            if ($slat === 0.0 && $slng === 0.0) {
                $row['distance_km'] = null;
                continue;
            }
            $row['distance_km'] = round(self::haversineKm($lat, $lng, $slat, $slng), 1);
        }
        unset($row);
        if ($lat === 0.0 && $lng === 0.0 && $nearCity === '') {
            return $rows;
        }
        usort($rows, static function ($a, $b) {
            $da = $a['distance_km'];
            $db = $b['distance_km'];
            if ($da !== null || $db !== null) {
                if ($da === null) {
                    return 1;
                }
                if ($db === null) {
                    return -1;
                }
                if ($da !== $db) {
                    return $da <=> $db;
                }
            }
            $na = ! empty($a['near_city']);
            $nb = ! empty($b['near_city']);
            if ($na !== $nb) {
                return $na ? -1 : 1;
            }

            return strcmp((string) $a['shop_name'], (string) $b['shop_name']);
        });

        return $rows;
    }

    protected static function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r    = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a    = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
