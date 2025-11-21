<?php
// Get the DATABASE_URL from environment variable
$dbUrl = getenv('DATABASE_URL');

if (!$dbUrl) {
    die("ERROR: DATABASE_URL environment variable is not set\n");
}

$tls = false;
if (!empty($_SERVER['argv'][1] && $_SERVER['argv'][1] === '--tls')) {
   $tls = true;
}

// Parse the connection string
$parsed = parse_url($dbUrl);

if (!$parsed) {
    die("ERROR: Invalid DATABASE_URL format\n");
}

$host = $parsed['host'] ?? '127.0.0.1';
$port = $parsed['port'] ?? 3306;
$user = $parsed['user'] ?? '';
$pass = $parsed['pass'] ?? '';
$dbname = ltrim($parsed['path'] ?? '', '/');

echo "Connecting to: {$host}:{$port}/{$dbname}\n";

if ($tls) {
    echo "TLS: Enabled (certificate verification disabled)\n";
}

echo str_repeat('-', 50) . "\n";

// Build DSN (Data Source Name)
$dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

// PDO options with TLS enabled but without certificate verification
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

if ($tls) {
    $options[PDO::MYSQL_ATTR_SSL_CA] = false; // Don't specify CA file
    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
}

// Measure connection time
$start = microtime(true);

try {
    $pdo = new PDO($dsn, $user, $pass, $options);

    $end = microtime(true);
    $duration = ($end - $start) * 1000; // Convert to milliseconds

    echo "✓ Connection successful!\n";
    echo "Connection time: " . number_format($duration, 2) . " ms\n";

    if ($tls) {
        // Verify when TLS is being used
        $stmt = $pdo->query("SHOW STATUS LIKE 'Ssl_cipher'");
        $sslStatus = $stmt->fetch();

        if ($sslStatus && !empty($sslStatus['Value'])) {
            echo "TLS Status: Active (Cipher: {$sslStatus['Value']})\n";
        } else {
            echo "⚠ Warning: TLS may not be active\n";
        }
    }

    // Optional: Test query
    $queryStart = microtime(true);
    $stmt = $pdo->query("SELECT 1");
    $queryEnd = microtime(true);
    $queryDuration = ($queryEnd - $queryStart) * 1000;

    if ($stmt) {
        echo "Query test time: " . number_format($queryDuration, 2) . " ms\n";
    }

    // Close connection
    $pdo = null;

} catch (PDOException $e) {
    $end = microtime(true);
    $duration = ($end - $start) * 1000;

    echo "✗ Connection failed!\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "Time until failure: " . number_format($duration, 2) . " ms\n";
    exit(1);
}
