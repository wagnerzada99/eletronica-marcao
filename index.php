<?php
require_once 'config.php';
$user = checkLogin($pdo);

if (!$user) {
    header('Location: login.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM ordens_servico ORDER BY criado_em DESC");
$stmt->execute();
$ordens = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ordens de Serviço - Eletrônica do Marcão</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <h1>⚡ Eletrônica do Marcão</h1>
            <div class="user-info">
                <!-- Sino de notificações -->
                <div class="notif-wrapper" id="notif-wrapper">
                    <button class="btn-bell" onclick="toggleNotificacoes()" title="Notificações">
                        🔔 <span class="notif-badge" id="notif-count" style="display:none">0</span>
                    </button>
                    <div class="notif-dropdown" id="notif-dropdown" style="display:none">
                        <div class="notif-header">
                            <strong>Notificações</strong>
                            <button onclick="marcarLidas()" class="notif-mark-btn">Marcar como lidas</button>
                        </div>
                        <div id="notif-lista"><p class="notif-empty">Nenhuma notificação.</p></div>
                    </div>
                </div>

                <?php if ($user['tipo'] == 'loja'): ?>
                <a href="funcionarios.php" class="btn-nav-back">👥 Funcionários</a>
                <a href="relatorios.php" class="btn-nav-back">📊 Relatórios</a>
                <?php endif; ?>

                <span>Olá, <?php echo htmlspecialchars($user['nome']); ?></span>
                <a href="logout.php" class="btn-logout">Sair</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <?php if ($user['tipo'] == 'loja'): ?>
        <div class="header-actions">
            <button class="btn-primary" onclick="openModal('nova-ordem-modal')">+ Nova Ordem de Serviço</button>
        </div>
        <?php endif; ?>

        <div class="filters">
            <select id="filtro-status" onchange="filtrarOrdens()">
                <option value="">Todos os Status</option>
                <option value="pendente">Pendente</option>
                <option value="em_andamento">Em Andamento</option>
                <option value="concluida">Concluída</option>
            </select>
        </div>

        <div class="ordens-grid" id="ordens-grid">
            <?php foreach ($ordens as $ordem): ?>
                <?php include 'ordem_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>

    <?php include 'modais.php'; ?>

    <script src="script.js"></script>
    <script>
        // Carrega notificações ao abrir
        carregarNotificacoes();

        // Polling de notificações a cada 15s
        setInterval(carregarNotificacoes, 15000);

        // Auto-refresh geral a cada 30s
        setInterval(() => {
            if (document.visibilityState === 'visible') location.reload();
        }, 30000);
    </script>
</body>
</html>
