<?php
session_start();

// ── Guard: must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// ── Guard: only staff (owner or employee) may enter; clients go back to client.php
$session_role = $_SESSION['role'] ?? '';
if ($session_role !== 'owner' && $session_role !== 'employee') {
    header("Location: client.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "rusagraphy_db");
if ($conn->connect_error) {
    die("Connection failed.");
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// $is_owner  → true only for the super-admin (role = 'owner')
//              Controls: delete messages, Employee Management tab, register/remove employees
// $is_employee → true for regular staff (role = 'employee')
//              They can VIEW messages only
$is_owner    = ($session_role === 'owner');
$is_employee = ($session_role === 'employee');

// Alias for templates that check $is_admin (keeping backwards compat where safe)
$is_admin = $is_owner;

// ── Handle delete contact message (owner only)
$deleteMsg = '';
if ($is_owner && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $del_id = (int) $_POST['delete_id'];
    $del = $conn->prepare("DELETE FROM contacts WHERE id = ?");
    $del->bind_param("i", $del_id);
    $del->execute();
    $del->close();
    $deleteMsg = 'Message deleted.';
}

// ── Pagination config
$per_page     = 10;
$current_page = max(1, (int)($_GET['page'] ?? 1));

// ── Total count (for pagination)
$count_result = $conn->query("SELECT COUNT(*) FROM contacts");
$total_all    = (int)$count_result->fetch_row()[0];
$total_pages  = max(1, (int)ceil($total_all / $per_page));
$current_page = min($current_page, $total_pages);
$offset       = ($current_page - 1) * $per_page;

// ── Fetch page of messages
$stmt = $conn->prepare(
    "SELECT id, fullname, email, message, created_at
     FROM contacts
     ORDER BY created_at DESC
     LIMIT ? OFFSET ?"
);
$stmt->bind_param("ii", $per_page, $offset);
$stmt->execute();
$result   = $stmt->get_result();
$messages = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ── Latest sender name
$latest_name = '';
if ($total_all > 0) {
    $lq = $conn->query("SELECT fullname FROM contacts ORDER BY created_at DESC LIMIT 1");
    $latest_name = $lq->fetch_row()[0];
}

// ── Employee list (role = 'employee' only — owner is excluded from this list)
$emp_result = $conn->query(
    "SELECT id, fullname, email, stamp FROM message WHERE role = 'employee' ORDER BY stamp DESC"
);
$employees  = $emp_result->fetch_all(MYSQLI_ASSOC);
$emp_count  = count($employees);

// ── Client count (is_admin = 1 = client)
$cli_row    = $conn->query("SELECT COUNT(*) FROM message WHERE is_admin = 1")->fetch_row();
$cli_count  = (int)$cli_row[0];

// ── Admin list (role = 'owner' — shown in the new Register Admin tab)
$admin_result = $conn->query(
    "SELECT id, fullname, email, stamp FROM message WHERE role = 'owner' ORDER BY stamp ASC"
);
$admins     = $admin_result->fetch_all(MYSQLI_ASSOC);
$admin_count = count($admins);

// ── Client list with their orders
$client_result = $conn->query(
    "SELECT m.id, m.fullname, m.email, m.stamp,
            COUNT(o.id) AS order_count,
            COALESCE(SUM(o.total_rwf),0) AS total_spent
     FROM message m
     LEFT JOIN orders o ON o.client_id = m.id
     WHERE m.role = 'client'
     GROUP BY m.id
     ORDER BY m.stamp DESC"
);
$clients_list = $client_result ? $client_result->fetch_all(MYSQLI_ASSOC) : [];

// ── Recent orders (all clients, for admin view)
$orders_result = $conn->query(
    "SELECT o.id, o.items_json, o.total_rwf, o.created_at,
            m.fullname AS client_name, m.email AS client_email
     FROM orders o
     JOIN message m ON m.id = o.client_id
     ORDER BY o.created_at DESC
     LIMIT 50"
);
$all_orders = $orders_result ? $orders_result->fetch_all(MYSQLI_ASSOC) : [];
$orders_count = count($all_orders);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubutumwa — RUSAGRAPHY ROOM LIMITED</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@300;400;500;600;700&family=Source+Sans+3:ital,wght@0,300;0,400;0,600;1,300;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="templatemo-parallax-starter.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        /* ── Base ───────────────────────────────────── */
        body {
            background: #0e0e0e;
            min-height: 100vh;
            font-family: 'Source Sans 3', sans-serif;
        }

        /* ── Top nav ────────────────────────────────── */
        .dashboard-nav {
            position: fixed;
            top: 0; left: 0;
            width: 100%;
            z-index: 1000;
            background: rgba(0,0,0,0.90);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255,255,255,0.07);
        }
        .nav-inner {
            max-width: 1140px;
            margin: 0 auto;
            padding: 0 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 68px;
        }
        .nav-logo {
            font-family: 'Oswald', sans-serif;
            font-size: 17px;
            letter-spacing: 4px;
            color: #fff;
            text-decoration: none;
        }
        .nav-right { display: flex; align-items: center; gap: 18px; }
        .nav-user {
            font-size: 13px;
            color: rgba(255,255,255,0.38);
            letter-spacing: 0.4px;
        }
        .nav-user strong { color: rgba(255,255,255,0.85); font-weight: 600; }
        .nav-badge {
            display: inline-block;
            font-family: 'Oswald', sans-serif;
            font-size: 10px;
            letter-spacing: 2px;
            padding: 3px 9px;
            border: 1px solid rgba(255,255,255,0.2);
            color: rgba(255,255,255,0.5);
            text-transform: uppercase;
            margin-left: 4px;
        }
        .btn-nav-action {
            font-family: 'Oswald', sans-serif;
            font-size: 11px;
            letter-spacing: 3px;
            color: rgba(255,255,255,0.75);
            border: 1px solid rgba(255,255,255,0.28);
            padding: 8px 20px;
            background: transparent;
            cursor: pointer;
            transition: all 0.25s ease;
            text-transform: uppercase;
            text-decoration: none;
        }
        .btn-nav-action:hover { background: #fff; color: #111; border-color: #fff; }
        .btn-logout {
            font-family: 'Oswald', sans-serif;
            font-size: 11px;
            letter-spacing: 3px;
            color: rgba(255,255,255,0.45);
            border: 1px solid rgba(255,255,255,0.14);
            padding: 8px 20px;
            background: transparent;
            cursor: pointer;
            transition: all 0.25s ease;
            text-transform: uppercase;
            text-decoration: none;
        }
        .btn-logout:hover { background: #fff; color: #111; border-color: #fff; }

        /* ── Page wrapper ───────────────────────────── */
        .dashboard-wrap {
            max-width: 1140px;
            margin: 0 auto;
            padding: 108px 30px 80px;
        }

        /* ── Page heading ───────────────────────────── */
        .page-heading {
            font-family: 'Oswald', sans-serif;
            font-weight: 300;
            font-size: clamp(34px, 5.5vw, 56px);
            letter-spacing: 9px;
            color: #fff;
            text-transform: uppercase;
            margin-bottom: 4px;
            line-height: 1.1;
        }
        .page-sub {
            font-size: 12px;
            letter-spacing: 4px;
            color: rgba(255,255,255,0.28);
            text-transform: uppercase;
            margin-bottom: 36px;
        }

        /* ── Tab bar ────────────────────────────────── */
        .tab-bar {
            display: flex;
            gap: 0;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            margin-bottom: 40px;
        }
        .tab-btn {
            font-family: 'Oswald', sans-serif;
            font-size: 11px;
            letter-spacing: 3px;
            color: rgba(255,255,255,0.3);
            background: transparent;
            border: none;
            border-bottom: 2px solid transparent;
            padding: 14px 28px 12px;
            cursor: pointer;
            text-transform: uppercase;
            transition: all 0.25s;
            margin-bottom: -1px;
        }
        .tab-btn:hover { color: rgba(255,255,255,0.7); }
        .tab-btn.active {
            color: #fff;
            border-bottom-color: #fff;
        }

        /* ── Tab panels ─────────────────────────────── */
        .tab-panel { display: none; }
        .tab-panel.active { display: block; }

        /* ── Flash notice ───────────────────────────── */
        .flash-notice {
            background: rgba(255,255,255,0.06);
            border: 1px solid rgba(255,255,255,0.12);
            color: rgba(255,255,255,0.75);
            font-size: 13px;
            letter-spacing: 1px;
            padding: 12px 20px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* ── Stats strip ────────────────────────────── */
        .stats-strip {
            display: grid;
            grid-template-columns: repeat(4,1fr);
            gap: 16px;
            margin-bottom: 40px;
        }
        .stat-card {
            background: rgba(255,255,255,0.032);
            border: 1px solid rgba(255,255,255,0.08);
            padding: 26px 24px 22px;
            transition: border-color 0.25s;
        }
        .stat-card:hover { border-color: rgba(255,255,255,0.18); }
        .sc-label {
            font-size: 10px;
            letter-spacing: 3.5px;
            color: rgba(255,255,255,0.28);
            text-transform: uppercase;
            margin-bottom: 12px;
        }
        .sc-value {
            font-family: 'Oswald', sans-serif;
            font-size: 40px;
            font-weight: 300;
            color: #fff;
            line-height: 1;
        }
        .sc-value.sc-small {
            font-size: 17px;
            padding-top: 8px;
            color: rgba(255,255,255,0.75);
            font-weight: 400;
            letter-spacing: 0.3px;
        }
        .sc-value.sc-link { font-size: 13px; padding-top: 6px; }

        /* ── Section label ──────────────────────────── */
        .section-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 0 16px;
            border-bottom: 1px solid rgba(255,255,255,0.07);
            font-family: 'Oswald', sans-serif;
            font-size: 11px;
            letter-spacing: 3.5px;
            color: rgba(255,255,255,0.35);
            text-transform: uppercase;
        }
        .msg-count-badge {
            background: rgba(255,255,255,0.07);
            padding: 3px 10px;
            font-size: 11px;
            letter-spacing: 2px;
            color: rgba(255,255,255,0.45);
        }

        /* ── SEARCH BAR ─────────────────────────────── */
        .search-wrap {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 16px 18px;
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.07);
            border-top: none;
            margin-bottom: 0;
        }
        .search-icon { flex-shrink: 0; line-height: 1; }
        #searchInput {
            flex: 1;
            background: transparent;
            border: none;
            outline: none;
            font-family: 'Source Sans 3', sans-serif;
            font-size: 14px;
            font-weight: 300;
            color: #fff;
            letter-spacing: 0.4px;
        }
        #searchInput::placeholder { color: rgba(255,255,255,0.22); }
        .search-clear {
            flex-shrink: 0;
            background: none;
            border: none;
            color: rgba(255,255,255,0.25);
            cursor: pointer;
            font-size: 20px;
            line-height: 1;
            padding: 0 2px;
            transition: color 0.2s;
            display: none;
        }
        .search-clear:hover { color: rgba(255,255,255,0.7); }
        .search-result-info {
            font-size: 11px;
            letter-spacing: 2px;
            color: rgba(255,255,255,0.25);
            text-transform: uppercase;
            padding: 10px 0 4px;
            min-height: 26px;
        }

        /* ── Table ──────────────────────────────────── */
        .msg-table-wrap { margin-bottom: 40px; }

        .msg-table {
            width: 100%;
            border-collapse: collapse;
        }
        .msg-table th {
            font-family: 'Oswald', sans-serif;
            font-size: 10px;
            letter-spacing: 3px;
            color: rgba(255,255,255,0.25);
            text-transform: uppercase;
            text-align: left;
            padding: 12px 18px;
            border-bottom: 1px solid rgba(255,255,255,0.07);
            white-space: nowrap;
        }
        .msg-table td {
            font-size: 14px;
            color: rgba(255,255,255,0.68);
            padding: 20px 18px;
            border-bottom: 1px solid rgba(255,255,255,0.04);
            vertical-align: top;
            line-height: 1.65;
        }
        .msg-table tr:last-child td { border-bottom: none; }
        .msg-table tbody tr { transition: background 0.2s; }
        .msg-table tbody tr:hover td { background: rgba(255,255,255,0.025); }
        .msg-table tbody tr.search-hidden { display: none; }

        mark {
            background: rgba(255,210,80,0.22);
            color: #fff;
            border-radius: 2px;
            padding: 0 2px;
        }

        .msg-sender { font-weight: 600; color: #fff; font-size: 14px; }
        .msg-email {
            font-size: 11px;
            color: rgba(255,255,255,0.28);
            letter-spacing: 0.3px;
            margin-top: 4px;
        }
        .msg-date {
            font-size: 11px;
            color: rgba(255,255,255,0.25);
            white-space: nowrap;
            letter-spacing: 0.5px;
        }
        .msg-preview { max-width: 440px; }
        .msg-preview p { margin: 0; color: rgba(255,255,255,0.65); }

        .no-results-row td {
            text-align: center;
            color: rgba(255,255,255,0.2) !important;
            font-size: 13px;
            letter-spacing: 2px;
            padding: 50px 18px !important;
        }

        /* ── Action buttons ─────────────────────────── */
        .btn-delete, .btn-remove {
            font-family: 'Oswald', sans-serif;
            font-size: 10px;
            letter-spacing: 2px;
            color: rgba(255,255,255,0.25);
            border: 1px solid rgba(255,255,255,0.10);
            background: transparent;
            padding: 6px 14px;
            cursor: pointer;
            text-transform: uppercase;
            transition: all 0.25s;
            white-space: nowrap;
        }
        .btn-delete:hover, .btn-remove:hover {
            color: #fff;
            border-color: rgba(255,80,80,0.7);
            background: rgba(255,60,60,0.12);
        }

        /* ── Empty state ────────────────────────────── */
        .empty-state {
            text-align: center;
            padding: 70px 20px;
            color: rgba(255,255,255,0.18);
            font-size: 14px;
            letter-spacing: 2px;
        }
        .empty-icon { font-size: 36px; margin-bottom: 16px; opacity: 0.25; }

        /* ── PAGINATION ─────────────────────────────── */
        .pagination-wrap {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 26px 0 8px;
            border-top: 1px solid rgba(255,255,255,0.06);
            flex-wrap: wrap;
            gap: 16px;
        }
        .pagination-info {
            font-size: 11px;
            letter-spacing: 2px;
            color: rgba(255,255,255,0.25);
            text-transform: uppercase;
        }
        .pagination-nav {
            display: flex;
            align-items: center;
            gap: 5px;
            flex-wrap: wrap;
        }
        .page-btn {
            font-family: 'Oswald', sans-serif;
            font-size: 11px;
            letter-spacing: 2px;
            color: rgba(255,255,255,0.45);
            border: 1px solid rgba(255,255,255,0.10);
            background: transparent;
            padding: 7px 15px;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-block;
            text-transform: uppercase;
        }
        .page-btn:hover { border-color: rgba(255,255,255,0.35); color: #fff; }
        .page-btn.active { background: rgba(255,255,255,0.10); border-color: rgba(255,255,255,0.30); color: #fff; }
        .page-btn.disabled { opacity: 0.2; pointer-events: none; }
        .page-ellipsis { font-size: 13px; color: rgba(255,255,255,0.2); padding: 0 4px; line-height: 1; }

        /* ── Back link ──────────────────────────────── */
        .back-link {
            font-family: 'Oswald', sans-serif;
            font-size: 12px;
            letter-spacing: 3px;
            color: rgba(255,255,255,0.35);
            text-transform: uppercase;
            text-decoration: none;
            border-bottom: 1px solid rgba(255,255,255,0.12);
            padding-bottom: 2px;
            transition: color 0.25s, border-color 0.25s;
        }
        .back-link:hover { color: #fff; border-color: rgba(255,255,255,0.5); }

        /* ── Employee section extras ─────────────────  */
        .emp-role-badge {
            display: inline-block;
            font-family: 'Oswald', sans-serif;
            font-size: 9px;
            letter-spacing: 2px;
            padding: 2px 8px;
            border: 1px solid rgba(255,255,255,0.15);
            color: rgba(255,255,255,0.4);
            text-transform: uppercase;
            margin-top: 4px;
        }
        .emp-self-badge {
            display: inline-block;
            font-family: 'Oswald', sans-serif;
            font-size: 9px;
            letter-spacing: 2px;
            padding: 2px 8px;
            border: 1px solid rgba(180,255,180,0.2);
            color: rgba(180,255,180,0.55);
            text-transform: uppercase;
            margin-top: 4px;
        }

        /* ── Modal (Register Employee) ─────────────── */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 2000;
            background: rgba(0,0,0,0.80);
            backdrop-filter: blur(6px);
            justify-content: center;
            align-items: center;
        }
        .modal-overlay.open { display: flex; }

        .modal-box {
            background: #1a1a1a;
            border: 1px solid rgba(255,255,255,0.15);
            width: 440px;
            max-width: 92vw;
            padding: 48px 40px;
            position: relative;
            animation: modalPop 0.35s cubic-bezier(0.22,1,0.36,1);
        }
        @keyframes modalPop {
            from { transform: translateY(24px) scale(0.97); opacity: 0; }
            to   { transform: translateY(0) scale(1); opacity: 1; }
        }
        .modal-close {
            position: absolute; top: 16px; right: 20px;
            font-size: 22px; color: rgba(255,255,255,0.4);
            background: none; border: none; cursor: pointer;
            line-height: 1; transition: color 0.2s;
        }
        .modal-close:hover { color: #fff; }
        .modal-box h2 {
            font-family: 'Oswald', sans-serif;
            font-weight: 300;
            font-size: 26px;
            letter-spacing: 6px;
            color: #fff;
            text-align: center;
            margin-bottom: 6px;
            text-transform: uppercase;
        }
        .modal-badge {
            display: block;
            text-align: center;
            font-family: 'Oswald', sans-serif;
            font-size: 10px;
            letter-spacing: 3px;
            color: rgba(255,255,255,0.28);
            text-transform: uppercase;
            margin-bottom: 28px;
        }
        .modal-box input, .modal-box select {
            width: 100%;
            font-family: 'Source Sans 3', sans-serif;
            font-size: 14px;
            font-weight: 300;
            color: #fff;
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.18);
            padding: 14px 18px;
            outline: none;
            margin-bottom: 14px;
            transition: border-color 0.3s;
            box-sizing: border-box;
            appearance: none;
        }
        .modal-box input:focus, .modal-box select:focus { border-color: rgba(255,255,255,0.6); }
        .modal-box input::placeholder { color: rgba(255,255,255,0.35); }
        .modal-box select option { background: #1a1a1a; }

        .modal-box .btn-submit {
            width: 100%;
            text-align: center;
            margin-top: 8px;
            font-family: 'Oswald', sans-serif;
            font-size: 13px;
            font-weight: 400;
            letter-spacing: 4px;
            color: #fff;
            background: transparent;
            border: 1px solid rgba(255,255,255,0.4);
            padding: 16px 45px;
            cursor: pointer;
            transition: all 0.3s;
            text-transform: uppercase;
        }
        .modal-box .btn-submit:hover { background: #fff; color: #111; border-color: #fff; }

        /* ── Footer ─────────────────────────────────── */
        .dashboard-footer {
            text-align: center;
            padding: 24px 20px;
            font-size: 12px;
            color: rgba(255,255,255,0.15);
            letter-spacing: 1px;
            border-top: 1px solid rgba(255,255,255,0.05);
        }

        /* ── Responsive ─────────────────────────────── */
        @media (max-width: 1000px) {
            .stats-strip { grid-template-columns: repeat(2,1fr); }
        }
        @media (max-width: 768px) {
            .stats-strip { grid-template-columns: 1fr; }
            .nav-user, .nav-badge { display: none; }
            .dashboard-wrap { padding: 88px 16px 40px; }
            .msg-table th:nth-child(3), .msg-table td:nth-child(3) { display: none; }
            .msg-table th:nth-child(4), .msg-table td:nth-child(4) { display: none; }
            .pagination-wrap { flex-direction: column; align-items: flex-start; }
            .tab-btn { padding: 12px 14px 10px; font-size: 10px; }
        }
    </style>
</head>
<body>

<!-- ── Navigation ───────────────────────────────── -->
<nav class="dashboard-nav">
    <div class="nav-inner">
        <a href="index.php" class="nav-logo">RUSAGRAPHY ROOM LIMITED</a>
        <div class="nav-right">
            <span class="nav-user">
                Logged in as <strong><?= htmlspecialchars($user_name) ?></strong>
                <span class="nav-badge"><?= $is_owner ? 'Owner' : 'Employee' ?></span>
            </span>
            <?php if ($is_owner): ?>
            <button class="btn-nav-action" id="openEmpModal">+ Register Employee</button>
            <?php endif; ?>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </div>
</nav>

<!-- ── Dashboard ────────────────────────────────── -->
<div class="dashboard-wrap">

    <h1 class="page-heading">Dashboard</h1>
    <p class="page-sub"><?= $is_owner ? 'Owner panel' : 'Employee panel' ?> — RUSAGRAPHY ROOM LIMITED</p>

    <?php if ($deleteMsg): ?>
    <div class="flash-notice">
        <span>✓</span> <?= htmlspecialchars($deleteMsg) ?>
    </div>
    <?php endif; ?>

    <!-- Stats strip -->
    <div class="stats-strip">
        <div class="stat-card">
            <div class="sc-label">Total messages</div>
            <div class="sc-value"><?= $total_all ?></div>
        </div>
        <div class="stat-card">
            <div class="sc-label">Registered clients</div>
            <div class="sc-value"><?= $cli_count ?></div>
        </div>
        <div class="stat-card">
            <div class="sc-label">Staff members</div>
            <div class="sc-value"><?= $emp_count ?></div>
        </div>
        <div class="stat-card">
            <div class="sc-label">Latest message from</div>
            <div class="sc-value sc-small">
                <?= $total_all > 0 ? htmlspecialchars($latest_name) : '—' ?>
            </div>
        </div>
    </div>

    <!-- ── Tab bar ────────────────────────────────── -->
    <div class="tab-bar">
        <button class="tab-btn active" data-tab="messages">Ubutumwa / Messages</button>
        <?php if ($is_admin): ?>
        <button class="tab-btn" data-tab="employees">Employee Management</button>
        <button class="tab-btn" data-tab="clients">Clients &amp; Orders</button>
        <button class="tab-btn" data-tab="admins">Admin Accounts</button>
        <?php endif; ?>
    </div>

    <!-- ══════════════════════════════════════════════
         TAB 1 — MESSAGES
    ═══════════════════════════════════════════════ -->
    <div class="tab-panel active" id="tab-messages">

        <div class="msg-table-wrap">

            <!-- Section header -->
            <div class="section-label">
                <span>Inbox</span>
                <span class="msg-count-badge" id="visibleCount">
                    <?= $total_all ?> MESSAGE<?= $total_all !== 1 ? 'S' : '' ?>
                </span>
            </div>

            <!-- SEARCH BAR -->
            <div class="search-wrap">
                <span class="search-icon">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
                        <circle cx="6.5" cy="6.5" r="5" stroke="rgba(255,255,255,0.35)" stroke-width="1.4"/>
                        <line x1="10.5" y1="10.5" x2="14" y2="14"
                              stroke="rgba(255,255,255,0.35)" stroke-width="1.4" stroke-linecap="round"/>
                    </svg>
                </span>
                <input
                    type="text"
                    id="searchInput"
                    placeholder="Search by name, email or message…"
                    autocomplete="off"
                    spellcheck="false"
                >
                <button class="search-clear" id="searchClear" title="Clear">×</button>
            </div>
            <div class="search-result-info" id="searchResultInfo"></div>

            <?php if ($total_all === 0): ?>
                <div class="empty-state">
                    <div class="empty-icon">✉</div>
                    <p>No messages yet. Share your portfolio to start receiving them.</p>
                </div>

            <?php else: ?>
            <table class="msg-table" id="msgTable">
                <thead>
                    <tr>
                        <th>From</th>
                        <th>Message</th>
                        <th>Date</th>
                        <?php if ($is_admin): ?><th></th><?php endif; ?>
                    </tr>
                </thead>
                <tbody id="msgBody">
                    <?php foreach ($messages as $msg): ?>
                    <tr
                        data-name="<?= htmlspecialchars(strtolower($msg['fullname'])) ?>"
                        data-email="<?= htmlspecialchars(strtolower($msg['email'])) ?>"
                        data-msg="<?= htmlspecialchars(strtolower($msg['message'])) ?>"
                    >
                        <td>
                            <div class="msg-sender"><?= htmlspecialchars($msg['fullname']) ?></div>
                            <div class="msg-email"><?= htmlspecialchars($msg['email']) ?></div>
                        </td>
                        <td class="msg-preview">
                            <p><?= nl2br(htmlspecialchars($msg['message'])) ?></p>
                        </td>
                        <td class="msg-date">
                            <?= date('d M Y', strtotime($msg['created_at'])) ?><br>
                            <span style="color:rgba(255,255,255,0.18);"><?= date('H:i', strtotime($msg['created_at'])) ?></span>
                        </td>
                        <?php if ($is_admin): ?>
                        <td>
                            <form method="POST" class="delete-form" data-name="<?= htmlspecialchars($msg['fullname']) ?>">
                                <input type="hidden" name="delete_id" value="<?= (int)$msg['id'] ?>">
                                <button type="submit" class="btn-delete">Delete</button>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- PAGINATION -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination-wrap" id="paginationWrap">
                <div class="pagination-info">
                    Page <?= $current_page ?> of <?= $total_pages ?>
                    &nbsp;·&nbsp; <?= $total_all ?> total message<?= $total_all !== 1 ? 's' : '' ?>
                </div>
                <nav class="pagination-nav" aria-label="Page navigation">
                    <?php if ($current_page <= 1): ?>
                        <span class="page-btn disabled">← Prev</span>
                    <?php else: ?>
                        <a href="?page=<?= $current_page - 1 ?>" class="page-btn">← Prev</a>
                    <?php endif; ?>
                    <?php
                    $shown = [];
                    for ($i = 1; $i <= $total_pages; $i++) {
                        if ($i === 1 || $i === $total_pages || abs($i - $current_page) <= 2) $shown[] = $i;
                    }
                    $prev_p = null;
                    foreach ($shown as $p):
                        if ($prev_p !== null && $p - $prev_p > 1): ?>
                            <span class="page-ellipsis">…</span>
                        <?php endif;
                        $prev_p = $p; ?>
                        <a href="?page=<?= $p ?>" class="page-btn <?= $p === $current_page ? 'active' : '' ?>"
                           <?= $p === $current_page ? 'aria-current="page"' : '' ?>><?= $p ?></a>
                    <?php endforeach; ?>
                    <?php if ($current_page >= $total_pages): ?>
                        <span class="page-btn disabled">Next →</span>
                    <?php else: ?>
                        <a href="?page=<?= $current_page + 1 ?>" class="page-btn">Next →</a>
                    <?php endif; ?>
                </nav>
            </div>
            <?php endif; ?>
            <?php endif; ?>

        </div><!-- /.msg-table-wrap -->
    </div><!-- /#tab-messages -->

    <!-- ══════════════════════════════════════════════
         TAB 2 — EMPLOYEE MANAGEMENT (admin only)
    ═══════════════════════════════════════════════ -->
    <?php if ($is_admin): ?>
    <div class="tab-panel" id="tab-employees">

        <div class="msg-table-wrap">
            <div class="section-label">
                <span>Staff / Employees</span>
                <span class="msg-count-badge"><?= $emp_count ?> STAFF</span>
            </div>

            <?php if ($emp_count === 0): ?>
                <div class="empty-state">
                    <div class="empty-icon">👤</div>
                    <p>No employees yet. Use the "+ Register Employee" button to add staff.</p>
                </div>
            <?php else: ?>
            <table class="msg-table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Email</th>
                        <th>Registered</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($employees as $emp): ?>
                    <tr>
                        <td>
                            <div class="msg-sender"><?= htmlspecialchars($emp['fullname']) ?></div>
                            <?php if ((int)$emp['id'] === (int)$user_id): ?>
                                <span class="emp-self-badge">You</span>
                            <?php else: ?>
                                <span class="emp-role-badge">Staff</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="msg-email" style="font-size:13px;color:rgba(255,255,255,0.55);">
                                <?= htmlspecialchars($emp['email']) ?>
                            </div>
                        </td>
                        <td class="msg-date">
                            <?= date('d M Y', strtotime($emp['stamp'])) ?><br>
                            <span style="color:rgba(255,255,255,0.18);"><?= date('H:i', strtotime($emp['stamp'])) ?></span>
                        </td>
                        <td>
                            <?php if ((int)$emp['id'] !== (int)$user_id): ?>
                            <button
                                class="btn-remove emp-remove-btn"
                                data-id="<?= (int)$emp['id'] ?>"
                                data-name="<?= htmlspecialchars($emp['fullname']) ?>"
                            >Remove</button>
                            <?php else: ?>
                            <span style="font-size:10px;letter-spacing:2px;color:rgba(255,255,255,0.15);">CURRENT</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

    </div><!-- /#tab-employees -->
    <?php endif; ?>

    <!-- ══════════════════════════════════════════════
         TAB 3 — CLIENTS & ORDERS (admin only)
    ═══════════════════════════════════════════════ -->
    <?php if ($is_admin): ?>
    <div class="tab-panel" id="tab-clients">

        <!-- Orders summary -->
        <div class="msg-table-wrap">
            <div class="section-label">
                <span>Recent Orders / Enquiries</span>
                <span class="msg-count-badge"><?= $orders_count ?> ORDER<?= $orders_count !== 1 ? 'S' : '' ?></span>
            </div>

            <?php if ($orders_count === 0): ?>
                <div class="empty-state">
                    <div class="empty-icon">🛒</div>
                    <p>No orders yet. When clients book packages, they will appear here.</p>
                </div>
            <?php else: ?>
            <table class="msg-table">
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Items Ordered</th>
                        <th>Total (RWF)</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_orders as $ord):
                        $items = json_decode($ord['items_json'], true) ?: [];
                        $item_names = array_map(fn($i) => htmlspecialchars($i['name'] ?? '?'), array_values($items));
                    ?>
                    <tr>
                        <td>
                            <div class="msg-sender"><?= htmlspecialchars($ord['client_name']) ?></div>
                            <div class="msg-email"><?= htmlspecialchars($ord['client_email']) ?></div>
                        </td>
                        <td>
                            <div style="font-size:13px;color:rgba(255,255,255,0.65);line-height:1.7;">
                                <?= implode('<br>', $item_names) ?>
                            </div>
                        </td>
                        <td>
                            <span style="font-family:'Oswald',sans-serif;font-size:18px;font-weight:300;color:#fff;">
                                <?= number_format((int)$ord['total_rwf']) ?>
                            </span>
                            <span style="font-size:10px;letter-spacing:2px;color:rgba(255,255,255,0.3);margin-left:4px;">RWF</span>
                        </td>
                        <td class="msg-date">
                            <?= date('d M Y', strtotime($ord['created_at'])) ?><br>
                            <span style="color:rgba(255,255,255,0.18);"><?= date('H:i', strtotime($ord['created_at'])) ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

        <!-- Registered clients list -->
        <div class="msg-table-wrap" style="margin-top:40px;">
            <div class="section-label">
                <span>Registered Clients</span>
                <span class="msg-count-badge"><?= count($clients_list) ?> CLIENT<?= count($clients_list) !== 1 ? 'S' : '' ?></span>
            </div>
            <?php if (empty($clients_list)): ?>
                <div class="empty-state">
                    <div class="empty-icon">👤</div>
                    <p>No clients registered yet.</p>
                </div>
            <?php else: ?>
            <table class="msg-table">
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Email</th>
                        <th>Orders</th>
                        <th>Total Spent</th>
                        <th>Registered</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clients_list as $cl): ?>
                    <tr>
                        <td><div class="msg-sender"><?= htmlspecialchars($cl['fullname']) ?></div></td>
                        <td><div class="msg-email" style="font-size:13px;color:rgba(255,255,255,0.55);"><?= htmlspecialchars($cl['email']) ?></div></td>
                        <td>
                            <span style="font-family:'Oswald',sans-serif;font-size:20px;font-weight:300;color:#fff;"><?= (int)$cl['order_count'] ?></span>
                        </td>
                        <td>
                            <?php if ((int)$cl['total_spent'] > 0): ?>
                            <span style="font-family:'Oswald',sans-serif;font-size:16px;font-weight:300;color:#fff;"><?= number_format((int)$cl['total_spent']) ?> <span style="font-size:10px;letter-spacing:2px;color:rgba(255,255,255,0.3);">RWF</span></span>
                            <?php else: ?>
                            <span style="font-size:11px;letter-spacing:2px;color:rgba(255,255,255,0.2);">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="msg-date">
                            <?= date('d M Y', strtotime($cl['stamp'])) ?><br>
                            <span style="color:rgba(255,255,255,0.18);"><?= date('H:i', strtotime($cl['stamp'])) ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

    </div><!-- /#tab-clients -->

    <!-- ══════════════════════════════════════════════
         TAB 4 — ADMIN ACCOUNTS (owner only)
    ═══════════════════════════════════════════════ -->
    <div class="tab-panel" id="tab-admins">

        <div class="msg-table-wrap">
            <div class="section-label">
                <span>Admin Accounts</span>
                <span class="msg-count-badge"><?= $admin_count ?> ADMIN<?= $admin_count !== 1 ? 'S' : '' ?></span>
            </div>

            <table class="msg-table">
                <thead>
                    <tr>
                        <th>Admin</th>
                        <th>Email</th>
                        <th>Registered</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="adminBody">
                    <?php foreach ($admins as $adm): ?>
                    <tr id="admin-row-<?= (int)$adm['id'] ?>">
                        <td>
                            <div class="msg-sender"><?= htmlspecialchars($adm['fullname']) ?></div>
                            <?php if ((int)$adm['id'] === (int)$user_id): ?>
                                <span class="emp-self-badge">You</span>
                            <?php else: ?>
                                <span class="emp-role-badge">Owner</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="msg-email" style="font-size:13px;color:rgba(255,255,255,0.55);">
                                <?= htmlspecialchars($adm['email']) ?>
                            </div>
                        </td>
                        <td class="msg-date">
                            <?= date('d M Y', strtotime($adm['stamp'])) ?><br>
                            <span style="color:rgba(255,255,255,0.18);"><?= date('H:i', strtotime($adm['stamp'])) ?></span>
                        </td>
                        <td>
                            <?php if ((int)$adm['id'] !== (int)$user_id): ?>
                            <button
                                class="btn-remove admin-remove-btn"
                                data-id="<?= (int)$adm['id'] ?>"
                                data-name="<?= htmlspecialchars($adm['fullname']) ?>"
                            >Remove</button>
                            <?php else: ?>
                            <span style="font-size:10px;letter-spacing:2px;color:rgba(255,255,255,0.15);">CURRENT</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div style="margin-top:24px;">
                <button class="btn-nav-action" id="openAdminModal" style="font-size:11px;letter-spacing:3px;padding:10px 24px;">+ Register New Admin</button>
            </div>
        </div>

    </div><!-- /#tab-admins -->
    <?php endif; ?>

</div><!-- /.dashboard-wrap -->

<footer class="dashboard-footer">
    &copy; 2026 RUSAGRAPHY ROOM LIMITED &mdash; Staff dashboard
</footer>

<!-- ══ Register Employee Modal ════════════════════ -->
<?php if ($is_admin): ?>
<div class="modal-overlay" id="empModal">
    <div class="modal-box">
        <button class="modal-close" id="closeEmpModal">&times;</button>
        <h2>Register Employee</h2>
        <span class="modal-badge">Staff Account — Admin Access</span>
        <form id="empRegisterForm">
            <input type="text"     name="fullname" placeholder="Full Name"     required>
            <input type="email"    name="email"    placeholder="Email Address" required>
            <input type="password" name="password" placeholder="Temporary Password" required>
            <select name="role">
                <option value="Photographer">Photographer</option>
                <option value="Editor">Editor / Retoucher</option>
                <option value="Coordinator">Event Coordinator</option>
                <option value="Manager">Manager</option>
                <option value="Employee">General Employee</option>
            </select>
            <button type="submit" class="btn-submit">CREATE EMPLOYEE ACCOUNT</button>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ══ Register Admin Modal ════════════════════════ -->
<?php if ($is_admin): ?>
<div class="modal-overlay" id="adminModal">
    <div class="modal-box">
        <button class="modal-close" id="closeAdminModal">&times;</button>
        <h2>Register Admin</h2>
        <span class="modal-badge">Full Owner Access — Use with care</span>
        <form id="adminRegisterForm">
            <input type="text"     name="fullname" placeholder="Full Name"     required>
            <input type="email"    name="email"    placeholder="Email Address" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" class="btn-submit">CREATE ADMIN ACCOUNT</button>
        </form>
    </div>
</div>
<?php endif; ?>
<script>
// ── Tab switching ────────────────────────────────
document.querySelectorAll('.tab-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
    });
});

// ── Confirm before delete contact message ────────
document.querySelectorAll('.delete-form').forEach(function(form) {
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        var name = this.dataset.name;
        Swal.fire({
            title: 'Delete this message?',
            text: 'Message from "' + name + '" will be permanently removed.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#cc3333',
            background: '#1a1a1a',
            color: '#fff'
        }).then(function(result) {
            if (result.isConfirmed) { form.submit(); }
        });
    });
});

