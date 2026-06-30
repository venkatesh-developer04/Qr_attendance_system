<?php
/** QR scanner page (opens in its own tab). Uses the html5-qrcode library. */
require_once __DIR__ . '/config/init.php';
require_login();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Scanner &middot; Attendance</title>
    <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/assets/logo.svg">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body{font-family:'Inter',system-ui,sans-serif;
            background:
                radial-gradient(ellipse 80% 60% at 15% 10%,rgba(167,139,250,.42) 0%,transparent 55%),
                radial-gradient(ellipse 60% 50% at 85% 88%,rgba(236,72,153,.30) 0%,transparent 55%),
                radial-gradient(ellipse 50% 40% at 88% 12%,rgba(99,102,241,.22) 0%,transparent 50%),
                radial-gradient(ellipse 55% 45% at 10% 85%,rgba(16,185,129,.20) 0%,transparent 50%),
                linear-gradient(135deg,#7f7fd5 0%,#86a8e7 50%,#91eae4 100%);
            background-attachment:fixed;min-height:100vh}
        #reader{border-radius:0.75rem;overflow:hidden}
        .glass{background:rgba(255,255,255,.40)!important;backdrop-filter:blur(10px);
            -webkit-backdrop-filter:blur(10px);border:1px solid rgba(255,255,255,.20);
            box-shadow:0 4px 30px rgba(0,0,0,.10)}
    </style>
</head>
<body class="min-h-screen text-slate-800 p-4">
<div class="max-w-3xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-2">
            <img src="<?= BASE_URL ?>/assets/logo.svg" alt="Logo" class="w-9 h-9 rounded-lg">
            <h1 class="text-xl font-bold">Attendance Scanner</h1>
        </div>
        <a href="<?= BASE_URL ?>/dashboard.php" class="text-sm text-slate-600 hover:text-slate-900">&larr; Dashboard</a>
    </div>

    <div class="grid md:grid-cols-2 gap-6">
        <!-- Camera -->
        <div class="glass rounded-2xl p-5 shadow-2xl shadow-black/30">
            <div id="reader" class="w-full"></div>
            <div class="mt-4 flex gap-2">
                <button id="startBtn" class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium py-2.5 rounded-lg">Start Camera</button>
                <button id="stopBtn"  class="flex-1 bg-slate-700 hover:bg-slate-600 text-white text-sm font-medium py-2.5 rounded-lg hidden">Stop</button>
            </div>

            <!-- Manual entry fallback -->
            <form id="manualForm" class="mt-4 flex gap-2">
                <input id="manualCode" type="text" placeholder="Or type register number"
                       class="flex-1 rounded-lg bg-white/40 border border-white/40 px-3 py-2.5 text-sm text-slate-800 placeholder-slate-500 outline-none focus:border-indigo-400">
                <button class="bg-slate-700 hover:bg-slate-600 text-white text-sm font-medium px-4 rounded-lg">Mark</button>
            </form>
        </div>

        <!-- Result -->
        <div class="glass rounded-2xl p-5 flex flex-col shadow-2xl shadow-black/30">
            <h2 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-3">Last Scan</h2>
            <div id="result" class="flex-1 grid place-items-center text-center">
                <p class="text-slate-500 text-sm">Scan a student QR code to mark attendance.</p>
            </div>
            <div id="counts" class="grid grid-cols-3 gap-2 mt-4 text-center">
                <div class="bg-white/40 border border-white/40 rounded-lg py-2"><p id="cPresent" class="text-lg font-bold text-green-600">0</p><p class="text-[11px] text-slate-500">Present</p></div>
                <div class="bg-white/40 border border-white/40 rounded-lg py-2"><p id="cLate" class="text-lg font-bold text-yellow-600">0</p><p class="text-[11px] text-slate-500">Late</p></div>
                <div class="bg-white/40 border border-white/40 rounded-lg py-2"><p id="cSkip" class="text-lg font-bold text-purple-600">0</p><p class="text-[11px] text-slate-500">Skip</p></div>
            </div>
        </div>
    </div>
