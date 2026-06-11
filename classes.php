<?php
/** Classes module: list, add, edit, delete. */
require_once __DIR__ . '/config/init.php';
require_login();

$pdo = db();

// ---- Handle actions -----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');

    if ($action === 'create' || $action === 'update') {
        $name = post('name');
        $desc = post('description');

        if ($name === '') {
            flash('Class name is required.', 'error');
        } else {
            try {
                if ($action === 'create') {
                    $stmt = $pdo->prepare('INSERT INTO classes (name, description) VALUES (?, ?)');
                    $stmt->execute([$name, $desc]);
                    flash('Class "' . $name . '" added.');
                } else {
                    $id = (int) post('id');
                    $stmt = $pdo->prepare('UPDATE classes SET name = ?, description = ? WHERE id = ?');
                    $stmt->execute([$name, $desc, $id]);
                    flash('Class updated.');
                }
            } catch (PDOException $e) {
                flash($e->getCode() === '23000' ? 'A class with that name already exists.' : 'Could not save class.', 'error');
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) post('id');
        $stmt = $pdo->prepare('DELETE FROM classes WHERE id = ?');
        $stmt->execute([$id]);
        flash('Class deleted (its students were removed too).', 'warning');
    }
    redirect('classes.php');
}

// ---- Fetch list with student counts ------------------------------------
$classes = $pdo->query(
    'SELECT c.*, (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id) AS student_count
       FROM classes c ORDER BY c.name'
)->fetchAll();

$pageTitle = 'Classes';
include __DIR__ . '/includes/header.php';
?>

<div class="flex items-center justify-between mb-5">
    <p class="text-sm text-slate-500"><?= count($classes) ?> class(es)</p>
    <button onclick="openModal()" class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg">
        + Add Class
    </button>
</div>

<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
    <?php if (!$classes): ?>
        <div class="col-span-full bg-white rounded-xl border border-dashed border-slate-300 p-10 text-center text-slate-400">
            No classes yet. Click <b>Add Class</b> to create one.
        </div>
    <?php else: foreach ($classes as $c): ?>
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-start justify-between">
                <div>
                    <h3 class="font-semibold text-slate-800"><?= e($c['name']) ?></h3>
                    <p class="text-sm text-slate-500 mt-0.5"><?= e($c['description'] ?: 'No description') ?></p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-indigo-50 text-indigo-600"><?= (int) $c['student_count'] ?> students</span>
            </div>
            <div class="flex items-center gap-2 mt-4 pt-4 border-t border-slate-100">
                <a href="<?= BASE_URL ?>/students.php?class_id=<?= (int) $c['id'] ?>" class="text-sm text-indigo-600 hover:underline">View students</a>
                <span class="text-slate-300">&middot;</span>
                <button class="text-sm text-slate-600 hover:underline"
                        onclick='openModal(<?= json_encode($c, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                <span class="text-slate-300">&middot;</span>
                <form method="post" onsubmit="return confirm('Delete this class and all its students?')" class="inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                    <button class="text-sm text-red-600 hover:underline">Delete</button>
                </form>
            </div>
        </div>
    <?php endforeach; endif; ?>
</div>

<!-- Modal -->
<div id="modal" class="fixed inset-0 bg-black/40 z-40 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 id="modalTitle" class="font-semibold text-slate-800">Add Class</h3>
            <button onclick="closeModal()" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
        </div>
        <form method="post" class="p-6 space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" id="modalAction" value="create">
            <input type="hidden" name="id" id="modalId" value="">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Class Name</label>
                <input type="text" name="name" id="modalName" required
                       class="w-full rounded-lg border border-slate-300 px-4 py-2.5 focus:ring-2 focus:ring-indigo-500 outline-none"
                       placeholder="e.g. Grade 10 - A">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Description</label>
                <textarea name="description" id="modalDesc" rows="2"
                          class="w-full rounded-lg border border-slate-300 px-4 py-2.5 focus:ring-2 focus:ring-indigo-500 outline-none"
                          placeholder="Optional"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal()" class="px-4 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 text-sm font-medium">Cancel</button>
                <button class="px-4 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
    const modal = document.getElementById('modal');
    function openModal(data) {
        document.getElementById('modalTitle').textContent  = data ? 'Edit Class' : 'Add Class';
        document.getElementById('modalAction').value       = data ? 'update' : 'create';
        document.getElementById('modalId').value           = data ? data.id : '';
        document.getElementById('modalName').value         = data ? data.name : '';
        document.getElementById('modalDesc').value         = data ? (data.description || '') : '';
        modal.classList.remove('hidden'); modal.classList.add('flex');
    }
    function closeModal() { modal.classList.add('hidden'); modal.classList.remove('flex'); }
    modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
