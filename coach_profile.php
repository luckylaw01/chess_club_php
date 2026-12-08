<?php
session_start();
require_once "includes/db_connect.php";

$coach_id = (int)($_GET['id'] ?? 0);

if ($coach_id <= 0) {
    header('Location: coaching_trainers.php');
    exit;
}

// Fetch coach + profile data
$stmt = $conn->prepare(
    "SELECT u.id, u.full_name, u.email, u.bio, u.profile_picture, u.elo_rating, u.phone_number,
            u.club_name, u.created_at,
            cp.fide_id, cp.title, cp.specialties, cp.languages,
            cp.availability, cp.session_rate,
            cp.youtube_url, cp.twitter_url, cp.lichess_url, cp.chess_com_url,
            cp.is_public, cp.banner_image
     FROM users u
     LEFT JOIN coach_profiles cp ON cp.user_id = u.id
     WHERE u.id = ? AND u.role = 'coach' LIMIT 1"
);
$stmt->bind_param('i', $coach_id);
$stmt->execute();
$coach = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$coach || ($coach['is_public'] === 0)) {
    header('Location: coaching_trainers.php');
    exit;
}

// Fetch courses
$courses = [];
$cr = $conn->prepare("SELECT id, title, description, level, price, duration FROM academy_courses WHERE coach_id = ? ORDER BY created_at DESC");
$cr->bind_param('i', $coach_id);
$cr->execute();
$cr_res = $cr->get_result();
while ($row = $cr_res->fetch_assoc()) $courses[] = $row;
$cr->close();

// Fetch total unique students across all coach's courses
$st = $conn->prepare("SELECT COUNT(DISTINCT ce.user_id) FROM course_enrollments ce JOIN academy_courses ac ON ce.course_id = ac.id WHERE ac.coach_id = ?");
$st->bind_param('i', $coach_id);
$st->execute();
$total_students = $st->get_result()->fetch_row()[0] ?? 0;
$st->close();

// Parse specialties
$specialties = [];
if (!empty($coach['specialties'])) {
    $decoded = json_decode($coach['specialties'], true);
    if (is_array($decoded)) $specialties = $decoded;
}

// Determine credential title display
$title_display = $coach['title'] ?: 'Certified Coach';
$initial = strtoupper(substr(preg_replace('/^(GM|IM|FM|CM|WGM|WIM|WFM|NM)\s+/', '', $coach['full_name']), 0, 1));

// Years coaching (since account created)
$years = max(1, (int)date_diff(date_create($coach['created_at']), date_create())->y);

$pageTitle = htmlspecialchars($coach['full_name']) . " — Coach Profile";
include 'includes/header.php';
?>

<!-- ══════════════════════════════════════════════════════════ HERO BANNER -->
<div class="relative w-full h-72 lg:h-96 overflow-hidden">
    <?php if (!empty($coach['banner_image']) && file_exists(__DIR__ . '/' . $coach['banner_image'])): ?>
        <img src="<?= htmlspecialchars($coach['banner_image']) ?>" class="absolute inset-0 w-full h-full object-cover" alt="Banner">
        <div class="absolute inset-0 bg-gradient-to-b from-black/20 via-transparent to-black/70"></div>
    <?php else: ?>
        <div class="absolute inset-0 bg-gradient-to-br from-slate-900 via-slate-800 to-brandGreen/20"></div>
        <div class="absolute inset-0 opacity-10" style="background-image:url('data:image/svg+xml,%3Csvg width=\'60\' height=\'60\' viewBox=\'0 0 60 60\' xmlns=\'http://www.w3.org/2000/svg\'%3E%3Cg fill=\'none\' fill-rule=\'evenodd\'%3E%3Cg fill=\'%2380D200\' fill-opacity=\'0.5\'%3E%3Cpath d=\'M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z\'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E')"></div>
    <?php endif; ?>
    <!-- Back button -->
    <a href="coaching_trainers.php" class="absolute top-8 left-6 lg:left-12 z-20 flex items-center gap-2 text-white/80 hover:text-white text-xs font-bold uppercase tracking-widest bg-black/30 backdrop-blur-sm px-4 py-2 rounded-full transition-colors">
        <i class="fas fa-arrow-left text-[10px]"></i> All Coaches
    </a>
</div>

