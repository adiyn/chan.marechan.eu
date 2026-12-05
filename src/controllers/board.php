<?php
declare(strict_types=1);

$boards = [
    'b' => ['slug' => 'b', 'label' => '/B', 'title' => 'random'],
];

$slug = $_GET['b'] ?? 'b';
if (!isset($boards[$slug])) {
    http_response_code(404);
    require __DIR__ . '/../error/404.php';
    exit;
}

$board = $boards[$slug];
$forum = $board['label'];
$page_name = $board['title'];

$currentUser = $_SESSION['user'] ?? 'Anon';
$userType = $_SESSION['usertype'] ?? 'anon';
$is_admin = ($userType === 'admin');
$error = null;

$rawSettings = $pdo->query("SELECT `setting_key`, `setting_value` FROM `site_settings`")->fetchAll(PDO::FETCH_KEY_PAIR);
$is_site_locked = ($rawSettings['site_locked'] ?? '0') === '1';
$is_chat_locked = ($rawSettings['chat_locked'] ?? '0') === '1';

$ip_hash = hash_hmac('sha256', $_SERVER['REMOTE_ADDR'], IP_PEPPER);

// ban check
$banCheck = $pdo->prepare('
    SELECT `reason` FROM `chan_bans`
    WHERE `ip_hash` = :ip_hash
      AND (`expires_at` IS NULL OR `expires_at` > NOW())
    LIMIT 1
');
$banCheck->execute(['ip_hash' => $ip_hash]);
if ($ban = $banCheck->fetch()) {
    http_response_code(403);
    die('ACCESS DENIED: ' . htmlspecialchars($ban['reason'] ?? 'banned'));
}

// site lock check
if ($is_site_locked && !$is_admin) {
    http_response_code(503);
    $showHeader = false;
    $view = __DIR__ . '/../views/board.php';
    return;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    if ($is_chat_locked && !$is_admin) {
        http_response_code(403);
        die('Chat locked by operator.');
    }

    $user = trim($_POST['username'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($violation = ContentFilter::check($message)) {
    	$error = $violation;
    } elseif ($userType === 'anon' && $user !== '' && ($violationUser = ContentFilter::check($user))) {
    	$error = 'Invalid nick: ' . $violationUser;
    } elseif ($message !== '') {
    	$displayName = ($userType !== 'anon') ? $currentUser : ($user !== '' ? $user : 'Anon');

    	$stmt = $pdo->prepare('
            INSERT INTO `messages` (`date`, `user`, `usertype`, `message`, `ip_hash`)
            VALUES (NOW(), :user, :usertype, :message, :ip_hash)
    	');
    	$stmt->execute([
            'user'     => $displayName,
            'usertype' => $userType,
            'message'  => $message,
            'ip_hash'  => $ip_hash,
    	]);

    	if ($userType === 'anon') {
            $_SESSION['user'] = $user !== '' ? $user : 'Anon';
    	}

    	header('Location: index.php?page=board&b=' . urlencode($board['slug']));
    	exit;
    }
}
$globalClearId = (int) ($rawSettings['chat_clear_id'] ?? 0);
$showHistory = ($_GET['history'] ?? '0') === '1';

if (isset($_GET['clear_view'])) {
    if ($_GET['clear_view'] === '1') {
        $_SESSION['user_clear_id'] = (int) $pdo->query('SELECT COALESCE(MAX(`id`), 0) FROM `messages`')->fetchColumn();
        $_SESSION['ignore_global_clear'] = false;
    } else {
        $_SESSION['user_clear_id'] = 0;
        $_SESSION['ignore_global_clear'] = true;
    }
    $redirect = 'index.php?page=board&b=' . urlencode($board['slug']);
    if ($showHistory) {
        $redirect .= '&history=1';
    }
    header('Location: ' . $redirect);
    exit;
}

$effectiveGlobal = !empty($_SESSION['ignore_global_clear']) ? 0 : $globalClearId;
$userClearId = (int) ($_SESSION['user_clear_id'] ?? 0);
$minId = $showHistory ? 0 : max($effectiveGlobal, $userClearId);
$isCleared = !$showHistory && ($minId > 0);

$stmt = $pdo->prepare('
    SELECT
        `id`,
        `user`,
        `usertype`,
        `message`,
        DATE_FORMAT(`date`, "%d/%m %H:%i:%s") AS `hour`
    FROM `messages`
    WHERE `id` > :min_id
    ORDER BY `id` ASC
');
$stmt->execute(['min_id' => $minId]);
$messages = $stmt->fetchAll();

$view = __DIR__ . '/../views/board.php';