// ── Employee modal open/close ─────────────────────
<?php if ($is_owner): ?>
var empModal  = document.getElementById('empModal');
var openEmpBtn  = document.getElementById('openEmpModal');
var closeEmpBtn = document.getElementById('closeEmpModal');

openEmpBtn.addEventListener('click', function () { empModal.classList.add('open'); });
closeEmpBtn.addEventListener('click', function () { empModal.classList.remove('open'); });
empModal.addEventListener('click', function (e) { if (e.target === empModal) empModal.classList.remove('open'); });

// ── Register employee form submit ─────────────────
document.getElementById('empRegisterForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var fd = new FormData(this);
    fd.append('action', 'register_employee');

    fetch('message.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(function (data) {
            if (data.status === 'success') {
                empModal.classList.remove('open');
                document.getElementById('empRegisterForm').reset();
                Swal.fire({
                    icon: 'success',
                    title: 'Employee Registered!',
                    text: data.message,
                    confirmButtonColor: '#ffffff',
                    background: '#1a1a1a',
                    color: '#ffffff',
                    timer: 2500,
                    timerProgressBar: true,
                    showConfirmButton: false
                }).then(function () { location.reload(); });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: data.message,
                    confirmButtonColor: '#ffffff',
                    background: '#1a1a1a',
                    color: '#ffffff'
                });
            }
        });
});

