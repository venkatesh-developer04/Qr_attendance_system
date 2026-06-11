<?php
/**
 * Shared helper functions: auth, escaping, flash messages, settings,
 * QR-code generation and the fine calculator.
 */

declare(strict_types=1);

/* ===================================================================
 * Output / input helpers
 * =================================================================== */

/** HTML-escape a value for safe output. */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Read a trimmed POST value. */
function post(string $key, string $default = ''): string
{
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : $default;
}

/** Read a trimmed GET value. */
function get(string $key, string $default = ''): string
{
    return isset($_GET[$key]) ? trim((string) $_GET[$key]) : $default;
}

/** Redirect to a path relative to the app base and stop. */
function redirect(string $path): void
{
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}

/* ===================================================================
 * Flash messages (one-shot session messages)
 * =================================================================== */

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

/** Return and clear all queued flash messages. */
function take_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/* ===================================================================
 * CSRF protection
 * =================================================================== */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(419);
        die('Invalid or expired form token. Please go back and try again.');
    }
}

/* ===================================================================
 * Authentication
 * =================================================================== */

function is_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

/** Guard a page: redirect to login when not authenticated. */
function require_login(): void
{
    if (!is_logged_in()) {
        redirect('index.php');
    }
}

function current_admin(): ?array
{
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id'       => $_SESSION['admin_id'],
        'username' => $_SESSION['admin_username'] ?? 'admin',
    ];
}

/* ===================================================================
 * Settings
 * =================================================================== */

/** Fetch the single settings row (with sane defaults if missing). */
function get_settings(): array
{
    $row = db()->query('SELECT * FROM settings WHERE id = 1')->fetch();
    if (!$row) {
        return [
            'id'                  => 1,
            'attendance_start_time' => '09:00:00',
            'late_threshold_time'   => '09:15:00',
            'fine_amount'           => 10.00,
            'max_late_days'         => 3,
        ];
    }
    return $row;
}

/* ===================================================================
 * QR code generation
 * =================================================================== */

/**
 * Generate a QR PNG for the given payload and save it to /uploads/qrcodes.
 *
 * Uses the free goqr.me API and caches the PNG locally so the image is
 * served from disk afterwards. If the download fails (e.g. no internet),
 * the caller can fall back to qr_image_url() for a live image.
 *
 * @return string The stored file name (e.g. "STU001.png").
 */
function generate_qr(string $payload, string $fileName): string
{
    if (!is_dir(QR_DIR)) {
        @mkdir(QR_DIR, 0775, true);
    }

    $target = QR_DIR . '/' . $fileName;
    $url    = qr_image_url($payload, 300);

    $context = stream_context_create([
        'http' => ['timeout' => 8, 'user_agent' => 'AttendanceApp/1.0'],
        'ssl'  => ['verify_peer' => false, 'verify_peer_name' => false],
    ]);

    $png = @file_get_contents($url, false, $context);
    if ($png !== false && strlen($png) > 100) {
        @file_put_contents($target, $png);
    }

    return $fileName;
}

/** Live QR image URL for a payload (used as a fallback / in scanners). */
function qr_image_url(string $payload, int $size = 200): string
{
    return 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size
        . '&data=' . urlencode($payload);
}

/**
 * Resolve the best <img src> for a student's QR: local file if present,
 * otherwise the live API URL.
 */
function qr_src(array $student): string
{
    $file = $student['qr_code'] ?? '';
    if ($file !== '' && is_file(QR_DIR . '/' . $file)) {
        return BASE_URL . '/uploads/qrcodes/' . rawurlencode($file);
    }
    return qr_image_url($student['register_number'] ?? '', 200);
}

/* ===================================================================
 * Attendance status helpers
 * =================================================================== */

/** Map a status to a Tailwind badge class set. */
function status_badge(string $status): string
{
    return match (strtolower($status)) {
        'present' => 'bg-green-100 text-green-700',
        'late'    => 'bg-yellow-100 text-yellow-700',
        'skip'    => 'bg-purple-100 text-purple-700',
        'absent'  => 'bg-red-100 text-red-700',
        default   => 'bg-gray-100 text-gray-700',
    };
}

/* ===================================================================
 * Fine calculation
 * =================================================================== */

/**
 * Recalculate and persist a student's fine based on their total Late count.
 *
 * Rule: once a student exceeds the configured "max late days", a fine of
 * (fine_amount × total late count) is applied. Below the threshold the
 * fine is cleared to zero.
 *
 * @return float The resulting fine amount.
 */
function recalculate_fine(int $studentId): float
{
    $settings = get_settings();

    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM attendance WHERE student_id = ? AND status = 'Late'"
    );
    $stmt->execute([$studentId]);
    $lateCount = (int) $stmt->fetchColumn();

    $maxLate    = (int) $settings['max_late_days'];
    $fineAmount = (float) $settings['fine_amount'];
    $fine       = $lateCount > $maxLate ? $lateCount * $fineAmount : 0.0;

    // Upsert into the fines table (one running row per student).
    $up = db()->prepare(
        'INSERT INTO fines (student_id, late_count, amount, status)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE late_count = VALUES(late_count),
                                 amount      = VALUES(amount),
                                 status      = VALUES(status),
                                 updated_at  = CURRENT_TIMESTAMP'
    );
    $up->execute([$studentId, $lateCount, $fine, $fine > 0 ? 'Unpaid' : 'Clear']);

    return $fine;
}
