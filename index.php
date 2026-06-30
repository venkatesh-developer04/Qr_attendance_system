<?php
/** Login page. */
require_once __DIR__ . '/config/init.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = post('username');
    $password = post('password');

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = db()->prepare('SELECT * FROM admins WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);          // prevent session fixation
            $_SESSION['admin_id']       = (int) $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            redirect('dashboard.php');
        }
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login &middot; QR Attendance</title>
    <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/assets/logo.svg">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body{
            font-family:'Inter',system-ui,sans-serif;
            background:
                radial-gradient(ellipse 80% 60% at 15% 10%,rgba(167,139,250,.42) 0%,transparent 55%),
                radial-gradient(ellipse 60% 50% at 85% 88%,rgba(236,72,153,.30) 0%,transparent 55%),
                radial-gradient(ellipse 50% 40% at 88% 12%,rgba(99,102,241,.22) 0%,transparent 50%),
                radial-gradient(ellipse 55% 45% at 10% 85%,rgba(16,185,129,.20) 0%,transparent 50%),
                linear-gradient(135deg,#7f7fd5 0%,#86a8e7 50%,#91eae4 100%);
            background-attachment:fixed;
        }
    </style>
</head>
<body class="min-h-screen grid place-items-center p-4">

    <!-- Login card (frosted glass) -->
    <div class="relative w-full max-w-sm rounded-2xl p-8"
         style="background:rgba(255,255,255,.40);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);border:1px solid rgba(255,255,255,.20);box-shadow:0 4px 30px rgba(0,0,0,.10)">
        <div class="flex flex-col items-center mb-8">
            <img src="<?= BASE_URL ?>/assets/logo.svg" alt="Logo" class="w-16 h-16 rounded-2xl shadow-lg ring-1 ring-white/50">
            <h1 class="text-2xl font-bold text-slate-800 tracking-tight mt-4">Welcome back</h1>
            <p class="text-slate-600 text-sm mt-1">Sign in to continue</p>
        </div>

            <?php if ($error): ?>
                <div class="bg-red-500/15 border border-red-400/40 text-red-700 rounded-xl px-4 py-3 text-sm mb-5 flex items-center gap-2">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="post" class="space-y-5" autocomplete="off">
                <?= csrf_field() ?>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Username</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </span>
                        <input type="text" name="username" value="<?= e(post('username')) ?>" required autofocus
                               class="w-full rounded-xl bg-white/40 border border-white/40 text-slate-800 placeholder-slate-500 pl-11 pr-4 py-3 text-sm focus:ring-2 focus:ring-indigo-400 focus:border-indigo-400 outline-none transition"
                               placeholder="admin">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </span>
                        <input type="password" name="password" id="password" required
                               class="w-full rounded-xl bg-white/40 border border-white/40 text-slate-800 placeholder-slate-500 pl-11 pr-11 py-3 text-sm focus:ring-2 focus:ring-indigo-400 focus:border-indigo-400 outline-none transition"
                               placeholder="Enter your password">
                        <button type="button" onclick="togglePw()" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-500 hover:text-slate-700">
                            <svg id="eye" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </button>
                    </div>
                </div>
                <button type="submit"
                        class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 rounded-xl shadow-lg shadow-indigo-600/30 transition flex items-center justify-center gap-2">
                    Sign In
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                </button>
            </form>

        <div class="mt-6 rounded-xl bg-white/30 border border-white/40 px-4 py-3 text-center text-xs text-slate-600">
            Default credentials &mdash; <span class="font-semibold text-slate-800">admin</span> / <span class="font-semibold text-slate-800">admin123</span>
        </div>
    </div>

<script>
    function togglePw() {
        const inp = document.getElementById('password');
        inp.type = inp.type === 'password' ? 'text' : 'password';
    }
</script>
</body>
</html>
