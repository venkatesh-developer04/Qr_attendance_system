<?php
/** Sidebar navigation. Permanently fixed on desktop; slides in on mobile. */
$current = basename($_SERVER['SCRIPT_NAME']);

$nav = [
    ['dashboard.php', 'Dashboard', 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
    ['classes.php',   'Classes',   'M12 14l9-5-9-5-9 5 9 5z M12 14l6.16-3.422a12 12 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12 12 0 01.665-6.479L12 14z'],
    ['students.php',  'Students',  'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1a4 4 0 100-8 4 4 0 000 8zm6 0a4 4 0 10-3-7.87'],
    ['scanner.php',   'Scanner',   'M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z'],
    ['reports.php',   'Reports',   'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
    ['settings.php',  'Settings',  'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z'],
];
?>
<aside id="sidebar"
       class="fixed inset-y-0 left-0 z-30 w-64 flex flex-col
              bg-gradient-to-b from-slate-900 via-slate-900 to-slate-950 text-slate-300
              border-r border-white/5 shadow-2xl shadow-black/30
              -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out">

    <!-- Brand -->
    <div class="h-16 flex items-center gap-3 px-5 border-b border-white/5">
        <img src="<?= BASE_URL ?>/assets/logo.svg" alt="Logo" class="w-9 h-9 rounded-xl shadow-lg shadow-indigo-900/40">
        <div class="leading-tight">
            <p class="text-white font-semibold tracking-tight">QR Attendance</p>
            <p class="text-[11px] text-slate-400">Admin Panel</p>
        </div>
    </div>

    <!-- Nav -->
    <nav class="flex-1 px-3 py-5 space-y-1 overflow-y-auto">
        <p class="px-3 mb-2 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Menu</p>
        <?php foreach ($nav as [$href, $label, $icon]):
            $active = $current === $href; ?>
            <a href="<?= BASE_URL . '/' . $href ?>"
               class="group relative flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-150
                      <?= $active
                            ? 'bg-gradient-to-r from-indigo-600 to-indigo-500 text-white shadow-lg shadow-indigo-900/40'
                            : 'text-slate-400 hover:bg-white/5 hover:text-white' ?>">
                <?php if ($active): ?>
                    <span class="absolute left-0 top-1/2 -translate-y-1/2 h-6 w-1 rounded-r-full bg-white/90"></span>
                <?php endif; ?>
                <svg class="w-5 h-5 flex-shrink-0 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="<?= $icon ?>"/></svg>
                <?= e($label) ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <!-- Logout -->
    <div class="p-3 border-t border-white/5">
        <a href="<?= BASE_URL ?>/logout.php"
           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-slate-400 hover:bg-red-500/90 hover:text-white transition-all duration-150">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            Logout
        </a>
    </div>
</aside>
<!-- Mobile overlay -->
<div id="sidebarOverlay" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-20 hidden lg:hidden"></div>
