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
$is_admin = !empty($_SESSION['is_admin']);
$error = null;

$rawSettings = $pdo->query("SELECT `setting_key`, `setting_value` FROM `site_settings`")->fetchAll(PDO::FETCH_KEY_PAIR);
$is_site_locked = ($rawSettings['site_locked'] ?? '0') === '1';
$is_chat_locked = ($rawSettings['chat_locked'] ?? '0') === '1';

$ip_hash = hash_hmac('sha256', $_SERVER['REMOTE_ADDR'], IP_PEPPER);

// Ban check runs BEFORE POST handling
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

// Site lock check runs BEFORE POST handling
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
    } elseif ($currentUser === 'Anon' && $user !== '' && ($violationUser = ContentFilter::check($user))) {
        $error = 'Invalid nick: ' . $violationUser;
    } elseif ($message !== '') {
        $displayName = $currentUser !== 'Anon' ? $currentUser : ($user !== '' ? $user : 'Anon');

        $stmt = $pdo->prepare('
            INSERT INTO `messages` (`date`, `user`, `message`, `ip_hash`)
            VALUES (NOW(), :user, :message, :ip_hash)
        ');
        $stmt->execute([
            'user' => $displayName,
            'message' => $message,
            'ip_hash' => $ip_hash,
        ]);

        if ($currentUser === 'Anon' && $user !== '') {
            $_SESSION['user'] = $user;
        }

        header('Location: index.php?page=board&b=' . urlencode($board['slug']));
        exit;
    }
}

$stmt = $pdo->query('
    SELECT
        `user`,
        `message`,
        DATE_FORMAT(`date`, "%H:%i:%s") AS `hour`
    FROM `messages`
    ORDER BY `date` ASC
');
$messages = $stmt->fetchAll();

$view = __DIR__ . '/../views/board.php';
