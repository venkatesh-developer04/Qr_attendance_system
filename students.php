<?php
/** Students module: list (optionally filtered by class), add, edit, delete, QR. */
require_once __DIR__ . '/config/init.php';
require_login();

$pdo = db();

// ---- Handle actions -----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');

    if ($action === 'create' || $action === 'update') {
        $name    = post('name');
        $regNo   = post('register_number');
        $classId = (int) post('class_id');

        if ($name === '' || $regNo === '' || $classId <= 0) {
            flash('Name, register number and class are required.', 'error');
        } else {
            try {
                if ($action === 'create') {
                    $stmt = $pdo->prepare('INSERT INTO students (name, register_number, class_id) VALUES (?, ?, ?)');
                    $stmt->execute([$name, $regNo, $classId]);
                    $studentId = (int) $pdo->lastInsertId();

                    // Generate & store the QR (payload = register number).
                    $file = 'student_' . $studentId . '.png';
                    generate_qr($regNo, $file);
                    $pdo->prepare('UPDATE students SET qr_code = ? WHERE id = ?')->execute([$file, $studentId]);

                    flash('Student "' . $name . '" added with QR code.');
                } else {
                    $id = (int) post('id');
                    $stmt = $pdo->prepare('UPDATE students SET name = ?, register_number = ?, class_id = ? WHERE id = ?');
                    $stmt->execute([$name, $regNo, $classId, $id]);

                    // Regenerate QR in case the register number changed.
                    $file = 'student_' . $id . '.png';
                    generate_qr($regNo, $file);
                    $pdo->prepare('UPDATE students SET qr_code = ? WHERE id = ?')->execute([$file, $id]);

                    flash('Student updated.');
                }
            } catch (PDOException $e) {
                flash($e->getCode() === '23000' ? 'That register number is already in use.' : 'Could not save student.', 'error');
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) post('id');
        $row = $pdo->prepare('SELECT qr_code FROM students WHERE id = ?');
        $row->execute([$id]);
        $qr = $row->fetchColumn();
        $pdo->prepare('DELETE FROM students WHERE id = ?')->execute([$id]);
        if ($qr && is_file(QR_DIR . '/' . $qr)) {
            @unlink(QR_DIR . '/' . $qr);
        }
        flash('Student deleted.', 'warning');
    }
    redirect('students.php' . (get('class_id') !== '' ? '?class_id=' . (int) get('class_id') : ''));
}

// ---- Fetch data ---------------------------------------------------------
$classes    = $pdo->query('SELECT id, name FROM classes ORDER BY name')->fetchAll();
$filterClass = (int) get('class_id');

$sql = 'SELECT s.*, c.name AS class_name,
               COALESCE(f.amount, 0) AS fine_amount
          FROM students s
          JOIN classes c ON c.id = s.class_id
          LEFT JOIN fines f ON f.student_id = s.id';
$params = [];
if ($filterClass > 0) {
    $sql .= ' WHERE s.class_id = ?';
    $params[] = $filterClass;
}
$sql .= ' ORDER BY s.name';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

