<?php
/**
 * 1-Click Aiven Cloud MySQL Database Importer & Health Check
 * Connects using SSL (mysqli_init + MYSQLI_CLIENT_SSL) and imports tracking_db.sql cleanly.
 */

require_once __DIR__ . '/tracking/tracking/db_connect.php';

$sqlFilePath = __DIR__ . '/tracking/tracking/database/tracking_db.sql';
$expectedTables = array('establishments', 'persons', 'person_tracks', 'users');

/**
 * Split a SQL dump into individual executable statements while respecting quotes and comments.
 */
function parseSqlStatements($sql) {
    $statements = array();
    $buffer = '';
    $len = strlen($sql);
    $inSingle = false;
    $inDouble = false;
    $inBacktick = false;

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

        // Skip single-line comments (-- or #) outside quotes
        if (!$inSingle && !$inDouble && !$inBacktick) {
            if (($ch === '-' && $next === '-' && ($i + 2 >= $len || ctype_space($sql[$i + 2]))) || $ch === '#') {
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }
                continue;
            }
            // Skip block comments (/* ... */) except MySQL conditional comments (/*! ... */)
            if ($ch === '/' && $next === '*') {
                $isConditional = ($i + 2 < $len && $sql[$i + 2] === '!');
                if (!$isConditional) {
                    $i += 2;
                    while ($i + 1 < $len && !($sql[$i] === '*' && $sql[$i + 1] === '/')) {
                        $i++;
                    }
                    $i++;
                    continue;
                }
            }
        }

        // Handle escaping inside quotes
        if (($inSingle || $inDouble) && $ch === '\\') {
            $buffer .= $ch;
            if ($i + 1 < $len) {
                $buffer .= $sql[++$i];
            }
            continue;
        }

        if ($ch === "'" && !$inDouble && !$inBacktick) {
            $inSingle = !$inSingle;
        } elseif ($ch === '"' && !$inSingle && !$inBacktick) {
            $inDouble = !$inDouble;
        } elseif ($ch === '`' && !$inSingle && !$inDouble) {
            $inBacktick = !$inBacktick;
        }

        if ($ch === ';' && !$inSingle && !$inDouble && !$inBacktick) {
            $trimmed = trim($buffer);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $buffer = '';
        } else {
            $buffer .= $ch;
        }
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }

    return $statements;
}

/**
 * Inspect current database tables, row counts, SSL cipher, and admin user.
 */
function checkDatabaseHealth($conn, $expectedTables) {
    $health = array(
        'connected' => false,
        'ssl_active' => false,
        'ssl_cipher' => '',
        'server_version' => '',
        'tables' => array(),
        'all_tables_ready' => false,
        'admin_exists' => false,
        'admin_username' => '',
    );

    if (!($conn instanceof mysqli) || $conn->connect_errno) {
        return $health;
    }

    $health['connected'] = true;
    $health['server_version'] = $conn->server_info;

    $sslRes = $conn->query("SHOW STATUS LIKE 'Ssl_cipher'");
    if ($sslRes && $sslRes instanceof mysqli_result) {
        $row = $sslRes->fetch_assoc();
        $cipher = isset($row['Value']) ? (string) $row['Value'] : '';
        $health['ssl_cipher'] = $cipher;
        $health['ssl_active'] = ($cipher !== '');
    }

    $readyCount = 0;
    foreach ($expectedTables as $tbl) {
        $escTbl = $conn->real_escape_string($tbl);
        $tblRes = $conn->query("SHOW TABLES LIKE '" . $escTbl . "'");
        $exists = ($tblRes && $tblRes instanceof mysqli_result && $tblRes->num_rows > 0);
        $count = 0;
        if ($exists) {
            $readyCount++;
            $cntRes = $conn->query("SELECT COUNT(*) AS cnt FROM `" . $tbl . "`");
            if ($cntRes && $cntRes instanceof mysqli_result) {
                $cntRow = $cntRes->fetch_assoc();
                $count = (int) ($cntRow['cnt'] ?? 0);
            }
        }
        $health['tables'][$tbl] = array('exists' => $exists, 'rows' => $count);
    }

    $health['all_tables_ready'] = ($readyCount === count($expectedTables));

    if ($health['tables']['users']['exists']) {
        $admRes = $conn->query("SELECT id, username, name, type FROM users WHERE username = 'admin' LIMIT 1");
        if ($admRes && $admRes instanceof mysqli_result && $admRes->num_rows > 0) {
            $adm = $admRes->fetch_assoc();
            $health['admin_exists'] = true;
            $health['admin_username'] = $adm['username'] ?? 'admin';
        }
    }

    return $health;
}

