<?php
session_start();

$host     = 'localhost';
$dbname   = 'ordens_servico';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro na conexão: " . $e->getMessage());
}

// ─────────────────────────────────────────────
// Login permanente via cookie (token no banco)
// ─────────────────────────────────────────────

function checkLogin($pdo) {
    // 1) Sessão ativa
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT * FROM funcionarios WHERE id = ? AND ativo = 1");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) return $user;
    }

    // 2) Cookie de "lembre-me"
    if (isset($_COOKIE['auth_token'])) {
        $token = $_COOKIE['auth_token'];
        $stmt  = $pdo->prepare(
            "SELECT f.* FROM funcionarios f
             JOIN auth_tokens t ON t.funcionario_id = f.id
             WHERE t.token = ? AND t.expira_em > NOW() AND f.ativo = 1"
        );
        $stmt->execute([$token]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            renovarToken($pdo, $token, $user['id']);
            return $user;
        }
        setcookie('auth_token', '', time() - 3600, '/', '', false, true);
    }

    return false;
}

function criarToken($pdo, $funcionario_id) {
    $token  = bin2hex(random_bytes(32));
    $expira = date('Y-m-d H:i:s', strtotime('+1 year'));
    $stmt   = $pdo->prepare("INSERT INTO auth_tokens (token, funcionario_id, expira_em) VALUES (?, ?, ?)");
    $stmt->execute([$token, $funcionario_id, $expira]);
    setcookie('auth_token', $token, time() + 365 * 24 * 3600, '/', '', false, true);
}

function renovarToken($pdo, $token, $funcionario_id) {
    $expira = date('Y-m-d H:i:s', strtotime('+1 year'));
    $stmt   = $pdo->prepare("UPDATE auth_tokens SET expira_em = ? WHERE token = ? AND funcionario_id = ?");
    $stmt->execute([$expira, $token, $funcionario_id]);
    setcookie('auth_token', $token, time() + 365 * 24 * 3600, '/', '', false, true);
}

function removerToken($pdo) {
    if (isset($_COOKIE['auth_token'])) {
        $stmt = $pdo->prepare("DELETE FROM auth_tokens WHERE token = ?");
        $stmt->execute([$_COOKIE['auth_token']]);
        setcookie('auth_token', '', time() - 3600, '/', '', false, true);
    }
}

function criarNotificacaoOrdem($pdo, $ordem_id, $titulo_ordem, $criado_por_nome) {
    $todos    = $pdo->query("SELECT id FROM funcionarios WHERE ativo = 1")->fetchAll(PDO::FETCH_COLUMN);
    $mensagem = "Nova OS por {$criado_por_nome}: \"{$titulo_ordem}\"";
    $stmt     = $pdo->prepare("INSERT INTO notificacoes (funcionario_id, ordem_id, mensagem) VALUES (?, ?, ?)");
    foreach ($todos as $fid) {
        $stmt->execute([$fid, $ordem_id, $mensagem]);
    }
}

require_once __DIR__ . '/config_wa.php';
require_once __DIR__ . '/lib/ordens.php';
?>
