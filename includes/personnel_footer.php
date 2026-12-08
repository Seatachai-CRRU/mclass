    </main>
    <footer class="text-center text-muted py-3 personnel-footer" style="border-top: 1px solid #e2e8f0; background: #fff;">
        <small>&copy; <?= date('Y') ?> <?= e(get_setting('site_name', APP_NAME)) ?> v<?= e(APP_VERSION) ?> — Personnel Portal</small>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function() {
            const btn = document.getElementById('personnelSidebarToggle');
            const sidebar = document.getElementById('personnelSidebar');
            const overlay = document.getElementById('personnelSidebarOverlay');

            function openSidebar() {
                if (sidebar) sidebar.classList.add('open');
                if (overlay) overlay.style.display = 'block';
                document.body.style.overflow = 'hidden';
            }
            function closeSidebar() {
                if (sidebar) sidebar.classList.remove('open');
                if (overlay) overlay.style.display = 'none';
                document.body.style.overflow = '';
            }

            if (btn) btn.addEventListener('click', function() {
                if (sidebar.classList.contains('open')) closeSidebar();
                else openSidebar();
            });
            if (overlay) overlay.addEventListener('click', closeSidebar);
            if (sidebar) {
                sidebar.querySelectorAll('a.nav-link').forEach(function(link) {
                    link.addEventListener('click', function() {
                        if (window.innerWidth < 992) closeSidebar();
                    });
                });
            }
        })();
    </script>
</body>
</html>