// ── Remove employee ──────────────────────────────
document.querySelectorAll('.emp-remove-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var empId   = this.dataset.id;
        var empName = this.dataset.name;
        var row     = this.closest('tr');

        Swal.fire({
            title: 'Remove employee?',
            text: '"' + empName + '" will lose access to the staff panel.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, remove',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#cc3333',
            background: '#1a1a1a',
            color: '#fff'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            var fd = new FormData();
            fd.append('action', 'delete_employee');
            fd.append('emp_id', empId);

            fetch('message.php', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(function (data) {
                    if (data.status === 'success') {
                        row.style.opacity = '0';
                        row.style.transition = 'opacity 0.4s';
                        setTimeout(function () { row.remove(); }, 400);
                        Swal.fire({
                            icon: 'success',
                            title: 'Removed',
                            text: empName + ' has been removed.',
                            confirmButtonColor: '#ffffff',
                            background: '#1a1a1a',
                            color: '#ffffff',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    } else {
                        Swal.fire({ icon: 'error', title: 'Error', text: data.message, background: '#1a1a1a', color: '#fff' });
                    }
                });
        });
    });
});

// ── Admin modal open/close ────────────────────────
var adminModal    = document.getElementById('adminModal');
var openAdminBtn  = document.getElementById('openAdminModal');
var closeAdminBtn = document.getElementById('closeAdminModal');

