<?php
/** Dashboard with real-time stats. */
require_once __DIR__ . '/config/init.php';
require_login();

$pdo   = db();
$today = date('Y-m-d');

$totalStudents = (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();

$countByStatus = function (string $status) use ($pdo, $today): int {
    $s = $pdo->prepare('SELECT COUNT(DISTINCT student_id) FROM attendance WHERE date = ? AND status = ?');
    $s->execute([$today, $status]);
    return (int) $s->fetchColumn();
};

$presentToday = $countByStatus('Present');
$lateToday    = $countByStatus('Late');
$skipToday    = $countByStatus('Skip');
// Anyone with no Present/Late record today is treated as absent.
$markedToday  = $presentToday + $lateToday;
$absentToday  = max(0, $totalStudents - $markedToday);

$studentsWithFines = (int) $pdo->query("SELECT COUNT(*) FROM fines WHERE amount > 0")->fetchColumn();
$totalFineAmount   = (float) $pdo->query("SELECT COALESCE(SUM(amount),0) FROM fines WHERE status <> 'Paid'")->fetchColumn();
$totalClasses      = (int) $pdo->query('SELECT COUNT(*) FROM classes')->fetchColumn();

// Recent scans for the activity feed.
$recent = $pdo->query(
    "SELECT a.date, a.time_in, a.status, s.name, s.register_number
       FROM attendance a
       JOIN students s ON s.id = a.student_id
      ORDER BY a.id DESC LIMIT 8"
)->fetchAll();

$cards = [
    ['Total Students', $totalStudents, 'indigo',  'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1a4 4 0 100-8 4 4 0 000 8z'],
    ['Present Today',   $presentToday, 'green',   'M5 13l4 4L19 7'],
    ['Late Today',      $lateToday,    'yellow',  'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
    ['Absent Today',    $absentToday,  'red',     'M6 18L18 6M6 6l12 12'],
    ['Skipped Today',   $skipToday,    'purple',  'M13 5l7 7-7 7M5 5l7 7-7 7'],
    ['Students Fined',  $studentsWithFines, 'rose', 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1'],
];

$colorMap = [
    'indigo' => 'from-indigo-500 to-indigo-600',
    'green'  => 'from-emerald-500 to-green-600',
    'yellow' => 'from-amber-400 to-yellow-500',
    'red'    => 'from-rose-500 to-red-600',
    'purple' => 'from-purple-500 to-fuchsia-600',
    'rose'   => 'from-pink-500 to-rose-600',
];

$pageTitle = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>

<p class="text-sm text-slate-500 mb-5">Overview for <span class="font-medium text-slate-700"><?= e(date('l, d M Y')) ?></span></p>

<!-- Stat cards -->
<div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
    <?php foreach ($cards as [$label, $value, $color, $icon]):
        $grad = $colorMap[$color]; ?>
        <div class="group bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-br <?= $grad ?> text-white grid place-items-center mb-3 shadow-md group-hover:scale-105 transition-transform">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="<?= $icon ?>"/></svg>
            </div>
            <p class="text-2xl font-bold text-slate-800 tracking-tight"><?= e((string) $value) ?></p>
            <p class="text-xs text-slate-500 mt-0.5"><?= e($label) ?></p>
        </div>
    <?php endforeach; ?>
</div>

<div class="grid lg:grid-cols-3 gap-6">
    <!-- Quick actions + summary -->
    <div class="lg:col-span-1 space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <h2 class="font-semibold text-slate-800 mb-4">Quick Actions</h2>
            <div class="space-y-2">
                <a href="<?= BASE_URL ?>/scanner.php" target="_blank"
                   class="flex items-center gap-3 p-3 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                    <span class="text-sm font-medium">Open QR Scanner</span>
                </a>
                <a href="<?= BASE_URL ?>/students.php"
                   class="flex items-center gap-3 p-3 rounded-lg bg-slate-50 hover:bg-slate-100 transition">
                    <span class="text-sm font-medium text-slate-700">+ Add Student</span>
                </a>
                <a href="<?= BASE_URL ?>/reports.php"
                   class="flex items-center gap-3 p-3 rounded-lg bg-slate-50 hover:bg-slate-100 transition">
                    <span class="text-sm font-medium text-slate-700">View Reports</span>
                </a>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <h2 class="font-semibold text-slate-800 mb-4">Summary</h2>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Total Classes</dt><dd class="font-semibold text-slate-800"><?= $totalClasses ?></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Marked Today</dt><dd class="font-semibold text-slate-800"><?= $markedToday ?> / <?= $totalStudents ?></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Outstanding Fines</dt><dd class="font-semibold text-rose-600"><?= number_format($totalFineAmount, 2) ?></dd></div>
            </dl>
        </div>
    </div>

    <!-- Recent activity -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="font-semibold text-slate-800">Recent Scans</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-500 text-left">
                    <tr>
                        <th class="px-5 py-3 font-medium">Student</th>
                        <th class="px-5 py-3 font-medium">Reg No.</th>
                        <th class="px-5 py-3 font-medium">Date</th>
                        <th class="px-5 py-3 font-medium">Time</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (!$recent): ?>
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">No attendance recorded yet.</td></tr>
                    <?php else: foreach ($recent as $r): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-medium text-slate-700"><?= e($r['name']) ?></td>
                            <td class="px-5 py-3 text-slate-500"><?= e($r['register_number']) ?></td>
                            <td class="px-5 py-3 text-slate-500"><?= e($r['date']) ?></td>
                            <td class="px-5 py-3 text-slate-500"><?= e($r['time_in']) ?></td>
                            <td class="px-5 py-3">
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium <?= status_badge($r['status']) ?>"><?= e($r['status']) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
