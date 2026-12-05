<?php
declare(strict_types=1);

$page_name = 'AUTH';
$error = null;

if (isset($_GET['logout'])) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
    header('Location: index.php?page=auth');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['join_anon'])) {
        $_SESSION['logged_in'] = true;
        $_SESSION['user_id'] = null;
        $_SESSION['user'] = 'Anon';
        $_SESSION['is_admin'] = false;
        header('Location: index.php');
        exit;
    }

    if (isset($_POST['login'])) {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($violation = ContentFilter::check($username)) {
            $error = 'Username not allowed.';
        } elseif ($username !== '' && $password !== '') {
            $stmt = $pdo->prepare('SELECT `id`, `username`, `password_hash`, `role` FROM `users` WHERE `username` = :username LIMIT 1');
            $stmt->execute(['username' => $username]);
            $userData = $stmt->fetch();

            if (isset($_POST['join_anon'])) {
    		$_SESSION['logged_in'] = true;
    		$_SESSION['user'] = 'Anon';
    		$_SESSION['usertype'] = 'anon';
	    	$_SESSION['is_admin'] = false;
    		header('Location: index.php');
    		exit;
	    }

	    if ($userData && password_verify($password, $userData['password_hash'])) {
    		$role = ($userData['role'] === 'admin') ? 'admin' : 'user';
    		$_SESSION['logged_in'] = true;
    		$_SESSION['user'] = $userData['username'];
    		$_SESSION['usertype'] = $role;
    		$_SESSION['is_admin'] = ($role === 'admin');
    		header('Location: index.php');
    		exit;
	    }

            $error = 'Invalid credentials';
        }
    }
}

$view = __DIR__ . '/../views/auth.php';
