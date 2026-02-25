<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// determine app base path so links work in subfolders (e.g., /LearnMate)
if (!isset($basePath)) {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $basePath = rtrim(str_replace('\\', '/', dirname(dirname($scriptName))), '/');
    if ($basePath === '/' || $basePath === '\\') $basePath = '';
}
$currentPath = rtrim(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/');

if (!function_exists('nav_active')) {
    function nav_active(string $path, string $basePath, string $currentPath): string
    {
        $target = $basePath . $path;
        if ($target === $currentPath) return 'active';
        if ($path === '/user/courses.php' && $currentPath === $basePath . '/user/course-detail.php') {
            return 'active';
        }
        if ($path === '/index.php' && ($currentPath === $basePath || $currentPath === $basePath . '/')) {
            return 'active';
        }
        return '';
    }
}
$oldRegister = $_SESSION['old_register'] ?? [];
if (!empty($_SESSION['old_register'])) unset($_SESSION['old_register']);
$oldLogin = $_SESSION['old_login'] ?? [];
if (!empty($_SESSION['old_login'])) unset($_SESSION['old_login']);
// generate CSRF token if missing
if (empty($_SESSION['csrf_token'])) {
    try {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } catch (Exception $e) {
        // fallback
        $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Learn Mate - Empower Your Learning</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Active Link Style */
        .active {
            color: #4f46e5; /* Indigo color */
            font-weight: bold;
        }
    </style>
</head>

<body class="bg-gray-50 text-gray-800">

    <!-- Login Modal -->
    <div id="login-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden justify-center items-center z-50">
        <div class="bg-white rounded-2xl w-96 p-6 relative">
            <button onclick="toggleModal('login-modal')" class="absolute top-4 right-4 text-gray-500 hover:text-gray-800 text-xl">&times;</button>
            <h2 class="text-2xl font-bold mb-4 text-indigo-600">Login</h2>
            <form class="space-y-4" method="post" action="<?php echo htmlspecialchars($basePath . '/login.php'); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="email" name="email" placeholder="Email" value="<?php echo htmlspecialchars($oldLogin['email'] ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <input type="password" name="password" placeholder="Password" value="<?php echo htmlspecialchars($oldLogin['password'] ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <button type="submit" class="w-full bg-indigo-600 text-white py-2 rounded-xl hover:bg-indigo-700 transition">Login</button>
            </form>
            <p class="mt-4 text-gray-500 text-sm">Don't have an account? <span class="text-indigo-600 cursor-pointer" onclick="toggleModal('login-modal'); toggleModal('register-modal')">Sign Up</span></p>
        </div>
    </div>

    <!-- Register Modal -->
    <div id="register-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden justify-center items-center z-50">
        <div class="bg-white rounded-2xl w-96 p-6 relative">
            <button onclick="toggleModal('register-modal')" class="absolute top-4 right-4 text-gray-500 hover:text-gray-800 text-xl">&times;</button>
            <h2 class="text-2xl font-bold mb-4 text-indigo-600">Sign Up</h2>
            <form id="register-form" class="space-y-4" method="post" action="<?php echo htmlspecialchars($basePath . '/register.php'); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="text" name="name" placeholder="Full Name" value="<?php echo htmlspecialchars($oldRegister['name'] ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500" >
                <input type="tel" name="phone" placeholder="Phone" value="<?php echo htmlspecialchars($oldRegister['phone'] ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500" >
                <input type="email" name="email" placeholder="Email" value="<?php echo htmlspecialchars($oldRegister['email'] ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500" >
                <div class="relative">
                    <input id="register-password" type="password" name="password" placeholder="Password" value="<?php echo htmlspecialchars($oldRegister['password'] ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 pr-12" >
                    <button type="button" class="toggle-pass absolute right-3 top-1/2 -translate-y-1/2 text-sm text-gray-500 hover:text-gray-700" data-target="register-password">Show</button>
                </div>
                <div class="relative">
                    <input id="register-confirm-password" type="password" name="confirm_password" placeholder="Confirm Password" value="<?php echo htmlspecialchars($oldRegister['confirm_password'] ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 pr-12" >
                    <button type="button" class="toggle-pass absolute right-3 top-1/2 -translate-y-1/2 text-sm text-gray-500 hover:text-gray-700" data-target="register-confirm-password">Show</button>
                </div>
                <button type="submit" class="w-full bg-indigo-600 text-white py-2 rounded-xl hover:bg-indigo-700 transition">Sign Up</button>
            </form>
            <p class="mt-4 text-gray-500 text-sm">Already have an account? <span class="text-indigo-600 cursor-pointer" onclick="toggleModal('register-modal'); toggleModal('login-modal')">Login</span></p>
        </div>
    </div>

    <!-- 🌟 Navbar -->
    <header class="sticky top-0 bg-white shadow-md z-50">
        <nav class="max-w-7xl mx-auto flex justify-between items-center px-6 py-2">
            <!-- Logo -->
            <a href="<?php echo htmlspecialchars($basePath . '/user/index.php'); ?>" class="md:flex items-center md:space-x-2">
                <img src="<?php echo htmlspecialchars($basePath . '/images/LearnMate_Logo.png'); ?>" alt="LearnMate Logo" class="w-24 h-24 md:w-20 md:h-20 object-contain">
                <span class="text-xl md:text-2xl font-bold text-indigo-600 hidden sm:inline">Learn<span class="text-pink-500">Mate</span></span>
            </a>

            <!-- Mobile Menu Button -->
            <button id="menu-toggle" class="md:hidden text-3xl text-indigo-600 focus:outline-none">
                ☰
            </button>

            <!-- Desktop Menu -->
            <ul id="desktop-menu" class="hidden md:flex space-x-8 font-medium">
                <li><a href="<?php echo htmlspecialchars($basePath . '/index.php'); ?>" id="home-link" class="hover:text-indigo-600 <?php echo nav_active('/index.php', $basePath, $currentPath); ?>">Home</a></li>
                <li><a href="<?php echo htmlspecialchars($basePath . '/user/courses.php'); ?>" id="courses-link" class="hover:text-indigo-600 <?php echo nav_active('/user/courses.php', $basePath, $currentPath); ?>">Courses</a></li>
                <li><a href="<?php echo htmlspecialchars($basePath . '/user/instructors.php'); ?>" id="instructors-link" class="hover:text-indigo-600 <?php echo nav_active('/user/instructors.php', $basePath, $currentPath); ?>">Instructors</a></li>
                <li><a href="<?php echo htmlspecialchars($basePath . '/user/about.php'); ?>" id="about-link" class="hover:text-indigo-600 <?php echo nav_active('/user/about.php', $basePath, $currentPath); ?>">About</a></li>
                <li><a href="<?php echo htmlspecialchars($basePath . '/user/contact.php'); ?>" id="contact-link" class="hover:text-indigo-600 <?php echo nav_active('/user/contact.php', $basePath, $currentPath); ?>">Contact</a></li>
            </ul>

            <!-- Auth / Profile Area (desktop) -->
            <div class="hidden md:flex items-center space-x-4 justify-center">
                <?php if (!empty($_SESSION['user'])): ?>
                <div class="relative">
                    <div class="group">
                        <button class="flex items-center gap-3 bg-white border border-gray-100 px-3 py-1 rounded-full hover:shadow-md focus:outline-none">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-indigo-600" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 12c2.761 0 5-2.239 5-5s-2.239-5-5-5-5 2.239-5 5 2.239 5 5 5zm0 2c-3.314 0-10 1.657-10 5v1h20v-1c0-3.343-6.686-5-10-5z"/>
                            </svg>
                            <span class="text-gray-700 font-medium hidden sm:inline"><?php echo htmlspecialchars(
                                    $_SESSION['user']['name']
                                ); ?></span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div class="absolute right-0 mt-2 w-44 bg-white rounded-xl shadow-lg opacity-0 invisible group-hover:opacity-100 group-hover:visible transform transition-all duration-150">
                            <a href="<?php echo htmlspecialchars($basePath . '/user/profile.php'); ?>" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Profile</a>
                            <?php
                                $dashboardLink = '/user/my-learning.php';
                                if (!empty($_SESSION['user'])) {
                                    $r = $_SESSION['user']['role'] ?? '';
                                    if ($r === 'admin') $dashboardLink = $basePath . '/admin/index.php';
                                    elseif ($r === 'teacher') $dashboardLink = $basePath . '/teacher/index.php';
                                    else $dashboardLink = $basePath . '/user/my-learning.php';
                                }
                            ?>
                            <a href="<?php echo $dashboardLink; ?>" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">My Learning</a>
                            <a href="<?php echo htmlspecialchars($basePath . '/user/certificates.php'); ?>" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Certificates</a>
                            <div class="border-t border-gray-100"></div>
                            <a href="<?php echo $basePath; ?>/logout.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Logout</a>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="flex space-x-4 justify-center items-center">
                    <button onclick="toggleModal('login-modal')" class="text-gray-600 hover:text-indigo-600 font-medium">Login</button>
                    <button onclick="toggleModal('register-modal')" class="bg-indigo-600 text-white px-4 py-2 rounded-xl font-semibold hover:bg-indigo-700 transition">Sign Up</button>
                </div>
                <?php endif; ?>
            </div>
        </nav>

        <!-- Mobile Dropdown Menu -->
        <div id="mobile-menu" class="hidden bg-white border-t md:hidden">
            <ul class="flex flex-col space-y-2 py-4 px-6">
                <li><a href="<?php echo htmlspecialchars($basePath . '/index.php'); ?>" class="block hover:text-indigo-600 <?php echo nav_active('/index.php', $basePath, $currentPath); ?>">Home</a></li>
                <li><a href="<?php echo htmlspecialchars($basePath . '/user/courses.php'); ?>" class="block hover:text-indigo-600 <?php echo nav_active('/user/courses.php', $basePath, $currentPath); ?>">Courses</a></li>
                <li><a href="<?php echo htmlspecialchars($basePath . '/user/instructors.php'); ?>" class="block hover:text-indigo-600 <?php echo nav_active('/user/instructors.php', $basePath, $currentPath); ?>">Instructors</a></li>
                <li><a href="<?php echo htmlspecialchars($basePath . '/user/about.php'); ?>" class="block hover:text-indigo-600 <?php echo nav_active('/user/about.php', $basePath, $currentPath); ?>">About</a></li>
                <li><a href="<?php echo htmlspecialchars($basePath . '/user/contact.php'); ?>" class="block hover:text-indigo-600 <?php echo nav_active('/user/contact.php', $basePath, $currentPath); ?>">Contact</a></li>

                <!-- Mobile: show profile & name when logged in -->
                <?php if (!empty($_SESSION['user'])): ?>
                <li class="px-2 py-3 border-b border-gray-100">
                    <a href="#" class="flex items-center gap-3">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 text-indigo-600" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 12c2.761 0 5-2.239 5-5s-2.239-5-5-5-5 2.239-5 5 2.239 5 5 5zm0 2c-3.314 0-10 1.657-10 5v1h20v-1c0-3.343-6.686-5-10-5z"/>
                        </svg>
                        <div>
                            <span class="block font-medium text-gray-800"><?php echo htmlspecialchars(
                                    $_SESSION['user']['name']
                                ); ?></span>
                        </div>
                    </a>
                </li>
                <li><a href="<?php echo htmlspecialchars($basePath . '/user/profile.php'); ?>" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Profile</a></li>
                <?php
                    $mobileDash = '/user/my-learning.php';
                    if (!empty($_SESSION['user'])) {
                        $rr = $_SESSION['user']['role'] ?? '';
                        if ($rr === 'admin') $mobileDash = $basePath . '/admin/index.php';
                        elseif ($rr === 'teacher') $mobileDash = $basePath . '/teacher/index.php';
                        else $mobileDash = $basePath . '/user/my-learning.php';
                    }
                ?>
                <li><a href="<?php echo $mobileDash; ?>" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">My Learning</a></li>
                <li><a href="<?php echo htmlspecialchars($basePath . '/user/certificates.php'); ?>" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Certificates</a></li>
                <li class="border-t border-gray-100"></li>
                <li><a href="<?php echo $basePath; ?>/logout.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Logout</a></li>
                <?php else: ?>
                <li><button onclick="toggleModal('login-modal')" class="block text-gray-600 hover:text-indigo-600 font-medium text-left">Login</button></li>
                <li><button onclick="toggleModal('register-modal')" class="block bg-indigo-600 text-white px-4 py-2 rounded-xl font-semibold hover:bg-indigo-700 transition text-center w-full">Sign Up</button></li>
                <?php endif; ?>
            </ul>
        </div>
    </header>

<?php if (!empty($_SESSION['flash_success']) || !empty($_SESSION['flash_error'])): ?>
    <?php
        $isSuccess = !empty($_SESSION['flash_success']);
        $message = $isSuccess ? $_SESSION['flash_success'] : $_SESSION['flash_error'];
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);
    ?>
    <div id="flash-alert" class="mt-4 flex justify-center transition-opacity duration-300 opacity-100 relative z-50">
        <div class="inline-flex rounded-xl px-4 py-3 shadow-md border
            <?php echo $isSuccess 
                ? 'bg-green-50 border-green-200 text-green-800' 
                : 'bg-red-50 border-red-200 text-red-800'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    </div>
<?php endif; ?>

