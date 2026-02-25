<?php
require_once __DIR__ . '/../db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$basePath = rtrim(str_replace('\\', '/', 
dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '')))
, '/');
if ($basePath === '/' || $basePath === '\\') $basePath = '';

$filterTeacherId = isset($_GET['teacher_id']) ? (int) $_GET['teacher_id'] : 0;
$filterTeacherName = '';

$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$perPage = 6;
$totalCourses = 0;
$totalPages = 1;

if ($filterTeacherId > 0) {
    try {
        $stmt = $pdo->prepare("SELECT full_name FROM Users WHERE 
        user_id = ? AND role = 'teacher' LIMIT 1");
        $stmt->execute([$filterTeacherId]);
        $filterTeacherName = (string) $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('Teacher lookup failed: ' . $e->getMessage());
    }
}

try {
    if ($filterTeacherId > 0) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM Classes WHERE
        main_teacher_id = ?");
        $stmt->execute([$filterTeacherId]);
        $totalCourses = (int) $stmt->fetchColumn();
    } else {
        $totalCourses = (int) $pdo->query("SELECT COUNT(*) FROM Classes")->
        fetchColumn();
    }
    $totalPages = max(1, (int) ceil($totalCourses / $perPage));
    if ($page > $totalPages) $page = $totalPages;
} catch (PDOException $e) {
    error_log('Courses count failed: ' . $e->getMessage());
}

// fetch classes with teacher and optional image (paged)
$courses = [];
try {
    $query = "
        SELECT 
            c.class_id,
            c.class_name,
            c.categories,
            c.year,
            c.class_img,
            u.full_name AS teacher_name
        FROM Classes c
        LEFT JOIN Users u ON c.main_teacher_id = u.user_id
    ";
    if ($filterTeacherId > 0) {
        $query .= " WHERE c.main_teacher_id = :teacher_id ";
    }
    $query .= " ORDER BY c.class_id DESC LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($query);
    if ($filterTeacherId > 0) {
        $stmt->bindValue(':teacher_id', $filterTeacherId,
         PDO::PARAM_INT);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * $perPage,
     PDO::PARAM_INT);
    $stmt->execute();
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Courses page fetch failed: ' . $e->getMessage());
}

