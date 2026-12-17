<?php
session_start();
date_default_timezone_set('Asia/Manila');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $db = new mysqli('127.0.0.1', 'root', '', 'sgc_db');
} catch (Exception $e) {
    die('Cannot connect to database: ' . $e->getMessage());
}

$db->set_charset('utf8mb4');
$db->query("SET time_zone='+08:00'");

function q($sql, $p = []) {
    global $db;
    $s = $db->prepare($sql);
    $s->execute($p);
    return $s;
}

function all($sql, $p = []) {
    return q($sql, $p)->get_result()->fetch_all(MYSQLI_ASSOC);
}

function one($sql, $p = []) {
    return all($sql, $p)[0] ?? null;
}

function e($v) {
    return htmlspecialchars((string)$v);
}

function kg($v) {
    return number_format((float)$v, 2) . ' kg';
}

$_SESSION['csrf'] ??= bin2hex(random_bytes(16));

function hidden($action) {
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">
    <input type="hidden" name="action" value="' . $action . '">
    <input type="hidden" name="token" value="' . bin2hex(random_bytes(16)) . '">';
}

function need($ok, $msg) {
    if (!$ok) throw new DomainException($msg);
}

function text($k) {
    $v = trim($_POST[$k] ?? '');
    need($v !== '' && strlen($v) <= 100,
        ucfirst($k) . ' is required (maximum 100 characters).');
    return $v;
}

function qty($k = 'qty') {
    $v = $_POST[$k] ?? '';
    need(is_numeric($v) && $v > 0 && $v <= 1000000,
        'Quantity must be more than 0 and at most 1,000,000 kg.');
    return round((float)$v, 2);
}

function pick($table, $k) {
    $r = one("SELECT * FROM $table WHERE id=?", [(int)($_POST[$k] ?? 0)]);
    need($r, 'Select a valid ' . str_replace('_id', '', $k) . '.');
    return $r['id'];
}

function stock($grain, $change) {
    q('UPDATE grain_types SET stock_kg=stock_kg+? WHERE id=?', [$change, $grain]);
}

function check_stock() {
    need(!one('SELECT id FROM grain_types WHERE stock_kg<0'),
        'Not enough available stock. Nothing was saved.');
}

function handle($fn) {
    global $db;

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

    $to = basename($_SERVER['PHP_SELF']);

    try {
        need(hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? ''),
            'Session expired. Please try again.');

        $db->begin_transaction();
        q('SELECT id FROM grain_types FOR UPDATE')->get_result();

        $r = $fn($_POST['action'] ?? '');
        $db->commit();

        $_SESSION['flash'] = ['success', 'Saved successfully.'];
        if ($r) $to = $r;

    } catch (Exception $x) {
        $db->rollback();

        $m = $x instanceof DomainException
            ? $x->getMessage()
            : ($x->getCode() == 1062
                ? 'That record already exists.'
                : ($x->getCode() == 1451
                    ? 'This record has transactions and cannot be deleted.'
                    : 'The record could not be saved.'));

        $_SESSION['flash'] = ['danger', $m];
    }

    header("Location: $to");
    exit;
}

function options($rows, $sel = 0) {
    $h = '<option value="">Select…</option>';

    foreach ($rows as $r) {
        $h .= '<option value="' . $r['id'] . '"'
            . ($r['id'] == $sel ? ' selected' : '') . '>'
            . '#' . $r['id'] . ' ' . e($r['name'])
            . (isset($r['stock_kg']) ? ' (' . kg($r['stock_kg']) . ')' : '')
            . '</option>';
    }

    return $h;
}

