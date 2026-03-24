        </div><!-- /content-area -->
    </div><!-- /main-content -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
            document.getElementById('sidebarOverlay').classList.toggle('show');
        }

        // Auto-close alerts
        document.querySelectorAll('.alert-custom').forEach(function(alert) {
            setTimeout(function() {
                alert.style.transition = 'opacity 0.4s ease';
                alert.style.opacity = '0';
                setTimeout(function() { alert.remove(); }, 400);
            }, 3000);
        });
    </script>
</body>
</html>
