<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Android Play Store TWA — package + signing fingerprints.
 * After the first AAB upload: Play Console → App integrity → App signing.
 * Paste BOTH SHA-256 values (App signing key + Upload key). Then upload this file
 * and delete public/.well-known/assetlinks.json on live so PHP serves this list
 * at https://solqam.com/.well-known/assetlinks.json
 */
class Twa extends BaseConfig
{
    public string $packageId = 'com.solqam.marketplace';

    /** @var list<string> */
    public array $sha256Fingerprints = [
        '78:9D:C5:98:88:D8:97:A5:FC:B3:15:BC:BE:31:D7:6A:94:67:4D:AF:4B:CC:69:A1:CA:12:B7:94:36:1E:13:DF', // App signing key (Play)
        'B0:E9:2B:B8:20:D8:42:FB:60:88:B2:00:C1:BC:0D:8B:36:52:28:28:50:B2:32:E3:68:C2:7D:5F:94:81:8C:FB', // Upload key (PWABuilder)
    ];
}
