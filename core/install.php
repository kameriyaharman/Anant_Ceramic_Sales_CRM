<?php
/** Creates tables on first run and upgrades older databases. */

const SCHEMA_VERSION = '2';

function ensure_installed(): void {
    $v = null;
    try {
        $v = val("SELECT v FROM settings WHERE k = 'schema_version'");
        if ($v === SCHEMA_VERSION) return;
    } catch (PDOException $e) {
        if (!str_contains($e->getMessage(), 'settings') && $e->getCode() !== '42S02') throw $e;
    }
    if ($v === '1') migrate_v1_to_v2();
    run_install();
}

function run_install(): void {
    $sql = file_get_contents(ROOT . '/core/schema.sql');
    $sql = preg_replace('/^--.*$/m', '', $sql);
    $sql = preg_replace('/--[^\n]*/', '', $sql);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) db()->exec($stmt);

    $cfg = $GLOBALS['CFG'];
    if (!val('SELECT COUNT(*) FROM admins')) {
        insert('admins', ['name' => 'Admin', 'email' => $cfg['admin_email'], 'password_hash' => password_hash($cfg['admin_password'], PASSWORD_DEFAULT)]);
    }
    $defaults = [
        'company_name' => 'Anant Ceramic',
        'company_address' => 'Chikhli Char Rasta, Dist. Navsari, Gujarat',
        'company_phone' => '+91 99136 61100',
        'company_whatsapp' => '919913661100',
        'company_website' => 'https://anantceramic.com',
        'company_gstin' => '',
        'showroom' => 'Chikhli Char Rasta, Navsari',
        'qr_base_url' => '',
        'quote_prefix' => 'QT',
        'quote_validity' => '7',
        'quote_terms' => 'Shade may vary batch to batch · transport & unloading extra · quotation valid 7 days.',
        'prices_incl_gst' => '0',
        'wastage_pct' => '5',
    ];
    foreach ($defaults as $k => $v) q('INSERT IGNORE INTO settings (k, v) VALUES (?, ?)', [$k, $v]);

    if (!val('SELECT COUNT(*) FROM categories')) {
        foreach ([
            ['tiles', 'GVT', 'sqft', 'AC-1'], ['tiles', 'PGVT', 'sqft', 'AC-1'], ['tiles', 'Wooden', 'sqft', 'AC-1'],
            ['tiles', 'Ceramic Wall', 'sqft', 'AC-1'], ['sanitary', 'Basin', 'pc', 'AC-21'], ['sanitary', 'WC', 'pc', 'AC-22'],
            ['fittings', 'Faucet', 'pc', 'AC-31'], ['fittings', 'Shower', 'pc', 'AC-32'],
        ] as [$g, $n, $u, $p]) insert('categories', ['grp' => $g, 'name' => $n, 'unit' => $u, 'code_prefix' => $p]);
    }
    set_setting('schema_version', SCHEMA_VERSION);
}

/** v2: no stock quantities, no approvals, no roles — and remove the demo data (keeps admin logins, settings, categories). */
function migrate_v1_to_v2(): void {
    $pdo = db();
    foreach (['scans', 'leads', 'quotation_items', 'quotations', 'customers', 'product_images', 'product_stock', 'products', 'staff', 'visibility_templates'] as $t) {
        try { $pdo->exec("DELETE FROM $t"); $pdo->exec("ALTER TABLE $t AUTO_INCREMENT = 1"); } catch (PDOException $e) {}
    }
    $drops = [
        'product_stock' => ['qty', 'incoming', 'eta', 'batch'],
        'quotation_items' => ['approval', 'approval_reason', 'counter_rate', 'approval_at'],
        'staff' => ['role_id'],
    ];
    foreach ($drops as $t => $cols) foreach ($cols as $c) {
        try { $pdo->exec("ALTER TABLE $t DROP COLUMN $c"); } catch (PDOException $e) {}
    }
    try { $pdo->exec('DROP TABLE IF EXISTS roles'); } catch (PDOException $e) {}
    q("DELETE FROM settings WHERE k = 'low_stock_boxes'");
    // demo photos
    $dir = ROOT . '/uploads/seed';
    if (is_dir($dir)) { foreach (glob($dir . '/*') as $f) @unlink($f); @rmdir($dir); }
}
