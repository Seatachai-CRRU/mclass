    </main>
    <footer class="mc-footer">
        <div class="text-center py-2">
            <small class="text-muted">&copy; <?= date('Y') ?> <?= e(get_setting('site_name', APP_NAME)) ?> v<?= e(APP_VERSION) ?></small>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function() {
            const btn = document.getElementById('mcSidebarToggle');
            const sidebar = document.getElementById('mcSidebar');
            const overlay = document.getElementById('mcSidebarOverlay');

            function openSidebar() {
                if (sidebar) sidebar.classList.add('mc-sidebar-open');
                if (overlay) overlay.style.display = 'block';
                document.body.style.overflow = 'hidden';
            }
            function closeSidebar() {
                if (sidebar) sidebar.classList.remove('mc-sidebar-open');
                if (overlay) overlay.style.display = 'none';
                document.body.style.overflow = '';
            }

            if (btn && sidebar) {
                btn.addEventListener('click', function() {
                    if (sidebar.classList.contains('mc-sidebar-open')) closeSidebar();
                    else openSidebar();
                });
            }
            if (overlay) {
                overlay.addEventListener('click', closeSidebar);
            }
            // ปิดเมื่อคลิกลิงก์ใน sidebar (mobile)
            if (sidebar) {
                sidebar.querySelectorAll('a.mc-nav-link').forEach(function(link) {
                    link.addEventListener('click', function() {
                        if (window.innerWidth < 992) closeSidebar();
                    });
                });
            }
        })();
    </script>
</body>
</html>