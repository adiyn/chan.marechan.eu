<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/style/style.css"/>
    <title>marechan - <?= htmlspecialchars($page_name !== '' ? $page_name : 'home') ?></title>
</head>
<body class="tui-root">
    <?php if ($showHeader): ?>
        <?php require __DIR__ . '/header.php'; ?>
    <?php endif; ?>

    <?php require $view; ?>
</body>
</html>