$pageTitle = 'Students';
include __DIR__ . '/includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
    <form method="get" class="flex items-center gap-2">
        <label class="text-sm text-slate-500">Filter by class:</label>
        <select name="class_id" onchange="this.form.submit()"
                class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
            <option value="0">All classes</option>
            <?php foreach ($classes as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $filterClass === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <button onclick="openModal()" <?= $classes ? '' : 'disabled title="Create a class first"' ?>
            class="bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white text-sm font-medium px-4 py-2.5 rounded-lg">
        + Add Student
    </button>
</div>

<?php if (!$classes): ?>
    <div class="bg-yellow-50 border border-yellow-200 text-yellow-700 rounded-lg p-4 text-sm mb-5">
        You need at least one class before adding students. <a href="<?= BASE_URL ?>/classes.php" class="font-medium underline">Create a class</a>.
    </div>
<?php endif; ?>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-slate-500 text-left">
                <tr>
                    <th class="px-5 py-3 font-medium">QR</th>
                    <th class="px-5 py-3 font-medium">Name</th>
                    <th class="px-5 py-3 font-medium">Register No.</th>
                    <th class="px-5 py-3 font-medium">Class</th>
                    <th class="px-5 py-3 font-medium">Fine</th>
                    <th class="px-5 py-3 font-medium text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (!$students): ?>
                    <tr><td colspan="6" class="px-5 py-12 text-center text-slate-400">No students found.</td></tr>
                <?php else: foreach ($students as $s): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3">
                            <img src="<?= e(qr_src($s)) ?>" alt="QR" class="w-12 h-12 rounded border border-slate-200 cursor-pointer"
                                 onclick='showQr(<?= json_encode(['src' => qr_src($s), 'name' => $s['name'], 'reg' => $s['register_number']], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                        </td>
                        <td class="px-5 py-3 font-medium text-slate-700"><?= e($s['name']) ?></td>
                        <td class="px-5 py-3 text-slate-500"><?= e($s['register_number']) ?></td>
                        <td class="px-5 py-3 text-slate-500"><?= e($s['class_name']) ?></td>
                        <td class="px-5 py-3">
                            <?php if ((float) $s['fine_amount'] > 0): ?>
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-rose-100 text-rose-700"><?= number_format((float) $s['fine_amount'], 2) ?></span>
                            <?php else: ?>
                                <span class="text-slate-400 text-xs">&mdash;</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex items-center justify-end gap-3">
                                <button class="text-indigo-600 hover:underline"
                                        onclick='showQr(<?= json_encode(['src' => qr_src($s), 'name' => $s['name'], 'reg' => $s['register_number']], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>QR</button>
                                <button class="text-slate-600 hover:underline"
                                        onclick='openModal(<?= json_encode($s, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                                <form method="post" class="inline" onsubmit="return confirm('Delete this student?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                    <button class="text-red-600 hover:underline">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add/Edit modal -->
<div id="modal" class="fixed inset-0 bg-black/40 z-40 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 id="modalTitle" class="font-semibold text-slate-800">Add Student</h3>
            <button onclick="closeModal()" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
        </div>
        <form method="post" class="p-6 space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" id="modalAction" value="create">
            <input type="hidden" name="id" id="modalId" value="">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Full Name</label>
                <input type="text" name="name" id="modalName" required
                       class="w-full rounded-lg border border-slate-300 px-4 py-2.5 focus:ring-2 focus:ring-indigo-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Register Number / ID</label>
                <input type="text" name="register_number" id="modalReg" required
                       class="w-full rounded-lg border border-slate-300 px-4 py-2.5 focus:ring-2 focus:ring-indigo-500 outline-none"
                       placeholder="e.g. STU001">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Class</label>
                <select name="class_id" id="modalClass" required
                        class="w-full rounded-lg border border-slate-300 px-4 py-2.5 focus:ring-2 focus:ring-indigo-500 outline-none">
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <p class="text-xs text-slate-400">A unique QR code is generated automatically from the register number.</p>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal()" class="px-4 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 text-sm font-medium">Cancel</button>
                <button class="px-4 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium">Save</button>
            </div>
        </form>
    </div>
</div>

<!-- QR preview modal -->
<div id="qrModal" class="fixed inset-0 bg-black/40 z-40 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-xs text-center">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-semibold text-slate-800">Student QR</h3>
            <button onclick="closeQr()" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
        </div>
        <div class="p-6">
            <img id="qrImg" src="" alt="QR" class="w-56 h-56 mx-auto border border-slate-200 rounded-lg">
            <p id="qrName" class="font-semibold text-slate-800 mt-4"></p>
            <p id="qrReg" class="text-sm text-slate-500"></p>
            <button onclick="printQr()" class="mt-4 w-full bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium py-2.5 rounded-lg">Print</button>
        </div>
    </div>
</div>

<script>
    const modal = document.getElementById('modal');
    function openModal(data) {
        document.getElementById('modalTitle').textContent = data ? 'Edit Student' : 'Add Student';
        document.getElementById('modalAction').value      = data ? 'update' : 'create';
        document.getElementById('modalId').value          = data ? data.id : '';
        document.getElementById('modalName').value        = data ? data.name : '';
        document.getElementById('modalReg').value         = data ? data.register_number : '';
        if (data) document.getElementById('modalClass').value = data.class_id;
        modal.classList.remove('hidden'); modal.classList.add('flex');
    }
    function closeModal() { modal.classList.add('hidden'); modal.classList.remove('flex'); }
    modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });

    const qrModal = document.getElementById('qrModal');
    function showQr(d) {
        document.getElementById('qrImg').src        = d.src;
        document.getElementById('qrName').textContent = d.name;
        document.getElementById('qrReg').textContent  = d.reg;
        qrModal.classList.remove('hidden'); qrModal.classList.add('flex');
    }
    function closeQr() { qrModal.classList.add('hidden'); qrModal.classList.remove('flex'); }
    qrModal.addEventListener('click', e => { if (e.target === qrModal) closeQr(); });
    function printQr() {
        const img = document.getElementById('qrImg').src;
        const name = document.getElementById('qrName').textContent;
        const reg  = document.getElementById('qrReg').textContent;
        const w = window.open('', '_blank');
        w.document.write('<div style="text-align:center;font-family:sans-serif;padding:40px"><img src="'+img+'" style="width:300px;height:300px"><h2>'+name+'</h2><p>'+reg+'</p></div>');
        w.document.close(); w.focus(); setTimeout(() => w.print(), 300);
    }
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
