<?php
/**
 * AJAX endpoint: mark attendance from a scanned QR payload.
 *
 * Accepts POST { code: "<register_number>" } and returns JSON.
 * Attendance rules:
 *   - First scan of the day before/at late threshold -> Present
 *   - First scan after late threshold                -> Late
 *   - Any subsequent scan the same day               -> Skip (duplicate)
 */
require_once __DIR__ . '/config/init.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Not authenticated. Please log in again.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

$code = trim((string) ($_POST['code'] ?? ''));
if ($code === '') {
    echo json_encode(['ok' => false, 'message' => 'Empty QR payload.']);
    exit;
}

$pdo = db();

// Look up the student by register number (the QR payload).
$stmt = $pdo->prepare(
    'SELECT s.*, c.name AS class_name
       FROM students s JOIN classes c ON c.id = s.class_id
      WHERE s.register_number = ? LIMIT 1'
);
$stmt->execute([$code]);
$student = $stmt->fetch();

if (!$student) {
    echo json_encode(['ok' => false, 'message' => 'No student matches this QR code (' . e($code) . ').']);
    exit;
}

$settings = get_settings();
$today    = date('Y-m-d');
$now      = date('H:i:s');

// Has this student already been marked Present/Late today?
$check = $pdo->prepare(
    "SELECT COUNT(*) FROM attendance
      WHERE student_id = ? AND date = ? AND status IN ('Present','Late')"
);
$check->execute([$student['id'], $today]);
$alreadyMarked = (int) $check->fetchColumn() > 0;

if ($alreadyMarked) {
    $status = 'Skip';
} else {
    $status = ($now <= $settings['late_threshold_time']) ? 'Present' : 'Late';
}

// Record the scan.
$ins = $pdo->prepare(
    'INSERT INTO attendance (student_id, date, time_in, status) VALUES (?, ?, ?, ?)'
);
$ins->execute([$student['id'], $today, $now, $status]);

// Update the fine if this was a Late.
$fine = 0.0;
if ($status === 'Late') {
    $fine = recalculate_fine((int) $student['id']);
}

$messages = [
    'Present' => 'Marked Present. Welcome!',
    'Late'    => 'Marked Late.',
    'Skip'    => 'Already marked today — recorded as Skip.',
];

echo json_encode([
    'ok'       => true,
    'status'   => $status,
    'message'  => $messages[$status],
    'student'  => [
        'name'  => $student['name'],
        'reg'   => $student['register_number'],
        'class' => $student['class_name'],
    ],
    'time'     => date('h:i:s A', strtotime($now)),
    'fine'     => $fine > 0 ? number_format($fine, 2) : null,
]);
