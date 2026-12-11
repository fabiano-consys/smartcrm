<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| CONFIG
|--------------------------------------------------------------------------
*/
$dbHost = 'localhost';
$dbName = 'your_database';
$dbUser = 'your_user';
$dbPass = 'your_password';

include 'crm_001_conn.php';

$allowedOrigins = ['' => 'All', 'YTD' => 'YTD', '88A YTD' => '88A YTD'];
$allowedBillable = ['' => 'All', 'yes' => 'Yes', 'no' => 'No'];

$allowedSorts = [
    'ytd_date'        => 'ytd_date',
    'phone10'         => 'phone10',
    'origin'          => 'origin',
    'ytd_status'      => 'ytd_status',
    'converted_date'  => 'converted_date',
    'date_paid'       => 'date_paid',
    'full_name'       => 'full_name',
    'state_province'  => 'state_province',
    'age'             => 'age',
    'amnt'            => 'amnt',
    'created_at'      => 'created_at',
    'updated_at'      => 'updated_at',
];

$allowedDir = ['asc', 'desc'];

/*
|--------------------------------------------------------------------------
| DB
|--------------------------------------------------------------------------
*/
$dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

$pdo = new PDO($dsn, $dbUser, $dbPass, $options);

/*
|--------------------------------------------------------------------------
| HELPERS
|--------------------------------------------------------------------------
*/
function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function qs(array $overrides = []): string
{
    $params = $_GET;
    foreach ($overrides as $k => $v) {
        if ($v === null) {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    return '?' . http_build_query($params);
}

function cleanDateInput(?string $value): ?string
{
    $value = trim((string)$value);
    if ($value === '') {
        return null;
    }

    $dt = DateTime::createFromFormat('Y-m-d', $value);
    if ($dt && $dt->format('Y-m-d') === $value) {
        return $value;
    }

    return null;
}

/*
|--------------------------------------------------------------------------
| FILTERS
|--------------------------------------------------------------------------
*/
$filterPhone    = trim((string)($_GET['phone'] ?? ''));
$filterBillable = trim((string)($_GET['billable'] ?? ''));
$filterDateFrom = cleanDateInput($_GET['date_paid_from'] ?? '');
$filterDateTo   = cleanDateInput($_GET['date_paid_to'] ?? '');
$filterOrigin   = trim((string)($_GET['origin'] ?? ''));

$sort = trim((string)($_GET['sort'] ?? 'ytd_date'));
$dir  = strtolower(trim((string)($_GET['dir'] ?? 'desc')));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;

if (!array_key_exists($filterOrigin, $allowedOrigins)) {
    $filterOrigin = '';
}
if (!array_key_exists($filterBillable, $allowedBillable)) {
    $filterBillable = '';
}
if (!array_key_exists($sort, $allowedSorts)) {
    $sort = 'ytd_date';
}
if (!in_array($dir, $allowedDir, true)) {
    $dir = 'desc';
}

/*
|--------------------------------------------------------------------------
| WHERE CLAUSE
|--------------------------------------------------------------------------
*/
$where = [];
$params = [];

if ($filterPhone !== '') {
    $digits = preg_replace('/[^0-9]/', '', $filterPhone);
    if ($digits !== '') {
        $where[] = "phone10 LIKE :phone";
        $params[':phone'] = '%' . $digits . '%';
    }
}



if ($filterBillable === 'yes') {
    $where[] = "converted_date IS NOT NULL";
} elseif ($filterBillable === 'no') {
    $where[] = "converted_date IS NULL";
}



if ($filterDateFrom !== null) {
    $where[] = "date_paid >= :date_paid_from";
    $params[':date_paid_from'] = $filterDateFrom;
}

if ($filterDateTo !== null) {
    $where[] = "date_paid <= :date_paid_to";
    $params[':date_paid_to'] = $filterDateTo;
}

if ($filterOrigin !== '') {
    $where[] = "origin = :origin";
    $params[':origin'] = $filterOrigin;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

/*
|--------------------------------------------------------------------------
| SUMMARY
|--------------------------------------------------------------------------
*/
$summarySql = "
    SELECT
        COUNT(*) AS total_rows,
        SUM(CASE WHEN converted_date IS NOT NULL THEN 1 ELSE 0 END) AS total_billables,
        SUM(COALESCE(amnt, 0)) AS total_expected_revenue,
        AVG(CASE WHEN converted_date IS NOT NULL THEN amnt END) AS avg_ticket,
        SUM(CASE WHEN date_paid IS NOT NULL THEN 1 ELSE 0 END) AS total_paid_count,
        SUM(CASE WHEN date_paid IS NOT NULL THEN COALESCE(amnt, 0) ELSE 0 END) AS total_paid_revenue
    FROM ytd_imports
    $whereSql
";

$summaryStmt = $pdo->prepare($summarySql);
$summaryStmt->execute($params);
$summary = $summaryStmt->fetch() ?: [
    'total_rows' => 0,
    'total_billables' => 0,
    'total_revenue' => 0,
    'avg_ticket' => 0,
    'total_paid' => 0,
];

$totalRows = (int)$summary['total_rows'];
$totalBillables = (int)$summary['total_billables'];
$totalExpectedRevenue = (float)$summary['total_expected_revenue'];
$avgTicket = $summary['avg_ticket'] !== null ? (float)$summary['avg_ticket'] : 0.0;
$totalPaidCount = (int)$summary['total_paid_count'];
$totalPaidRevenue = (float)$summary['total_paid_revenue'];
$conversionPct = $totalRows > 0 ? ($totalBillables / $totalRows) * 100 : 0;

/*
|--------------------------------------------------------------------------
| PAGINATION COUNT
|--------------------------------------------------------------------------
*/
$countSql = "SELECT COUNT(*) FROM ytd_imports $whereSql";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$filteredCount = (int)$countStmt->fetchColumn();

$totalPages = max(1, (int)ceil($filteredCount / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

/*
|--------------------------------------------------------------------------
| LIST QUERY
|--------------------------------------------------------------------------
*/
$orderBy = $allowedSorts[$sort] . ' ' . strtoupper($dir);

$listSql = "
    SELECT
        id,
        origin,
        phone10,
        ytd_date,
        ytd_status,
        ytd_notes,
        converted_date,
        amnt,
        date_paid,
        full_name,
        state_province,
        age,
        created_at,
        updated_at
    FROM ytd_imports
    $whereSql
    ORDER BY $orderBy, id DESC
    LIMIT :limit OFFSET :offset
";

$listStmt = $pdo->prepare($listSql);

foreach ($params as $k => $v) {
    $listStmt->bindValue($k, $v);
}
$listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStmt->execute();

$rows = $listStmt->fetchAll();

/*
|--------------------------------------------------------------------------
| SORT LINK HELPER
|--------------------------------------------------------------------------
*/
function sortLink(string $column, string $label, string $currentSort, string $currentDir): string
{
    $nextDir = ($currentSort === $column && $currentDir === 'asc') ? 'desc' : 'asc';
    $arrow = '';

    if ($currentSort === $column) {
        $arrow = $currentDir === 'asc' ? ' ▲' : ' ▼';
    }

    return '<a href="' . h(qs(['sort' => $column, 'dir' => $nextDir, 'page' => 1])) . '">' . h($label . $arrow) . '</a>';
}
?>

    <style>

        .wrap {
            max-width: 1200px;
            margin: 0 auto;
        }
        .panel {
            background: #fff;
            border: 1px solid #ddd;
            padding: 18px;
            margin-bottom: 16px;
        }
        h1, h2 {
            margin-top: 0;
        }
        .filters-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(160px, 1fr));
            gap: 12px;
            align-items: end;
        }
        .field label {
            display: block;
            font-weight: bold;
            margin-bottom: 6px;
        }
        .field input, .field select, .field button, .field a.reset-btn {
            width: 100%;
            box-sizing: border-box;
            padding: 8px;
            font-size: 12px;
        }
        .field a.reset-btn {
            display: inline-block;
            text-align: center;
            text-decoration: none;
            background: #eee;
            color: #222;
            border: 1px solid #ccc;
        }
        .cards {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 12px;
        }
        .card {
            background: #fafafa;
            border: 1px solid #ddd;
            padding: 14px;
        }
        .card .label {
            font-size: 12px;
            color: #666;
            margin-bottom: 8px;
            text-transform: uppercase;
        }
        .card .value {
            font-size: 24px;
            font-weight: bold;
        }
        .sub {
            color: #666;
            font-size: 13px;
            margin-top: 8px;
        }
        .table-wrap {
            overflow-x: auto;
        }
        table {
            border-collapse: collapse;
           
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px 10px;
            text-align: left;
            vertical-align: top;
            white-space: nowrap;
        }
        th {
            background: #f0f0f0;
        }
        th a {
            color: #111;
            text-decoration: none;
        }
        .notes {
            white-space: normal;
            min-width: 240px;
            max-width: 420px;
        }
        .pagination {
            margin-top: 14px;
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }
        .pagination a,
        .pagination span {
            padding: 8px 10px;
            border: 1px solid #ccc;
            background: #fff;
            text-decoration: none;
            color: #111;
        }
        .pagination .current {
            background: #222;
            color: #fff;
            border-color: #222;
        }
        .small {
            font-size: 12px;
            color: #666;
        }
        .yes {
            color: green;
            font-weight: bold;
        }
        .no {
            color: #999;
            font-weight: bold;
        }
    </style>

<div class="wrap">

    <div class="panel">
        <h1>YTD Conversion Report</h1>

        <form method="get">
            <div class="filters-grid">
                <input type=hidden name="sc" value="ytd_report_main">
                <div class="field">
                    <label for="phone">Phone</label>
                    <input type="text" name="phone" id="phone" value="<?php echo h($filterPhone); ?>">
                </div>

                <div class="field">
                    <label for="billable">Billable</label>
                    <select name="billable" id="billable">
                        <?php foreach ($allowedBillable as $k => $v): ?>
                            <option value="<?php echo h($k); ?>" <?php echo $filterBillable === $k ? 'selected' : ''; ?>>
                                <?php echo h($v); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="date_paid_from">Date Paid From</label>
                    <input type="date" name="date_paid_from" id="date_paid_from" value="<?php echo h((string)$filterDateFrom); ?>">
                </div>

                <div class="field">
                    <label for="date_paid_to">Date Paid To</label>
                    <input type="date" name="date_paid_to" id="date_paid_to" value="<?php echo h((string)$filterDateTo); ?>">
                </div>

                <div class="field">
                    <label for="origin">Origin</label>
                    <select name="origin" id="origin">
                        <?php foreach ($allowedOrigins as $k => $v): ?>
                            <option value="<?php echo h($k); ?>" <?php echo $filterOrigin === $k ? 'selected' : ''; ?>>
                                <?php echo h($v); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label>&nbsp;</label>
                    <button type="submit">Apply Filters</button>
                </div>

                <div class="field">
                    <label>&nbsp;</label>
                    <a class="reset-btn" href="<?php echo h($_SERVER['PHP_SELF']); ?>">Reset</a>
                </div>
            </div>
        </form>
    </div>

    <div class="panel">
        <h2>Summary</h2>
<div class="cards">
    <div class="card">
        <div class="label">Total Rows</div>
        <div class="value"><?php echo number_format($totalRows); ?></div>
    </div>

    <div class="card">
        <div class="label">Total Billables</div>
        <div class="value"><?php echo number_format($totalBillables); ?></div>
    </div>

    <div class="card">
        <div class="label">Conversion %</div>
        <div class="value"><?php echo number_format($conversionPct, 2); ?>%</div>
    </div>

    <div class="card">
        <div class="label">Total Expected Revenue</div>
        <div class="value">$<?php echo number_format($totalExpectedRevenue, 2); ?></div>
    </div>

    <div class="card">
        <div class="label">Total Paid</div>
        <div class="value">$<?php echo number_format($totalPaidRevenue, 2); ?></div>
        <div class="sub"><?php echo number_format($totalPaidCount); ?> paid rows</div>
    </div>

    <div class="card">
        <div class="label">Avg Ticket</div>
        <div class="value">$<?php echo number_format($avgTicket, 2); ?></div>
    </div>
</div>


        <div class="sub">
            Filtered rows: <?php echo number_format($filteredCount); ?> |
            Page <?php echo number_format($page); ?> of <?php echo number_format($totalPages); ?>
        </div>
    </div>

    <div class="panel">
        <h2>List View</h2>

        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th><?php echo sortLink('origin', 'Origin', $sort, $dir); ?></th>
                    <th><?php echo sortLink('phone10', 'Phone', $sort, $dir); ?></th>
                    <th>Billable</th>
                    <th><?php echo sortLink('ytd_date', 'YTD Date', $sort, $dir); ?></th>
                    <th><?php echo sortLink('ytd_status', 'YTD Status', $sort, $dir); ?></th>
                    <th><?php echo sortLink('converted_date', 'Converted Date', $sort, $dir); ?></th>
                    <th><?php echo sortLink('date_paid', 'Date Paid', $sort, $dir); ?></th>
                    <th><?php echo sortLink('amnt', 'Amount', $sort, $dir); ?></th>
                    <th><?php echo sortLink('full_name', 'Full Name', $sort, $dir); ?></th>
                    <th><?php echo sortLink('state_province', 'State', $sort, $dir); ?></th>
                    <th><?php echo sortLink('age', 'Age', $sort, $dir); ?></th>
                    <th>Notes</th>
                    <th><?php echo sortLink('updated_at', 'Updated', $sort, $dir); ?></th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="13">No rows found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?php echo h($row['origin']); ?></td>
                            <td><?php echo h($row['phone10']); ?></td>
                            <td>
<?php if ($row['converted_date'] !== null): ?>
    <span class="yes">YES</span>
<?php else: ?>
    <span class="no">NO</span>
<?php endif; ?>
                            </td>
                            <td><?php echo h($row['ytd_date']); ?></td>
                            <td><?php echo h($row['ytd_status']); ?></td>
                            <td><?php echo h($row['converted_date']); ?></td>
                            <td><?php echo h($row['date_paid']); ?></td>
                            <td><?php echo $row['amnt'] !== null ? '$' . number_format((float)$row['amnt'], 2) : ''; ?></td>
                            <td><?php echo h($row['full_name']); ?></td>
                            <td><?php echo h($row['state_province']); ?></td>
                            <td><?php echo h($row['age']); ?></td>
                            <td class="notes"><?php echo h($row['ytd_notes']); ?></td>
                            <td class="small"><?php echo h($row['updated_at']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="<?php echo h(qs(['page' => 1])); ?>">First</a>
                <a href="<?php echo h(qs(['page' => $page - 1])); ?>">Prev</a>
            <?php endif; ?>

            <?php
            $startPage = max(1, $page - 4);
            $endPage = min($totalPages, $page + 4);

            for ($p = $startPage; $p <= $endPage; $p++):
            ?>
                <?php if ($p === $page): ?>
                    <span class="current"><?php echo $p; ?></span>
                <?php else: ?>
                    <a href="<?php echo h(qs(['page' => $p])); ?>"><?php echo $p; ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="<?php echo h(qs(['page' => $page + 1])); ?>">Next</a>
                <a href="<?php echo h(qs(['page' => $totalPages])); ?>">Last</a>
            <?php endif; ?>
        </div>
    </div>

</div>
