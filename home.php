<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eletrônica do Marcão</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
</head>
<body class="home-body">

    <div class="home-bg-shapes">
        <div class="shape shape-1"></div>
        <div class="shape shape-2"></div>
        <div class="shape shape-3"></div>
    </div>

    <nav class="home-nav">
        <div class="home-nav-inner">
            <div class="home-logo">
                <span class="logo-icon">⚡</span>
                <span class="logo-text">Eletrônica do <strong>Marcão</strong></span>
            </div>
            <a href="login.php" class="btn-nav-login">Acessar o Sistema</a>
        </div>
    </nav>

    <main class="home-main">
        <div class="home-hero">
            <div class="hero-tag">Sistema de Gestão</div>
            <h1 class="hero-title">
                Ordens de Serviço<br>
                <span class="hero-title-accent">sob controle.</span>
            </h1>
            <p class="hero-desc">
                Gerencie chamados, acompanhe técnicos em campo e mantenha sua equipe sincronizada em tempo real.
            </p>
            <div class="hero-actions">
                <a href="login.php" class="btn-hero-primary">Acessar o Sistema</a>
                <a href="#sobre" class="btn-hero-secondary">Saiba mais ↓</a>
            </div>
        </div>

        <div class="home-cards" id="sobre">
            <div class="feature-card">
                <div class="fc-icon">📋</div>
                <h3>Ordens de Serviço</h3>
                <p>Crie, acompanhe e conclua ordens de serviço de forma simples e rápida.</p>
            </div>
            <div class="feature-card">
                <div class="fc-icon">🔔</div>
                <h3>Notificações em Tempo Real</h3>
                <p>Toda nova ordem notifica automaticamente todos os técnicos disponíveis.</p>
            </div>
            <div class="feature-card">
                <div class="fc-icon">👥</div>
                <h3>Gestão de Equipe</h3>
                <p>Cadastre funcionários, defina funções e controle acessos com facilidade.</p>
            </div>
        </div>
    </main>

    <footer class="home-footer">
        <p>© <?php echo date('Y'); ?> Eletrônica do Marcão &mdash; Todos os direitos reservados.</p>
    </footer>

</body>
</html>
