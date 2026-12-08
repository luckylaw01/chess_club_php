<?php
session_start();
require_once "../includes/db_connect.php";

$pageTitle = "My Profile";
include "coach_header.php";

$coach_id = (int)$_SESSION["id"];
$success  = '';
$error    = '';

// ── Fetch current user + coach_profile data ──────────────────────────────────
$stmt = $conn->prepare(
    "SELECT u.full_name, u.email, u.bio, u.profile_picture, u.elo_rating, u.phone_number,
            cp.fide_id, cp.title, cp.specialties, cp.languages,
            cp.availability, cp.session_rate,
            cp.youtube_url, cp.twitter_url, cp.lichess_url, cp.chess_com_url,
            cp.is_public, cp.banner_image
     FROM users u
     LEFT JOIN coach_profiles cp ON cp.user_id = u.id
     WHERE u.id = ? LIMIT 1"
);
$stmt->bind_param('i', $coach_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

// ── Handle POST ───────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name    = trim($_POST['full_name']    ?? '');
    $bio          = trim($_POST['bio']          ?? '');
    $phone_number = trim($_POST['phone_number'] ?? '');
    $fide_id      = trim($_POST['fide_id']      ?? '');
    $title        = trim($_POST['title']        ?? '');
    $languages    = trim($_POST['languages']    ?? '');
    $availability = trim($_POST['availability'] ?? '');
    $session_rate = $_POST['session_rate'] !== '' ? floatval($_POST['session_rate']) : null;
    $youtube_url  = trim($_POST['youtube_url']  ?? '');
    $twitter_url  = trim($_POST['twitter_url']  ?? '');
    $lichess_url  = trim($_POST['lichess_url']  ?? '');
    $chess_com_url= trim($_POST['chess_com_url']?? '');
    $is_public    = isset($_POST['is_public']) ? 1 : 0;

    // Specialties → JSON
    $specialties_raw = $_POST['specialties'] ?? [];
    $specialties_json = json_encode(array_values($specialties_raw));

    // ── Handle profile photo upload ───────────────────────────────────────────
    $profile_picture = $row['profile_picture'];
    if (!empty($_FILES['profile_picture']['name'])) {
        $allowed = ['jpg','jpeg','png','webp'];
        $ext = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $upload_dir = __DIR__ . '/../uploads/coaches/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $filename = 'coach_' . $coach_id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_dir . $filename)) {
                $profile_picture = 'uploads/coaches/' . $filename;
            }
        } else {
            $error = 'Profile photo must be JPG, PNG, or WebP.';
        }
    }

    // ── Handle banner image upload ────────────────────────────────────────────
    $banner_image = $row['banner_image'];
    if (!empty($_FILES['banner_image']['name'])) {
        $allowed = ['jpg','jpeg','png','webp'];
        $ext = strtolower(pathinfo($_FILES['banner_image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $upload_dir = __DIR__ . '/../uploads/coaches/banners/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $filename = 'banner_' . $coach_id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['banner_image']['tmp_name'], $upload_dir . $filename)) {
                $banner_image = 'uploads/coaches/banners/' . $filename;
            }
        } else {
            $error = 'Banner must be JPG, PNG, or WebP.';
        }
    }

    if ($error === '') {
        // Update users table
        $su = $conn->prepare("UPDATE users SET full_name=?, bio=?, profile_picture=?, phone_number=? WHERE id=?");
        $su->bind_param('ssssi', $full_name, $bio, $profile_picture, $phone_number, $coach_id);
        $su->execute();
        $su->close();

        // Upsert coach_profiles
        $sp = $conn->prepare(
            "INSERT INTO coach_profiles
                (user_id, fide_id, title, specialties, languages, availability, session_rate,
                 youtube_url, twitter_url, lichess_url, chess_com_url, is_public, banner_image)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE
                fide_id=VALUES(fide_id), title=VALUES(title), specialties=VALUES(specialties),
                languages=VALUES(languages), availability=VALUES(availability),
                session_rate=VALUES(session_rate), youtube_url=VALUES(youtube_url),
                twitter_url=VALUES(twitter_url), lichess_url=VALUES(lichess_url),
                chess_com_url=VALUES(chess_com_url), is_public=VALUES(is_public),
                banner_image=VALUES(banner_image)"
        );
        $sp->bind_param('isssssdssssis',
            $coach_id, $fide_id, $title, $specialties_json, $languages,
            $availability, $session_rate, $youtube_url, $twitter_url,
            $lichess_url, $chess_com_url, $is_public, $banner_image
        );
        $sp->execute();
        $sp->close();

        $success = 'Profile updated successfully!';

        // Refresh $row after save
        $stmt = $conn->prepare(
            "SELECT u.full_name, u.email, u.bio, u.profile_picture, u.elo_rating, u.phone_number,
                    cp.fide_id, cp.title, cp.specialties, cp.languages,
                    cp.availability, cp.session_rate,
                    cp.youtube_url, cp.twitter_url, cp.lichess_url, cp.chess_com_url,
                    cp.is_public, cp.banner_image
             FROM users u
             LEFT JOIN coach_profiles cp ON cp.user_id = u.id
             WHERE u.id = ? LIMIT 1"
        );
        $stmt->bind_param('i', $coach_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

// Parse specialties JSON
$current_specialties = [];
if (!empty($row['specialties'])) {
    $decoded = json_decode($row['specialties'], true);
    if (is_array($decoded)) $current_specialties = $decoded;
}

$all_specialties = ['Openings', 'Endgames', 'Tactics', 'Strategy', 'Positional Play',
                    'Junior Training', 'Tournament Prep', 'Rapid & Blitz', 'Classical'];
?>

<!-- Profile Header Banner Preview -->
<div class="relative rounded-[32px] overflow-hidden mb-8 h-48 bg-gradient-to-r from-slate-800 to-slate-900 flex items-end">
    <?php if (!empty($row['banner_image']) && file_exists(__DIR__ . '/../' . $row['banner_image'])): ?>
        <img src="../<?= htmlspecialchars($row['banner_image']) ?>" class="absolute inset-0 w-full h-full object-cover opacity-60" alt="Banner">
    <?php else: ?>
        <div class="absolute inset-0 bg-gradient-to-br from-brandGreen/30 via-slate-900 to-slate-950"></div>
        <div class="absolute inset-0 opacity-10" style="background-image:url('data:image/svg+xml,%3Csvg width=\'60\' height=\'60\' viewBox=\'0 0 60 60\' xmlns=\'http://www.w3.org/2000/svg\'%3E%3Cg fill=\'none\' fill-rule=\'evenodd\'%3E%3Cg fill=\'%2380D200\' fill-opacity=\'0.4\'%3E%3Cpath d=\'M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z\'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E')"></div>
    <?php endif; ?>

    <div class="relative z-10 p-6 flex items-center gap-6 w-full">
        <div class="relative w-20 h-20 shrink-0">
            <?php if (!empty($row['profile_picture']) && file_exists(__DIR__ . '/../' . $row['profile_picture'])): ?>
                <img src="../<?= htmlspecialchars($row['profile_picture']) ?>" class="w-full h-full object-cover rounded-2xl border-2 border-brandGreen" alt="Photo">
            <?php else: ?>
                <div class="w-full h-full rounded-2xl bg-brandGreen/20 text-brandGreen flex items-center justify-center text-3xl font-black border-2 border-dashed border-brandGreen/40">
                    <?= strtoupper(substr($row['full_name'] ?? 'C', 0, 1)) ?>
                </div>
            <?php endif; ?>
        </div>
        <div>
            <h2 class="text-xl font-black text-white tracking-tight"><?= htmlspecialchars($row['full_name'] ?? 'Your Name') ?></h2>
            <?php if (!empty($row['title'])): ?>
                <p class="text-brandGreen text-xs font-bold uppercase tracking-widest"><?= htmlspecialchars($row['title']) ?></p>
            <?php endif; ?>
            <div class="flex items-center gap-3 mt-1">
                <span class="text-[10px] text-slate-400 font-bold uppercase">ELO <?= $row['elo_rating'] ?></span>
                <?php if (!empty($row['fide_id'])): ?>
                    <span class="text-[10px] text-slate-400 font-bold uppercase">FIDE ID: <?= htmlspecialchars($row['fide_id']) ?></span>
                <?php endif; ?>
                <a href="../coach_profile.php?id=<?= $coach_id ?>" target="_blank" class="text-[10px] text-brandGreen font-bold uppercase hover:underline flex items-center gap-1">
                    <i class="fas fa-external-link-alt"></i> View Public Profile
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Flash messages -->
<?php if ($success): ?>
    <div class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-500 p-4 rounded-2xl mb-6 font-bold flex items-center gap-3">
        <i class="fas fa-check-circle text-lg"></i> <?= htmlspecialchars($success) ?>
    </div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="bg-red-500/10 border border-red-500/20 text-red-500 p-4 rounded-2xl mb-6 font-bold flex items-center gap-3">
        <i class="fas fa-exclamation-triangle text-lg"></i> <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<!-- Edit Form -->
<form method="POST" enctype="multipart/form-data" class="space-y-8">

    <!-- Section: Basic Info -->
    <div class="bg-white dark:bg-slate-900 rounded-[32px] border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-100 dark:border-slate-800 flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-brandGreen/10 text-brandGreen flex items-center justify-center">
                <i class="fas fa-user text-sm"></i>
            </div>
            <div>
                <h3 class="font-black text-sm uppercase tracking-widest">Basic Information</h3>
                <p class="text-slate-400 text-xs">Your public-facing identity</p>
            </div>
        </div>
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">Full Name</label>
                <input type="text" name="full_name" value="<?= htmlspecialchars($row['full_name'] ?? '') ?>" required
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-medium focus:outline-none focus:border-brandGreen transition-colors">
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">Phone Number</label>
                <input type="text" name="phone_number" value="<?= htmlspecialchars($row['phone_number'] ?? '') ?>"
                    placeholder="+254700000000"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-medium focus:outline-none focus:border-brandGreen transition-colors">
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">FIDE Title</label>
                <select name="title" class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-medium focus:outline-none focus:border-brandGreen transition-colors">
                    <?php
                    $titles = ['', 'GM - Grandmaster', 'IM - International Master', 'FM - FIDE Master',
                               'CM - Candidate Master', 'WGM - Woman Grandmaster', 'WIM - Woman International Master',
                               'WFM - Woman FIDE Master', 'NM - National Master', 'Certified Coach', 'Club Coach'];
                    foreach ($titles as $t):
                        $sel = ($row['title'] === $t) ? 'selected' : '';
                    ?>
                        <option value="<?= htmlspecialchars($t) ?>" <?= $sel ?>><?= $t ?: '— Select Title —' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">FIDE ID</label>
                <input type="text" name="fide_id" value="<?= htmlspecialchars($row['fide_id'] ?? '') ?>"
                    placeholder="e.g. 1503014"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-medium focus:outline-none focus:border-brandGreen transition-colors">
            </div>
            <div class="md:col-span-2">
                <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">Bio <span class="text-slate-300 normal-case font-normal">(shown on your public profile)</span></label>
                <textarea name="bio" rows="4" placeholder="Tell students about your chess journey, achievements, and coaching philosophy..."
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-medium focus:outline-none focus:border-brandGreen transition-colors resize-none"><?= htmlspecialchars($row['bio'] ?? '') ?></textarea>
            </div>
        </div>
    </div>

    <!-- Section: Photos -->
    <div class="bg-white dark:bg-slate-900 rounded-[32px] border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-100 dark:border-slate-800 flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-purple-500/10 text-purple-500 flex items-center justify-center">
                <i class="fas fa-camera text-sm"></i>
            </div>
            <div>
                <h3 class="font-black text-sm uppercase tracking-widest">Profile Photos</h3>
                <p class="text-slate-400 text-xs">JPG, PNG, or WebP. Max 5MB.</p>
            </div>
        </div>
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-3">Profile Photo</label>
                <label class="flex flex-col items-center justify-center w-full h-40 border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-2xl cursor-pointer hover:border-brandGreen transition-colors bg-slate-50 dark:bg-slate-800 relative overflow-hidden group">
                    <?php if (!empty($row['profile_picture']) && file_exists(__DIR__ . '/../' . $row['profile_picture'])): ?>
                        <img src="../<?= htmlspecialchars($row['profile_picture']) ?>" class="absolute inset-0 w-full h-full object-cover opacity-60 group-hover:opacity-40 transition-opacity" alt="">
                    <?php endif; ?>
                    <div class="relative z-10 flex flex-col items-center gap-2 text-slate-400 group-hover:text-brandGreen transition-colors">
                        <i class="fas fa-user-circle text-3xl"></i>
                        <span class="text-xs font-bold">Click to upload photo</span>
                    </div>
                    <input type="file" name="profile_picture" accept="image/*" class="hidden">
                </label>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-3">Profile Banner <span class="text-slate-300 normal-case font-normal">(header background)</span></label>
                <label class="flex flex-col items-center justify-center w-full h-40 border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-2xl cursor-pointer hover:border-brandGreen transition-colors bg-slate-50 dark:bg-slate-800 relative overflow-hidden group">
                    <?php if (!empty($row['banner_image']) && file_exists(__DIR__ . '/../' . $row['banner_image'])): ?>
                        <img src="../<?= htmlspecialchars($row['banner_image']) ?>" class="absolute inset-0 w-full h-full object-cover opacity-50 group-hover:opacity-30 transition-opacity" alt="">
                    <?php endif; ?>
                    <div class="relative z-10 flex flex-col items-center gap-2 text-slate-400 group-hover:text-brandGreen transition-colors">
                        <i class="fas fa-image text-3xl"></i>
                        <span class="text-xs font-bold">Click to upload banner</span>
                    </div>
                    <input type="file" name="banner_image" accept="image/*" class="hidden">
                </label>
            </div>
        </div>
    </div>

    <!-- Section: Teaching Details -->
    <div class="bg-white dark:bg-slate-900 rounded-[32px] border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-100 dark:border-slate-800 flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-brandGold/10 text-brandGold flex items-center justify-center">
                <i class="fas fa-chalkboard-teacher text-sm"></i>
            </div>
            <div>
                <h3 class="font-black text-sm uppercase tracking-widest">Teaching Details</h3>
                <p class="text-slate-400 text-xs">Help students understand your expertise & schedule</p>
            </div>
        </div>
        <div class="p-6 space-y-6">
            <!-- Specialties -->
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-3">Specialties</label>
                <div class="flex flex-wrap gap-3">
                    <?php foreach ($all_specialties as $spec): ?>
                        <label class="flex items-center gap-2 px-4 py-2.5 rounded-xl border cursor-pointer transition-all
                            <?= in_array($spec, $current_specialties)
                                ? 'bg-brandGreen/10 border-brandGreen text-brandGreen font-bold'
                                : 'border-slate-200 dark:border-slate-700 hover:border-brandGreen/50 text-slate-600 dark:text-slate-300' ?>">
                            <input type="checkbox" name="specialties[]" value="<?= htmlspecialchars($spec) ?>"
                                <?= in_array($spec, $current_specialties) ? 'checked' : '' ?>
                                class="accent-brandGreen">
                            <span class="text-xs font-bold uppercase tracking-wide"><?= htmlspecialchars($spec) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">Languages Spoken</label>
                    <input type="text" name="languages" value="<?= htmlspecialchars($row['languages'] ?? '') ?>"
                        placeholder="e.g. English, Swahili, French"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-medium focus:outline-none focus:border-brandGreen transition-colors">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">Session Rate <span class="text-slate-300 normal-case font-normal">(KSh / session)</span></label>
                    <input type="number" name="session_rate" value="<?= htmlspecialchars($row['session_rate'] ?? '') ?>"
                        placeholder="e.g. 2000" min="0" step="50"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-medium focus:outline-none focus:border-brandGreen transition-colors">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">Availability</label>
                    <textarea name="availability" rows="3" placeholder="e.g. Weekdays 6pm–9pm EAT, Saturdays 10am–2pm EAT. Online sessions via Zoom/Lichess."
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-medium focus:outline-none focus:border-brandGreen transition-colors resize-none"><?= htmlspecialchars($row['availability'] ?? '') ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <!-- Section: Social & Platform Links -->
    <div class="bg-white dark:bg-slate-900 rounded-[32px] border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-100 dark:border-slate-800 flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-blue-500/10 text-blue-500 flex items-center justify-center">
                <i class="fas fa-link text-sm"></i>
            </div>
            <div>
                <h3 class="font-black text-sm uppercase tracking-widest">Platform & Social Links</h3>
                <p class="text-slate-400 text-xs">Show students where to find you online</p>
            </div>
        </div>
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">
                    <i class="fas fa-chess-knight mr-1 text-slate-500"></i> Lichess URL
                </label>
                <input type="url" name="lichess_url" value="<?= htmlspecialchars($row['lichess_url'] ?? '') ?>"
                    placeholder="https://lichess.org/@/username"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-medium focus:outline-none focus:border-brandGreen transition-colors">
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">
                    <i class="fas fa-chess mr-1 text-slate-500"></i> Chess.com URL
                </label>
                <input type="url" name="chess_com_url" value="<?= htmlspecialchars($row['chess_com_url'] ?? '') ?>"
                    placeholder="https://www.chess.com/member/username"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-medium focus:outline-none focus:border-brandGreen transition-colors">
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">
                    <i class="fab fa-youtube mr-1 text-red-500"></i> YouTube URL
                </label>
                <input type="url" name="youtube_url" value="<?= htmlspecialchars($row['youtube_url'] ?? '') ?>"
                    placeholder="https://youtube.com/@channel"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-medium focus:outline-none focus:border-brandGreen transition-colors">
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">
                    <i class="fab fa-twitter mr-1 text-sky-400"></i> Twitter / X URL
                </label>
                <input type="url" name="twitter_url" value="<?= htmlspecialchars($row['twitter_url'] ?? '') ?>"
                    placeholder="https://x.com/username"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-medium focus:outline-none focus:border-brandGreen transition-colors">
            </div>
        </div>
    </div>

    <!-- Section: Visibility & Save -->
    <div class="bg-white dark:bg-slate-900 rounded-[32px] border border-slate-200 dark:border-slate-800 shadow-sm p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6">
        <label class="flex items-center gap-4 cursor-pointer group">
            <div class="relative">
                <input type="checkbox" name="is_public" id="is_public" class="sr-only peer" <?= ($row['is_public'] ?? 1) ? 'checked' : '' ?>>
                <div class="w-12 h-6 bg-slate-200 dark:bg-slate-700 rounded-full peer-checked:bg-brandGreen transition-colors"></div>
                <div class="absolute left-1 top-1 w-4 h-4 bg-white rounded-full shadow transition-transform peer-checked:translate-x-6"></div>
            </div>
            <div>
                <p class="font-black text-sm uppercase tracking-widest group-hover:text-brandGreen transition-colors">Public Profile</p>
                <p class="text-slate-400 text-xs mt-0.5">When ON, anyone can view your profile page</p>
            </div>
        </label>

        <button type="submit"
            class="px-8 py-4 bg-brandGreen text-white rounded-2xl font-black uppercase tracking-widest text-sm shadow-xl shadow-brandGreen/20 hover:bg-brandGreen/90 hover:scale-[1.02] active:scale-95 transition-all flex items-center gap-3">
            <i class="fas fa-save"></i> Save Profile
        </button>
    </div>
</form>

<?php include "coach_footer.php"; ?>
