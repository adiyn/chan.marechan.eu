<?php
declare(strict_types=1);

$currentUser = $_SESSION['user'] ?? 'Anon';
if (if (($_SESSION['usertype'] ?? 'anon') === 'anon')) {
    http_response_code(403);
    exit('Not logged in.');
}

$stmt = $pdo->prepare('SELECT `date`, `message` FROM `messages` WHERE `user` = :user ORDER BY `date` ASC');
$stmt->execute(['user' => $currentUser]);
$userMessages = $stmt->fetchAll();

$lines = [
    '=== GDPR EXPORT (chan.marechan.eu) ===',
    'User : ' . $currentUser,
    'Date : ' . date('Y-m-d H:i:s'),
    '',
];
foreach ($userMessages as $m) {
    $lines[] = "[{$m['date']}] {$m['message']}";
}

header('Content-Type: text/plain; charset=UTF-8');
header('Content-Disposition: attachment; filename="marechan-export.txt"');
echo implode("\r\n", $lines);
exit;
