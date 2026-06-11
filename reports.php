<?php
/** Reports: filter attendance by date range, class and student. */
require_once __DIR__ . '/config/init.php';
require_login();

$pdo = db();

$classes  = $pdo->query('SELECT id, name FROM classes ORDER BY name')->fetchAll();
$students = $pdo->query('SELECT id, name, register_number FROM students ORDER BY name')->fetchAll();

// Filters (default: this month).
$from      = get('from', date('Y-m-01'));
$to        = get('to', date('Y-m-d'));
$classId   = (int) get('class_id');
$studentId = (int) get('student_id');

[$rows, $params, $where] = build_report_query($from, $to, $classId, $studentId);
$stmt = $pdo->prepare($rows);
$stmt->execute($params);
$records = $stmt->fetchAll();

// Aggregate counts for the summary strip.
$summary = ['Present' => 0, 'Late' => 0, 'Skip' => 0, 'Absent' => 0, 'fine' => 0.0];
foreach ($records as $r) {
    if (isset($summary[$r['status']])) {
        $summary[$r['status']]++;
    }
}
// Outstanding fines for the selected scope.
$summary['fine'] = report_fine_total($pdo, $classId, $studentId);

/** Builds the SELECT and params for the report (shared with export.php). */
function build_report_query(string $from, string $to, int $classId, int $studentId): array
{
    $where  = ['a.date BETWEEN ? AND ?'];
    $params = [$from, $to];
    if ($classId > 0)   { $where[] = 's.class_id = ?';  $params[] = $classId; }
    if ($studentId > 0) { $where[] = 's.id = ?';        $params[] = $studentId; }

    $sql = 'SELECT a.date, a.time_in, a.status,
                   s.name AS student_name, s.register_number,
                   c.name AS class_name
              FROM attendance a
              JOIN students s ON s.id = a.student_id
              JOIN classes c ON c.id = s.class_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY a.date DESC, a.time_in DESC';
    return [$sql, $params, $where];
}

function report_fine_total(PDO $pdo, int $classId, int $studentId): float
{
    $where  = ['f.amount > 0'];
    $params = [];
    if ($classId > 0)   { $where[] = 's.class_id = ?'; $params[] = $classId; }
    if ($studentId > 0) { $where[] = 's.id = ?';       $params[] = $studentId; }
    $sql = 'SELECT COALESCE(SUM(f.amount),0)
              FROM fines f JOIN students s ON s.id = f.student_id
             WHERE ' . implode(' AND ', $where);
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (float) $stmt->fetchColumn();
}

$queryString = http_build_query(['from' => $from, 'to' => $to, 'class_id' => $classId, 'student_id' => $studentId]);

$pageTitle = 'Reports';
include __DIR__ . '/includes/header.php';
?>

<!-- Filters -->
<form method="get" class="bg-white rounded-xl border border-slate-200 shadow-sm p-4 mb-5">
    <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
        <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">From</label>
            <input type="date" name="from" value="<?= e($from) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">To</label>
            <input type="date" name="to" value="<?= e($to) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">Class</label>
            <select name="class_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="0">All</option>
                <?php foreach ($classes as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= $classId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">Student</label>
            <select name="student_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="0">All</option>
                <?php foreach ($students as $s): ?>
                    <option value="<?= (int) $s['id'] ?>" <?= $studentId === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?> (<?= e($s['register_number']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex gap-2">
            <button class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium py-2 rounded-lg">Filter</button>
            <a href="<?= BASE_URL ?>/export.php?<?= e($queryString) ?>" class="flex-1 text-center bg-green-600 hover:bg-green-700 text-white text-sm font-medium py-2 rounded-lg">Export CSV</a>
        </div>
    </div>
</form>

<!-- Summary -->
<div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-5">
    <?php
    $tiles = [
        ['Present', $summary['Present'], 'text-green-600'],
        ['Late',    $summary['Late'],    'text-yellow-600'],
        ['Skip',    $summary['Skip'],    'text-purple-600'],
        ['Records', count($records),     'text-slate-700'],
        ['Fines',   number_format($summary['fine'], 2), 'text-rose-600'],
    ];
    foreach ($tiles as [$label, $val, $cls]): ?>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xl font-bold <?= $cls ?>"><?= e((string) $val) ?></p>
            <p class="text-xs text-slate-500"><?= e($label) ?></p>
        </div>
    <?php endforeach; ?>
</div>

<!-- Table -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-slate-500 text-left">
                <tr>
                    <th class="px-5 py-3 font-medium">Date</th>
                    <th class="px-5 py-3 font-medium">Time In</th>
                    <th class="px-5 py-3 font-medium">Student</th>
                    <th class="px-5 py-3 font-medium">Reg No.</th>
                    <th class="px-5 py-3 font-medium">Class</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (!$records): ?>
                    <tr><td colspan="6" class="px-5 py-12 text-center text-slate-400">No records for the selected filters.</td></tr>
                <?php else: foreach ($records as $r): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3 text-slate-600"><?= e($r['date']) ?></td>
                        <td class="px-5 py-3 text-slate-500"><?= e($r['time_in']) ?></td>
                        <td class="px-5 py-3 font-medium text-slate-700"><?= e($r['student_name']) ?></td>
                        <td class="px-5 py-3 text-slate-500"><?= e($r['register_number']) ?></td>
                        <td class="px-5 py-3 text-slate-500"><?= e($r['class_name']) ?></td>
                        <td class="px-5 py-3"><span class="px-2.5 py-1 rounded-full text-xs font-medium <?= status_badge($r['status']) ?>"><?= e($r['status']) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
