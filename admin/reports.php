<?php
require_once __DIR__ . '/_common.php';

$pageTitle = 'Reports';

$loadError = '';
$message = '';
$messageType = '';
$range = strtolower($_GET['range'] ?? 'month');
$dateInput = $_GET['date'] ?? date('Y-m-d');
$validRanges = ['day', 'month', 'year'];
if (!in_array($range, $validRanges, true)) {
    $range = 'month';
}
$filterDate = DateTime::createFromFormat('Y-m-d', $dateInput) ?: new DateTime();
$filterStart = null;
$filterEnd = null;

// exports
$exportType = $_GET['export'] ?? '';
if (in_array($exportType, ['users', 'classes', 'enrollments'], true)) {
    try {
        if ($exportType === 'users') {
            $stmt = $pdo->query("SELECT user_id, full_name, email, role, phone, created_at FROM Users ORDER BY user_id DESC");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="users.csv"');
            echo "user_id,full_name,email,role,phone,created_at\n";
            foreach ($rows as $r) {
                echo implode(',', [
                    $r['user_id'],
                    '"' . str_replace('"', '""', $r['full_name']) . '"',
                    '"' . str_replace('"', '""', $r['email']) . '"',
                    $r['role'],
                    '"' . str_replace('"', '""', $r['phone']) . '"',
                    $r['created_at'],
                ]) . "\n";
            }
            exit;
        } elseif ($exportType === 'classes') {
            $stmt = $pdo->query("
                SELECT c.class_id, c.class_name, c.year, u.full_name AS teacher,
                    (SELECT COUNT(*) FROM Enrollments e WHERE e.class_id = c.class_id) AS students
                FROM Classes c
                LEFT JOIN Users u ON u.user_id = c.main_teacher_id
                ORDER BY c.class_id DESC
            ");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="classes.csv"');
            echo "class_id,class_name,year,teacher,students\n";
            foreach ($rows as $r) {
                echo implode(',', [
                    $r['class_id'],
                    '"' . str_replace('"', '""', $r['class_name']) . '"',
                    $r['year'],
                    '"' . str_replace('"', '""', $r['teacher']) . '"',
                    $r['students'],
                ]) . "\n";
            }
            exit;
        } else {
            $stmt = $pdo->query("
                SELECT e.enrollment_id, e.user_id, u.full_name, e.class_id, c.class_name, e.transaction_status, e.enrollment_date
                FROM Enrollments e
                LEFT JOIN Users u ON u.user_id = e.user_id
                LEFT JOIN Classes c ON c.class_id = e.class_id
                ORDER BY e.enrollment_id DESC
            ");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="enrollments.csv"');
            echo "enrollment_id,user_id,full_name,class_id,class_name,status,enrollment_date\n";
            foreach ($rows as $r) {
                echo implode(',', [
                    $r['enrollment_id'],
                    $r['user_id'],
                    '"' . str_replace('"', '""', $r['full_name']) . '"',
                    $r['class_id'],
                    '"' . str_replace('"', '""', $r['class_name']) . '"',
                    '"' . str_replace('"', '""', $r['transaction_status']) . '"',
                    $r['enrollment_date'],
                ]) . "\n";
            }
            exit;
        }
    } catch (PDOException $e) {
        error_log('Admin reports export failed: ' . $e->getMessage());
        $message = 'Export failed.';
        $messageType = 'error';
    }
}

// stats
$stats = [
    'users' => 0, 'admins' => 0, 'teachers' => 0, 'students' => 0,
    'classes' => 0, 'enrollments' => 0, 'pending_enrollments' => 0,
    'assignments' => 0, 'quizzes' => 0, 'materials' => 0, 'announcements' => 0,
    'assignment_submissions' => 0, 'quiz_submissions' => 0, 'messages' => 0
];
$topClasses = [];
$enrollmentsByMonth = [];
$recentEnrollments = [];
$recentSubmissions = [];

// date range for charts/tables
$rangeLabel = $range;
if ($range === 'day') {
    $filterStart = (clone $filterDate)->setTime(0, 0, 0);
    $filterEnd = (clone $filterStart)->modify('+1 day');
} elseif ($range === 'year') {
    $filterStart = (clone $filterDate)->setDate((int)$filterDate->format('Y'), 1, 1)->setTime(0, 0, 0);
    $filterEnd = (clone $filterStart)->modify('+1 year');
} else {
    $filterStart = (clone $filterDate)->setDate((int)$filterDate->format('Y'), (int)$filterDate->format('m'), 1)->setTime(0, 0, 0);
    $filterEnd = (clone $filterStart)->modify('+1 month');
}
try {
    $stats['users'] = (int)$pdo->query("SELECT COUNT(*) FROM Users")->fetchColumn();
    $stats['admins'] = (int)$pdo->query("SELECT COUNT(*) FROM Users WHERE role = 'admin'")->fetchColumn();
    $stats['teachers'] = (int)$pdo->query("SELECT COUNT(*) FROM Users WHERE role = 'teacher'")->fetchColumn();
    $stats['students'] = (int)$pdo->query("SELECT COUNT(*) FROM Users WHERE role = 'student'")->fetchColumn();
    $stats['classes'] = (int)$pdo->query("SELECT COUNT(*) FROM Classes")->fetchColumn();
    $stats['enrollments'] = (int)$pdo->query("SELECT COUNT(*) FROM Enrollments")->fetchColumn();
    $stats['pending_enrollments'] = (int)$pdo->query("SELECT COUNT(*) FROM Enrollments WHERE LOWER(COALESCE(transaction_status,'pending')) = 'pending'")->fetchColumn();
    $stats['assignments'] = (int)$pdo->query("SELECT COUNT(*) FROM Assignments")->fetchColumn();
    $stats['quizzes'] = (int)$pdo->query("SELECT COUNT(*) FROM Quizzes")->fetchColumn();
    $stats['materials'] = (int)$pdo->query("SELECT COUNT(*) FROM Learning_Materials")->fetchColumn();
    $stats['announcements'] = (int)$pdo->query("SELECT COUNT(*) FROM Announcements")->fetchColumn();
    $stats['assignment_submissions'] = (int)$pdo->query("SELECT COUNT(*) FROM Assignment_Submissions")->fetchColumn();
    $stats['quiz_submissions'] = (int)$pdo->query("SELECT COUNT(*) FROM Quiz_Submissions")->fetchColumn();
    $stats['messages'] = (int)$pdo->query("SELECT COUNT(*) FROM Messages")->fetchColumn();

    $stmt = $pdo->query("
        SELECT c.class_id, c.class_name, c.year,
               (SELECT COUNT(*) FROM Enrollments e WHERE e.class_id = c.class_id) AS students
        FROM Classes c
        ORDER BY students DESC, c.class_name ASC
        LIMIT 5
    ");
    $topClasses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // enrollments over selected range
    if ($range === 'day') {
        $stmt = $pdo->prepare("
            SELECT HOUR(enrollment_date) AS h, COUNT(*) AS total
            FROM Enrollments
            WHERE enrollment_date >= ? AND enrollment_date < ?
            GROUP BY h
            ORDER BY h ASC
        ");
        $stmt->execute([$filterStart->format('Y-m-d H:i:s'), $filterEnd->format('Y-m-d H:i:s')]);
        $raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $map = [];
        foreach ($raw as $row) {
            $map[(int)$row['h']] = (int)$row['total'];
        }
        for ($i = 0; $i < 24; $i++) {
            $label = str_pad((string)$i, 2, '0', STR_PAD_LEFT) . ':00';
            $enrollmentsByMonth[] = ['label' => $label, 'value' => $map[$i] ?? 0];
        }
    } elseif ($range === 'year') {
        $stmt = $pdo->prepare("
            SELECT DATE_FORMAT(enrollment_date, '%Y-%m') AS ym, COUNT(*) AS total
            FROM Enrollments
            WHERE enrollment_date >= ? AND enrollment_date < ?
            GROUP BY ym
            ORDER BY ym ASC
        ");
        $stmt->execute([$filterStart->format('Y-m-d H:i:s'), $filterEnd->format('Y-m-d H:i:s')]);
        $raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $map = [];
        foreach ($raw as $row) {
            $map[$row['ym']] = (int)$row['total'];
        }
        for ($m = 1; $m <= 12; $m++) {
            $key = $filterStart->format('Y') . '-' . str_pad((string)$m, 2, '0', STR_PAD_LEFT);
            $label = date('M', strtotime($key . '-01'));
            $enrollmentsByMonth[] = ['label' => $label, 'value' => $map[$key] ?? 0];
        }
    } else {
        $stmt = $pdo->prepare("
            SELECT DATE(enrollment_date) AS d, COUNT(*) AS total
            FROM Enrollments
            WHERE enrollment_date >= ? AND enrollment_date < ?
            GROUP BY d
            ORDER BY d ASC
        ");
        $stmt->execute([$filterStart->format('Y-m-d H:i:s'), $filterEnd->format('Y-m-d H:i:s')]);
        $raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $map = [];
        foreach ($raw as $row) {
            $map[$row['d']] = (int)$row['total'];
        }
        $daysInMonth = (int)$filterStart->format('t');
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $key = $filterStart->format('Y-m') . '-' . str_pad((string)$d, 2, '0', STR_PAD_LEFT);
            $enrollmentsByMonth[] = ['label' => (string)$d, 'value' => $map[$key] ?? 0];
        }
    }

    $stmt = $pdo->prepare("
        SELECT e.enrollment_id, u.full_name, c.class_name, e.transaction_status, e.enrollment_date
        FROM Enrollments e
        LEFT JOIN Users u ON u.user_id = e.user_id
        LEFT JOIN Classes c ON c.class_id = e.class_id
        WHERE e.enrollment_date >= ? AND e.enrollment_date < ?
        ORDER BY e.enrollment_id DESC
        LIMIT 8
    ");
    $stmt->execute([$filterStart->format('Y-m-d H:i:s'), $filterEnd->format('Y-m-d H:i:s')]);
    $recentEnrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT s.submission_id, a.title AS assignment_title, u.full_name, s.submission_date, s.grade
        FROM Assignment_Submissions s
        LEFT JOIN Assignments a ON a.assignment_id = s.assignment_id
        LEFT JOIN Users u ON u.user_id = s.user_id
        WHERE s.submission_date >= ? AND s.submission_date < ?
        ORDER BY s.submission_id DESC
        LIMIT 8
    ");
    $stmt->execute([$filterStart->format('Y-m-d H:i:s'), $filterEnd->format('Y-m-d H:i:s')]);
    $recentSubmissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Admin reports load failed: ' . $e->getMessage());
    $loadError = 'Unable to load reports right now.';
}

include __DIR__ . '/layout/header.php';
include __DIR__ . '/layout/sidebar.php';
?>
    <main>
        <div style="margin-bottom:12px;">
            <p class="muted" style="margin:0;">Admin / Reports</p>
            <h1 style="margin:0;">Reports & Analytics</h1>
        </div>

        <?php if ($message !== ''): ?>
            <div class="card" id="flash-msg" style="margin-bottom:14px; background:<?php echo $messageType === 'error' ? '#fef2f2' : '#ecfdf3'; ?>; color:<?php echo $messageType === 'error' ? '#b91c1c' : '#15803d'; ?>; border:1px solid <?php echo $messageType === 'error' ? '#fee2e2' : '#d1fae5'; ?>;">
                <?php echo htmlspecialchars($message); ?>
            </div>
            <script>
                setTimeout(function () {
                    var el = document.getElementById('flash-msg');
                    if (el) el.style.display = 'none';
                }, 3000);
            </script>
        <?php endif; ?>

        <div class="grid cards-3" style="margin-bottom:14px;">
            <div class="card">
                <p class="muted" style="margin:0;">Users</p>
                <h2 style="margin:4px 0 0;"><?php echo htmlspecialchars($stats['users']); ?></h2>
                <div class="muted" style="font-size:12px;">Admins: <?php echo htmlspecialchars($stats['admins']); ?> ,Teachers: <?php echo htmlspecialchars($stats['teachers']); ?> ,Students: <?php echo htmlspecialchars($stats['students']); ?></div>
            </div>
            <div class="card">
                <p class="muted" style="margin:0;">Classes</p>
                <h2 style="margin:4px 0 0;"><?php echo htmlspecialchars($stats['classes']); ?></h2>
                <div class="muted" style="font-size:12px;">Enrollments: <?php echo htmlspecialchars($stats['enrollments']); ?> (Pending: <?php echo htmlspecialchars($stats['pending_enrollments']); ?>)</div>
            </div>
            <div class="card">
                <p class="muted" style="margin:0;">Content</p>
                <h2 style="margin:4px 0 0;"><?php echo htmlspecialchars($stats['assignments'] + $stats['quizzes'] + $stats['materials']); ?></h2>
                <div class="muted" style="font-size:12px;">Assignments: <?php echo htmlspecialchars($stats['assignments']); ?> ,Quizzes: <?php echo htmlspecialchars($stats['quizzes']); ?> ,Materials: <?php echo htmlspecialchars($stats['materials']); ?> ,Announcements: <?php echo htmlspecialchars($stats['announcements']); ?></div>
            </div>
        </div>

        <div class="grid cards-3" style="margin-bottom:14px;">
            <div class="card">
                <p class="muted" style="margin:0;">Engagement</p>
                <h2 style="margin:4px 0 0;"><?php echo htmlspecialchars($stats['assignment_submissions'] + $stats['quiz_submissions'] + $stats['messages']); ?></h2>
                <div class="muted" style="font-size:12px;">Assignment submissions: <?php echo htmlspecialchars($stats['assignment_submissions']); ?> ,Quiz submissions: <?php echo htmlspecialchars($stats['quiz_submissions']); ?> ,Messages: <?php echo htmlspecialchars($stats['messages']); ?></div>
            </div>
            <div class="card">
                <p class="muted" style="margin:0;">Exports</p>
                <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:6px;">
                    <a class="button" href="<?php echo htmlspecialchars($basePath . '/admin/reports.php?export=users'); ?>">Export Users (CSV)</a>
                    <a class="button" href="<?php echo htmlspecialchars($basePath . '/admin/reports.php?export=classes'); ?>">Export Classes (CSV)</a>
                    <a class="button" href="<?php echo htmlspecialchars($basePath . '/admin/reports.php?export=enrollments'); ?>">Export Enrollments (CSV)</a>
                </div>
            </div>
        </div>

        
        <div class="card" style="margin-bottom:14px;">
            <form method="get" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap;">
                <div style="display:flex; flex-direction:column; gap:4px; min-width:160px;">
                    <label class="muted" style="font-size:12px;">Range</label>
                    <select name="range" style="padding:8px 10px; border:1px solid #d1d5db; border-radius:8px;">
                        <option value="day" <?php echo $range === 'day' ? 'selected' : ''; ?>>Day</option>
                        <option value="month" <?php echo $range === 'month' ? 'selected' : ''; ?>>Month</option>
                        <option value="year" <?php echo $range === 'year' ? 'selected' : ''; ?>>Year</option>
                    </select>
                </div>
                <div style="display:flex; flex-direction:column; gap:4px; min-width:180px;">
                    <label class="muted" style="font-size:12px;">Date</label>
                    <input type="date" name="date" value="<?php echo htmlspecialchars($filterDate->format('Y-m-d')); ?>" style="padding:8px 10px; border:1px solid #d1d5db; border-radius:8px;">
                </div>
                <div style="display:flex; gap:8px; align-items:center; margin-left:auto;">
                    <button class="button" type="submit">Apply</button>
                    <a class="button" style="background:#6b7280;" href="<?php echo htmlspecialchars($basePath . '/admin/reports.php'); ?>">Reset</a>
                </div>
            </form>
            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:10px;">
                <button type="button" class="button" data-report-toggle="line">Enrollments</button>
                <button type="button" class="button" data-report-toggle="top-classes">Top Classes</button>
                <button type="button" class="button" data-report-toggle="recent-enrollments">Recent Enrollments</button>
                <button type="button" class="button" data-report-toggle="recent-submissions">Recent Submissions</button>
            </div>
        </div>

        <div class="section two-col">
            <div class="card report-section" data-report="line">
                <h3 style="margin-top:0;">Enrollments by <?php echo htmlspecialchars($rangeLabel); ?></h3>
                <canvas id="enrollments-line" height="140"></canvas>
            </div>
        </div>

        <div class="section two-col">
            <div class="card report-section" data-report="top-classes">
                <div class="row" style="margin-bottom:8px;">
                    <h3 style="margin:0;">Top Classes (by students)</h3>
                    <span class="muted"><?php echo htmlspecialchars(count($topClasses)); ?> items</span>
                </div>
                <?php if ($topClasses): ?>
                    <div style="overflow-x:auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Class</th>
                                    <th>Year</th>
                                    <th>Students</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topClasses as $c): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($c['class_name']); ?></td>
                                        <td><?php echo htmlspecialchars($c['year']); ?></td>
                                        <td><?php echo htmlspecialchars($c['students']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="muted" style="margin:0;">No classes found.</p>
                <?php endif; ?>
            </div>

            <div class="card report-section" data-report="recent-enrollments">
                <div class="row" style="margin-bottom:8px;">
                    <h3 style="margin:0;">Recent Enrollments</h3>
                    <span class="muted"><?php echo htmlspecialchars(count($recentEnrollments)); ?> items</span>
                </div>
                <?php if ($recentEnrollments): ?>
                    <div style="overflow-x:auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Class</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentEnrollments as $en): ?>
                                    <?php
                                        $status = strtolower($en['transaction_status'] ?? 'pending');
                                        $label = ucfirst($status);
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($en['full_name'] ?? 'User'); ?></td>
                                        <td><?php echo htmlspecialchars($en['class_name']); ?></td>
                                        <td><?php echo htmlspecialchars($label); ?></td>
                                        <td><?php echo htmlspecialchars($en['enrollment_date']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="muted" style="margin:0;">No enrollments found.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="section card report-section" data-report="recent-submissions">
            <div class="row" style="margin-bottom:8px;">
                <h3 style="margin:0;">Recent Assignment Submissions</h3>
                <span class="muted"><?php echo htmlspecialchars(count($recentSubmissions)); ?> items</span>
            </div>
            <?php if ($recentSubmissions): ?>
                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Assignment</th>
                                <th>Student</th>
                                <th>Date</th>
                                <th>Grade</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentSubmissions as $s): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($s['assignment_title']); ?></td>
                                    <td><?php echo htmlspecialchars($s['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($s['submission_date']); ?></td>
                                    <td><?php echo htmlspecialchars($s['grade'] ?? 'â€”'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="muted" style="margin:0;">No submissions found.</p>
            <?php endif; ?>
        </div>
    </main>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    var toggles = Array.prototype.slice.call(document.querySelectorAll('[data-report-toggle]'));
    var sections = Array.prototype.slice.call(document.querySelectorAll('[data-report]'));
    function setActive(key) {
        sections.forEach(function (el) {
            el.style.display = (el.getAttribute('data-report') === key) ? '' : 'none';
        });
        toggles.forEach(function (btn) {
            var active = btn.getAttribute('data-report-toggle') === key;
            btn.style.background = active ? '#4f46e5' : '';
            btn.style.color = active ? '#fff' : '';
        });
    }
    if (toggles.length && sections.length) {
        toggles.forEach(function (btn) {
            btn.addEventListener('click', function () {
                setActive(btn.getAttribute('data-report-toggle'));
            });
        });
        setActive(toggles[0].getAttribute('data-report-toggle'));
    }

    var lineEl = document.getElementById('enrollments-line');
    if (!lineEl) return;

    var enrollmentsByMonth = <?php echo json_encode($enrollmentsByMonth); ?>;
    var lineLabels = enrollmentsByMonth.map(function (r) { return r.label; });
    var lineData = enrollmentsByMonth.map(function (r) { return r.value; });
    new Chart(lineEl, {
        type: 'line',
        data: {
            labels: lineLabels,
            datasets: [{
                label: 'Enrollments',
                data: lineData,
                borderColor: '#4f46e5',
                backgroundColor: 'rgba(79,70,229,0.15)',
                tension: 0.35,
                fill: true
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } }
        }
    });

})();
</script>
<?php include __DIR__ . '/layout/footer.php'; ?>
