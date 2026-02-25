<?php
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$currentPath = strtok($scriptName, '?');

if (!isset($basePath)) {
    $basePath = rtrim(str_replace('\\', '/', dirname(dirname($scriptName))), '/');
    if ($basePath === '/' || $basePath === '\\') $basePath = '';
}

$links = [
    ['label' => 'Dashboard', 'path' => '/teacher/index.php'],
    ['label' => 'Classes', 'path' => '/teacher/manage-class.php'],
    ['label' => 'Enroll Requests', 'path' => '/teacher/enroll-requests.php'],
    ['label' => 'Assignments', 'path' => '/teacher/assignments.php'],
    ['label' => 'Assignment Submissions', 'path' => '/teacher/assignment-requests.php'],
    ['label' => 'Quizzes', 'path' => '/teacher/quizzes.php'],
    ['label' => 'Learning Materials', 'path' => '/teacher/materials.php'],
    ['label' => 'Lessons', 'path' => '/teacher/lessons.php'],
    ['label' => 'Announcements', 'path' => '/teacher/announcements.php'],
    ['label' => 'Reports', 'path' => '/teacher/reports.php'],
    ['label' => 'Chats', 'path' => '/teacher/messages.php'],
];

// determine active link by comparing the normalized script path
$activeLink = '';
foreach ($links as $link) {
    $full = $basePath . $link['path'];
    if ($currentPath === $full) {
        $activeLink = $link['path'];
        break;
    }
}
?>
<aside class="sidebar">
    <?php foreach ($links as $link): ?>
        <?php $isActive = ($activeLink === $link['path']); ?>
        <a class="<?php echo $isActive ? 'active' : ''; ?>" href="<?php echo htmlspecialchars($basePath . $link['path']); ?>">
            <?php echo htmlspecialchars($link['label']); ?>
        </a>
    <?php endforeach; ?>
    <a href="<?php echo htmlspecialchars($basePath . '/logout.php'); ?>">Logout</a>
</aside>
