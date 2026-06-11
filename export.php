<?php
/** Export the filtered attendance report as a CSV download. */
require_once __DIR__ . '/config/init.php';
require_login();

$pdo = db();

$from      = get('from', date('Y-m-01'));
$to        = get('to', date('Y-m-d'));
$classId   = (int) get('class_id');
$studentId = (int) get('student_id');

$where  = ['a.date BETWEEN ? AND ?'];
$params = [$from, $to];
if ($classId > 0)   { $where[] = 's.class_id = ?'; $params[] = $classId; }
if ($studentId > 0) { $where[] = 's.id = ?';       $params[] = $studentId; }

$sql = 'SELECT a.date, a.time_in, a.status,
               s.name AS student_name, s.register_number, c.name AS class_name
          FROM attendance a
          JOIN students s ON s.id = a.student_id
          JOIN classes c ON c.id = s.class_id
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY a.date DESC, a.time_in DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$filename = 'attendance_' . $from . '_to_' . $to . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Date', 'Time In', 'Student', 'Register No.', 'Class', 'Status']);
while ($row = $stmt->fetch()) {
    fputcsv($out, [
        $row['date'], $row['time_in'], $row['student_name'],
        $row['register_number'], $row['class_name'], $row['status'],
    ]);
}
fclose($out);
exit;
