<?php
/** Settings: attendance times, fine amount, late threshold, and admin password. */
require_once __DIR__ . '/config/init.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');

    if ($action === 'settings') {
        $start   = post('attendance_start_time');
        $late    = post('late_threshold_time');
        $fine    = (float) post('fine_amount');
        $maxLate = (int) post('max_late_days');

        if ($start === '' || $late === '') {
            flash('Start time and late threshold are required.', 'error');
        } elseif ($late < $start) {
            flash('Late threshold must be at or after the start time.', 'error');
        } else {
            $stmt = $pdo->prepare(
                'UPDATE settings SET attendance_start_time = ?, late_threshold_time = ?,
                        fine_amount = ?, max_late_days = ? WHERE id = 1'
            );
            $stmt->execute([$start . ':00', $late . ':00', $fine, $maxLate]);

            // Re-evaluate all student fines under the new rules.
            foreach ($pdo->query('SELECT id FROM students') as $s) {
                recalculate_fine((int) $s['id']);
            }
            flash('Settings saved and fines recalculated.');
        }
    } elseif ($action === 'password') {
        $current = post('current_password');
        $new     = post('new_password');
        $confirm = post('confirm_password');

        $admin = $pdo->query('SELECT * FROM admins WHERE id = ' . (int) current_admin()['id'])->fetch();

        if (!password_verify($current, $admin['password'])) {
            flash('Current password is incorrect.', 'error');
        } elseif (strlen($new) < 6) {
            flash('New password must be at least 6 characters.', 'error');
        } elseif ($new !== $confirm) {
            flash('New password and confirmation do not match.', 'error');
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE admins SET password = ? WHERE id = ?')
                ->execute([$hash, current_admin()['id']]);
            flash('Password updated.');
        }
    }
    redirect('settings.php');
}

$s = get_settings();

$pageTitle = 'Settings';
include __DIR__ . '/includes/header.php';
?>

<div class="grid lg:grid-cols-2 gap-6 max-w-4xl">
    <!-- Attendance settings -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="font-semibold text-slate-800">Attendance & Fines</h2>
            <p class="text-xs text-slate-500 mt-0.5">Controls how Present/Late is decided and when fines apply.</p>
        </div>
        <form method="post" class="p-5 space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="settings">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Attendance Start Time</label>
                    <input type="time" name="attendance_start_time" value="<?= e(substr($s['attendance_start_time'], 0, 5)) ?>" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Late Threshold Time</label>
                    <input type="time" name="late_threshold_time" value="<?= e(substr($s['late_threshold_time'], 0, 5)) ?>" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
            </div>
            <p class="text-xs text-slate-400 -mt-1">Scans after the late threshold are marked <b>Late</b>.</p>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Fine Amount (per late)</label>
                    <input type="number" step="0.01" min="0" name="fine_amount" value="<?= e((string) $s['fine_amount']) ?>" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Max Late Days (before fine)</label>
                    <input type="number" min="0" name="max_late_days" value="<?= e((string) $s['max_late_days']) ?>" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
            </div>
            <p class="text-xs text-slate-400 -mt-1">A fine of (fine amount &times; total lates) applies once a student exceeds the max late days.</p>
            <div class="pt-2">
                <button class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg">Save Settings</button>
            </div>
        </form>
    </div>

    <!-- Password -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="font-semibold text-slate-800">Change Password</h2>
            <p class="text-xs text-slate-500 mt-0.5">Update the admin account password.</p>
        </div>
        <form method="post" class="p-5 space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Current Password</label>
                <input type="password" name="current_password" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">New Password</label>
                <input type="password" name="new_password" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Confirm New Password</label>
                <input type="password" name="confirm_password" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div class="pt-2">
                <button class="bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium px-5 py-2.5 rounded-lg">Update Password</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
