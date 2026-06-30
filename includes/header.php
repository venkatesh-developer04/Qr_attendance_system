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
    <style>
        /* ================================================================
           GLASSMORPHISM DESIGN SYSTEM
           Purple-blue-teal gradient backdrop + layered frosted glass
           ================================================================ */

        /* Backdrop — aurora multi-colour blobs over the base gradient */
        body {
            font-family: 'Inter', system-ui, sans-serif;
            min-height: 100vh;
            background:
                radial-gradient(ellipse 80% 60% at 15% 10%,  rgba(167,139,250,.42) 0%, transparent 55%),
                radial-gradient(ellipse 60% 50% at 85% 88%,  rgba(236,72,153,.30)  0%, transparent 55%),
                radial-gradient(ellipse 50% 40% at 88% 12%,  rgba(99,102,241,.22)  0%, transparent 50%),
                radial-gradient(ellipse 55% 45% at 10% 85%,  rgba(16,185,129,.20)  0%, transparent 50%),
                radial-gradient(ellipse 40% 35% at 50% 50%,  rgba(139,92,246,.12)  0%, transparent 60%),
                linear-gradient(135deg, #7f7fd5 0%, #86a8e7 50%, #91eae4 100%);
            background-attachment: fixed;
        }

        /* ----------------------------------------------------------------
           1. CARDS (main content area)
           Deeper blur + saturate + inner top-edge glow
           ---------------------------------------------------------------- */
        main .bg-white {
            background-color: rgba(255,255,255,.30) !important;
            backdrop-filter: blur(16px) saturate(180%);
            -webkit-backdrop-filter: blur(16px) saturate(180%);
            border: 1px solid rgba(255,255,255,.30) !important;
            box-shadow: 0 4px 24px rgba(31,38,135,.08),
                        inset 0 1px 0 rgba(255,255,255,.50) !important;
        }
        main .bg-white:hover {
            box-shadow: 0 12px 40px rgba(31,38,135,.15),
                        inset 0 1px 0 rgba(255,255,255,.70) !important;
        }

        /* ----------------------------------------------------------------
           2. BORDERS & DIVIDERS
           ---------------------------------------------------------------- */
        main .border-slate-200,
        main .border-slate-100,
        main .border-slate-200\/80    { border-color: rgba(255,255,255,.25) !important; }
        main .border-slate-300        { border-color: rgba(255,255,255,.35) !important; }
        main .border-dashed           { border-color: rgba(255,255,255,.35) !important; }
        main .divide-slate-100 > :not([hidden]) ~ :not([hidden]) {
            border-color: rgba(255,255,255,.18) !important;
        }

        /* ----------------------------------------------------------------
           3. TABLE CHROME
           thead and bg-slate-50 get blur; row hover is a glass tint
           ---------------------------------------------------------------- */
        main thead,
        main .bg-slate-50 {
            background-color: rgba(255,255,255,.22) !important;
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
        }
        main tr:hover td,
        main tr.hover\:bg-slate-50:hover {
            background-color: rgba(255,255,255,.18) !important;
        }

        /* ----------------------------------------------------------------
           4. STANDALONE bg-slate-50 LINKS/DIVS (dashboard Quick Actions,
              classes empty-state, cancel-button hover)
           ---------------------------------------------------------------- */
        main a.bg-slate-50,
        main div.bg-slate-50 {
            background-color: rgba(255,255,255,.25) !important;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }
        main a.hover\:bg-slate-100:hover,
        main button.hover\:bg-slate-100:hover {
            background-color: rgba(255,255,255,.35) !important;
        }

        /* ----------------------------------------------------------------
           5. FORM INPUTS & SELECTS
           ---------------------------------------------------------------- */
        main input[type="text"],
        main input[type="password"],
        main input[type="email"],
        main input[type="number"],
        main input[type="date"],
        main input[type="time"],
        main select,
        main textarea {
            background-color: rgba(255,255,255,.40) !important;
            border-color: rgba(255,255,255,.40) !important;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }
        main input:focus,
        main select:focus,
        main textarea:focus {
            background-color: rgba(255,255,255,.55) !important;
            border-color: rgba(99,102,241,.50) !important;
        }

        /* ----------------------------------------------------------------
           6. BUTTONS — gradient fills + colour-matched glow halos
           ---------------------------------------------------------------- */
        main .bg-indigo-600,
        main a.bg-indigo-600,
        .fixed.inset-0 .bg-indigo-600 {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%) !important;
            box-shadow: 0 4px 15px rgba(99,102,241,.40) !important;
        }
        main .bg-indigo-600:hover,
        main a.bg-indigo-600:hover,
        .fixed.inset-0 .bg-indigo-600:hover {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%) !important;
            box-shadow: 0 6px 22px rgba(99,102,241,.55) !important;
        }
        main .bg-green-600 {
            background: linear-gradient(135deg, #10b981 0%, #0ea5e9 100%) !important;
            box-shadow: 0 4px 15px rgba(16,185,129,.35) !important;
        }
        main .bg-green-600:hover {
            background: linear-gradient(135deg, #059669 0%, #0284c7 100%) !important;
            box-shadow: 0 6px 20px rgba(16,185,129,.50) !important;
        }

        /* ----------------------------------------------------------------
           7. COLORED BADGES / CHIPS
           ---------------------------------------------------------------- */
        main .bg-rose-100  { background-color: rgba(255,228,230,.60) !important; }
        main .bg-indigo-50 { background-color: rgba(238,242,255,.60) !important; }

        /* ----------------------------------------------------------------
           8. WARNING BANNER INSIDE MAIN (students.php "no classes" banner)
           ---------------------------------------------------------------- */
        main .bg-yellow-50 {
            background-color: rgba(254,249,195,.50) !important;
            border-color: rgba(253,224,71,.45) !important;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }

        /* ----------------------------------------------------------------
           9. FLASH MESSAGES (between <header> and <main>, outside main)
           Compound class selectors: these two classes only co-occur on
           flash elements — precise without needing a container selector.
           ---------------------------------------------------------------- */
        .bg-green-50.border-green-200 {
            background-color: rgba(220,252,231,.55) !important;
            border-color: rgba(134,239,172,.45) !important;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }
        .bg-red-50.border-red-200 {
            background-color: rgba(254,226,226,.55) !important;
            border-color: rgba(252,165,165,.45) !important;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }
        .bg-yellow-50.border-yellow-200 {
            background-color: rgba(254,249,195,.55) !important;
            border-color: rgba(253,224,71,.45) !important;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        /* ----------------------------------------------------------------
           10. MODAL OVERLAY — frosted dark scrim
           ---------------------------------------------------------------- */
        .fixed.inset-0.bg-black\/40 {
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
        }

        /* ----------------------------------------------------------------
           11. MODAL INNER PANELS (bg-white inside .fixed.inset-0)
           ---------------------------------------------------------------- */
        .fixed.inset-0 .bg-white {
            background-color: rgba(255,255,255,.75) !important;
            backdrop-filter: blur(20px) saturate(160%) !important;
            -webkit-backdrop-filter: blur(20px) saturate(160%) !important;
            border: 1px solid rgba(255,255,255,.60) !important;
            box-shadow: 0 20px 60px rgba(31,38,135,.18),
                        inset 0 1px 0 rgba(255,255,255,.80) !important;
        }
        .fixed.inset-0 .border-slate-200 { border-color: rgba(255,255,255,.35) !important; }
        .fixed.inset-0 input,
        .fixed.inset-0 select,
        .fixed.inset-0 textarea {
            background-color: rgba(255,255,255,.50) !important;
            border-color: rgba(255,255,255,.45) !important;
        }
        .fixed.inset-0 input:focus,
        .fixed.inset-0 select:focus,
        .fixed.inset-0 textarea:focus {
            background-color: rgba(255,255,255,.70) !important;
        }
        /* button gradients already handled in rule 6 */

        /* ----------------------------------------------------------------
           12. CHROME BARS — upgraded to blur(16px) + saturate(180%)
           ---------------------------------------------------------------- */
        header.glass-bar {
            background-color: rgba(255,255,255,.35) !important;
            backdrop-filter: blur(16px) saturate(180%);
            -webkit-backdrop-filter: blur(16px) saturate(180%);
        }
        aside#sidebar {
            background-color: rgba(255,255,255,.35) !important;
            backdrop-filter: blur(16px) saturate(180%);
            -webkit-backdrop-filter: blur(16px) saturate(180%);
            border-right: 1px solid rgba(255,255,255,.25) !important;
        }
        footer.glass-footer {
            background-color: rgba(255,255,255,.30) !important;
            backdrop-filter: blur(16px) saturate(180%);
            -webkit-backdrop-filter: blur(16px) saturate(180%);
        }

        /* ----------------------------------------------------------------
           13. SIDEBAR — active item glass + hover refinements
           ---------------------------------------------------------------- */
        aside#sidebar a.bg-indigo-600 {
            background: linear-gradient(135deg, rgba(99,102,241,.88) 0%, rgba(139,92,246,.82) 100%) !important;
            backdrop-filter: blur(8px) !important;
            -webkit-backdrop-filter: blur(8px) !important;
            box-shadow: 0 4px 18px rgba(99,102,241,.40),
                        inset 0 1px 0 rgba(255,255,255,.28) !important;
        }
        aside#sidebar nav a:not(.bg-indigo-600):hover {
            background-color: rgba(255,255,255,.45) !important;
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
        }

        /* ----------------------------------------------------------------
           14. STATUS BADGES — soft gradient tints per semantic colour
           ---------------------------------------------------------------- */
        main .bg-green-100  { background: linear-gradient(135deg, rgba(220,252,231,.88), rgba(167,243,208,.70)) !important; }
        main .bg-yellow-100 { background: linear-gradient(135deg, rgba(254,249,195,.88), rgba(253,230,138,.70)) !important; }
        main .bg-red-100    { background: linear-gradient(135deg, rgba(254,226,226,.88), rgba(252,165,165,.60)) !important; }
        main .bg-purple-100 { background: linear-gradient(135deg, rgba(243,232,255,.88), rgba(233,213,255,.70)) !important; }
        main .bg-gray-100   { background: linear-gradient(135deg, rgba(243,244,246,.88), rgba(229,231,235,.70)) !important; }

        /* ----------------------------------------------------------------
           15. HEADER — rainbow gradient accent line replaces plain border
           ---------------------------------------------------------------- */
        header.glass-bar {
            border-bottom: none !important;
            position: relative;
        }
        header.glass-bar::after {
            content: '';
            position: absolute;
            bottom: 0; left: 0; right: 0;
            height: 1px;
            background: linear-gradient(90deg,
                transparent       0%,
                rgba(99,102,241,.80)  15%,
                rgba(139,92,246,.90)  35%,
                rgba(236,72,153,.80)  60%,
                rgba(16,185,129,.70)  80%,
                transparent       100%);
        }

        /* ----------------------------------------------------------------
           16. AVATAR — gradient circle to match button palette
           ---------------------------------------------------------------- */
        .rounded-full.bg-indigo-600 {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%) !important;
        }
    </style>
</head>
<body class="text-slate-800">
<div class="min-h-screen">
    <?php include BASE_PATH . '/includes/sidebar.php'; ?>

    <!-- Main column (offset by the fixed sidebar on desktop) -->
    <div class="lg:ml-64 flex flex-col min-h-screen">
        <!-- Top bar -->
        <header class="glass-bar backdrop-blur-xl border-b border-white/40 sticky top-0 z-20">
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
