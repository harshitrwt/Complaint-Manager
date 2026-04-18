<?php
// Primary: InfinityFree remote database
$db_configs = [
    [
        'host'   => 'sql100.infinityfree.com',
        'port'   => 3306,
        'dbname' => 'if0_41620606_emberoakdb',
        'user'   => 'if0_41620606',
        'pass'   => 'ng8vXos7Lc',
    ],
    // Fallback: local MySQL
    [
        'host'   => '127.0.0.1',
        'port'   => 3307,
        'dbname' => 'complaint_db',
        'user'   => 'root',
        'pass'   => '',
    ],
];

$pdo = null;
$lastError = '';

foreach ($db_configs as $cfg) {
    try {
        $dsn = "mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['dbname']};charset=utf8mb4";
        $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT            => 5,
        ]);
        break;
    } catch (PDOException $e) {
        $lastError = $e->getMessage();
        $pdo = null;
    }
}

if (!$pdo) {
    die('<div style="font-family:sans-serif;padding:40px;text-align:center;"><h2>Database Unavailable</h2><p>' . htmlspecialchars($lastError) . '</p></div>');
}
