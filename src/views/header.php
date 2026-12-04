<header class="tui-status-top">
    <div class="tui-status-left">
        <a href="https://marechan.eu" class="tui-link">:/HOME/</a>
        <label for="board-selector" class="tui-mode-label">MARECHAN:</label>
        <?php if (!empty($_SESSION['logged_in']) && !empty($boards)): ?>
            <select id="board-selector" class="tui-dropdown" aria-label="Select board">
                <?php foreach ($boards as $b): ?>
                    <option
                        value="<?= htmlspecialchars($b['slug']) ?>"
                        class="tui-board-id"
                        <?= ($board['slug'] ?? '') === $b['slug'] ? 'selected' : '' ?>
                    >/<?= htmlspecialchars($b['slug']) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
    </div>
    <div>
        <?php if ($page_name !== 'AUTH'): ?>
            <span>[<?= htmlspecialchars($forum . ' : ' . $page_name) ?>]</span>
        <?php else: ?>
            <span>[ AUTH ]</span>
        <?php endif; ?>
    </div>
    <div class="tui-status-right">
        <label for="theme-selector" class="tui-mode-label">MODE:</label>
        <select id="theme-selector" class="tui-dropdown" aria-label="Select terminal color theme">
            <option value="term-mono">TERM-MONO</option>
            <option value="term-green">TERM-GREEN</option>
            <option value="term-amber">TERM-AMBER</option>
            <option value="term-matrix">TERM-MATRIX</option>
        </select>
    </div>
</header>
<script>
    (function() {
        const savedTheme = localStorage.getItem('5chan_theme') || 'term-mono';
        document.documentElement.setAttribute('data-theme', savedTheme);
        const sel = document.getElementById('theme-selector');
        if (sel) {
            sel.value = savedTheme;
            sel.addEventListener('change', function() {
                document.documentElement.setAttribute('data-theme', this.value);
                localStorage.setItem('5chan_theme', this.value);
            });
        }
        const boardSel = document.getElementById('board-selector');
        if (boardSel) {
            boardSel.addEventListener('change', function() {
                window.location.href = 'index.php?page=board&b=' + encodeURIComponent(this.value);
            });
        }
    })();
</script>
