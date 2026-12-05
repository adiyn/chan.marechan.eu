<?php if ($is_site_locked && !$is_admin): ?>
    <div class="tui-window" style="margin: auto; max-width: 400px; padding: 20px;">
        <div class="window-titlebar">
            <span class="window-title">SYS::LOCKED</span>
            <a href="index.php?logout=1" class="window-btn-close" title="Exit / Home">[X]</a>
        </div>
        <p style="padding-top: 10px;">ERR: Site locked for maintenance.</p>
    </div>
    <?php return; ?>
<?php endif; ?>

<?php
$lastId = !empty($messages) ? (int) end($messages)['id'] : ($minId ?? 0);
?>

<main class="tui-workspace">
    <?php if ($is_admin): ?>
        <section class="tui-admin-bar">
            <span class="bar-tag">[SYSADM]</span>
            <form method="POST" action="index.php?page=admin">
                <input type="hidden" name="action" value="toggle_site_lock">
                <button type="submit" class="tui-btn <?= $is_site_locked ? 'active' : '' ?>">
                    [SITE_LOCK:<?= $is_site_locked ? 'ON' : 'OFF' ?>]
                </button>
            </form>
            <form method="POST" action="index.php?page=admin">
                <input type="hidden" name="action" value="toggle_chat_lock">
                <button type="submit" class="tui-btn <?= $is_chat_locked ? 'active' : '' ?>">
                    [CHAT_LOCK:<?= $is_chat_locked ? 'ON' : 'OFF' ?>]
                </button>
            </form>
            <form method="POST" action="index.php?page=admin" onsubmit="return confirm('Soft-clear chat for everyone?');">
                <input type="hidden" name="action" value="clear_chat">
                <button type="submit" class="tui-btn">[SOFT_CLEAR]</button>
            </form>
        </section>
    <?php endif; ?>

    <!-- Chat -->
    <section class="tui-buffer-container">
        <div
            id="messages-box"
            class="tui-buffer"
            data-board="<?= htmlspecialchars($board['slug']) ?>"
            data-last-id="<?= $lastId ?>"
            data-clear-id="<?= (int) ($globalClearId ?? 0) ?>"
            data-history="<?= !empty($showHistory) ? '1' : '0' ?>"
            data-is-admin="<?= $is_admin ? '1' : '0' ?>"
        >
            <?php if (empty($messages)): ?>
                <div class="system-line">* Buffer empty. Ready for transmission.</div>
            <?php else: ?>
                <?php foreach ($messages as $msg): ?>
                    <div class="msg-row">
                        <span class="col-time"><?= htmlspecialchars($msg['hour']) ?></span>
                        <span class="col-user role-<?= htmlspecialchars($msg['usertype'] ?? 'anon') ?>">&lt;<?= htmlspecialchars($msg['user']) ?>&gt;</span>
                        <span class="col-text"><?= htmlspecialchars($msg['message']) ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Status / Notice Bar -->
    <div class="tui-status-sub">
        <div class="sub-left">
            <span>USER: <span id="js-current-user" class="role-<?= htmlspecialchars($userType) ?>"><?= htmlspecialchars($currentUser) ?></span></span>
            <span id="js-lock-badge" class="badge-notice"<?= $is_chat_locked ? '' : ' hidden' ?>>[CHAT_LOCKED]</span>
            <span id="js-error" class="badge-alert"<?= !empty($error) ? '' : ' hidden' ?>><?= !empty($error) ? '[ERR: ' . htmlspecialchars($error) . ']' : '' ?></span>
        </div>
        <div class="sub-right">
            <?php if (!empty($showHistory)): ?>
                <a href="index.php?page=board&amp;b=<?= urlencode($board['slug']) ?>" class="tui-link">[HIDE_OLD]</a>
            <?php else: ?>
                <a href="index.php?page=board&amp;b=<?= urlencode($board['slug']) ?>&amp;history=1" class="tui-link">[SHOW_ALL]</a>
            <?php endif; ?>
            <a href="index.php?page=board&amp;b=<?= urlencode($board['slug']) ?>&amp;clear_view=1" class="tui-link">[CLEAR]</a>
            <?php if ($userType !== 'anon'): ?>
                <a href="index.php?page=export" class="tui-link">[RGPD]</a>
            <?php endif; ?>
            <a href="index.php?logout=1" class="tui-link">[DISCONNECT]</a>
        </div>
    </div>

    <!-- Input Line -->
    <form id="chat-input-line" class="tui-input-line" method="POST" action="index.php?page=board&amp;b=<?= urlencode($board['slug']) ?>">
        <div class="prompt-prefix">
            <?php if ($userType === 'anon'): ?>
                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="nick"
                    value="<?= htmlspecialchars($currentUser) ?>"
                    class="tui-nick-input"
                    autocomplete="off"
                    <?= $is_chat_locked && !$is_admin ? 'disabled' : '' ?>
                >
            <?php else: ?>
                <span class="static-nick role-<?= htmlspecialchars($userType) ?>"><?= htmlspecialchars($currentUser) ?></span>
            <?php endif; ?>
            <span class="prompt-cursor">&gt;</span>
        </div>

        <input
            type="text"
            id="chat-message"
            name="message"
            placeholder="<?= $is_chat_locked && !$is_admin ? 'buffer read-only' : 'enter message...' ?>"
            autocomplete="off"
            autofocus
            class="tui-msg-input"
            <?= $is_chat_locked && !$is_admin ? 'disabled' : 'required' ?>
        >

        <button type="submit" name="submit" value="1" class="tui-submit-btn" <?= $is_chat_locked && !$is_admin ? 'disabled' : '' ?>>
            SEND
        </button>
    </form>
</main>

<script src="assets/js/board.js"></script>
