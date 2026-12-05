<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');

if (empty($_SESSION['logged_in'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$boards = [
    'b' => ['slug' => 'b', 'label' => '/B', 'title' => 'random'],
];

$slug = $_GET['b'] ?? 'b';
if (!isset($boards[$slug])) {
    http_response_code(404);
    echo json_encode(['error' => 'Board not found']);
    exit;
}

$currentUser = $_SESSION['user'] ?? 'Anon';
$userType = $_SESSION['usertype'] ?? 'anon';
$is_admin = ($userType === 'admin');

$rawSettings = $pdo->query("SELECT `setting_key`, `setting_value` FROM `site_settings`")->fetchAll(PDO::FETCH_KEY_PAIR);
$is_site_locked = ($rawSettings['site_locked'] ?? '0') === '1';
$is_chat_locked = ($rawSettings['chat_locked'] ?? '0') === '1';
$globalClearId = (int) ($rawSettings['chat_clear_id'] ?? 0);

$ip_hash = hash_hmac('sha256', $_SERVER['REMOTE_ADDR'], IP_PEPPER);

$banCheck = $pdo->prepare('
    SELECT 1 FROM `chan_bans`
    WHERE `ip_hash` = :ip_hash
      AND (`expires_at` IS NULL OR `expires_at` > NOW())
    LIMIT 1
');
$banCheck->execute(['ip_hash' => $ip_hash]);
if ($banCheck->fetch()) {
    http_response_code(403);
    echo json_encode(['error' => 'Banned']);
    exit;
}

if ($is_site_locked && !$is_admin) {
    http_response_code(503);
    echo json_encode(['error' => 'Site locked']);
    exit;
}

$action = $_GET['action'] ?? 'poll';

if ($action === 'send' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($is_chat_locked && !$is_admin) {
        http_response_code(403);
        echo json_encode(['error' => 'Chat locked by operator.']);
        exit;
    }

    $nick = trim($_POST['username'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($message === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Empty message.']);
        exit;
    }

    if ($violation = ContentFilter::check($message)) {
        http_response_code(422);
        echo json_encode(['error' => $violation]);
        exit;
    }

    if ($userType === 'anon' && $nick !== '' && ($violationUser = ContentFilter::check($nick))) {
        http_response_code(422);
        echo json_encode(['error' => 'Invalid nick: ' . $violationUser]);
        exit;
    }

    $displayName = ($userType !== 'anon') ? $currentUser : ($nick !== '' ? $nick : 'Anon');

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
        $_SESSION['user'] = $displayName;
    }

    echo json_encode([
        'ok'   => true,
        'id'   => (int) $pdo->lastInsertId(),
        'user' => $displayName,
    ]);
    exit;
}

$showHistory = ($_GET['history'] ?? '0') === '1';
$effectiveGlobal = !empty($_SESSION['ignore_global_clear']) ? 0 : $globalClearId;
$userClearId = (int) ($_SESSION['user_clear_id'] ?? 0);
$effectiveClearId = $showHistory ? 0 : max($effectiveGlobal, $userClearId);

$requestedAfter = (int) ($_GET['after'] ?? 0);
$afterId = $requestedAfter > 0 ? max($effectiveClearId, $requestedAfter) : $effectiveClearId;

$stmt = $pdo->prepare('
    SELECT
        `id`,
        `user`,
        `usertype`,
        `message`,
        DATE_FORMAT(`date`, "%d/%m %H:%i:%s") AS `hour`
    FROM `messages`
    WHERE `id` > :after_id
    ORDER BY `id` ASC
    LIMIT 100
');
$stmt->execute(['after_id' => $afterId]);

echo json_encode([
    'chat_locked'        => $is_chat_locked,
    'global_clear_id'    => $globalClearId,
    'effective_clear_id' => $effectiveClearId,
    'messages'           => $stmt->fetchAll(),
]);
exit;
