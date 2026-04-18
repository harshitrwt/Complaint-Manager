<?php
// One-time setup script — run this once to initialize remote DB tables
// Visit: /init_remote_db.php?key=setup2024

if (($_GET['key'] ?? '') !== 'setup2024') {
    die('Access denied. Pass ?key=setup2024');
}

$configs = [
    [
        'host' => 'sql100.infinityfree.com', 'port' => 3306,
        'dbname' => 'if0_41620606_emberoakdb', 'user' => 'if0_41620606', 'pass' => 'ng8vXos7Lc',
    ],
    [
        'host' => '127.0.0.1', 'port' => 3307,
        'dbname' => 'complaint_db', 'user' => 'root', 'pass' => '',
    ],
];

foreach ($configs as $cfg) {
    try {
        $pdo = new PDO("mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['dbname']};charset=utf8mb4",
            $cfg['user'], $cfg['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 6,
            ]);

        $sql = "
CREATE TABLE IF NOT EXISTS organizations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    code VARCHAR(20) NOT NULL UNIQUE,
    admin_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user','admin') DEFAULT 'user',
    org_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS complaints (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    org_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    category_id INT NOT NULL,
    priority ENUM('low','medium','high') DEFAULT 'low',
    image VARCHAR(255),
    status ENUM('pending','in_progress','resolved') DEFAULT 'pending',
    remark TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
        ";

        foreach (explode(';', $sql) as $q) {
            $q = trim($q);
            if ($q) $pdo->exec($q);
        }

        // Add org_id to users if missing
        try { $pdo->exec("ALTER TABLE users ADD COLUMN org_id INT NULL"); } catch(Exception $e) {}
        // Add org_id to complaints if missing
        try { $pdo->exec("ALTER TABLE complaints ADD COLUMN org_id INT NOT NULL DEFAULT 0"); } catch(Exception $e) {}

        // Seed categories
        $cats = [
            'Infrastructure & Facilities', 'Health & Safety', 'IT & Technical Support',
            'Billing & Payments', 'Customer Service', 'Human Resources',
            'Product Quality', 'Delivery & Logistics', 'Environmental Issues',
            'Security & Safety', 'Food & Hygiene', 'Academic & Educational',
            'Transportation', 'Legal & Compliance', 'Noise & Disturbance'
        ];
        $ins = $pdo->prepare("INSERT IGNORE INTO categories (name) VALUES (?)");
        foreach ($cats as $c) $ins->execute([$c]);

        echo "<p style='color:green;font-family:sans-serif'><b>✔ {$cfg['host']}</b> — tables created/verified.</p>";
    } catch (PDOException $e) {
        echo "<p style='color:red;font-family:sans-serif'><b>✘ {$cfg['host']}</b> — " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

echo "<p style='font-family:sans-serif'>Done. <a href='welcome.php'>Go to app</a></p>";