// category options
$categories = [];
try {
    if ($filterTeacherId > 0) {
        $stmt = $pdo->prepare("
            SELECT DISTINCT c.categories
            FROM Classes c
            WHERE c.main_teacher_id = ? AND c.categories IS NOT NULL 
            AND c.categories <> ''
            ORDER BY c.categories
        ");
        $stmt->execute([$filterTeacherId]);
    } else {
        $stmt = $pdo->query("
            SELECT DISTINCT c.categories
            FROM Classes c
            WHERE c.categories IS NOT NULL AND c.categories <> ''
            ORDER BY c.categories
        ");
    }
    $categories = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
} catch (PDOException $e) {
    error_log('Courses categories fetch failed: ' . $e->getMessage());
}
$placeholderImages = [
    'https://images.unsplash.com/photo-1581091215367-59ab6b9c47f2?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1558655146-d09347e92766?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1581092334640-39c07b0c3b76?auto=format&fit=crop&w=800&q=80'
];

include __DIR__ . '/header.php';
?>

<!-- Hero -->
<section class="bg-gradient-to-r from-indigo-600 via-purple-600 to-pink-600 text-white text-center py-20 px-6">
    <h1 class="text-4xl md:text-5xl font-bold mb-4">Explore Our Courses</h1>
    <p class="text-lg text-gray-100 max-w-2xl mx-auto mb-8">
        Discover interactive classes taught by expert instructors.
    </p>
    <div class="max-w-xl mx-auto flex items-center bg-white rounded-xl overflow-hidden shadow-md">
      <input type="text" placeholder="Search for a class..." class="flex-grow px-4 py-3 text-gray-700 outline-none" id="search-input">
      <button class="bg-indigo-600 text-white px-6 py-3 font-semibold hover:bg-indigo-700 transition" id="search-btn">Search</button>
    </div>
    <?php if ($filterTeacherId > 0): ?>
        <p class="mt-4 text-indigo-50 text-sm">
            Showing classes by <?php echo htmlspecialchars($filterTeacherName ?: 'selected instructor'); ?>.
        </p>
    <?php endif; ?>
</section>

<?php if (!empty($categories)): ?>
<!-- Filter Bar -->
<section class="bg-white shadow-sm py-4 px-6 sticky top-[110px] md:top-[90px] z-40">
    <div class="max-w-6xl mx-auto flex flex-wrap justify-center gap-3">
        <button class="bg-indigo-600 text-white px-5 py-2 rounded-full font-medium" data-cat="all">All</button>
        <?php foreach ($categories as $cat): ?>
            <button class="border border-indigo-600 text-indigo-600 px-5 py-2 rounded-full hover:bg-indigo-50 transition" data-cat="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></button>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Courses Grid -->
<section class="py-16 px-6">
    <div class="max-w-6xl mx-auto" id="courses-section">
        <?php if (!empty($courses)): ?>
        <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-3" id="courses-grid">
            <?php foreach ($courses as $i => $course): 
                $img = !empty($course['class_img']) ? $course['class_img'] : $placeholderImages[$i % count($placeholderImages)];
                $teacher = !empty($course['teacher_name']) ? $course['teacher_name'] : 'Instructor TBD';
                $cat = !empty($course['categories']) ? $course['categories'] : 'Uncategorized';
            ?>
            <div class="bg-white rounded-2xl shadow hover:shadow-xl transition overflow-hidden"
                data-category="<?php echo htmlspecialchars($cat); ?>"
                data-title="<?php echo htmlspecialchars(strtolower($course['class_name'])); ?>"
                data-teacher="<?php echo htmlspecialchars(strtolower($teacher)); ?>">
                <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($course['class_name']); ?>" class="h-48 w-full object-cover">
                <div class="p-6">
                    <span class="inline-block bg-indigo-100 text-indigo-800 px-3 py-1 rounded-full text-xs font-medium mb-3"><?php echo htmlspecialchars($cat); ?></span>
                    <h3 class="text-lg font-semibold mb-1"><?php echo htmlspecialchars($course['class_name']); ?></h3>
                    <p class="text-gray-500 text-sm mb-3">Instructor: <?php echo htmlspecialchars($teacher); ?></p>
                    <p class="text-gray-400 text-xs mb-3">Year <?php echo htmlspecialchars($course['year']); ?></p>
                    <div class="flex justify-between items-center">
                        <span class="text-indigo-600 font-bold"></span>
                        <a class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-indigo-700 transition" href="<?php echo htmlspecialchars($basePath . '/user/course-detail.php?class_id=' . urlencode($course['class_id'])); ?>">Details</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
            <div class="text-center text-gray-600" id="courses-empty">No classes available yet.</div>
        <?php endif; ?>
        <div class="text-center text-gray-600 hidden" id="courses-no-match">No classes match your search or filter.</div>
    </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
<?php if ($totalPages > 1): ?>
<?php $teacherQuery = $filterTeacherId > 0 ? '&teacher_id=' . urlencode($filterTeacherId) : ''; ?>
<div class="pb-12 px-6">
    <div class="max-w-6xl mx-auto flex justify-center items-center space-x-2">
        <?php $prev = max(1, $page - 1); $next = min($totalPages, $page + 1); ?>
        <a class="px-4 py-2 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 transition <?php echo $page <= 1 ? 'opacity-50 pointer-events-none' : ''; ?>" href="<?php echo htmlspecialchars($basePath . '/user/courses.php?page=' . $prev . $teacherQuery); ?>">Prev</a>
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <a class="px-4 py-2 rounded-lg border <?php echo $p === $page ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-indigo-50'; ?>" href="<?php echo htmlspecialchars($basePath . '/user/courses.php?page=' . $p . $teacherQuery); ?>"><?php echo $p; ?></a>
            <?php if ($p >= 5 && $p < $totalPages) { echo '<span class="px-2 text-gray-500">...</span>'; $p = $totalPages - 1; } ?>
        <?php endfor; ?>
        <a class="px-4 py-2 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 transition <?php echo $page >= $totalPages ? 'opacity-50 pointer-events-none' : ''; ?>" href="<?php echo htmlspecialchars($basePath . '/user/courses.php?page=' . $next . $teacherQuery); ?>">Next</a>
    </div>
</div>
<?php endif; ?>

<script>
(function(){
    var cards = Array.prototype.slice.call(document.querySelectorAll
    ('#courses-grid [data-category]'));
    var searchInput = document.getElementById('search-input');
    var searchBtn = document.getElementById('search-btn');
    var filterButtons = Array.prototype.slice.call(document.querySelectorAll
    ('[data-cat]'));
    var emptyMsg = document.getElementById('courses-empty');
    var noMatchMsg = document.getElementById('courses-no-match');

    function applyFilters(){
        var term = (searchInput && searchInput.value || '').toLowerCase().trim();
        var activeCatBtn = filterButtons.find(function(btn){ return btn.classList.
        contains('bg-indigo-600'); });
        var cat = activeCatBtn ? activeCatBtn.getAttribute('data-cat') : 'all';
        var anyVisible = false;

        cards.forEach(function(card){
            var title = card.getAttribute('data-title') || '';
            var teacher = card.getAttribute('data-teacher') || '';
            var cardCat = card.getAttribute('data-category') || '';
            var matchesCat = (cat === 'all') || (cardCat.toLowerCase() === 
            at.toLowerCase());
            var matchesTerm = (term === '') || title.indexOf(term) !== -1 || 
            teacher.indexOf(term) !== -1;
            if(matchesCat && matchesTerm){
                card.classList.remove('hidden');
                anyVisible = true;
            } else {
                card.classList.add('hidden');
            }
        });

        if(noMatchMsg){
            if(anyVisible || cards.length === 0){
                noMatchMsg.classList.add('hidden');
            } else {
                noMatchMsg.classList.remove('hidden');
            }
        }
        if(emptyMsg){
            if(cards.length === 0){
                emptyMsg.classList.remove('hidden');
            } else {
                emptyMsg.classList.add('hidden');
            }
        }
    }

    if(searchBtn){
        searchBtn.addEventListener('click', function(e){ e.preventDefault(); 
        applyFilters(); });
    }
    if(searchInput){
        searchInput.addEventListener('keyup', function(e){
            if(e.key === 'Enter') applyFilters();
        });
    }
    filterButtons.forEach(function(btn){
        btn.addEventListener('click', function(){
            filterButtons.forEach(function(b)
            { b.classList.remove('bg-indigo-600','text-white');
             b.classList.add('border','border-indigo-600','text-indigo-600'); });
            btn.classList.add('bg-indigo-600','text-white');
            btn.classList.remove('border','border-indigo-600','text-indigo-600');
            applyFilters();
        });
    });
})();
</script>
