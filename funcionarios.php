<?php
require_once 'config.php';
$user = checkLogin($pdo);

if (!$user) {
    header('Location: login.php');
    exit;
}

// Somente admin/loja pode cadastrar funcionários
if ($user['tipo'] != 'loja') {
    header('Location: index.php');
    exit;
}

$sucesso = '';
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = trim($_POST['senha'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $tipo = $_POST['tipo'] ?? 'tecnico';

    if (empty($nome) || empty($email) || empty($senha)) {
        $erro = 'Preencha todos os campos obrigatórios.';
    } else {
        // Verifica se e-mail já existe
        $check = $pdo->prepare("SELECT id FROM funcionarios WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $erro = 'Este e-mail já está cadastrado.';
        } else {
            $hash = password_hash($senha, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO funcionarios (nome, email, senha, telefone, tipo, ativo) VALUES (?, ?, ?, ?, ?, 1)");
            $stmt->execute([$nome, $email, $hash, $telefone, $tipo]);
            $sucesso = "Funcionário \"$nome\" cadastrado com sucesso!";
        }
    }
}

// Lista todos os funcionários
$funcionarios = $pdo->query("SELECT id, nome, email, telefone, tipo, ativo, criado_em FROM funcionarios ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Funcionários - Eletrônica do Marcão</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <div class="nav-container">
        <h1>⚡ Eletrônica do Marcão</h1>
        <div class="user-info">
            <a href="index.php" class="btn-nav-back">← Ordens</a>
            <span>Olá, <?php echo htmlspecialchars($user['nome']); ?></span>
            <a href="logout.php" class="btn-logout">Sair</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="page-title-bar">
        <h2>👥 Gestão de Funcionários</h2>
        <button class="btn-primary" onclick="openModal('modal-novo-func')">+ Novo Funcionário</button>
    </div>

    <?php if ($sucesso): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($sucesso); ?></div>
    <?php endif; ?>
    <?php if ($erro): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($erro); ?></div>
    <?php endif; ?>

    <div class="table-wrapper">
        <table class="func-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nome</th>
                    <th>E-mail</th>
                    <th>Telefone</th>
                    <th>Tipo</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($funcionarios as $f): ?>
                <tr class="<?php echo $f['ativo'] ? '' : 'row-inactive'; ?>">
                    <td><?php echo $f['id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($f['nome']); ?></strong></td>
                    <td><?php echo htmlspecialchars($f['email']); ?></td>
                    <td><?php echo htmlspecialchars($f['telefone'] ?: '—'); ?></td>
                    <td>
                        <span class="badge badge-<?php echo $f['tipo']; ?>">
                            <?php echo $f['tipo'] === 'loja' ? '🏪 Loja' : '🔧 Técnico'; ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge <?php echo $f['ativo'] ? 'badge-ativo' : 'badge-inativo'; ?>">
                            <?php echo $f['ativo'] ? 'Ativo' : 'Inativo'; ?>
                        </span>
                    </td>
                    <td class="td-actions">
                        <button class="btn-sm btn-edit"
                            onclick="abrirEditar(<?php echo $f['id']; ?>, '<?php echo addslashes($f['nome']); ?>', '<?php echo addslashes($f['email']); ?>', '<?php echo addslashes($f['telefone']); ?>', '<?php echo $f['tipo']; ?>', <?php echo $f['ativo']; ?>)">
                            Editar
                        </button>
                        <form method="POST" action="acoes.php" style="display:inline" onsubmit="return confirm('Tem certeza?')">
                            <input type="hidden" name="acao" value="toggle_funcionario">
                            <input type="hidden" name="func_id" value="<?php echo $f['id']; ?>">
                            <input type="hidden" name="ativo" value="<?php echo $f['ativo'] ? 0 : 1; ?>">
                            <button type="submit" class="btn-sm <?php echo $f['ativo'] ? 'btn-danger' : 'btn-success'; ?>">
                                <?php echo $f['ativo'] ? 'Desativar' : 'Ativar'; ?>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($funcionarios)): ?>
                <tr><td colspan="7" style="text-align:center; padding: 2rem; color: #888;">Nenhum funcionário cadastrado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Novo Funcionário -->
<div id="modal-novo-func" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Novo Funcionário</h3>
            <span class="close" onclick="closeModal('modal-novo-func')">&times;</span>
        </div>
        <form method="POST">
            <div class="form-group">
                <label>Nome completo *</label>
                <input type="text" name="nome" required placeholder="Ex: João da Silva">
            </div>
            <div class="form-group">
                <label>E-mail *</label>
                <input type="email" name="email" required placeholder="joao@email.com">
            </div>
            <div class="form-group">
                <label>Senha *</label>
                <input type="password" name="senha" required placeholder="Mínimo 6 caracteres" minlength="6">
            </div>
            <div class="form-group">
                <label>Telefone</label>
                <input type="tel" name="telefone" placeholder="(xx) xxxxx-xxxx">
            </div>
            <div class="form-group">
                <label>Tipo de acesso *</label>
                <select name="tipo">
                    <option value="tecnico">🔧 Técnico de Campo</option>
                    <option value="loja">🏪 Loja / Admin</option>
                </select>
            </div>
            <div class="form-actions">
                <button type="button" class="btn-secondary" onclick="closeModal('modal-novo-func')">Cancelar</button>
                <button type="submit" class="btn-primary">Cadastrar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar Funcionário -->
<div id="modal-editar-func" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Editar Funcionário</h3>
            <span class="close" onclick="closeModal('modal-editar-func')">&times;</span>
        </div>
        <form method="POST" action="acoes.php">
            <input type="hidden" name="acao" value="editar_funcionario">
            <input type="hidden" name="func_id" id="edit-func-id">
            <div class="form-group">
                <label>Nome completo *</label>
                <input type="text" name="nome" id="edit-nome" required>
            </div>
            <div class="form-group">
                <label>E-mail *</label>
                <input type="email" name="email" id="edit-email" required>
            </div>
            <div class="form-group">
                <label>Nova senha <small>(deixe em branco para manter)</small></label>
                <input type="password" name="senha" placeholder="Nova senha (opcional)">
            </div>
            <div class="form-group">
                <label>Telefone</label>
                <input type="tel" name="telefone" id="edit-telefone">
            </div>
            <div class="form-group">
                <label>Tipo de acesso *</label>
                <select name="tipo" id="edit-tipo">
                    <option value="tecnico">🔧 Técnico de Campo</option>
                    <option value="loja">🏪 Loja / Admin</option>
                </select>
            </div>
            <div class="form-actions">
                <button type="button" class="btn-secondary" onclick="closeModal('modal-editar-func')">Cancelar</button>
                <button type="submit" class="btn-primary">Salvar alterações</button>
            </div>
        </form>
    </div>
</div>

<script src="script.js"></script>
<script>
function abrirEditar(id, nome, email, telefone, tipo, ativo) {
    document.getElementById('edit-func-id').value = id;
    document.getElementById('edit-nome').value = nome;
    document.getElementById('edit-email').value = email;
    document.getElementById('edit-telefone').value = telefone;
    document.getElementById('edit-tipo').value = tipo;
    openModal('modal-editar-func');
}
</script>
</body>
</html>
