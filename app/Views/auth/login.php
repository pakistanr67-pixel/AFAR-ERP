<button type="button" class="login-theme-toggle" data-theme-toggle aria-label="Switch to dark theme" title="Switch to dark theme">
    <span class="ms-icon" aria-hidden="true">dark_mode</span>
</button>
<div class="login-wrap">
    <!-- Brand Panel -->
    <div class="login-brand" aria-hidden="true">
        <div class="brand-dots"></div>
        <div class="brand-inner">
            <img src="<?= htmlspecialchars(url('/images/du-logo.png')) ?>" alt="" class="brand-logo" width="80" height="80">
            <div class="brand-sep"></div>
            <h1>Annual Faculty<br>Appraisal &amp; Review</h1>
            <p class="brand-tagline">A centralized platform for structured performance evaluation, compliance tracking, and faculty development.</p>
            <div class="brand-features">
                <div class="brand-feature">
                    <span class="ms-icon">account_tree</span>
                    <span>Approval workflows from draft to final sign-off</span>
                </div>
                <div class="brand-feature">
                    <span class="ms-icon">assessment</span>
                    <span>Appendix A&ndash;G forms with scoring and evidence</span>
                </div>
                <div class="brand-feature">
                    <span class="ms-icon">summarize</span>
                    <span>Annual reporting with PDF and Excel export</span>
                </div>
            </div>
        </div>
        <div class="brand-footer">
            <p>&copy; <?= date('Y') ?> Dhofar University. All rights reserved.</p>
        </div>
    </div>

    <!-- Form Panel -->
    <div class="login-panel">
        <div class="login-card">
            <div class="card-header">
                <img src="<?= htmlspecialchars(url('/images/du-logo.png')) ?>" alt="Dhofar University" class="card-logo">
                <h2 class="card-title">Sign in</h2>
                <p class="card-desc">Enter your credentials to continue.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="login-alert login-alert--error" role="alert">
                    <span class="ms-icon login-alert__icon">error</span>
                    <span class="login-alert__text"><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($timeout)): ?>
                <div class="login-alert login-alert--info" role="status">
                    <span class="ms-icon login-alert__icon">info</span>
                    <span class="login-alert__text">Your session expired. Please sign in again.</span>
                </div>
            <?php endif; ?>

            <form action="<?= htmlspecialchars(url('/login')) ?>" method="POST" id="login-form" novalidate aria-label="Sign in to your account">
                <?= csrf_field() ?>
                <?php if (!empty($redirect)): ?>
                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
                <?php endif; ?>

                <div class="form-field" id="field-email">
                    <label for="email" class="form-label">Email</label>
                    <div class="form-input-wrap">
                        <input type="email" id="email" name="email" placeholder="you@du.edu.om" required autocomplete="email" autofocus aria-describedby="email-error" aria-invalid="false">
                        <span class="ms-icon input-icon">mail</span>
                        <span class="ms-icon input-status" id="email-status" hidden></span>
                    </div>
                    <p class="form-error" id="email-error" role="alert" hidden></p>
                </div>

                <div class="form-field" id="field-password">
                    <label for="password" class="form-label">Password</label>
                    <div class="form-input-wrap">
                        <input type="password" id="password" name="password" placeholder="Enter your password" required autocomplete="current-password" aria-describedby="password-error caps-hint" aria-invalid="false">
                        <span class="ms-icon input-icon">lock</span>
                        <span class="ms-icon input-status" id="password-status" hidden></span>
                        <button type="button" class="password-toggle" id="password-toggle" aria-label="Show password" aria-pressed="false">
                            <span class="ms-icon" aria-hidden="true">visibility</span>
                        </button>
                    </div>
                    <p class="form-error" id="password-error" role="alert" hidden></p>
                    <p class="caps-hint" id="caps-hint" hidden>
                        <span class="ms-icon">warning</span>
                        Caps Lock is on.
                    </p>
                </div>

                <button class="form-btn" type="submit" id="login-submit">
                    <span class="btn-text">Sign In</span>
                    <span class="btn-spinner" hidden></span>
                </button>
            </form>

            <p class="form-help">Forgot your password? <a href="mailto:admin@du.edu.om">Contact administrator</a></p>
        </div>
    </div>
</div>

<script>
(function() {
    var form = document.getElementById('login-form');
    var email = document.getElementById('email');
    var password = document.getElementById('password');
    var submit = document.getElementById('login-submit');
    var toggle = document.getElementById('password-toggle');
    var capsHint = document.getElementById('caps-hint');

    if (toggle && password) {
        toggle.addEventListener('click', function() {
            var show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', String(show));
            toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            var icon = toggle.querySelector('.ms-icon');
            if (icon) icon.textContent = show ? 'visibility_off' : 'visibility';
        });
    }

    if (password && capsHint) {
        // Browsers may deliver a plain Event (not a KeyboardEvent) for autofill
        // interactions, so the modifier state is read defensively.
        var checkCaps = function (e) {
            var on = typeof e.getModifierState === 'function' && e.getModifierState('CapsLock');
            capsHint.hidden = !on;
        };
        password.addEventListener('keydown', checkCaps);
        password.addEventListener('keyup', checkCaps);
    }

    function validateEmail() {
        var v = email.value.trim();
        var err = document.getElementById('email-error');
        var st = document.getElementById('email-status');
        var g = document.getElementById('field-email');
        if (!v) { setError(g, err, st, 'Email is required.'); return false; }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) { setError(g, err, st, 'Enter a valid email address.'); return false; }
        setSuccess(g, err, st); return true;
    }

    function validatePassword() {
        var v = password.value;
        var err = document.getElementById('password-error');
        var st = document.getElementById('password-status');
        var g = document.getElementById('field-password');
        if (!v) { setError(g, err, st, 'Password is required.'); return false; }
        setSuccess(g, err, st); return true;
    }

    function setError(g, err, st, msg) {
        g.classList.add('form-field--error');
        g.classList.remove('form-field--success');
        err.textContent = msg; err.hidden = false;
        st.textContent = 'error'; st.hidden = false;
        st.className = 'ms-icon input-status input-status--error';
    }

    function setSuccess(g, err, st) {
        g.classList.remove('form-field--error');
        g.classList.add('form-field--success');
        err.hidden = true;
        st.textContent = 'check_circle'; st.hidden = false;
        st.className = 'ms-icon input-status input-status--success';
    }

    function clearField(g, err, st) {
        g.classList.remove('form-field--error', 'form-field--success');
        err.hidden = true; st.hidden = true;
    }

    // Only validate on submit, not blur (prevents false errors from autofill)
    if (form && submit) {
        form.addEventListener('submit', function(e) {
            var ev = validateEmail();
            var pv = validatePassword();
            if (!ev || !pv) { e.preventDefault(); (!ev ? email : password).focus(); return; }
            submit.disabled = true;
            submit.classList.add('form-btn--loading');
            var sp = submit.querySelector('.btn-spinner');
            if (sp) sp.hidden = false;
        });
    }
})();
</script>
