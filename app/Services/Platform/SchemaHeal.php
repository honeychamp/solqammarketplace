<?php

namespace App\Services\Platform;

/**
 * Adds missing marketplace columns on live DBs that were imported
 * from an older schema (checkout / inbound / cashback).
 */
class SchemaHeal
{
    public const VERSION = 30;

    /** Bump this when Pakistan geo seed grows so live DBs re-sync. */
    public const GEO_PACK = 'pk2';

    /**
     * Solqam Card + dukandar tables. Safe on HTTP — runs once, then a cache marker.
     */
    public static function ensureCardNetwork(): void
    {
        $cacheDir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'cache';
        if (! is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }
        $marker  = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_card_network';
        $plastic = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_card_plastic';
        $idfmt   = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_card_idfmt';
        $geo     = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_card_geo';
        $adv     = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_merchant_adv';
        $idv2    = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_idv2';
        $pos     = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_card_pos';
        $fifo    = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_card_fifo';
        $appr    = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_card_adminpay';
        $shopin  = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_shop_in';
        $kyc     = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_user_kyc';
        $tenure  = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_shop_tenure';
        $geoAll  = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_geo_all_pk';
        $program = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_merchant_program_v2';
        $programV3 = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_merchant_program_v3';
        $programV4 = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_merchant_program_v4';
        $programV5 = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_merchant_program_v5';
        $programV6 = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_merchant_program_v6';
        $programV7 = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_merchant_program_v7';
        $shopLoc   = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_shop_location';
        $shopGal   = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_shop_gallery';
        $payHold   = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_payout_hold_release';
        $payPart   = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_payout_partial_release';
        try {
            $db = \Config\Database::connect();
            if (is_file($marker)
                && is_file($plastic)
                && is_file($idfmt)
                && is_file($geo)
                && $db->tableExists('solqam_cards')
                && $db->tableExists('dukandar_profiles')
                && $db->tableExists('dukandar_scans')
                && $db->tableExists('solqam_city_codes')
            ) {
                $forge = \Config\Database::forge();
                if (! is_file($adv)) {
                    self::healMerchantAdvance($db, $forge);
                    @file_put_contents($adv, (string) time());
                }
                if (! is_file($idv2)) {
                    self::healCardIdV2($db, $forge);
                    @file_put_contents($idv2, (string) time());
                }
                if (! is_file($pos)) {
                    self::healCardPos($db, $forge);
                    @file_put_contents($pos, (string) time());
                }
                if (! is_file($fifo)) {
                    self::healCardFifo($db, $forge);
                    @file_put_contents($fifo, (string) time());
                }
                if (! is_file($appr)) {
                    self::healCardAdminPay($db, $forge);
                    @file_put_contents($appr, (string) time());
                }
                if (! is_file($shopin)) {
                    self::healShopInsidePhoto($db, $forge);
                    @file_put_contents($shopin, (string) time());
                }
                if (! is_file($kyc)) {
                    self::healUserKyc($db, $forge);
                    @file_put_contents($kyc, (string) time());
                }
                if (! is_file($tenure)) {
                    self::healShopTenure($db, $forge);
                    @file_put_contents($tenure, (string) time());
                }
                if (! is_file($program)) {
                    self::healMerchantProgram($db, $forge);
                    @file_put_contents($program, (string) time());
                }
                if (! is_file($programV3)) {
                    self::healMerchantProgramCustomerSplit($db, $forge);
                    @file_put_contents($programV3, (string) time());
                }
                if (! is_file($programV4)) {
                    self::healMerchantProgramNetTurnover($db, $forge);
                    @file_put_contents($programV4, (string) time());
                }
                if (! is_file($programV5)) {
                    self::healMerchantProgramAdvance($db, $forge);
                    @file_put_contents($programV5, (string) time());
                }
                if (! is_file($programV6)) {
                    self::healMerchantProgramPlacement($db, $forge);
                    @file_put_contents($programV6, (string) time());
                }
                if (! is_file($programV7)) {
                    self::healMerchantPaymentBlock($db, $forge);
                    @file_put_contents($programV7, (string) time());
                }
                if (! is_file($shopLoc)) {
                    self::healShopLocation($db, $forge);
                    @file_put_contents($shopLoc, (string) time());
                }
                if (! is_file($shopGal)) {
                    self::healShopGallery($db, $forge);
                    @file_put_contents($shopGal, (string) time());
                }
                if (! is_file($payHold)) {
                    self::healPayoutHoldRelease($db, $forge);
                    @file_put_contents($payHold, (string) time());
                }
                if (! is_file($payPart)) {
                    self::healPayoutPartialRelease($db, $forge);
                    @file_put_contents($payPart, (string) time());
                }
                self::healPakistanGeo($db, $geoAll);

                return;
            }
            $forge = \Config\Database::forge();
            self::healCardNetwork($db, $forge);
            self::healCardPlastic($db, $forge);
            self::healCardIdFormat($db);
            self::healCardGeo($db, $forge);
            self::healMerchantAdvance($db, $forge);
            self::healCardIdV2($db, $forge);
            self::healCardPos($db, $forge);
            self::healCardFifo($db, $forge);
            self::healCardAdminPay($db, $forge);
            self::healShopInsidePhoto($db, $forge);
            self::healUserKyc($db, $forge);
            self::healShopTenure($db, $forge);
            self::healMerchantProgram($db, $forge);
            self::healMerchantProgramCustomerSplit($db, $forge);
            self::healMerchantProgramNetTurnover($db, $forge);
            self::healMerchantProgramAdvance($db, $forge);
            self::healMerchantProgramPlacement($db, $forge);
            self::healMerchantPaymentBlock($db, $forge);
            self::healShopLocation($db, $forge);
            self::healShopGallery($db, $forge);
            self::healPayoutHoldRelease($db, $forge);
            self::healPayoutPartialRelease($db, $forge);
            @file_put_contents($marker, (string) time());
            @file_put_contents($plastic, (string) time());
            @file_put_contents($idfmt, (string) time());
            @file_put_contents($geo, (string) time());
            @file_put_contents($adv, (string) time());
            @file_put_contents($idv2, (string) time());
            @file_put_contents($pos, (string) time());
            @file_put_contents($fifo, (string) time());
            @file_put_contents($appr, (string) time());
            @file_put_contents($shopin, (string) time());
            @file_put_contents($kyc, (string) time());
            @file_put_contents($programV3, (string) time());
            @file_put_contents($programV4, (string) time());
            @file_put_contents($programV5, (string) time());
            @file_put_contents($programV6, (string) time());
            @file_put_contents($programV7, (string) time());
            @file_put_contents($tenure, (string) time());
            @file_put_contents($program, (string) time());
            @file_put_contents($shopLoc, (string) time());
            @file_put_contents($shopGal, (string) time());
            @file_put_contents($payHold, (string) time());
            @file_put_contents($payPart, (string) time());
            self::healPakistanGeo($db, $geoAll);
        } catch (\Throwable $e) {
            log_message('error', 'SchemaHeal card network: ' . $e->getMessage());
        }
    }

