<?php
require_once __DIR__ . '/../db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '\\') $basePath = '';

$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$perPage = 6;
$total = 0;
$totalPages = 1;

try {
    $total = (int) $pdo->query("SELECT COUNT(*) FROM Users WHERE role = 'teacher'")->fetchColumn();
    $totalPages = max(1, (int) ceil($total / $perPage));
    if ($page > $totalPages) $page = $totalPages;
} catch (PDOException $e) {
    error_log('Instructors count failed: ' . $e->getMessage());
}

$instructors = [];
try {
    $stmt = $pdo->prepare("
        SELECT user_id, full_name, email, role
        FROM Users
        WHERE role = 'teacher'
        ORDER BY user_id DESC
        LIMIT :limit OFFSET :offset
    ");
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
    $stmt->execute();
    $instructors = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Instructors fetch failed: ' . $e->getMessage());
}

$placeholderImages = [
    '../images/profile.png'
];

include __DIR__ . '/header.php';
?>

<!-- Hero -->
<section class="bg-gradient-to-r from-indigo-600 via-purple-600 to-pink-600 text-white text-center py-20 px-6">
    <h1 class="text-4xl md:text-5xl font-bold mb-4">Meet Our Expert Instructors</h1>
    <p class="text-lg text-gray-100 max-w-2xl mx-auto mb-6">
      Our instructors are experienced professionals and passionate educators from around the world.
    </p>
    <div class="max-w-xl mx-auto flex items-center bg-white rounded-xl overflow-hidden shadow-md">
      <input type="text" placeholder="Search by name or email..." class="flex-grow px-4 py-3 text-gray-700 outline-none" id="search-input">
      <button class="bg-indigo-600 text-white px-6 py-3 font-semibold hover:bg-indigo-700 transition" id="search-btn">Search</button>
    </div>
</section>

<!-- Instructors Grid -->
<section class="py-16 px-6">
    <div class="max-w-6xl mx-auto">
        <?php if (!empty($instructors)): ?>
        <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-3" id="instructors-grid">
            <?php foreach ($instructors as $i => $inst):
                $img = $placeholderImages[$i % count($placeholderImages)];
                $name = $inst['full_name'] ?: 'Instructor';
                $email = $inst['email'] ?: '';
            ?>
            <div class="bg-white rounded-2xl shadow hover:shadow-2xl transition overflow-hidden"
                 data-name="<?php echo htmlspecialchars(strtolower($name)); ?>"
                 data-email="<?php echo htmlspecialchars(strtolower($email)); ?>">
                <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($name); ?>" class="w-full h-56 object-cover">
                <div class="p-6 text-center">
                    <h3 class="text-xl font-semibold mb-1"><?php echo htmlspecialchars($name); ?></h3>
                    <p class="text-gray-500 mb-3">Instructor</p>
                    <p class="text-gray-600 text-sm mb-4">
                        Reach out: <?php echo htmlspecialchars($email); ?>
                    </p>
                    <div class="flex justify-center space-x-4 text-indigo-600 text-sm">
                        <a class="underline" href="<?php echo htmlspecialchars($basePath . '/user/courses.php?teacher_id=' . urlencode($inst['user_id'])); ?>">View classes</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
            <div class="text-center text-gray-600" id="instructors-empty">No instructors available yet.</div>
        <?php endif; ?>
        <div class="text-center text-gray-600 hidden" id="instructors-no-match">No instructors match your search.</div>
    </div>
</section>

<?php if ($totalPages > 1): ?>
<div class="pb-12 px-6">
    <div class="max-w-6xl mx-auto flex justify-center items-center space-x-2">
        <?php $prev = max(1, $page - 1); $next = min($totalPages, $page + 1); ?>
        <a class="px-4 py-2 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 transition <?php echo $page <= 1 ? 'opacity-50 pointer-events-none' : ''; ?>" href="<?php echo htmlspecialchars($basePath . '/user/instructors.php?page=' . $prev); ?>">Prev</a>
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <a class="px-4 py-2 rounded-lg border <?php echo $p === $page ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-indigo-50'; ?>" href="<?php echo htmlspecialchars($basePath . '/user/instructors.php?page=' . $p); ?>"><?php echo $p; ?></a>
            <?php if ($p >= 5 && $p < $totalPages) { echo '<span class=\"px-2 text-gray-500\">...</span>'; $p = $totalPages - 1; } ?>
        <?php endfor; ?>
        <a class="px-4 py-2 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 transition <?php echo $page >= $totalPages ? 'opacity-50 pointer-events-none' : ''; ?>" href="<?php echo htmlspecialchars($basePath . '/user/instructors.php?page=' . $next); ?>">Next</a>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>
<script>
(function(){
    var cards = Array.prototype.slice.call(document.querySelectorAll('#instructors-grid [data-name]'));
    var searchInput = document.getElementById('search-input');
    var searchBtn = document.getElementById('search-btn');
    var noMatch = document.getElementById('instructors-no-match');
    var emptyMsg = document.getElementById('instructors-empty');

    function applySearch(){
        if(cards.length === 0) {
            if(noMatch) noMatch.classList.add('hidden');
            return;
        }
        var term = (searchInput && searchInput.value || '').toLowerCase().trim();
        var any = false;
        cards.forEach(function(card){
            var name = card.getAttribute('data-name') || '';
            var email = card.getAttribute('data-email') || '';
            var match = term === '' || name.indexOf(term) !== -1 || email.indexOf(term) !== -1;
            if(match){
                card.classList.remove('hidden');
                any = true;
            } else {
                card.classList.add('hidden');
            }
        });
        if(noMatch){
            if(any){
                noMatch.classList.add('hidden');
            } else {
                noMatch.classList.remove('hidden');
            }
        }
        if(emptyMsg && cards.length > 0){
            emptyMsg.classList.add('hidden');
        }
    }

    if(searchBtn){
        searchBtn.addEventListener('click', function(e){ e.preventDefault(); applySearch(); });
    }
    if(searchInput){
        searchInput.addEventListener('keyup', function(e){
            if(e.key === 'Enter') applySearch();
        });
    }
})();
</script>