openAdminBtn.addEventListener('click', function () { adminModal.classList.add('open'); });
closeAdminBtn.addEventListener('click', function () { adminModal.classList.remove('open'); });
adminModal.addEventListener('click', function (e) { if (e.target === adminModal) adminModal.classList.remove('open'); });

// ── Register admin form submit ────────────────────
document.getElementById('adminRegisterForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var fd = new FormData(this);
    fd.append('action', 'register_admin');

    fetch('message.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(function (data) {
            if (data.status === 'success') {
                adminModal.classList.remove('open');
                document.getElementById('adminRegisterForm').reset();
                Swal.fire({
                    icon: 'success',
                    title: 'Admin Registered!',
                    text: data.message,
                    confirmButtonColor: '#ffffff',
                    background: '#1a1a1a',
                    color: '#ffffff',
                    timer: 2500,
                    timerProgressBar: true,
                    showConfirmButton: false
                }).then(function () { location.reload(); });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: data.message,
                    confirmButtonColor: '#ffffff',
                    background: '#1a1a1a',
                    color: '#ffffff'
                });
            }
        });
});

// ── Remove admin ─────────────────────────────────
document.querySelectorAll('.admin-remove-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var adminId   = this.dataset.id;
        var adminName = this.dataset.name;
        var row       = document.getElementById('admin-row-' + adminId);

        Swal.fire({
            title: 'Remove admin?',
            text: '"' + adminName + '" will lose owner access.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, remove',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#cc3333',
            background: '#1a1a1a',
            color: '#fff'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            var fd = new FormData();
            fd.append('action', 'delete_admin');
            fd.append('admin_id', adminId);

            fetch('message.php', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(function (data) {
                    if (data.status === 'success') {
                        if (row) {
                            row.style.opacity = '0';
                            row.style.transition = 'opacity 0.4s';
                            setTimeout(function () { row.remove(); }, 400);
                        }
                        Swal.fire({
                            icon: 'success',
                            title: 'Removed',
                            text: adminName + ' has been removed.',
                            confirmButtonColor: '#ffffff',
                            background: '#1a1a1a',
                            color: '#ffffff',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    } else {
                        Swal.fire({ icon: 'error', title: 'Error', text: data.message, background: '#1a1a1a', color: '#fff' });
                    }
                });
        });
    });
});
<?php endif; // is_owner ?>