function top($title) {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    echo '<!doctype html><html lang="en"><head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>' . $title . ' | SGC</title>
    <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="assets/style.css">

    <style>
    nav details {
        margin: 8px 0;
    }

    nav summary {
        display: block;
        padding: 10px 14px;
        cursor: pointer;
        font-weight: bold;
        color: inherit;
        list-style: none;
        border-radius: 6px;
    }

    nav summary::-webkit-details-marker {
        display: none;
    }

    nav summary::after {
        content: "+";
        float: right;
    }

    nav details[open] summary::after {
        content: "-";
    }

    nav summary:hover {
        background: rgba(255,255,255,0.12);
    }

    nav .nav-links a {
        display: block;
        padding: 9px 14px 9px 28px;
        text-decoration: none;
        color: inherit;
    }

    nav .nav-links a:hover,
    nav .nav-links a.on {
        background: rgba(255,255,255,0.15);
        border-radius: 6px;
    }
    </style>

    </head><body><aside>
    <div class="brand"><img src="assets/logo.svg" alt="" width="40">
    <b>Sintang Grains<br>Cooperative</b></div><nav>';

    $groups = [
        'Manager' => [
            'index' => 'Dashboard',
            'reports' => 'Monthly report',
            'grains' => 'Grain types'
        ],
        'Records clerk' => [
            'farmers' => 'Farmers',
            'deliveries' => 'Deliveries'
        ],
        'Buyers' => [
            'buyers' => 'Buyers',
            'orders' => 'Orders'
        ]
    ];

    foreach ($groups as $group => $links) {
        $active = false;

        foreach ($links as $p => $l) {
            if (basename($_SERVER['PHP_SELF']) == "$p.php") {
                $active = true;
            }
        }

        echo '<details' . ($active ? ' open' : '') . '>';
        echo '<summary>' . e($group) . '</summary>';
        echo '<div class="nav-links">';

        foreach ($links as $p => $l) {
            echo '<a href="' . $p . '.php"'
                . (basename($_SERVER['PHP_SELF']) == "$p.php" ? ' class="on"' : '')
                . '>' . e($l) . '</a>';
        }

        echo '</div></details>';
    }

    echo '</nav></aside><main><h1>' . e($title) . '</h1>
    <p class="note">Demonstration system. Records marked “(Sample)” and the preloaded transactions are sample data.</p>';

    if ($f) {
        echo '<div class="alert alert-' . e($f[0]) . '">' . e($f[1]) . '</div>';
    }
}

function bottom() {
    echo '</main><script src="assets/app.js"></script></body></html>';
}

function people($table, $label) {
    handle(function($a) use ($table) {
        if ($a === 'delete') {
            q("DELETE FROM $table WHERE id=?", [(int)$_POST['id']]);
            return;
        }

        $v = [text('name'), text('address'), text('contact')];

        need(preg_match('/^[0-9+ -]{7,20}$/', $v[2]),
            'Enter a valid contact number.');

        if ($a === 'edit') {
            $v[] = (int)$_POST['id'];
            q("UPDATE $table SET name=?,address=?,contact=? WHERE id=?", $v);
        } else {
            q("INSERT INTO $table(name,address,contact) VALUES(?,?,?)", $v);
        }
    });

    top($label . 's');

    $ed = one("SELECT * FROM $table WHERE id=?", [(int)($_GET['edit'] ?? 0)]);

    echo '<form method="post" class="panel row g-2">'
        . hidden($ed ? 'edit' : 'add')
        . '<input type="hidden" name="id" value="' . ($ed['id'] ?? '') . '">';

    foreach ([
        'name' => 'Full name',
        'address' => 'Address',
        'contact' => 'Contact number'
    ] as $k => $l) {
        echo '<label class="col-md-3">' . $l
            . '<input class="form-control" name="' . $k
            . '" maxlength="' . ($k == 'contact' ? 20 : 100)
            . '" required value="' . e($ed[$k] ?? '') . '"></label>';
    }

    echo '<div class="col-md-3 align-self-end">
    <button class="btn btn-main w-100">'
        . ($ed ? 'Save changes' : 'Add ' . strtolower($label))
        . '</button></div></form>';

    $s = '%' . ($_GET['s'] ?? '') . '%';

    echo '<form class="d-flex gap-2 mb-3">
    <input class="form-control" name="s"
    placeholder="Search by ID, name or address"
    value="' . e($_GET['s'] ?? '') . '">
    <button class="btn btn-main">Search</button></form>
    <div class="panel table-responsive"><table class="table">
    <tr><th>ID</th><th>Name</th><th>Address</th>
    <th>Contact</th><th>Actions</th></tr>';

    $rows = all(
        "SELECT * FROM $table WHERE CONCAT_WS(' ',id,name,address) LIKE ? ORDER BY id DESC",
        [$s]
    );

    foreach ($rows as $r) {
        echo "<tr><td>{$r['id']}</td><td>"
            . e($r['name']) . '</td><td>'
            . e($r['address']) . '</td><td>'
            . e($r['contact']) . '</td><td class="d-flex gap-1">
            <a class="btn btn-sm btn-alt" href="?edit=' . $r['id'] . '">Edit</a>
            <form method="post" data-confirm="Delete this record?">'
            . hidden('delete')
            . '<input type="hidden" name="id" value="' . $r['id'] . '">
            <button class="btn btn-sm btn-outline-danger">Delete</button>
            </form></td></tr>';
    }

    echo '</table>' . ($rows ? '' : 'No matching records.') . '</div>';

    bottom();
}
?>

