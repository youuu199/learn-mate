<?php
if (!isset($rootBasePath)) {
    if (isset($basePath) && $basePath !== '') {
        $rootBasePath = $basePath;
    } else {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $rootBasePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        if (preg_match('#/(user|admin|teacher)$#', $rootBasePath)) {
            $rootBasePath = rtrim(str_replace('\\', '/', dirname($rootBasePath)), '/');
        }
        if ($rootBasePath === '/' || $rootBasePath === '\\')
            $rootBasePath = '';
    }
}
$footerCurrentPath = rtrim(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/');
if (!function_exists('footer_active')) {
    function footer_active(string $path, string $rootBasePath, string $currentPath): string
    {
        $target = $rootBasePath . $path;
        if ($target === $currentPath)
            return 'text-white font-semibold';
        return '';
    }
}
?>
<!-- Footer -->
<footer class="bg-gray-900 text-gray-400 py-12">
    <div class="max-w-6xl mx-auto grid gap-8 sm:grid-cols-2 md:grid-cols-4 px-6">
        <div>
            <h3 class="text-white font-bold text-xl mb-3">Learn Mate</h3>
            <p>Empowering learners worldwide with high-quality online education.</p>
        </div>
        <div>
            <h4 class="text-white font-semibold mb-3">Quick Links</h4>
            <ul class="space-y-2">
                <li><a href="<?php echo htmlspecialchars($rootBasePath . '/user/courses.php'); ?>"
                        class="hover:text-white <?php echo footer_active('/user/courses.php', $rootBasePath, $footerCurrentPath); ?>">Courses</a>
                </li>
                <li><a href="<?php echo htmlspecialchars($rootBasePath . '/user/about.php'); ?>"
                        class="hover:text-white <?php echo footer_active('/user/about.php', $rootBasePath, $footerCurrentPath); ?>">About</a>
                </li>
                <li><a href="<?php echo htmlspecialchars($rootBasePath . '/user/contact.php'); ?>"
                        class="hover:text-white <?php echo footer_active('/user/contact.php', $rootBasePath, $footerCurrentPath); ?>">Contact</a>
                </li>
            </ul>
        </div>
        <div>
            <h4 class="text-white font-semibold mb-3">Info</h4>
            <ul class="space-y-2">
                <li><a href="<?php echo htmlspecialchars($rootBasePath . '/user/about.php'); ?>"
                        class="hover:text-white <?php echo footer_active('/user/about.php', $rootBasePath, $footerCurrentPath); ?>">About
                        Us</a></li>
                <li><a href="<?php echo htmlspecialchars($rootBasePath . '/user/contact.php'); ?>"
                        class="hover:text-white <?php echo footer_active('/user/contact.php', $rootBasePath, $footerCurrentPath); ?>">Contact</a>
                </li>
                <li><a href="<?php echo htmlspecialchars($rootBasePath . '/user/privacy-policy.php'); ?>"
                        class="hover:text-white <?php echo footer_active('/user/privacy-policy.php', $rootBasePath, $footerCurrentPath); ?>">Privacy
                        Policy</a></li>
                <li><a href="<?php echo htmlspecialchars($rootBasePath . '/user/cookies-policy.php'); ?>"
                        class="hover:text-white <?php echo footer_active('/user/cookies-policy.php', $rootBasePath, $footerCurrentPath); ?>">Cookies
                        Policy</a></li>
            </ul>
        </div>
        <div>
            <h4 class="text-white font-semibold mb-3">Follow Us</h4>
            <div class="flex space-x-4 text-xl">
                <a href="#" class="hover:text-white">🌐</a>
                <a href="#" class="hover:text-white">🐦</a>
                <a href="#" class="hover:text-white">📸</a>
                <a href="#" class="hover:text-white">💼</a>
            </div>
        </div>
    </div>
    <p class="text-center text-gray-500 mt-10">© 2025 Learn Mate. All Rights Reserved.</p>
</footer>
<div id="cookie-banner"
    class="fixed bottom-4 left-4 right-4 md:left-8 md:right-auto md:max-w-xl bg-gray-900 text-gray-100 p-4 rounded-xl shadow-lg hidden"
    style="z-index:70;">
    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <p class="text-sm">
            We use cookies to improve your experience. By using Learn Mate, you agree to our
            <a href="<?php echo htmlspecialchars($rootBasePath . '/user/cookies-policy.php'); ?>"
                class="underline hover:text-white">Cookies Policy</a>.
        </p>
        <div class="flex gap-2">
            <button id="cookie-accept"
                class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-indigo-700 transition">Accept</button>
            <button id="cookie-dismiss"
                class="bg-gray-700 text-white px-4 py-2 rounded-lg text-sm hover:bg-gray-600 transition">Dismiss</button>
        </div>
    </div>
</div>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const alertBox = document.getElementById("flash-alert");
        if (!alertBox) return;

        // hide after 3 seconds
        setTimeout(() => {
            alertBox.classList.add("opacity-0");

            // remove from layout after fade-out
            setTimeout(() => {
                alertBox.classList.add("hidden");
            }, 300);
        }, 3000);
    });

    // Toggle modals
    function toggleModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.toggle('hidden');
        modal.classList.toggle('flex'); // flex to center content
    }
    // Ensure modal is visible (idempotent open)
    function ensureModalOpen(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        if (modal.classList.contains('hidden')) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    // Client-side auth helper (reflect server-side session)
    (function () {
        var loggedIn = <?php echo !empty($_SESSION['user']) ? 'true' : 'false'; ?>;
        var cookieKey = 'learnmate_cookie_consent';

        function renderAuth() {
            var notLogged = document.getElementById('auth-not-logged');
            var logged = document.getElementById('auth-logged');
            var mobileNotLogged = document.querySelectorAll('.mobile-auth-not-logged');
            var mobileLogged = document.querySelectorAll('.mobile-auth-logged');
            if (!notLogged || !logged) return;
            if (loggedIn) {
                notLogged.classList.add('hidden');
                logged.classList.remove('hidden');
                mobileNotLogged.forEach(function (el) { el.classList.add('hidden'); });
                mobileLogged.forEach(function (el) { el.classList.remove('hidden'); });
            } else {
                notLogged.classList.remove('hidden');
                logged.classList.add('hidden');
                mobileNotLogged.forEach(function (el) { el.classList.remove('hidden'); });
                mobileLogged.forEach(function (el) { el.classList.add('hidden'); });
            }
        }

        window.toggleLoginState = function (state) {
            if (typeof state === 'boolean') loggedIn = state;
            else loggedIn = !loggedIn;
            renderAuth();

            // Parse URL params to show auth messages and auto-open modals when needed
            var params = new URLSearchParams(window.location.search);

            window.showAlertInModal = function (modalId, message, type) {
                var modal = document.getElementById(modalId);
                if (!modal) return;
                var container = modal.querySelector('.bg-white') || modal.querySelector('div');
                var alert = document.createElement('div');
                alert.className = 'mb-3 px-4 py-2 rounded text-sm transition-opacity duration-300';
                if (type === 'error') alert.classList.add('bg-red-100', 'text-red-700');
                else alert.classList.add('bg-green-100', 'text-green-700');
                alert.textContent = message;
                if (container) container.prepend(alert);
                ensureModalOpen(modalId);
                setTimeout(function () {
                    alert.classList.add('opacity-0');
                    setTimeout(function () { alert.remove(); }, 300);
                }, 3000);
            };

            // Register flow
            if (params.get('register') === 'missing') {
                window.showAlertInModal('register-modal', 'Please fill in all required fields.', 'error');
                history.replaceState(null, '', location.pathname);
            } else if (params.get('register') === 'exists') {
                window.showAlertInModal('register-modal', 'An account with that email already exists.', 'error');
                history.replaceState(null, '', location.pathname);
            } else if (params.get('register') === 'csrf') {
                window.showAlertInModal('register-modal', 'Form submission looks suspicious (CSRF). Please try again.', 'error');
                history.replaceState(null, '', location.pathname);
            } else if (params.get('register') === 'invalid_name') {
                window.showAlertInModal('register-modal', 'Name must be between 2 and 255 characters.', 'error');
                history.replaceState(null, '', location.pathname);
            } else if (params.get('register') === 'invalid_phone') {
                window.showAlertInModal('register-modal', 'Please enter a valid phone number.', 'error');
                history.replaceState(null, '', location.pathname);
            } else if (params.get('register') === 'invalid_email') {
                window.showAlertInModal('register-modal', 'Please enter a valid email address.', 'error');
                history.replaceState(null, '', location.pathname);
            } else if (params.get('register') === 'weak_password') {
                window.showAlertInModal('register-modal', 'Password must be at least 8 chars and include 1 uppercase, 1 lowercase, and 1 symbol.', 'error');
                history.replaceState(null, '', location.pathname);
            } else if (params.get('register') === 'password_mismatch') {
                window.showAlertInModal('register-modal', 'Passwords do not match. Please retype them.', 'error');
                history.replaceState(null, '', location.pathname);
            } else if (params.get('register') === 'open') {
                ensureModalOpen('register-modal');
                history.replaceState(null, '', location.pathname);
            } else if (params.get('register') === 'success') {
                window.showAlertInModal('login-modal', 'Registration successful. Please log in.', 'success');
                history.replaceState(null, '', location.pathname);
            }

            // Login flow
            if (params.get('login') === 'missing') {
                window.showAlertInModal('login-modal', 'Please provide both email and password.', 'error');
                history.replaceState(null, '', location.pathname);
            } else if (params.get('login') === 'invalid') {
                window.showAlertInModal('login-modal', 'Invalid credentials. Please try again.', 'error');
                history.replaceState(null, '', location.pathname);
            } else if (params.get('login') === 'wrong_password') {
                window.showAlertInModal('login-modal', 'Password wrong. Please try again.', 'error');
                history.replaceState(null, '', location.pathname);
            } else if (params.get('login') === 'csrf') {
                window.showAlertInModal('login-modal', 'Form submission looks suspicious (CSRF). Please try again.', 'error');
                history.replaceState(null, '', location.pathname);
            } else if (params.get('login') === 'locked') {
                window.showAlertInModal('login-modal', 'Too many failed attempts. Try again later.', 'error');
                history.replaceState(null, '', location.pathname);
            } else if (params.get('login') === 'open') {
                ensureModalOpen('login-modal');
                history.replaceState(null, '', location.pathname);
            } else if (params.get('login') === 'required') {
                window.showAlertInModal('login-modal', 'Please login to continue.', 'error');
                history.replaceState(null, '', location.pathname);
            } else if (params.get('login') === 'success') {
                if (loggedIn) {
                    var b2 = document.createElement('div');
                    b2.className = 'fixed top-4 left-1/2 transform -translate-x-1/2 bg-green-600 text-white px-4 py-2 rounded';
                    b2.textContent = 'Login successful.';
                    document.body.appendChild(b2);
                    setTimeout(function () { b2.remove(); }, 3000);
                    history.replaceState(null, '', location.pathname);
                }
            }

            // Forbidden access
            if (params.get('forbidden')) {
                var f = document.createElement('div');
                f.className = 'fixed top-4 left-1/2 transform -translate-x-1/2 bg-red-600 text-white px-4 py-2 rounded';
                f.textContent = 'Access denied: you do not have permission to view that page.';
                document.body.appendChild(f);
                setTimeout(function () { f.remove(); }, 5000);
                history.replaceState(null, '', location.pathname);
            }
        };

        document.addEventListener('DOMContentLoaded', function () {
            // Initial render and URL param handling (auth modals & toasts)
            toggleLoginState(loggedIn);
            // Password show/hide toggles
            document.querySelectorAll('.toggle-pass').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var targetId = btn.getAttribute('data-target');
                    var input = targetId ? document.getElementById(targetId) : null;
                    if (!input) return;
                    var isHidden = input.getAttribute('type') === 'password';
                    input.setAttribute('type', isHidden ? 'text' : 'password');
                    btn.textContent = isHidden ? 'Hide' : 'Show';
                });
            });
            // Register email format check (show modal alert if missing '@')
            var registerForm = document.getElementById('register-form');
            if (registerForm) {
                registerForm.addEventListener('submit', function (e) {
                    var emailInput = registerForm.querySelector('input[name="email"]');
                    var emailValue = emailInput ? String(emailInput.value || '').trim() : '';
                    if (emailValue !== '' && emailValue.indexOf('@') === -1) {
                        e.preventDefault();
                        if (window.showAlertInModal) {
                            window.showAlertInModal('register-modal', 'Please enter a valid email address.', 'error');
                        } else {
                            alert('Please enter a valid email address.');
                        }
                        return;
                    }
                    var passInput = registerForm.querySelector('input[name="password"]');
                    var passValue = passInput ? String(passInput.value || '') : '';
                    var hasMin = passValue.length >= 8;
                    var hasUpper = /[A-Z]/.test(passValue);
                    var hasLower = /[a-z]/.test(passValue);
                    var hasSymbol = /[^A-Za-z0-9]/.test(passValue);
                    if (passValue !== '' && !(hasMin && hasUpper && hasLower && hasSymbol)) {
                        e.preventDefault();
                        if (window.showAlertInModal) {
                            window.showAlertInModal('register-modal', 'Password must be at least 8 chars and include 1 uppercase, 1 lowercase, and 1 symbol.', 'error');
                        } else {
                            alert('Password must be at least 8 chars and include 1 uppercase, 1 lowercase, and 1 symbol.');
                        }
                    }
                });
            }
            // Cookie banner
            var banner = document.getElementById('cookie-banner');
            var acceptBtn = document.getElementById('cookie-accept');
            var dismissBtn = document.getElementById('cookie-dismiss');
            if (banner && !localStorage.getItem(cookieKey)) {
                banner.classList.remove('hidden');
            }
            if (acceptBtn) {
                acceptBtn.addEventListener('click', function () {
                    localStorage.setItem(cookieKey, 'accepted');
                    if (banner) banner.classList.add('hidden');
                });
            }
            if (dismissBtn) {
                dismissBtn.addEventListener('click', function () {
                    localStorage.setItem(cookieKey, 'dismissed');
                    if (banner) banner.classList.add('hidden');
                });
            }

            // Desktop logout
            var logoutBtn = document.getElementById('logout-btn');
            if (logoutBtn) logoutBtn.addEventListener('click', function (e) {
                e.preventDefault();
                toggleLoginState(false);
            });

            // Mobile logout
            var mobileLogout = document.getElementById('mobile-logout-btn');
            if (mobileLogout) mobileLogout.addEventListener('click', function (e) {
                e.preventDefault();
                toggleLoginState(false);
                var mm = document.getElementById('mobile-menu');
                if (mm && !mm.classList.contains('hidden')) mm.classList.add('hidden');
            });

            // Mobile menu toggle
            var mobileToggle = document.getElementById('menu-toggle');
            var mobileMenuEl = document.getElementById('mobile-menu');
            if (mobileToggle && mobileMenuEl) {
                mobileToggle.addEventListener('click', function () {
                    mobileMenuEl.classList.toggle('hidden');
                });
            }
        });
    })();
</script>
</body>

</html>
