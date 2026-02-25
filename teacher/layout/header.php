<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($basePath)) {
    // normalize to project root (not /teacher)
    $basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
    if ($basePath === '/' || $basePath === '\\') $basePath = '';
}
$pageTitle = $pageTitle ?? 'Teacher Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <style>
        body { font-family: Arial, sans-serif; background:#f7f7fb; margin:0; color:#1f2933; min-height:100vh; }
        a { color: inherit; text-decoration: none; }
        .topbar {
            height:56px;
            background:#111827;
            color:#fff;
            display:flex;
            align-items:center;
            justify-content:space-between;
            padding:0 18px;
            position:sticky; /* keep navbar visible while scrolling */
            top:0;
            z-index:10;
        }
        .topbar .brand { font-weight:700; letter-spacing:0.3px; }
        .layout {
            display:block;
            gap:18px;
            padding:18px;
            padding-left:276px; /* sidebar width (240) + gap (18) + left padding (18) */
        }
        .sidebar {
            background:#111827;
            color:#e5e7eb;
            border-radius:12px;
            padding:18px 14px;
            position:fixed; /* keep sidebar fixed while main content scrolls */
            top:65px; /* 56px topbar + 18px layout padding */
            left:2px;
            width:240px;
            height:calc(100vh - 56px - 36px); /* viewport minus topbar and layout padding */
            overflow-y:auto;
        }
        .sidebar a { display:block; padding:10px 12px; border-radius:8px; color:#e5e7eb; margin-bottom:6px; font-size:14px; }
        .sidebar a:hover { background:rgba(255,255,255,0.08); }
        .sidebar a.active { background:rgba(255,255,255,0.14); color:#fff; font-weight:600; }
        .layout main { width:100%; }
        .card { background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05); }
        .grid { display:grid; gap:16px; }
        .cards-3 { grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); }
        table { width:100%; border-collapse:collapse; }
        th, td { padding:10px 8px; text-align:left; border-bottom:1px solid #e5e7eb; }
        th { color:#4b5563; font-weight:600; background:#f9fafb; }
        .muted { color:#6b7280; font-size:13px; }
        .button { display:inline-block; padding:6px 10px; background:#4f46e5; color:#fff; border-radius:8px; font-size:13px; }
        .button:hover { background:#4338ca; }
        .pill { padding:2px 8px; border-radius:999px; font-size:12px; }
        .pill-blue { background:#e0f2fe; color:#1d4ed8; }
        .section { margin-top:16px; }
        .two-col { display:grid; gap:16px; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); }
        .list-item { border-bottom:1px solid #e5e7eb; padding:10px 0; }
        @media (max-width: 900px) {
            .layout { display:block; padding:12px; padding-left:12px; }
            .sidebar { position:static; width:auto; height:auto; overflow:visible; left:0; top:0; margin-bottom:12px; }
            .layout main { margin-left:0; }
        }
    </style>
</head>
<body>
    <div class="topbar">
        <div class="brand">Teacher Dashboard</div>
        <div><?php echo htmlspecialchars($_SESSION['user']['name'] ?? ''); ?></div>
    </div>
    <div class="layout">