<!-- ══════════════════════════════════════════════════════════ PROFILE CARD -->
<section class="max-w-6xl mx-auto px-6 -mt-24 relative z-10 pb-24">

    <!-- Identity card -->
    <div class="bg-white dark:bg-slate-900 rounded-[40px] border border-slate-200 dark:border-slate-800 shadow-2xl p-8 mb-8">
        <div class="flex flex-col lg:flex-row gap-8 items-start lg:items-center">
            <!-- Avatar -->
            <div class="relative w-32 h-32 shrink-0">
                <?php if (!empty($coach['profile_picture']) && file_exists(__DIR__ . '/' . $coach['profile_picture'])): ?>
                    <img src="<?= htmlspecialchars($coach['profile_picture']) ?>" class="w-full h-full object-cover rounded-3xl border-4 border-brandGreen shadow-xl shadow-brandGreen/20" alt="<?= htmlspecialchars($coach['full_name']) ?>">
                <?php else: ?>
                    <div class="w-full h-full rounded-3xl bg-gradient-to-br from-brandGreen/20 to-brandGreen/5 text-brandGreen flex items-center justify-center text-5xl font-black border-4 border-brandGreen/30">
                        <?= $initial ?>
                    </div>
                <?php endif; ?>
                <span class="absolute -bottom-2 -right-2 bg-brandGreen text-white text-[10px] font-black px-2.5 py-1 rounded-xl shadow">
                    <?= $coach['elo_rating'] ?> ELO
                </span>
            </div>

            <!-- Name + meta -->
            <div class="flex-1">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brandGreen/10 text-brandGreen text-[10px] font-black uppercase tracking-widest mb-3">
                    <i class="fas fa-shield-alt"></i> <?= htmlspecialchars($title_display) ?>
                </div>
                <h1 class="text-4xl lg:text-5xl font-extrabold text-slate-900 dark:text-white tracking-tight mb-2">
                    <?= htmlspecialchars($coach['full_name']) ?>
                </h1>
                <?php if (!empty($coach['fide_id'])): ?>
                    <p class="text-xs text-slate-400 font-bold uppercase tracking-widest mb-4">FIDE ID: <?= htmlspecialchars($coach['fide_id']) ?></p>
                <?php endif; ?>

                <!-- Quick stats -->
                <div class="flex flex-wrap gap-6">
                    <div class="flex items-center gap-2 text-slate-600 dark:text-slate-400">
                        <i class="fas fa-user-graduate text-brandGreen"></i>
                        <span class="text-sm font-bold"><?= $total_students ?> <span class="font-normal">Students</span></span>
                    </div>
                    <div class="flex items-center gap-2 text-slate-600 dark:text-slate-400">
                        <i class="fas fa-graduation-cap text-brandGreen"></i>
                        <span class="text-sm font-bold"><?= count($courses) ?> <span class="font-normal">Courses</span></span>
                    </div>
                    <div class="flex items-center gap-2 text-slate-600 dark:text-slate-400">
                        <i class="fas fa-calendar-alt text-brandGreen"></i>
                        <span class="text-sm font-bold"><?= $years ?>+ <span class="font-normal">Yrs. Experience</span></span>
                    </div>
                    <?php if (!empty($coach['languages'])): ?>
                    <div class="flex items-center gap-2 text-slate-600 dark:text-slate-400">
                        <i class="fas fa-language text-brandGreen"></i>
                        <span class="text-sm font-medium"><?= htmlspecialchars($coach['languages']) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- CTA -->
            <div class="shrink-0 flex flex-col gap-3">
                <button onclick="openBookingModal('<?= htmlspecialchars($coach['full_name']) ?>')"
                    class="px-7 py-4 bg-brandGreen text-white rounded-2xl font-black uppercase tracking-widest text-xs shadow-xl shadow-brandGreen/20 hover:bg-brandGreen/90 hover:scale-105 active:scale-95 transition-all flex items-center gap-2">
                    <i class="fas fa-calendar-check"></i> Request Coaching
                </button>
                <?php if (!empty($coach['session_rate'])): ?>
                    <p class="text-center text-xs text-slate-400 font-bold">KSh <?= number_format($coach['session_rate']) ?> / session</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

        <!-- ── LEFT COLUMN ──────────────────────────────────────────────── -->
        <div class="lg:col-span-2 space-y-8">

            <!-- Bio -->
            <?php if (!empty($coach['bio'])): ?>
            <div class="bg-white dark:bg-slate-900 rounded-[32px] border border-slate-200 dark:border-slate-800 shadow-sm p-8">
                <h2 class="text-xs font-black uppercase tracking-widest text-brandGreen mb-4">About</h2>
                <p class="text-slate-600 dark:text-slate-300 leading-relaxed text-base">
                    <?= nl2br(htmlspecialchars($coach['bio'])) ?>
                </p>
            </div>
            <?php endif; ?>

            <!-- Courses -->
            <?php if (!empty($courses)): ?>
            <div class="bg-white dark:bg-slate-900 rounded-[32px] border border-slate-200 dark:border-slate-800 shadow-sm p-8">
                <h2 class="text-xs font-black uppercase tracking-widest text-brandGreen mb-6">Courses by <?= htmlspecialchars($coach['full_name']) ?></h2>
                <div class="space-y-4">
                    <?php
                    $level_colors = [
                        'beginner'     => 'bg-emerald-500/10 text-emerald-500',
                        'intermediate' => 'bg-blue-500/10 text-blue-500',
                        'advanced'     => 'bg-orange-500/10 text-orange-500',
                        'master'       => 'bg-purple-500/10 text-purple-500',
                    ];
                    $level_icons = [
                        'beginner'     => 'fa-seedling',
                        'intermediate' => 'fa-chess-pawn',
                        'advanced'     => 'fa-chess-rook',
                        'master'       => 'fa-chess-king',
                    ];
                    foreach ($courses as $course):
                        $lvl = strtolower($course['level']);
                        $lc  = $level_colors[$lvl] ?? 'bg-slate-100 text-slate-500';
                        $li  = $level_icons[$lvl] ?? 'fa-chess';
                    ?>
                    <a href="academy.php" class="flex items-center gap-4 p-5 rounded-2xl border border-slate-100 dark:border-slate-800 hover:border-brandGreen/50 hover:bg-brandGreen/5 transition-all group">
                        <div class="w-12 h-12 rounded-xl <?= $lc ?> flex items-center justify-center shrink-0 text-lg">
                            <i class="fas <?= $li ?>"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-black text-slate-900 dark:text-white text-sm group-hover:text-brandGreen transition-colors">
                                <?= htmlspecialchars($course['title']) ?>
                            </p>
                            <p class="text-xs text-slate-400 font-medium mt-0.5 line-clamp-1"><?= htmlspecialchars($course['description'] ?? '') ?></p>
                        </div>
                        <div class="shrink-0 text-right">
                            <span class="block text-xs font-black <?= $lc ?> px-2.5 py-1 rounded-lg mb-1"><?= ucfirst($lvl) ?></span>
                            <span class="block text-xs font-bold text-slate-900 dark:text-white">
                                <?= $course['price'] > 0 ? 'KES ' . number_format($course['price']) : 'FREE' ?>
                            </span>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Availability -->
            <?php if (!empty($coach['availability'])): ?>
            <div class="bg-white dark:bg-slate-900 rounded-[32px] border border-slate-200 dark:border-slate-800 shadow-sm p-8">
                <h2 class="text-xs font-black uppercase tracking-widest text-brandGreen mb-4">
                    <i class="fas fa-clock mr-2"></i>Availability
                </h2>
                <p class="text-slate-600 dark:text-slate-300 leading-relaxed text-sm">
                    <?= nl2br(htmlspecialchars($coach['availability'])) ?>
                </p>
            </div>
            <?php endif; ?>
        </div>

        <!-- ── RIGHT COLUMN ─────────────────────────────────────────────── -->
        <div class="space-y-6">

            <!-- Specialties -->
            <?php if (!empty($specialties)): ?>
            <div class="bg-white dark:bg-slate-900 rounded-[32px] border border-slate-200 dark:border-slate-800 shadow-sm p-6">
                <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-4">Specialties</h3>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ($specialties as $sp): ?>
                        <span class="px-3 py-1.5 rounded-xl bg-brandGreen/10 text-brandGreen text-[11px] font-black uppercase tracking-wide">
                            <?= htmlspecialchars($sp) ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Online Platforms -->
            <?php
            $links = array_filter([
                'lichess_url'  => ['label' => 'Lichess',   'icon' => 'fas fa-chess-knight', 'color' => 'text-slate-700 dark:text-slate-200', 'bg' => 'bg-slate-100 dark:bg-slate-800'],
                'chess_com_url'=> ['label' => 'Chess.com', 'icon' => 'fas fa-chess',         'color' => 'text-green-600',                    'bg' => 'bg-green-50 dark:bg-green-900/20'],
                'youtube_url'  => ['label' => 'YouTube',   'icon' => 'fab fa-youtube',        'color' => 'text-red-600',                      'bg' => 'bg-red-50 dark:bg-red-900/20'],
                'twitter_url'  => ['label' => 'Twitter/X', 'icon' => 'fab fa-twitter',        'color' => 'text-sky-500',                      'bg' => 'bg-sky-50 dark:bg-sky-900/20'],
            ], fn($key) => !empty($coach[$key]), ARRAY_FILTER_USE_KEY);
            ?>
            <?php if (!empty($links)): ?>
            <div class="bg-white dark:bg-slate-900 rounded-[32px] border border-slate-200 dark:border-slate-800 shadow-sm p-6">
                <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-4">Find Me Online</h3>
                <div class="space-y-3">
                    <?php foreach ($links as $key => $info): ?>
                        <a href="<?= htmlspecialchars($coach[$key]) ?>" target="_blank" rel="noopener"
                            class="flex items-center gap-3 p-3 rounded-xl <?= $info['bg'] ?> hover:scale-[1.02] transition-transform group">
                            <i class="<?= $info['icon'] ?> <?= $info['color'] ?> text-lg w-5 text-center"></i>
                            <span class="text-sm font-bold <?= $info['color'] ?>"><?= $info['label'] ?></span>
                            <i class="fas fa-external-link-alt text-[10px] ml-auto opacity-40 group-hover:opacity-100 <?= $info['color'] ?>"></i>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- CTA Card -->
            <div class="bg-gradient-to-br from-brandGreen to-green-600 rounded-[32px] p-6 text-white shadow-xl shadow-brandGreen/30">
                <i class="fas fa-chess-king text-3xl mb-4 opacity-80"></i>
                <h3 class="font-black text-lg uppercase tracking-tight mb-2">Ready to Level Up?</h3>
                <p class="text-sm opacity-80 mb-5 leading-relaxed">Book a private session with <?= htmlspecialchars(explode(' ', $coach['full_name'])[0]) ?> and sharpen your chess skills.</p>
                <?php if (!empty($coach['session_rate'])): ?>
                    <p class="text-xs font-black mb-4 opacity-90">KSh <?= number_format($coach['session_rate']) ?> per session</p>
                <?php endif; ?>
                <button onclick="openBookingModal('<?= htmlspecialchars($coach['full_name']) ?>')"
                    class="w-full py-3 bg-white text-brandGreen rounded-xl font-black uppercase tracking-widest text-xs hover:bg-white/90 transition-colors">
                    Book a Session
                </button>
            </div>

        </div>
    </div>