    /**
     * Extra order-export columns. Safe on HTTP — runs once, then a cache marker.
     */
    public static function ensureExportColumns(): void
    {
        $cacheDir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'cache';
        if (! is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }
        $marker = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_order_export';
        if (is_file($marker)) {
            return;
        }
        try {
            $db    = \Config\Database::connect();
            $forge = \Config\Database::forge();
            self::healOrderExport($db, $forge);
            @file_put_contents($marker, (string) time());
        } catch (\Throwable $e) {
            log_message('error', 'SchemaHeal order export: ' . $e->getMessage());
        }
    }

    public static function ensurePrepaidOffers(): void
    {
        $cacheDir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'cache';
        if (! is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }
        $marker = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_prepaid_offers';
        if (is_file($marker)) {
            return;
        }
        try {
            $db    = \Config\Database::connect();
            $forge = \Config\Database::forge();
            self::healPrepaidOffers($db, $forge);
            @file_put_contents($marker, (string) time());
        } catch (\Throwable $e) {
            log_message('error', 'SchemaHeal prepaid offers: ' . $e->getMessage());
        }
    }

    protected static function healPrepaidOffers($db, $forge): void
    {
        $dec = ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00', 'null' => false];
        self::addColumn($db, $forge, 'orders', 'prepaid_kind', [
            'type'       => 'VARCHAR',
            'constraint' => 20,
            'null'       => true,
        ]);
        self::addColumn($db, $forge, 'orders', 'prepaid_discount_amount', $dec);
        self::addColumn($db, $forge, 'orders', 'advance_gift_amount', $dec);
        self::addColumn($db, $forge, 'orders', 'cod_remainder', $dec);
    }

