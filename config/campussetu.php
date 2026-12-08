<?php

return [
    'product' => 'CampusSetuERP',
    'developer' => 'SAISCOM – AI SaaS LAB',
    'website' => 'https://saiscom.in',
    // The release number travels with the program files (set by each release). It is deliberately NOT read from .env:
    // .env belongs to the customer and an update package never changes it (H2 update design).
    'version' => '1.0.2',
    'upload_max_kb' => (int) env('UPLOAD_MAX_KB', 5120),
    // Software Updates tab (v1.0.2): upload, signature check and in-app approval of a SAISCOM update package.
    // Installing is never done from the browser: a Windows Administrator runs the update kit (UPDATE-CAMPUSSETUERP.bat).
    'updates' => [
        // Trusted SAISCOM release public keys: see config/campussetu_update_keys.php (changed only by a signed release).
        'max_upload_mb' => 50,
        // TEST packages are refused unless this is switched on (SAISCOM test installations only).
        'allow_test_packages' => (bool) env('CSE_ALLOW_TEST_PACKAGES', false),
        // SAISCOM download page; shown as a link when set. Pending the hosting decision (H2 design section 7).
        'download_url' => env('CSE_UPDATE_DOWNLOAD_URL', ''),
    ],
    // Licence page (D5 / P2): offline activation of a SAISCOM-signed licence key. Never locks customer data.
    'licence' => [
        // Trusted SAISCOM licence public keys: see config/campussetu_licence_keys.php (changed only by a signed release).
        'grace_days' => 30,
        // TEST licence keys are refused unless this is switched on (SAISCOM test installations only).
        'allow_test_keys' => (bool) env('CSE_ALLOW_TEST_LICENCES', false),
    ],
    'mysql_bin_path' => env('MYSQL_BIN_PATH', ''),
    'backup_keep_days' => (int) env('BACKUP_KEEP_DAYS', 30),
    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
        'api_url' => env('SMS_API_URL'),
        'api_key' => env('SMS_API_KEY'),
        'sender_id' => env('SMS_SENDER_ID'),
    ],
];