</div>

<audio id="beep" src="data:audio/wav;base64,UklGRl9vT19XQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQAAAAA="></audio>

<script>
const ENDPOINT = '<?= BASE_URL ?>/mark_attendance.php';
const counts = { Present: 0, Late: 0, Skip: 0 };
let busy = false, lastCode = '', lastTime = 0;

const resultEl = document.getElementById('result');

function render(data) {
    if (!data.ok) {
        resultEl.innerHTML = `<div><div class="w-16 h-16 rounded-full bg-red-500/20 text-red-600 grid place-items-center mx-auto mb-3 text-3xl">&times;</div>
            <p class="text-red-600 font-medium">${data.message}</p></div>`;
        return;
    }
    const colors = { Present: 'green', Late: 'yellow', Skip: 'purple' };
    const c = colors[data.status] || 'slate';
    counts[data.status] = (counts[data.status] || 0) + 1;
    document.getElementById('cPresent').textContent = counts.Present;
    document.getElementById('cLate').textContent    = counts.Late;
    document.getElementById('cSkip').textContent    = counts.Skip;

    resultEl.innerHTML = `
        <div>
            <div class="w-16 h-16 rounded-full bg-${c}-500/20 text-${c}-700 grid place-items-center mx-auto mb-3 text-2xl font-bold">&#10003;</div>
            <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold bg-${c}-500/20 text-${c}-700 mb-3">${data.status}</span>
            <p class="text-lg font-bold text-slate-800">${data.student.name}</p>
            <p class="text-sm text-slate-600">${data.student.reg} &middot; ${data.student.class}</p>
            <p class="text-sm text-slate-600 mt-2">${data.message}</p>
            <p class="text-xs text-slate-500 mt-1">${data.time}</p>
            ${data.fine ? `<p class="text-sm text-rose-600 mt-2 font-medium">Fine: ${data.fine}</p>` : ''}
        </div>`;
}

async function submitCode(code) {
    if (busy) return;
    // Debounce identical scans within 3s.
    const now = Date.now();
    if (code === lastCode && now - lastTime < 3000) return;
    lastCode = code; lastTime = now; busy = true;

    try {
        const body = new URLSearchParams({ code });
        const res  = await fetch(ENDPOINT, { method: 'POST', body });
        const data = await res.json();
        render(data);
        try { document.getElementById('beep').play(); } catch (e) {}
    } catch (e) {
        resultEl.innerHTML = `<p class="text-red-600">Network error. Is the server running?</p>`;
    } finally {
        setTimeout(() => { busy = false; }, 800);
    }
}

// --- Camera scanning -----------------------------------------------------
const html5QrCode = new Html5Qrcode('reader');
const startBtn = document.getElementById('startBtn');
const stopBtn  = document.getElementById('stopBtn');

startBtn.addEventListener('click', () => {
    html5QrCode.start(
        { facingMode: 'environment' },
        { fps: 10, qrbox: { width: 250, height: 250 } },
        (decodedText) => submitCode(decodedText.trim()),
        () => {}
    ).then(() => {
        startBtn.classList.add('hidden');
        stopBtn.classList.remove('hidden');
    }).catch(err => {
        resultEl.innerHTML = `<p class="text-red-600 text-sm">Camera error: ${err}. Use HTTPS or localhost and allow camera access.</p>`;
    });
});

stopBtn.addEventListener('click', () => {
    html5QrCode.stop().then(() => {
        stopBtn.classList.add('hidden');
        startBtn.classList.remove('hidden');
    });
});

// --- Manual entry --------------------------------------------------------
document.getElementById('manualForm').addEventListener('submit', e => {
    e.preventDefault();
    const code = document.getElementById('manualCode').value.trim();
    if (code) { submitCode(code); document.getElementById('manualCode').value = ''; }
});
</script>
</body>
</html>
