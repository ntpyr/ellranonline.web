    </div><!-- .page-content -->

    <footer class="site-footer">
        <div class="footer-inner">
            <span>&copy; 2026 ELLRAN ONLINE</span>
            <a href="https://discord.com/invite/CUyUmM7VF" target="_blank" class="footer-discord">Join Discord</a>
        </div>
    </footer>

    <?php if ($currentPage === 'home' && isset($showIntro) && $showIntro): ?>
    <script>
        const intro = document.getElementById('introVideo');
        if (intro) {
            intro.onended = function() {
                intro.style.opacity = '0';
                setTimeout(() => intro.remove(), 500);
            };
        }
    </script>
    <?php endif; ?>

</body>
</html>
