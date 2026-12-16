<?php
/**
 * AJ Shopping Store - Database to JSON Exporter
 * Exports all MySQL database tables, schema, and row records into structured JSON files.
 * Can be run from CLI (php export_database_json.php) or viewed directly in the browser.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$isCli = (php_sapi_name() === 'cli');

// Directory where JSON files will be stored
$jsonDir = __DIR__ . DIRECTORY_SEPARATOR . 'data_json';
if (!is_dir($jsonDir)) {
    @mkdir($jsonDir, 0755, true);
}

$exportResult = [
    'success' => false,
    'timestamp' => date('Y-m-d H:i:s'),
    'database' => DB_NAME,
    'total_tables' => 0,
    'total_rows' => 0,
    'tables' => [],
    'files_created' => []
];

try {
    $pdo = getDBConnection();

    // Fetch all tables in the current database
    $stmtTables = $pdo->query("SHOW TABLES");
    $tables = $stmtTables->fetchAll(PDO::FETCH_COLUMN);

    $fullDatabaseData = [
        'metadata' => [
            'database' => DB_NAME,
            'exported_at' => date('Y-m-d H:i:s'),
            'generator' => 'AJ Shopping Store JSON Exporter',
            'version' => '1.0'
        ],
        'tables' => []
    ];

    $totalRowsAll = 0;

    foreach ($tables as $table) {
        // Fetch table column metadata
        $colsStmt = $pdo->query("SHOW COLUMNS FROM `{$table}`");
        $columns = $colsStmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch all rows
        $rowsStmt = $pdo->query("SELECT * FROM `{$table}`");
        $rows = $rowsStmt->fetchAll(PDO::FETCH_ASSOC);
        $rowCount = count($rows);
        $totalRowsAll += $rowCount;

        $tableData = [
            'table_name' => $table,
            'row_count' => $rowCount,
            'columns' => $columns,
            'data' => $rows
        ];

        // Save individual table JSON (both data-only array and with metadata)
        $tableFile = $jsonDir . DIRECTORY_SEPARATOR . $table . '.json';
        file_put_contents($tableFile, json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        // Also save detailed table schema + data
        $tableFullFile = $jsonDir . DIRECTORY_SEPARATOR . $table . '_with_schema.json';
        file_put_contents($tableFullFile, json_encode($tableData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $fullDatabaseData['tables'][$table] = [
            'row_count' => $rowCount,
            'columns' => $columns,
            'data' => $rows
        ];

        $exportResult['tables'][$table] = [
            'rows' => $rowCount,
            'file' => 'data_json/' . $table . '.json',
            'schema_file' => 'data_json/' . $table . '_with_schema.json'
        ];
        $exportResult['files_created'][] = 'data_json/' . $table . '.json';
    }

    // Save consolidated complete database JSON
    $completeFile = $jsonDir . DIRECTORY_SEPARATOR . 'database_complete.json';
    file_put_contents($completeFile, json_encode($fullDatabaseData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

    // Also save simplified key-value table-to-data backup: database.json in root
    $simpleDbBackup = [];
    foreach ($fullDatabaseData['tables'] as $tbl => $info) {
        $simpleDbBackup[$tbl] = $info['data'];
    }
    file_put_contents(__DIR__ . DIRECTORY_SEPARATOR . 'database.json', json_encode($simpleDbBackup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

    $exportResult['success'] = true;
    $exportResult['total_tables'] = count($tables);
    $exportResult['total_rows'] = $totalRowsAll;
    $exportResult['consolidated_file'] = 'data_json/database_complete.json';
    $exportResult['root_backup_file'] = 'database.json';

} catch (Exception $e) {
    $exportResult['success'] = false;
    $exportResult['error'] = $e->getMessage();
}

// CLI Output
if ($isCli) {
    if ($exportResult['success']) {
        echo "========================================================\n";
        echo "✅ DATABASE EXPORT TO JSON COMPLETED SUCCESSFULLY!\n";
        echo "========================================================\n";
        echo "Database:       " . $exportResult['database'] . "\n";
        echo "Total Tables:   " . $exportResult['total_tables'] . "\n";
        echo "Total Records:  " . $exportResult['total_rows'] . "\n";
        echo "Export Time:    " . $exportResult['timestamp'] . "\n";
        echo "Files Created:\n";
        foreach ($exportResult['tables'] as $tbl => $info) {
            echo " - {$info['file']} ({$info['rows']} rows)\n";
        }
        echo " - {$exportResult['consolidated_file']} (Complete database with schema)\n";
        echo " - {$exportResult['root_backup_file']} (Simplified full JSON backup in root)\n";
        echo "========================================================\n";
    } else {
        echo "❌ Export failed: " . ($exportResult['error'] ?? 'Unknown error') . "\n";
    }
    exit;
}

// Browser GUI Output
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database to JSON Export - AJ Shopping Store</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { background: #f8fafc; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #1e293b; padding: 2rem 1rem; }
        .export-card { max-width: 900px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 2rem; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .badge-success { background: #dcfce7; color: #166534; font-weight: 700; padding: 4px 10px; border-radius: 9999px; font-size: 0.8rem; }
        .table-badge { background: #eff6ff; color: #1d4ed8; font-weight: 700; padding: 2px 8px; border-radius: 4px; font-size: 0.8rem; font-family: monospace; }
        .file-link { color: #2563eb; font-weight: 600; text-decoration: none; font-family: monospace; }
        .file-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="export-card">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #f1f5f9; padding-bottom: 1.25rem; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.75rem; font-weight: 800; margin: 0; color: #0f172a; display: flex; align-items: center; gap: 0.5rem;">
                    <span>📦</span> Database to JSON Exporter
                </h1>
                <p style="color: #64748b; font-size: 0.9rem; margin-top: 0.35rem;">
                    Live snapshot of all tables, schema, and records exported to JSON format.
                </p>
            </div>
            <div>
                <?php if ($exportResult['success']): ?>
                    <span class="badge-success">✓ EXPORT SUCCESSFUL</span>
                <?php else: ?>
                    <span style="background: #fee2e2; color: #b91c1c; font-weight: 700; padding: 4px 10px; border-radius: 9999px; font-size: 0.8rem;">
                        ✕ EXPORT FAILED
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($exportResult['success']): ?>
            <!-- Overview Stats -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1.25rem;">
                    <div style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Database Name</div>
                    <div style="font-size: 1.25rem; font-weight: 800; color: #0f172a; font-family: monospace; margin-top: 0.25rem;"><?php echo htmlspecialchars($exportResult['database']); ?></div>
                </div>
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1.25rem;">
                    <div style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Total Tables</div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: #2563eb; margin-top: 0.25rem;"><?php echo $exportResult['total_tables']; ?></div>
                </div>
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1.25rem;">
                    <div style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Total Records</div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: #10b981; margin-top: 0.25rem;"><?php echo $exportResult['total_rows']; ?></div>
                </div>
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1.25rem;">
                    <div style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Export Timestamp</div>
                    <div style="font-size: 0.95rem; font-weight: 700; color: #0f172a; margin-top: 0.35rem;"><?php echo $exportResult['timestamp']; ?></div>
                </div>
            </div>

            <!-- Exported Tables Table -->
            <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 1rem;">Exported JSON Files</h3>
            <div class="table-container" style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 2rem;">
                <table class="data-table" style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="background: #f1f5f9; border-bottom: 1px solid #e2e8f0;">
                            <th style="padding: 10px 14px; font-size: 0.85rem;">Table Name</th>
                            <th style="padding: 10px 14px; font-size: 0.85rem;">Rows Exported</th>
                            <th style="padding: 10px 14px; font-size: 0.85rem;">JSON Data File</th>
                            <th style="padding: 10px 14px; font-size: 0.85rem;">Schema + Data File</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($exportResult['tables'] as $tbl => $info): ?>
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 10px 14px;">
                                    <span class="table-badge"><?php echo htmlspecialchars($tbl); ?></span>
                                </td>
                                <td style="padding: 10px 14px; font-weight: 700;">
                                    <?php echo $info['rows']; ?>
                                </td>
                                <td style="padding: 10px 14px;">
                                    <a href="<?php echo htmlspecialchars($info['file']); ?>" target="_blank" class="file-link">
                                        📄 <?php echo htmlspecialchars(basename($info['file'])); ?> &nearr;
                                    </a>
                                </td>
                                <td style="padding: 10px 14px;">
                                    <a href="<?php echo htmlspecialchars($info['schema_file']); ?>" target="_blank" class="file-link">
                                        📐 <?php echo htmlspecialchars(basename($info['schema_file'])); ?> &nearr;
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Consolidated Master Backups -->
            <div style="background: #eff6ff; border: 1.5px solid #bfdbfe; border-radius: 8px; padding: 1.25rem; margin-bottom: 1.5rem;">
                <h4 style="margin: 0 0 0.5rem 0; font-size: 1rem; color: #1e40af; font-weight: 800;">
                    📁 Complete Master JSON Backups Generated
                </h4>
                <div style="display: flex; gap: 1rem; flex-wrap: wrap; margin-top: 0.75rem;">
                    <a href="database.json" target="_blank" class="btn btn-sm" style="background: #2563eb; color: #fff; font-weight: 700; padding: 8px 16px; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem;">
                        💾 Open Root backup: database.json &nearr;
                    </a>
                    <a href="data_json/database_complete.json" target="_blank" class="btn btn-sm" style="background: #0f172a; color: #fff; font-weight: 700; padding: 8px 16px; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem;">
                        🗄️ Open Full schema backup: database_complete.json &nearr;
                    </a>
                </div>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center;">
                <a href="index.php" style="color: #64748b; text-decoration: none; font-size: 0.9rem; font-weight: 600;">&larr; Back to Store</a>
                <a href="export_database_json.php" class="btn btn-sm" style="background: #10b981; color: #fff; font-weight: 700; padding: 6px 14px; border-radius: 6px; text-decoration: none;">
                    🔄 Re-Run Export Now
                </a>
            </div>
        <?php else: ?>
            <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 1.5rem; color: #991b1b;">
                <strong>Error during export:</strong> <?php echo htmlspecialchars($exportResult['error']); ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