    public static function run(): void
    {
        static $ran = false;
        if ($ran) {
            return;
        }
        $ran = true;

        // Web requests must not ALTER/DESCRIBE tables. That blocked every page.
        if (! is_cli()) {
            return;
        }

        $cacheDir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'cache';
        if (! is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }
        $giftMarker = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_gift_wrap';
        $marker     = $cacheDir . DIRECTORY_SEPARATOR . 'schema_heal_v' . self::VERSION;
        if (is_file($giftMarker) && is_file($marker)) {
            return;
        }
        if (! is_file($giftMarker)) {
            try {
                $db    = \Config\Database::connect();
                $forge = \Config\Database::forge();
                self::healGiftWrap($db, $forge);
                if (self::giftWrapReady($db)) {
                    @file_put_contents($giftMarker, (string) time());
                }
            } catch (\Throwable $e) {
                log_message('error', 'SchemaHeal gift wrap: ' . $e->getMessage());
            }
        }

        if (is_file($marker)) {
            return;
        }

        try {
            $db    = \Config\Database::connect();
            $forge = \Config\Database::forge();

            self::addColumn($db, $forge, 'products', 'cashback_percent', [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'default'    => '0.00',
                'null'       => false,
            ]);
            self::addColumn($db, $forge, 'products', 'sold_count', [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
                'null'       => true,
            ]);
            self::addColumn($db, $forge, 'orders', 'cashback_amount', [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => '0.00',
                'null'       => false,
            ]);
            self::addColumn($db, $forge, 'order_items', 'cashback_percent', [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'default'    => '0.00',
                'null'       => false,
            ]);
            self::addColumn($db, $forge, 'order_items', 'cashback_amount', [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => '0.00',
                'null'       => false,
            ]);
            self::addColumn($db, $forge, 'order_items', 'fulfillment_status', [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'default'    => 'placed',
                'null'       => true,
            ]);
            if ($db->tableExists('shipments')) {
                self::addColumn($db, $forge, 'shipments', 'fulfill_by', [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'seller',
                    'null'       => false,
                ]);
                self::addColumn($db, $forge, 'shipments', 'handoff_status', [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'null'       => true,
                ]);
            }
            self::addColumn($db, $forge, 'orders', 'delivery_arrears', [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => '0.00',
                'null'       => false,
            ]);
            try {
                $db->query("ALTER TABLE `orders` MODIFY `status` ENUM('placed','confirmed','shipped','delivered','cancelled','returned','undelivered') NOT NULL DEFAULT 'placed'");
            } catch (\Throwable $e) {
                // status may already be VARCHAR or include undelivered
            }
            self::addColumn($db, $forge, 'orders', 'pay_later_wallet', [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => '0.00',
                'null'       => false,
            ]);
            self::addColumn($db, $forge, 'orders', 'pay_later_cleared', [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
            ]);
            self::addColumn($db, $forge, 'categories', 'parent_id', [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ]);
            self::addColumn($db, $forge, 'categories', 'sort_order', [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
                'null'       => false,
            ]);
            self::addColumn($db, $forge, 'categories', 'icon', [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => true,
            ]);
            self::addColumn($db, $forge, 'categories', 'commission_percent', [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'null'       => true,
            ]);
            self::addColumn($db, $forge, 'categories', 'image', [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ]);
            self::addColumn($db, $forge, 'categories', 'is_active', [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'null'       => false,
            ]);
            self::addColumn($db, $forge, 'categories', 'created_at', [
                'type' => 'DATETIME',
                'null' => true,
            ]);
            self::addColumn($db, $forge, 'categories', 'updated_at', [
                'type' => 'DATETIME',
                'null' => true,
            ]);
            if ($db->tableExists('product_images')) {
                self::addColumn($db, $forge, 'product_images', 'sort_order', [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
                    'null'       => false,
                ]);
                self::addColumn($db, $forge, 'product_images', 'media_type', [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'image',
                    'null'       => true,
                ]);
            }
            if ($db->tableExists('product_variants')) {
                self::addColumn($db, $forge, 'product_variants', 'image', [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ]);
            }
            if ($db->tableExists('users')) {
                self::addColumn($db, $forge, 'users', 'google_id', [
                    'type'       => 'VARCHAR',
                    'constraint' => 80,
                    'null'       => true,
                ]);
                self::addColumn($db, $forge, 'users', 'facebook_id', [
                    'type'       => 'VARCHAR',
                    'constraint' => 80,
                    'null'       => true,
                ]);
                self::addColumn($db, $forge, 'users', 'oauth_provider', [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => true,
                ]);
                self::addColumn($db, $forge, 'users', 'avatar_url', [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ]);
                try {
                    $db->query('ALTER TABLE `users` MODIFY `phone` VARCHAR(30) NULL');
                } catch (\Throwable $e) {
                    // already nullable
                }
            }

            self::ensureAdminMallStores($db);
            self::healBannersTable($db, $forge);
            self::ensureSpeedIndexes($db);
            self::ensureMarketingTables($db, $forge);
            self::widenMarketingSecrets($db);
            if ($db->tableExists('addresses')) {
                try {
                    $db->query('ALTER TABLE `addresses` MODIFY `postal_code` VARCHAR(20) NULL');
                } catch (\Throwable $e) {
                    // already nullable varchar
                }
            }

            self::ensureSellerCodDues($db, $forge);
            self::addColumn($db, $forge, 'seller_cod_dues', 'paid_amount', [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => '0.00',
                'null'       => false,
            ]);
            self::addColumn($db, $forge, 'seller_cod_dues', 'proof_path', [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ]);
            self::addColumn($db, $forge, 'seller_cod_dues', 'proof_note', [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ]);
            self::addColumn($db, $forge, 'seller_cod_dues', 'submitted_at', [
                'type' => 'DATETIME',
                'null' => true,
            ]);

            self::healOrderExport($db, $forge);
            self::healCardNetwork($db, $forge);

            if (! is_dir(WRITEPATH . 'cache')) {
                @mkdir(WRITEPATH . 'cache', 0755, true);
            }
            @file_put_contents($marker, (string) time());
        } catch (\Throwable $e) {
            log_message('error', 'SchemaHeal: ' . $e->getMessage());
        }
    }