// ── Live Search ──────────────────────────────────
(function () {
    var input      = document.getElementById('searchInput');
    var clearBtn   = document.getElementById('searchClear');
    var resultInfo = document.getElementById('searchResultInfo');
    var countBadge = document.getElementById('visibleCount');
    var paginWrap  = document.getElementById('paginationWrap');
    var tbody      = document.getElementById('msgBody');
    if (!input || !tbody) return;

    var rows        = Array.from(tbody.querySelectorAll('tr[data-name]'));
    var noResultRow = null;
    var grandTotal  = <?= $total_all ?>;
    var pageCount   = rows.length;

    function esc(s) {
        return s.replace(/&/g,'&amp;').replace(/</g,'&lt;')
                .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
    function escRe(s) { return s.replace(/[.*+?^${}()|[\]\\]/g,'\\$&'); }

    function highlight(text, term) {
        if (!term) return esc(text);
        return esc(text).replace(new RegExp('(' + escRe(term) + ')','gi'), '<mark>$1</mark>');
    }

    rows.forEach(function(row) {
        row._origName  = row.querySelector('.msg-sender').textContent;
        row._origEmail = row.querySelector('.msg-email').textContent;
        var pEl        = row.querySelector('.msg-preview p');
        row._origMsg   = pEl ? pEl.textContent : '';
    });

    function applySearch() {
        var term  = input.value.trim();
        var lower = term.toLowerCase();

        clearBtn.style.display = term ? 'block' : 'none';
        if (paginWrap) paginWrap.style.display = term ? 'none' : '';

        var visible = 0;

        rows.forEach(function(row) {
            var match = !term ||
                        row.dataset.name.includes(lower)  ||
                        row.dataset.email.includes(lower) ||
                        row.dataset.msg.includes(lower);

            row.classList.toggle('search-hidden', !match);
            row.querySelector('.msg-sender').innerHTML  = match ? highlight(row._origName, term) : esc(row._origName);
            row.querySelector('.msg-email').innerHTML   = match ? highlight(row._origEmail, term) : esc(row._origEmail);
            var pEl = row.querySelector('.msg-preview p');
            if (pEl) pEl.innerHTML = match ? highlight(row._origMsg, term) : esc(row._origMsg);
            if (match) visible++;
        });

        if (term && visible === 0) {
            if (!noResultRow) {
                noResultRow = document.createElement('tr');
                noResultRow.className = 'no-results-row';
                var cols = <?= $is_owner ? 4 : 3 ?>;
                noResultRow.innerHTML = '<td colspan="' + cols + '">No messages match your search on this page.</td>';
                tbody.appendChild(noResultRow);
            }
            noResultRow.style.display = '';
        } else if (noResultRow) {
            noResultRow.style.display = 'none';
        }

        if (term) {
            countBadge.textContent = visible + ' RESULT' + (visible !== 1 ? 'S' : '') + ' ON PAGE';
            resultInfo.textContent = visible + ' of ' + pageCount + ' on this page match — search covers current page only';
        } else {
            countBadge.textContent = grandTotal + ' MESSAGE' + (grandTotal !== 1 ? 'S' : '');
            resultInfo.textContent = '';
        }
    }

    input.addEventListener('input', applySearch);
    clearBtn.addEventListener('click', function () { input.value = ''; applySearch(); input.focus(); });
})();
</script>

</body>
</html>