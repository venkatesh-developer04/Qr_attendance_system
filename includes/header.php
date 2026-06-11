<?php
/**
 * Shared page chrome (top of every authenticated page).
 *
 * A page should set $pageTitle before including this file, then include
 * sidebar.php for the navigation, and footer.php to close the document.
 */
require_login();
$admin = current_admin();
$pageTitle = $pageTitle ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> &middot; QR Attendance</title>
    <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/assets/logo.svg">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] } } } };
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body{font-family:'Inter',system-ui,sans-serif}</style>
</head>
<body class="bg-slate-50 text-slate-800">
<div class="min-h-screen">
    <?php include BASE_PATH . '/includes/sidebar.php'; ?>

    <!-- Main column (offset by the fixed sidebar on desktop) -->
    <div class="lg:ml-64 flex flex-col min-h-screen">
        <!-- Top bar -->
        <header class="bg-white/80 backdrop-blur-md border-b border-slate-200/70 sticky top-0 z-20">
            <div class="flex items-center justify-between px-4 sm:px-6 h-16">
                <div class="flex items-center gap-3">
                    <button id="sidebarToggle" class="lg:hidden text-slate-500 hover:text-slate-800" aria-label="Toggle menu">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <h1 class="text-lg font-semibold text-slate-800"><?= e($pageTitle) ?></h1>
                </div>
                <div class="flex items-center gap-3">
                    <span class="hidden sm:inline text-sm text-slate-500">Signed in as
                        <span class="font-medium text-slate-700"><?= e($admin['username']) ?></span>
                    </span>
                    <div class="w-9 h-9 rounded-full bg-indigo-600 text-white grid place-items-center font-semibold">
                        <?= e(strtoupper(substr($admin['username'], 0, 1))) ?>
                    </div>
                </div>
            </div>
        </header>

        <!-- Flash messages -->
        <?php $flashes = take_flashes(); if ($flashes): ?>
        <div class="px-4 sm:px-6 pt-4 space-y-2">
            <?php foreach ($flashes as $f):
                $cls = $f['type'] === 'error'
                    ? 'bg-red-50 border-red-200 text-red-700'
                    : ($f['type'] === 'warning'
                        ? 'bg-yellow-50 border-yellow-200 text-yellow-700'
                        : 'bg-green-50 border-green-200 text-green-700'); ?>
                <div class="border <?= $cls ?> rounded-lg px-4 py-3 text-sm flex items-start justify-between gap-3">
                    <span><?= e($f['message']) ?></span>
                    <button onclick="this.parentElement.remove()" class="opacity-60 hover:opacity-100">&times;</button>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Page content -->
        <main class="flex-1 px-4 sm:px-6 py-6">
