        </div><!-- /admin-content -->
    </div><!-- /admin-main -->
</div><!-- /admin-wrapper -->

<script>
// Sidebar toggle
document.getElementById('sidebar-toggle')?.addEventListener('click', function() {
    document.getElementById('admin-sidebar').classList.toggle('collapsed');
});

// Auto-dismiss alerts
setTimeout(() => {
    document.querySelectorAll('.admin-alert').forEach(el => {
        el.style.opacity = '0';
        setTimeout(() => el.remove(), 400);
    });
}, 4000);
</script>
<?php if (isset($adminExtraJS)) echo $adminExtraJS; ?>
</body>
</html>