</section>

<!-- ══════════════════════════════════════════════════════════ BOOKING MODAL -->
<div id="booking-modal" class="fixed inset-0 z-[100] hidden items-center justify-center p-6 bg-slate-950/80 backdrop-blur-md opacity-0 transition-opacity duration-300">
    <div class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-[40px] shadow-2xl relative overflow-hidden flex flex-col transform scale-95 transition-transform duration-300">
        <div class="p-8 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center">
            <div>
                <h2 class="text-2xl font-black text-slate-900 dark:text-white uppercase tracking-tight">Book Private Training</h2>
                <p class="text-slate-500 text-xs font-bold uppercase tracking-widest mt-1" id="modal-coach-label">with <?= htmlspecialchars($coach['full_name']) ?></p>
            </div>
            <button onclick="closeBookingModal()" class="w-12 h-12 flex items-center justify-center rounded-2xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div class="p-8 space-y-5">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">Date</label>
                    <input type="date" min="<?= date('Y-m-d') ?>" class="w-full px-4 py-3 rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/50 text-sm font-bold focus:outline-none focus:border-brandGreen transition-colors">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">Time</label>
                    <input type="time" class="w-full px-4 py-3 rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/50 text-sm font-bold focus:outline-none focus:border-brandGreen transition-colors">
                </div>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">Format</label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="flex items-center gap-3 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 cursor-pointer hover:border-brandGreen transition-colors">
                        <input type="radio" name="booking_format" value="online" checked class="accent-brandGreen">
                        <span class="text-xs font-bold uppercase tracking-wider">Online (Zoom)</span>
                    </label>
                    <label class="flex items-center gap-3 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 cursor-pointer hover:border-brandGreen transition-colors">
                        <input type="radio" name="booking_format" value="in-person" class="accent-brandGreen">
                        <span class="text-xs font-bold uppercase tracking-wider">In-Person</span>
                    </label>
                </div>
            </div>
        </div>
        <div class="p-8 bg-slate-50/50 dark:bg-slate-800/30 border-t border-slate-100 dark:border-slate-800">
            <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true): ?>
                <button class="w-full py-5 bg-brandGreen text-white rounded-2xl font-black uppercase tracking-widest text-sm shadow-xl shadow-brandGreen/20 hover:scale-[1.02] active:scale-95 transition-all">
                    Submit Request
                </button>
            <?php else: ?>
                <a href="login.php" class="block w-full py-5 bg-slate-900 dark:bg-white text-white dark:text-black rounded-2xl text-center font-black uppercase tracking-widest text-sm hover:scale-[1.02] transition-all">
                    Login to Book Session
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    const modal    = document.getElementById('booking-modal');
    const modalBox = modal.querySelector('div');

    function openBookingModal(coachName = '') {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => {
            modal.classList.replace('opacity-0', 'opacity-100');
            modalBox.classList.replace('scale-95', 'scale-100');
        }, 10);
        document.body.classList.add('overflow-hidden');
    }

    function closeBookingModal() {
        modal.classList.replace('opacity-100', 'opacity-0');
        modalBox.classList.replace('scale-100', 'scale-95');
        setTimeout(() => {
            modal.classList.remove('flex');
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }, 300);
    }

    modal.addEventListener('click', e => { if (e.target === modal) closeBookingModal(); });
</script>

<?php include 'includes/footer.php'; ?>
