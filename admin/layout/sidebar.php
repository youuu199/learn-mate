<?php
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$currentPath = strtok($scriptName, '?');

if (!isset($basePath)) {
    $basePath = rtrim(str_replace('\\', '/', dirname(dirname($scriptName))), '/');
    if ($basePath === '/' || $basePath === '\\') $basePath = '';
}

$links = [
    ['label' => 'Dashboard', 'path' => '/admin/index.php'],
    ['label' => 'Users', 'path' => '/admin/users.php'],
    ['label' => 'Classes', 'path' => '/admin/classes.php'],
    ['label' => 'Enrollments', 'path' => '/admin/enrollments.php'],
    ['label' => 'Content Oversight', 'path' => '/admin/content.php'],
    ['label' => 'Messages', 'path' => '/admin/messages.php'],
    ['label' => 'Reports', 'path' => '/admin/reports.php'],
];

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
