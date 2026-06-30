        </main>

        <footer class="glass-footer px-4 sm:px-6 py-4 text-center text-xs text-slate-500 border-t border-white/40">
            QR Attendance Management System &copy; <?= date('Y') ?>
        </footer>
    </div>
</div>

<script>
    // Mobile sidebar toggle
    (function () {
        const sidebar = document.getElementById('sidebar');
        const toggle  = document.getElementById('sidebarToggle');
        const overlay = document.getElementById('sidebarOverlay');
        function open()  { sidebar.classList.remove('-translate-x-full'); overlay.classList.remove('hidden'); }
        function close() { sidebar.classList.add('-translate-x-full');    overlay.classList.add('hidden'); }
        toggle && toggle.addEventListener('click', open);
        overlay && overlay.addEventListener('click', close);
    })();
</script>
</body>
</html>
