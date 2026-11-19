<?php if (!$isAuthPage): ?>
</main>
</div>
<script>
(function () {
    // Primary navigation: collapsed mobile menu state, escape handling, and resize reset.
    var toggle = document.getElementById('nav-toggle');
    var links = document.getElementById('nav-links');
    if (toggle && links) {
        toggle.addEventListener('click', function () {
            var open = links.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
            var icon = toggle.querySelector('.ms-icon');
            if (icon) icon.textContent = open ? 'close' : 'menu';
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && links.classList.contains('open')) {
                links.classList.remove('open');
                toggle.setAttribute('aria-expanded', 'false');
                toggle.setAttribute('aria-label', 'Open navigation');
                var icon = toggle.querySelector('.ms-icon');
                if (icon) icon.textContent = 'menu';
                toggle.focus();
            }
        });
        window.addEventListener('resize', function () {
            if (window.innerWidth > 1100 && links.classList.contains('open')) {
                links.classList.remove('open');
                toggle.setAttribute('aria-expanded', 'false');
                toggle.setAttribute('aria-label', 'Open navigation');
                var icon = toggle.querySelector('.ms-icon');
                if (icon) icon.textContent = 'menu';
            }
        });
    }

    // Close open nav dropdowns when clicking or tapping outside of them.
    document.addEventListener('click', function (e) {
        document.querySelectorAll('.nav-dd[open]').forEach(function (dd) {
            if (!dd.contains(e.target)) dd.removeAttribute('open');
        });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.nav-dd[open]').forEach(function (dd) {
                dd.removeAttribute('open');
                var summary = dd.querySelector('summary');
                if (summary) summary.focus();
            });
        }
    });
})();
</script>
<?php endif; ?>
</body>
</html>