    protected static function ensureMarketingTables($db, $forge): void
    {
        if (! $db->tableExists('marketing_settings')) {
            $forge->addField([
                'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'enabled' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'test_mode' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'consent_required' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'server_pageview' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'currency' => ['type' => 'VARCHAR', 'constraint' => 8, 'default' => 'PKR'],
                'meta_pixel_id' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'meta_capi_token' => ['type' => 'TEXT', 'null' => true],
                'meta_test_event_code' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'tiktok_pixel_id' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'tiktok_api_token' => ['type' => 'TEXT', 'null' => true],
                'tiktok_app_id' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'gtm_id' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'ga4_id' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'google_ads_id' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'google_ads_label' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('marketing_settings', true);
        }

        if (! $db->tableExists('marketing_event_logs')) {
            $forge->addField([
                'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'event_id' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'platform' => ['type' => 'VARCHAR', 'constraint' => 30],
                'event_name' => ['type' => 'VARCHAR', 'constraint' => 80],
                'payload' => ['type' => 'LONGTEXT', 'null' => true],
                'response' => ['type' => 'LONGTEXT', 'null' => true],
                'http_code' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'sent'],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->addKey('event_id');
            $forge->addKey('platform');
            $forge->addKey('status');
            $forge->createTable('marketing_event_logs', true);
        }

        self::addColumn($db, $forge, 'orders', 'marketing_event_id', [
            'type'       => 'VARCHAR',
            'constraint' => 80,
            'null'       => true,
        ]);
    }

    protected static function widenMarketingSecrets($db): void
    {
        if (! $db->tableExists('marketing_settings')) {
            return;
        }
        foreach (['meta_capi_token', 'tiktok_api_token'] as $col) {
            try {
                $db->query('ALTER TABLE `marketing_settings` MODIFY `' . $col . '` TEXT NULL');
            } catch (\Throwable $e) {
                log_message('error', 'SchemaHeal widen ' . $col . ': ' . $e->getMessage());
            }
        }
        try {
            $db->query('ALTER TABLE `marketing_settings` MODIFY `tiktok_pixel_id` VARCHAR(120) NULL');
        } catch (\Throwable $e) {
            // already wide enough
        }
    }

    protected static function ensureSellerCodDues($db, $forge): void
    {
        if ($db->tableExists('seller_cod_dues')) {
            return;
        }
        $forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'seller_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'order_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'shipment_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'goods_amount' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'shipping_amount' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'commission_amount' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'cashback_amount' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'due_amount' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'paid_amount' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'collected_cash' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'payment_method' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'fulfill_by' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'seller'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'unpaid'],
            'paid_at' => ['type' => 'DATETIME', 'null' => true],
            'paid_note' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'proof_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'proof_note' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'submitted_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $forge->addKey('id', true);
        $forge->addKey('seller_id');
        $forge->addKey('order_id');
        $forge->addKey('status');
        $forge->createTable('seller_cod_dues', true);
    }

    public static function giftWrapMarkerPath(): string
    {
        return rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'schema_heal_gift_wrap';
    }

    public static function giftWrapReady($db = null): bool
    {
        try {
            $db = $db ?? \Config\Database::connect();

            return $db->tableExists('cart_items')
                && $db->fieldExists('gift_wrap', 'cart_items')
                && $db->tableExists('order_items')
                && $db->fieldExists('gift_wrap_fee', 'order_items')
                && $db->tableExists('orders')
                && $db->fieldExists('gift_wrap_amount', 'orders');
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected static function healGiftWrap($db, $forge): void
    {
        foreach (['cart_items', 'order_items'] as $table) {
            self::addColumn($db, $forge, $table, 'gift_wrap', [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
            ]);
            self::addColumn($db, $forge, $table, 'gift_message', [
                'type'       => 'VARCHAR',
                'constraint' => 400,
                'null'       => true,
            ]);
            self::addColumn($db, $forge, $table, 'gift_hide_price', [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
            ]);
        }
        self::addColumn($db, $forge, 'order_items', 'gift_wrap_fee', [
            'type'       => 'DECIMAL',
            'constraint' => '12,2',
            'default'    => '0.00',
            'null'       => false,
        ]);
        self::addColumn($db, $forge, 'orders', 'gift_wrap_amount', [
            'type'       => 'DECIMAL',
            'constraint' => '12,2',
            'default'    => '0.00',
            'null'       => false,
        ]);
        self::addColumn($db, $forge, 'orders', 'gift_hide_price', [
            'type'       => 'TINYINT',
            'constraint' => 1,
            'default'    => 0,
            'null'       => false,
        ]);
    }

    protected static function healOrderExport($db, $forge): void
    {
        $varchar = static fn (int $n) => ['type' => 'VARCHAR', 'constraint' => $n, 'null' => true];
        $dec = ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true];
        foreach ([
            ['orders', 'order_source', $varchar(30)],
            ['orders', 'order_type', $varchar(20)],
            ['orders', 'confirmation_status', $varchar(40)],
            ['orders', 'internal_note', ['type' => 'TEXT', 'null' => true]],
            ['orders', 'cancel_reason', $varchar(190)],
            ['orders', 'actual_shipping_cost', $dec],
            ['orders', 'packing_type', $varchar(40)],
            ['orders', 'packing_cost', $dec],
            ['orders', 'package_weight', $dec],
            ['orders', 'shipping_method', $varchar(40)],
            ['orders', 'dispatch_date', ['type' => 'DATETIME', 'null' => true]],
            ['orders', 'preferred_delivery_time', $varchar(40)],
            ['addresses', 'alternate_phone', $varchar(20)],
            ['addresses', 'area', $varchar(120)],
            ['addresses', 'landmark', $varchar(190)],
            ['products', 'supplier', $varchar(150)],
            ['products', 'product_cost', $dec],
            ['products', 'packing_type', $varchar(40)],
            ['products', 'packing_cost', $dec],
            ['products', 'weight', $dec],
        ] as $col) {
            self::addColumn($db, $forge, $col[0], $col[1], $col[2]);
        }
    }

    protected static function addColumn($db, $forge, string $table, string $column, array $def): void
    {
        try {
            if (! $db->tableExists($table)) {
                return;
            }
            if (method_exists($db, 'resetDataCache')) {
                $db->resetDataCache();
            }
            if ($db->fieldExists($column, $table)) {
                return;
            }
            $forge->addColumn($table, [$column => $def]);
            if (method_exists($db, 'resetDataCache')) {
                $db->resetDataCache();
            }
        } catch (\Throwable $e) {
            if (stripos($e->getMessage(), 'Duplicate column') !== false) {
                return;
            }
            log_message('error', "SchemaHeal {$table}.{$column}: " . $e->getMessage());
        }
    }

    protected static function healBannersTable($db, $forge): void
    {
        if (! $db->tableExists('banners')) {
            return;
        }
        self::addColumn($db, $forge, 'banners', 'badge_text', [
            'type'       => 'VARCHAR',
            'constraint' => 80,
            'null'       => true,
        ]);
        self::addColumn($db, $forge, 'banners', 'button_text', [
            'type'       => 'VARCHAR',
            'constraint' => 80,
            'null'       => true,
        ]);
        self::addColumn($db, $forge, 'banners', 'starts_at', [
            'type' => 'DATETIME',
            'null' => true,
        ]);
        self::addColumn($db, $forge, 'banners', 'ends_at', [
            'type' => 'DATETIME',
            'null' => true,
        ]);
        try {
            $db->query("UPDATE `banners` SET `starts_at` = NULL WHERE `starts_at` IS NOT NULL AND (`starts_at` = '0000-00-00 00:00:00' OR `starts_at` = '0000-00-00')");
            $db->query("UPDATE `banners` SET `ends_at` = NULL WHERE `ends_at` IS NOT NULL AND (`ends_at` = '0000-00-00 00:00:00' OR `ends_at` = '0000-00-00')");
        } catch (\Throwable $e) {
            log_message('error', 'SchemaHeal banners dates: ' . $e->getMessage());
        }
    }

    /**
     * Admin first-party products use users.id as seller_id. Without a
     * seller_profiles row, /store/{adminId} 404s on Visit Store.
     */
    protected static function ensureAdminMallStores($db): void
    {
        try {
            if (! $db->tableExists('seller_profiles') || ! $db->tableExists('users')) {
                return;
            }
            $admins = $db->table('users')->select('id, name')->where('role', 'admin')->get()->getResultArray();
            foreach ($admins as $admin) {
                $uid = (int) ($admin['id'] ?? 0);
                if ($uid < 1) {
                    continue;
                }
                $exists = $db->table('seller_profiles')->where('user_id', $uid)->countAllResults();
                if ($exists > 0) {
                    $db->table('seller_profiles')->where('user_id', $uid)->update([
                        'approval_status' => 'approved',
                    ]);
                    continue;
                }
                $now = date('Y-m-d H:i:s');
                $row = [
                    'user_id'          => $uid,
                    'store_name'       => 'Solqam Mall',
                    'business_name'    => $admin['name'] ?? 'Solqam',
                    'approval_status'  => 'approved',
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ];
                $fields = $db->getFieldNames('seller_profiles');
                $insert = [];
                foreach ($row as $k => $v) {
                    if (in_array($k, $fields, true)) {
                        $insert[$k] = $v;
                    }
                }
                if ($insert !== []) {
                    $db->table('seller_profiles')->insert($insert);
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'SchemaHeal mall store: ' . $e->getMessage());
        }
    }

    protected static function ensureSpeedIndexes($db): void
    {
        $deleted = false;
        try {
            $deleted = $db->fieldExists('deleted_at', 'products');
        } catch (\Throwable $e) {
            $deleted = false;
        }

        self::addIndex($db, 'products', 'idx_products_status_id', $deleted ? '`status`, `deleted_at`, `id`' : '`status`, `id`');
        self::addIndex($db, 'products', 'idx_products_category_status', '`category_id`, `status`');
        self::addIndex($db, 'products', 'idx_products_seller', '`seller_id`');
        self::addIndex($db, 'product_images', 'idx_product_images_lookup', '`product_id`, `is_primary`, `id`');
        self::addIndex($db, 'seller_profiles', 'idx_seller_profiles_approval', '`approval_status`');
        self::addIndex($db, 'categories', 'idx_categories_nav', '`is_active`, `parent_id`, `sort_order`');
        self::addIndex($db, 'cart_items', 'idx_cart_items_cart', '`cart_id`');
        self::addIndex($db, 'wallet_transactions', 'idx_wallet_tx_wallet', '`wallet_id`');
        self::addIndex($db, 'orders', 'idx_orders_user_status', '`user_id`, `status`');
    }

    protected static function healCardNetwork($db, $forge): void
    {
        if (! $db->tableExists('solqam_cards')) {
            $forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'card_code'  => ['type' => 'VARCHAR', 'constraint' => 20],
                'status'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'issued_at'  => ['type' => 'DATETIME', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->addUniqueKey('card_code');
            $forge->addUniqueKey('user_id');
            $forge->createTable('solqam_cards', true);
        }

        if (! $db->tableExists('dukandar_profiles')) {
            $forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'user_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'owner_name'       => ['type' => 'VARCHAR', 'constraint' => 150],
                'shop_name'        => ['type' => 'VARCHAR', 'constraint' => 180],
                'phone'            => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'email'            => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'city'             => ['type' => 'VARCHAR', 'constraint' => 80],
                'area'             => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'address'          => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
                'category'         => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'General'],
                'shop_image'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'lat'              => ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => true],
                'lng'              => ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => true],
                'approval_status'  => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
                'rejection_reason' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'accepts_card'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->addUniqueKey('user_id');
            $forge->addKey('city');
            $forge->addKey('category');
            $forge->addKey('approval_status');
            $forge->createTable('dukandar_profiles', true);
        }

        if (! $db->tableExists('dukandar_scans')) {
            $forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'dukandar_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'customer_user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'card_code'        => ['type' => 'VARCHAR', 'constraint' => 20],
                'bill_amount'      => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
                'credit_percent'   => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '5.00'],
                'credit_amount'    => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
                'status'           => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending_payment'],
                'proof_path'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'proof_note'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'submitted_at'     => ['type' => 'DATETIME', 'null' => true],
                'released_at'      => ['type' => 'DATETIME', 'null' => true],
                'rejected_at'      => ['type' => 'DATETIME', 'null' => true],
                'admin_note'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->addKey('dukandar_id');
            $forge->addKey('customer_user_id');
            $forge->addKey('status');
            $forge->createTable('dukandar_scans', true);
        }
        self::healMerchantAdvance($db, $forge);
        self::healCardIdV2($db, $forge);
    }

    protected static function healMerchantAdvance($db, $forge): void
    {
        if (! $db->tableExists('dukandar_profiles')) {
            return;
        }
        self::addColumn($db, $forge, 'dukandar_profiles', 'province', [
            'type'       => 'VARCHAR',
            'constraint' => 40,
            'null'       => true,
        ]);
        self::addColumn($db, $forge, 'dukandar_profiles', 'whatsapp', [
            'type'       => 'VARCHAR',
            'constraint' => 20,
            'null'       => true,
        ]);
        self::addColumn($db, $forge, 'dukandar_profiles', 'opening_hours', [
            'type'       => 'VARCHAR',
            'constraint' => 80,
            'null'       => true,
        ]);
        self::addColumn($db, $forge, 'dukandar_profiles', 'merchant_code', [
            'type'       => 'VARCHAR',
            'constraint' => 20,
            'null'       => true,
        ]);
        self::healShopInsidePhoto($db, $forge);
        self::addIndex($db, 'dukandar_profiles', 'idx_dukandar_merchant_code', '`merchant_code`');
        try {
            $rows = $db->table('dukandar_profiles')->select('id, merchant_code')->get()->getResultArray();
            foreach ($rows as $row) {
                if (trim((string) ($row['merchant_code'] ?? '')) !== '') {
                    continue;
                }
                $db->table('dukandar_profiles')->where('id', (int) $row['id'])->update([
                    'merchant_code' => 'M' . str_pad((string) (int) $row['id'], 7, '0', STR_PAD_LEFT),
                ]);
            }
        } catch (\Throwable $e) {
        }
    }

    protected static function healShopInsidePhoto($db, $forge): void
    {
        if (! $db->tableExists('dukandar_profiles')) {
            return;
        }
        self::addColumn($db, $forge, 'dukandar_profiles', 'shop_image_in', [
            'type'       => 'VARCHAR',
            'constraint' => 255,
            'null'       => true,
        ]);
    }

    protected static function healShopLocation($db, $forge): void
    {
        if (! $db->tableExists('dukandar_profiles')) {
            return;
        }
        self::addColumn($db, $forge, 'dukandar_profiles', 'location_url', [
            'type'       => 'VARCHAR',
            'constraint' => 500,
            'null'       => true,
        ]);
    }

    protected static function healShopGallery($db, $forge): void
    {
        if (! $db->tableExists('dukandar_profiles')) {
            return;
        }
        self::addColumn($db, $forge, 'dukandar_profiles', 'shop_gallery', [
            'type' => 'TEXT',
            'null' => true,
        ]);
    }

    protected static function healPayoutHoldRelease($db, $forge): void
    {
        if ($db->tableExists('dukandar_payout_lines')) {
            self::addColumn($db, $forge, 'dukandar_payout_lines', 'released_at', [
                'type' => 'DATETIME',
                'null' => true,
            ]);
        }
        if ($db->tableExists('dukandar_payouts')) {
            try {
                $db->query("UPDATE dukandar_payouts SET status = 'released' WHERE status = 'approved'");
            } catch (\Throwable $e) {
            }
        }
    }

    /** Admin can release part of an approved merchant payment. The rest stays until a later release. */
    protected static function healPayoutPartialRelease($db, $forge): void
    {
        if ($db->tableExists('dukandar_payout_lines')) {
            self::addColumn($db, $forge, 'dukandar_payout_lines', 'released_amount', [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0,
            ]);
        }
    }

    protected static function healShopTenure($db, $forge): void
    {
        if (! $db->tableExists('dukandar_profiles')) {
            return;
        }
        self::addColumn($db, $forge, 'dukandar_profiles', 'occupancy_type', [
            'type'       => 'VARCHAR',
            'constraint' => 16,
            'null'       => true,
        ]);
        self::addColumn($db, $forge, 'dukandar_profiles', 'business_year', [
            'type' => 'INT',
            'null' => true,
        ]);
    }

    protected static function healUserKyc($db, $forge): void
    {
        if (! $db->tableExists('users')) {
            return;
        }
        self::addColumn($db, $forge, 'users', 'gender', [
            'type'       => 'VARCHAR',
            'constraint' => 16,
            'null'       => true,
        ]);
        self::addColumn($db, $forge, 'users', 'father_husband_name', [
            'type'       => 'VARCHAR',
            'constraint' => 150,
            'null'       => true,
        ]);
        self::addColumn($db, $forge, 'users', 'date_of_birth', [
            'type' => 'DATE',
            'null' => true,
        ]);
    }

    /**
     * Credit-card fields on solqam_cards (PAN look, CVV, freeze, PIN, tier).
     */
    protected static function healCardPlastic($db, $forge): void
    {
        if (! $db->tableExists('solqam_cards')) {
            return;
        }
        self::addColumn($db, $forge, 'solqam_cards', 'pan', [
            'type'       => 'VARCHAR',
            'constraint' => 20,
            'null'       => true,
        ]);
        self::addColumn($db, $forge, 'solqam_cards', 'last4', [
            'type'       => 'VARCHAR',
            'constraint' => 4,
            'null'       => true,
        ]);
        self::addColumn($db, $forge, 'solqam_cards', 'cvv', [
            'type'       => 'VARCHAR',
            'constraint' => 4,
            'null'       => true,
        ]);
        self::addColumn($db, $forge, 'solqam_cards', 'holder_name', [
            'type'       => 'VARCHAR',
            'constraint' => 80,
            'null'       => true,
        ]);
        self::addColumn($db, $forge, 'solqam_cards', 'expires_at', [
            'type' => 'DATE',
            'null' => true,
        ]);
        self::addColumn($db, $forge, 'solqam_cards', 'frozen_at', [
            'type' => 'DATETIME',
            'null' => true,
        ]);
        self::addColumn($db, $forge, 'solqam_cards', 'pin_hash', [
            'type'       => 'VARCHAR',
            'constraint' => 255,
            'null'       => true,
        ]);
        self::addColumn($db, $forge, 'solqam_cards', 'tier', [
            'type'       => 'VARCHAR',
            'constraint' => 20,
            'default'    => 'blue',
        ]);
        self::addIndex($db, 'solqam_cards', 'idx_solqam_cards_pan', '`pan`');
        self::healCardIdFormat($db);
        self::healCardGeo($db, $forge);
    }

    protected static function healPakistanGeo($db, string $geoAll): void
    {
        $have = is_file($geoAll) ? trim((string) @file_get_contents($geoAll)) : '';
        $cities = 0;
        try {
            if ($db->tableExists('solqam_geo_cities')) {
                $cities = (int) $db->table('solqam_geo_cities')->countAllResults();
            }
        } catch (\Throwable $e) {
        }
        if ($have === self::GEO_PACK && $cities >= 500) {
            return;
        }
        try {
            \App\Services\Card\SolqamGeoCatalog::seed($db);
            $cities = $db->tableExists('solqam_geo_cities')
                ? (int) $db->table('solqam_geo_cities')->countAllResults()
                : 0;
            if ($cities >= 500) {
                @file_put_contents($geoAll, self::GEO_PACK);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Solqam geo pack: ' . $e->getMessage());
        }
    }

    protected static function healCardGeo($db, $forge): void
    {
        self::addColumn($db, $forge, 'users', 'city', [
            'type'       => 'VARCHAR',
            'constraint' => 80,
            'null'       => true,
        ]);
        self::addColumn($db, $forge, 'users', 'province', [
            'type'       => 'VARCHAR',
            'constraint' => 40,
            'null'       => true,
        ]);
        if (! $db->tableExists('solqam_city_codes')) {
            $forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'province_letter'  => ['type' => 'CHAR', 'constraint' => 1],
                'slug'             => ['type' => 'VARCHAR', 'constraint' => 80],
                'city_name'        => ['type' => 'VARCHAR', 'constraint' => 80],
                'city_code'        => ['type' => 'CHAR', 'constraint' => 4],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->addUniqueKey(['province_letter', 'slug']);
            $forge->createTable('solqam_city_codes', true);
        }
        try {
            \App\Services\Card\SolqamCityRegistry::seed($db);
        } catch (\Throwable $e) {
        }
    }

    protected static function healCardIdFormat($db): void
    {
        if (! $db->tableExists('solqam_cards')) {
            return;
        }
        try {
            $db->query('ALTER TABLE `solqam_cards` MODIFY `pan` VARCHAR(24) NULL');
        } catch (\Throwable $e) {
        }
    }

    protected static function healCardIdV2($db, $forge): void
    {
        self::addColumn($db, $forge, 'users', 'division_code', [
            'type'       => 'CHAR',
            'constraint' => 2,
            'null'       => true,
        ]);
        self::addColumn($db, $forge, 'users', 'city_code', [
            'type'       => 'CHAR',
            'constraint' => 2,
            'null'       => true,
        ]);
        if ($db->tableExists('dukandar_profiles')) {
            self::addColumn($db, $forge, 'dukandar_profiles', 'category_code', [
                'type'       => 'CHAR',
                'constraint' => 3,
                'null'       => true,
            ]);
        }
        if ($db->tableExists('solqam_cards')) {
            try {
                $db->query('ALTER TABLE `solqam_cards` MODIFY `pan` VARCHAR(24) NULL');
            } catch (\Throwable $e) {
            }
        }
        if (! $db->tableExists('solqam_divisions')) {
            $forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'code'          => ['type' => 'CHAR', 'constraint' => 2],
                'name'          => ['type' => 'VARCHAR', 'constraint' => 120],
                'province_name' => ['type' => 'VARCHAR', 'constraint' => 80],
                'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->addUniqueKey('code');
            $forge->createTable('solqam_divisions', true);
        }
        if (! $db->tableExists('solqam_geo_cities')) {
            $forge->addField([
                'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'division_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'code'        => ['type' => 'CHAR', 'constraint' => 2],
                'name'        => ['type' => 'VARCHAR', 'constraint' => 120],
                'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
                'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->addKey('division_id');
            $forge->addUniqueKey(['division_id', 'code']);
            $forge->createTable('solqam_geo_cities', true);
        }
        if (! $db->tableExists('solqam_merchant_categories')) {
            $forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'code'       => ['type' => 'CHAR', 'constraint' => 3],
                'name'       => ['type' => 'VARCHAR', 'constraint' => 120],
                'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->addUniqueKey('code');
            $forge->createTable('solqam_merchant_categories', true);
        }
        if (! $db->tableExists('solqam_golden_numbers')) {
            $forge->addField([
                'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'member_type' => ['type' => 'CHAR', 'constraint' => 1],
                'serial'      => ['type' => 'CHAR', 'constraint' => 8],
                'status'      => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'reserved'],
                'user_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'card_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'note'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
                'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->addUniqueKey(['member_type', 'serial']);
            $forge->createTable('solqam_golden_numbers', true);
        }
        try {
            \App\Services\Card\SolqamGeoCatalog::seed($db);
        } catch (\Throwable $e) {
            log_message('error', 'Solqam geo seed: ' . $e->getMessage());
        }
    }

    protected static function healCardPos($db, $forge): void
    {
        if ($db->tableExists('dukandar_scans')) {
            self::addColumn($db, $forge, 'dukandar_scans', 'pan', [
                'type'       => 'VARCHAR',
                'constraint' => 24,
                'null'       => true,
            ]);
        }
    }

    protected static function healCardFifo($db, $forge): void
    {
        if ($db->tableExists('dukandar_scans')) {
            self::addColumn($db, $forge, 'dukandar_scans', 'paid_amount', [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0,
            ]);
            try {
                $db->query("UPDATE dukandar_scans SET paid_amount = credit_amount WHERE status = 'released' AND (paid_amount IS NULL OR paid_amount = 0)");
            } catch (\Throwable $e) {
            }
        }
        if (! $db->tableExists('dukandar_payouts')) {
            $forge->addField([
                'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'dukandar_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'amount'      => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
                'allocated'   => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
                'proof_path'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'proof_note'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->addKey('dukandar_id');
            $forge->createTable('dukandar_payouts', true);
        }
    }

    protected static function healCardAdminPay($db, $forge): void
    {
        if ($db->tableExists('dukandar_scans')) {
            self::addColumn($db, $forge, 'dukandar_scans', 'queued_amount', [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0,
            ]);
        }
        if ($db->tableExists('dukandar_payouts')) {
            self::addColumn($db, $forge, 'dukandar_payouts', 'status', [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'pending',
            ]);
        }
        if (! $db->tableExists('dukandar_payout_lines')) {
            $forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'payout_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'scan_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'amount'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->addKey('payout_id');
            $forge->createTable('dukandar_payout_lines', true);
        }
    }

    protected static function healMerchantProgram($db, $forge): void
    {
        if ($db->tableExists('dukandar_profiles')) {
            self::addColumn($db, $forge, 'dukandar_profiles', 'program_tier', [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
                'default'    => 'solqam',
            ]);
            self::addColumn($db, $forge, 'dukandar_profiles', 'benefit_percent', [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => true,
                'null'       => true,
                'default'    => 5,
            ]);
            self::addColumn($db, $forge, 'dukandar_profiles', 'mbf_balance', [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0,
            ]);
            self::addIndex($db, 'dukandar_profiles', 'idx_dukandar_program_tier', '`program_tier`');
        }
        if ($db->tableExists('dukandar_profiles')) {
            self::addColumn($db, $forge, 'dukandar_profiles', 'marketing_balance', [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0,
            ]);
            self::addColumn($db, $forge, 'dukandar_profiles', 'mbf_pending', [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0,
            ]);
        }
        if ($db->tableExists('dukandar_scans')) {
            self::addColumn($db, $forge, 'dukandar_scans', 'program_tier', [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ]);
            self::addColumn($db, $forge, 'dukandar_scans', 'mbf_amount', [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0,
            ]);
            self::addColumn($db, $forge, 'dukandar_scans', 'marketing_credits', [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0,
            ]);
            self::addColumn($db, $forge, 'dukandar_scans', 'reward_base', [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0,
            ]);
            self::addColumn($db, $forge, 'dukandar_scans', 'immediate_amount', [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0,
            ]);
            self::addColumn($db, $forge, 'dukandar_scans', 'installment_amount', [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0,
            ]);
            self::addColumn($db, $forge, 'dukandar_scans', 'mbf_status', [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
                'default'    => 'pending',
            ]);
        }
    }

    /** Customer wallet immediate vs installment hold after Admin approves merchant batch payment. */
    protected static function healMerchantProgramCustomerSplit($db, $forge): void
    {
        if (! $db->tableExists('dukandar_scans')) {
            return;
        }
        self::addColumn($db, $forge, 'dukandar_scans', 'wallet_credited', [
            'type'       => 'DECIMAL',
            'constraint' => '12,2',
            'default'    => 0,
        ]);
        self::addColumn($db, $forge, 'dukandar_scans', 'installment_held', [
            'type'       => 'DECIMAL',
            'constraint' => '12,2',
            'default'    => 0,
        ]);
    }

    /** Net turnover carry-forward + marketing pending until Admin divides. */
    protected static function healMerchantProgramNetTurnover($db, $forge): void
    {
        if ($db->tableExists('dukandar_profiles')) {
            self::addColumn($db, $forge, 'dukandar_profiles', 'net_turnover_balance', [
                'type'       => 'DECIMAL',
                'constraint' => '14,2',
                'default'    => 0,
            ]);
            self::addColumn($db, $forge, 'dukandar_profiles', 'marketing_pending', [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0,
            ]);
        }
        if ($db->tableExists('dukandar_scans')) {
            self::addColumn($db, $forge, 'dukandar_scans', 'net_turnover', [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0,
            ]);
        }
    }

    /** Installment schedule, marketing orders, tier upgrade requests. */
    protected static function healMerchantProgramAdvance($db, $forge): void
    {
        if (! $db->tableExists('dukandar_installments')) {
            $forge->addField([
                'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'scan_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'dukandar_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'customer_user_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'amount'            => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
                'due_at'            => ['type' => 'DATE', 'null' => true],
                'status'            => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
                'released_at'       => ['type' => 'DATETIME', 'null' => true],
                'created_at'        => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->addKey('scan_id');
            $forge->addKey(['status', 'due_at']);
            $forge->createTable('dukandar_installments', true);
        }
        if (! $db->tableExists('dukandar_marketing_orders')) {
            $forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'dukandar_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'package_code'  => ['type' => 'VARCHAR', 'constraint' => 40],
                'package_label' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'credits_spent' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
                'status'        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'starts_at'     => ['type' => 'DATETIME', 'null' => true],
                'ends_at'       => ['type' => 'DATETIME', 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->addKey('dukandar_id');
            $forge->createTable('dukandar_marketing_orders', true);
        }
        if (! $db->tableExists('dukandar_tier_requests')) {
            $forge->addField([
                'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'dukandar_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'from_tier'   => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'to_tier'     => ['type' => 'VARCHAR', 'constraint' => 20],
                'note'        => ['type' => 'TEXT', 'null' => true],
                'status'      => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
                'admin_note'  => ['type' => 'TEXT', 'null' => true],
                'decided_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'decided_at'  => ['type' => 'DATETIME', 'null' => true],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->addKey('dukandar_id');
            $forge->addKey('status');
            $forge->createTable('dukandar_tier_requests', true);
        }
        self::healMerchantProgramPlacement($db, $forge);
    }

    /** Block flag when a past month's benefit is still unpaid. */
    protected static function healMerchantPaymentBlock($db, $forge): void
    {
        if (! $db->tableExists('dukandar_profiles')) {
            return;
        }
        self::addColumn($db, $forge, 'dukandar_profiles', 'payment_blocked', [
            'type'       => 'TINYINT',
            'constraint' => 1,
            'default'    => 0,
        ]);
        self::addColumn($db, $forge, 'dukandar_profiles', 'payment_blocked_at', [
            'type' => 'DATETIME',
            'null' => true,
        ]);
        self::addColumn($db, $forge, 'dukandar_profiles', 'payment_block_reason', [
            'type'       => 'VARCHAR',
            'constraint' => 255,
            'null'       => true,
        ]);
    }

    /** SMS result + reach note on marketing orders. */
    protected static function healMerchantProgramPlacement($db, $forge): void
    {
        if (! $db->tableExists('dukandar_marketing_orders')) {
            return;
        }
        self::addColumn($db, $forge, 'dukandar_marketing_orders', 'sms_sent', [
            'type'       => 'INT',
            'constraint' => 11,
            'unsigned'   => true,
            'default'    => 0,
        ]);
        self::addColumn($db, $forge, 'dukandar_marketing_orders', 'result_note', [
            'type' => 'VARCHAR',
            'constraint' => 255,
            'null' => true,
        ]);
    }

    protected static function addIndex($db, string $table, string $name, string $columnsSql): void
    {
        try {
            if (! $db->tableExists($table)) {
                return;
            }
            $exists = $db->query('SHOW INDEX FROM `' . $table . '` WHERE Key_name = ' . $db->escape($name))->getResult();
            if ($exists !== []) {
                return;
            }
            $db->query('ALTER TABLE `' . $table . '` ADD INDEX `' . $name . '` (' . $columnsSql . ')');
        } catch (\Throwable $e) {
            // duplicate / missing column
        }
    }
}
