<main class="tui-workspace auth-center-wrap">
    <div class="tui-window auth-window">
        <div class="window-titlebar">
            <span class="window-title">SYS::AUTH</span>
            <a href="https://marechan.eu" class="window-btn-close" title="Exit / Home">[X]</a>
        </div>

        <div class="tui-tab-bar">
            <button type="button" class="tui-tab active" id="tab-signin">[ SIGN IN ]</button>
            <button type="button" class="tui-tab under-construction" id="tab-signup">[ SIGN UP ]</button>
        </div>

        <?php if (!empty($error)): ?>
            <div class="tui-alert">[ERR: <?= htmlspecialchars($error) ?>]</div>
        <?php endif; ?>

        <form method="POST" action="index.php?page=auth" class="tui-auth-form" id="auth-form">
            <div class="auth-group">
                <label for="username" class="auth-label">USER:</label>
                <input type="text" id="username" name="username" class="tui-field" autocomplete="off" required autofocus>
            </div>

            <div class="auth-group">
                <label for="password" class="auth-label">PASS:</label>
                <input type="password" id="password" name="password" class="tui-field" required>
            </div>

            <div class="auth-options-row">
                <label class="tui-checkbox-container under-construction">
                    <input type="checkbox" name="remember" value="1" class="tui-checkbox">
                    <span class="checkbox-label">REMEMBER ME</span>
                </label>
                <button class="tui-inline-btn under-construction" type="button" id="btn-help">[?] NEED HELP</button>
            </div>

            <div class="auth-action-grid">
                <button type="submit" name="login" value="1" class="tui-btn auth-main-btn">[AUTHENTICATE]</button>
                <button type="button" class="tui-btn under-construction" id="btn-register-action">[REGISTER]</button>
            </div>
        </form>

        <div class="tui-full-divider"></div>

        <form method="POST" action="index.php?page=auth" class="anon-form">
            <button type="submit" name="join_anon" value="1" class="tui-btn full-w">[CONTINUE AS GUEST / ANON]</button>
        </form>
    </div>
</main>
