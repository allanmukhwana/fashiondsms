        </div><!-- /.page-content -->

    </div><!-- /.main-content -->

</div><!-- /.app-wrapper -->

<!-- ══════════════════════════════════════════════════════════
     BOTTOM NAV (mobile native-app feel)
     ══════════════════════════════════════════════════════════ -->
<nav class="bottom-nav">
    <div class="bottom-nav-items">
        <a href="dashboard.php" class="bottom-nav-item <?= $current_page === 'dashboard' ? 'active' : '' ?>">
            <i class="fa-solid fa-grid-2"></i>
            <span>Home</span>
        </a>
        <a href="sample_list.php" class="bottom-nav-item <?= in_array($current_page, ['sample_list','sample_create','sample_view']) ? 'active' : '' ?>">
            <i class="fa-solid fa-shirt"></i>
            <span>Samples</span>
        </a>
        <a href="sample_create.php" class="bottom-nav-item">
            <i class="fa-solid fa-circle-plus" style="font-size:1.5rem;color:var(--primary);"></i>
            <span>Create</span>
        </a>
        <a href="tryon_page.php" class="bottom-nav-item <?= $current_page === 'tryon_page' ? 'active' : '' ?>">
            <i class="fa-solid fa-wand-magic-sparkles"></i>
            <span>Try-On</span>
        </a>
        <a href="review_list.php" class="bottom-nav-item <?= $current_page === 'review_list' ? 'active' : '' ?>">
            <i class="fa-solid fa-clipboard-check"></i>
            <span>Reviews</span>
        </a>
    </div>
</nav>

<!-- ── Scripts ───────────────────────────────────────────── -->
<!-- jQuery 3.7 -->
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<!-- Bootstrap 5.3 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- App JS -->
<script src="app.js"></script>

</body>
</html>
