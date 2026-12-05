<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

$page = $_GET['page'] ?? 'board';

if (empty($_SESSION['logged_in']) || isset($_GET['logout'])) {
    $page = 'auth';
}

match ($page) {
    'auth'   => require __DIR__ . '/../src/controllers/auth.php',
    'admin'  => require __DIR__ . '/../src/controllers/admin.php',
    'export' => require __DIR__ . '/../src/controllers/export.php',
    'api'    => require __DIR__ . '/../src/controllers/api.php',
    'board'  => require __DIR__ . '/../src/controllers/board.php',
    default  => (static function (): void {
        http_response_code(404);
        require __DIR__ . '/../src/error/404.php';
        exit;
    })(),
};

if ($view !== null) {
    require __DIR__ . '/../src/views/layout.php';
}
