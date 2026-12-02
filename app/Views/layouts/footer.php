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

    // Desktop pointer devices also open the menus on hover (standard menu
    // behaviour). Touch devices keep click-only, and a click on a summary
    // that hover already opened keeps it open instead of toggling it shut.
    if (window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        var ddOpenTimer = null;
        var ddCloseTimer = null;
        document.querySelectorAll('.nav-dd').forEach(function (dd) {
            var summary = dd.querySelector('summary');
            if (!summary) return;
            var openedByHover = false;

            summary.addEventListener('mouseenter', function () {
                window.clearTimeout(ddCloseTimer);
                ddOpenTimer = window.setTimeout(function () {
                    if (!dd.hasAttribute('open')) {
                        dd.setAttribute('open', '');
                        openedByHover = true;
                    }
                }, 120);
            });
            summary.addEventListener('mouseleave', function () {
                window.clearTimeout(ddOpenTimer);
            });
            summary.addEventListener('click', function (e) {
                if (openedByHover && dd.hasAttribute('open')) {
                    e.preventDefault();
                    openedByHover = false;
                }
            });
            dd.addEventListener('mouseenter', function () {
                window.clearTimeout(ddCloseTimer);
            });
            dd.addEventListener('mouseleave', function () {
                ddCloseTimer = window.setTimeout(function () {
                    dd.removeAttribute('open');
                    openedByHover = false;
                }, 260);
            });
        });
    }
})();
</script>
<?php endif; ?>
</body>
</html>