$config = isset($dbManager) ? $dbManager->getConfig() : array();
$envStatus = (isset($dbManager) && method_exists($dbManager, 'getEnvStatus')) ? $dbManager->getEnvStatus() : array();
$health = checkDatabaseHealth($conn, $expectedTables);

// JSON Health Check endpoint: /db_setup.php?health=1
if (isset($_GET['health'])) {
    header('Content-Type: application/json');
    echo json_encode(array(
        'status' => ($health['connected'] && $health['all_tables_ready'] && $health['admin_exists']) ? 'healthy' : ($health['connected'] ? 'needs_import' : 'disconnected'),
        'connected' => $health['connected'],
        'ssl_active' => $health['ssl_active'],
        'ssl_cipher' => $health['ssl_cipher'],
        'server_version' => $health['server_version'],
        'host' => $config['host'] ?? '',
        'port' => $config['port'] ?? '',
        'database' => $config['database'] ?? '',
        'env_status' => $envStatus,
        'all_tables_ready' => $health['all_tables_ready'],
        'admin_exists' => $health['admin_exists'],
        'tables' => $health['tables'],
        'error' => $db_error ?? '',
    ), JSON_PRETTY_PRINT);
    exit;
}

$importResult = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'import') {
    if (!$health['connected']) {
        $importResult = array(
            'success' => false,
            'message' => 'Cannot import: Not connected to MySQL (' . ($db_error ?: 'Unknown error') . ').',
            'executed' => 0,
            'errors' => array(),
        );
    } elseif (!file_exists($sqlFilePath)) {
        $importResult = array(
            'success' => false,
            'message' => 'SQL dump file not found at: ' . $sqlFilePath,
            'executed' => 0,
            'errors' => array(),
        );
    } else {
        $rawSql = file_get_contents($sqlFilePath);
        $statements = parseSqlStatements($rawSql);
        $executed = 0;
        $errors = array();

        $conn->query("SET FOREIGN_KEY_CHECKS = 0");
        @$conn->query("SET SESSION sql_require_primary_key = 0");

        if (!empty($_POST['reset_tables'])) {
            foreach ($expectedTables as $tbl) {
                if (!$conn->query("DROP TABLE IF EXISTS `" . $tbl . "`")) {
                    $errors[] = "Drop `$tbl` failed: " . $conn->error;
                }
            }
        }

        foreach ($statements as $stmt) {
            if ($conn->query($stmt)) {
                $executed++;
            } else {
                $errors[] = $conn->error . ' | Query: ' . substr($stmt, 0, 120);
            }
        }

        $conn->query("SET FOREIGN_KEY_CHECKS = 1");

        // Refresh health check after import
        $health = checkDatabaseHealth($conn, $expectedTables);

        $importResult = array(
            'success' => (count($errors) === 0 && $health['all_tables_ready'] && $health['admin_exists']),
            'message' => (count($errors) === 0 && $health['all_tables_ready'])
                ? 'Database imported and verified successfully! Admin user is ready.'
                : 'Import finished with some warnings/errors. Please review details below.',
            'executed' => $executed,
            'errors' => $errors,
        );
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aiven MySQL 1-Click Setup | Barcode ID Tracking System</title>
    <style>
        :root {
            --bg: #0f172a;
            --card: #1e293b;
            --border: #334155;
            --text: #f8fafc;
            --muted: #94a3b8;
            --ok: #22c55e;
            --warn: #f59e0b;
            --err: #ef4444;
            --primary: #3b82f6;
            --primary-hover: #2563eb;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            padding: 32px 16px;
            line-height: 1.5;
        }
        .container {
            max-width: 820px;
            margin: 0 auto;
        }
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
        }
        h1 { margin: 0 0 8px; font-size: 1.6rem; }
        h2 { margin: 0 0 14px; font-size: 1.15rem; color: #e2e8f0; }
        p.sub { margin: 0; color: var(--muted); font-size: 0.95rem; }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .badge-ok { background: rgba(34, 197, 94, 0.18); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.4); }
        .badge-warn { background: rgba(245, 158, 11, 0.18); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.4); }
        .badge-err { background: rgba(239, 68, 68, 0.18); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.4); }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            margin-top: 12px;
        }
        .stat {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 12px;
        }
        .stat .label { font-size: 0.78rem; color: var(--muted); text-transform: uppercase; letter-spacing: 0.04em; }
        .stat .val { font-size: 0.95rem; font-weight: 600; margin-top: 4px; word-break: break-all; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            padding: 10px 12px;
            border-bottom: 1px solid var(--border);
            text-align: left;
            font-size: 0.92rem;
        }
        th { color: var(--muted); font-weight: 600; }
        .alert {
            padding: 14px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 0.93rem;
        }
        .alert-ok { background: rgba(34, 197, 94, 0.14); border: 1px solid rgba(34, 197, 94, 0.4); color: #bbf7d0; }
        .alert-err { background: rgba(239, 68, 68, 0.14); border: 1px solid rgba(239, 68, 68, 0.4); color: #fecaca; }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
            margin-top: 16px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 20px;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: background 0.15s ease;
        }
        .btn-primary { background: var(--primary); color: #fff; }
        .btn-primary:hover { background: var(--primary-hover); }
        .btn-primary:disabled { opacity: 0.5; cursor: not-allowed; }
        .btn-success { background: #16a34a; color: #fff; }
        .btn-success:hover { background: #15803d; }
        .btn-outline { background: transparent; color: #cbd5e1; border: 1px solid var(--border); }
        .btn-outline:hover { background: rgba(255, 255, 255, 0.05); }
        label.checkbox {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--muted);
            font-size: 0.9rem;
            cursor: pointer;
        }
        ul.err-list { margin: 8px 0 0; padding-left: 18px; font-size: 0.85rem; }
        code { background: rgba(15, 23, 42, 0.8); padding: 2px 6px; border-radius: 4px; font-size: 0.88em; }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <h1>Aiven MySQL 1-Click Database Importer</h1>
        <p class="sub">Barcode ID Tracking System &mdash; SSL Connection Health Check &amp; Schema Installer</p>
    </div>

    <?php if ($importResult !== null): ?>
        <div class="alert <?php echo $importResult['success'] ? 'alert-ok' : 'alert-err'; ?>">
            <strong><?php echo htmlspecialchars($importResult['message']); ?></strong>
            (Executed SQL statements: <?php echo (int) $importResult['executed']; ?>)
            <?php if (!empty($importResult['errors'])): ?>
                <ul class="err-list">
                    <?php foreach ($importResult['errors'] as $err): ?>
                        <li><?php echo htmlspecialchars($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <h2 style="margin:0;">1. Connection &amp; SSL Health Check</h2>
            <?php if ($health['connected']): ?>
                <span class="badge badge-ok">Connected</span>
            <?php else: ?>
                <span class="badge badge-err">Disconnected</span>
            <?php endif; ?>
        </div>

        <?php if (!$health['connected']): ?>
            <div class="alert alert-err" style="margin-top:14px; margin-bottom:0;">
                <strong>Connection Error:</strong> <?php echo htmlspecialchars($db_error ?: 'Could not connect to MySQL.'); ?><br>
                <small>Ensure Render environment variables <code>DB_SERVER</code>, <code>DB_PORT</code>, <code>DB_USERNAME</code>, <code>DB_PASSWORD</code>, <code>DB_NAME</code>, and <code>DB_SSL=true</code> are configured.</small>
                <?php if (!empty($envStatus)): ?>
                <div style="margin-top:8px; display:flex; flex-wrap:wrap; gap:8px;">
                    <?php foreach ($envStatus as $k => $isSet): ?>
                        <span class="badge <?php echo $isSet ? 'badge-ok' : 'badge-err'; ?>">
                            <?php echo htmlspecialchars($k); ?>: <?php echo $isSet ? 'Set' : 'Missing'; ?>
                        </span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="grid">
            <div class="stat">
                <div class="label">Host</div>
                <div class="val"><?php echo htmlspecialchars((string) ($config['host'] ?? '')); ?></div>
            </div>
            <div class="stat">
                <div class="label">Port</div>
                <div class="val"><?php echo htmlspecialchars((string) ($config['port'] ?? '')); ?></div>
            </div>
            <div class="stat">
                <div class="label">Database</div>
                <div class="val"><?php echo htmlspecialchars((string) ($config['database'] ?? '')); ?></div>
            </div>
            <div class="stat">
                <div class="label">SSL Status</div>
                <div class="val">
                    <?php if ($health['ssl_active']): ?>
                        <span class="badge badge-ok">SSL Active (<?php echo htmlspecialchars($health['ssl_cipher']); ?>)</span>
                    <?php elseif (!empty($config['ssl'])): ?>
                        <span class="badge badge-warn">SSL Enabled (Not connected)</span>
                    <?php else: ?>
                        <span class="badge badge-warn">SSL Disabled</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="stat">
                <div class="label">MySQL Version</div>
                <div class="val"><?php echo htmlspecialchars($health['server_version'] ?: 'N/A'); ?></div>
            </div>
            <div class="stat">
                <div class="label">Admin User</div>
                <div class="val">
                    <?php if ($health['admin_exists']): ?>
                        <span class="badge badge-ok">Verified (<?php echo htmlspecialchars($health['admin_username']); ?>)</span>
                    <?php else: ?>
                        <span class="badge badge-warn">Not Found</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <h2 style="margin:0;">2. Database Tables Verification</h2>
            <?php if ($health['all_tables_ready']): ?>
                <span class="badge badge-ok">All 4 Tables Ready</span>
            <?php else: ?>
                <span class="badge badge-warn">Import Required</span>
            <?php endif; ?>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Table Name</th>
                    <th>Status</th>
                    <th>Row Count</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($health['tables'] as $tblName => $tblInfo): ?>
                    <tr>
                        <td><code><?php echo htmlspecialchars($tblName); ?></code></td>
                        <td>
                            <?php if ($tblInfo['exists']): ?>
                                <span class="badge badge-ok">Exists</span>
                            <?php else: ?>
                                <span class="badge badge-err">Missing</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo (int) $tblInfo['rows']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <form method="POST" action="db_setup.php" style="margin-top: 18px;">
            <input type="hidden" name="action" value="import">
            <label class="checkbox">
                <input type="checkbox" name="reset_tables" value="1">
                Drop &amp; recreate existing tables before import (clean reset)
            </label>
            <div class="actions">
                <button type="submit" class="btn btn-primary" <?php echo !$health['connected'] ? 'disabled' : ''; ?>>
                    1-Click Import tracking_db.sql
                </button>
                <?php if ($health['all_tables_ready'] && $health['admin_exists']): ?>
                    <a href="tracking/tracking/login.php" class="btn btn-success">
                        Go to Admin Login &rarr;
                    </a>
                <?php endif; ?>
                <a href="db_setup.php?health=1" target="_blank" class="btn btn-outline">
                    JSON Health Check
                </a>
            </div>
        </form>
    </div>
</div>
</body>
</html>
