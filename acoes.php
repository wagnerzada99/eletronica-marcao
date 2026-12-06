<?php
require_once 'config.php';
header('Content-Type: application/json');

$user = checkLogin($pdo);
if (!$user) {
    echo json_encode(['erro' => 'Não autorizado']);
    exit;
}

$acao = $_POST['acao'] ?? $_GET['acao'] ?? '';

switch ($acao) {

    // ── Ordens de Serviço ──────────────────────────────────
    case 'nova_ordem':
        $nova_id = criarOrdem($pdo, [
            'titulo'           => trim($_POST['titulo'] ?? ''),
            'cliente_nome'     => trim($_POST['cliente_nome'] ?? ''),
            'cliente_telefone' => trim($_POST['cliente_telefone'] ?? ''),
            'endereco'         => trim($_POST['endereco'] ?? ''),
            'descricao'        => trim($_POST['descricao'] ?? ''),
            'tipo_servico'     => $_POST['tipo_servico'] ?? 'outro',
            'origem'           => 'site',
            'criado_por'       => $user['id'],
            'criado_por_nome'  => $user['nome'],
        ]);
        echo json_encode(['sucesso' => true, 'nova_ordem' => true]);
        break;

    case 'pegar_ordem':
        $ordem_id = (int) ($_POST['ordem_id'] ?? 0);
        $stmt = $pdo->prepare(
            "UPDATE ordens_servico SET tecnico_id = ?, status = 'em_andamento'
             WHERE id = ? AND status = 'pendente'"
        );
        $stmt->execute([$user['id'], $ordem_id]);
        echo json_encode(['sucesso' => true]);
        break;

    case 'concluir_ordem':
        $ordem_id = (int) ($_POST['ordem_id'] ?? 0);
        $valor    = parseValor((string)($_POST['valor'] ?? ''));
        if ($valor === null) { echo json_encode(['erro' => 'Informe o valor']); break; }
        $ok = finalizarOrdem($pdo, $ordem_id, $user['id'], $valor, $user['tipo'] == 'loja');
        echo json_encode(['sucesso' => $ok]);
        break;

    // ── Funcionários ──────────────────────────────────────
    case 'editar_funcionario':
        if ($user['tipo'] != 'loja') {
            echo json_encode(['erro' => 'Sem permissão']);
            exit;
        }
        $func_id  = (int) ($_POST['func_id'] ?? 0);
        $nome     = trim($_POST['nome'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $telefone = trim($_POST['telefone'] ?? '');
        $tipo     = $_POST['tipo'] ?? 'tecnico';
        $senha    = $_POST['senha'] ?? '';

        if ($senha !== '') {
            $hash = password_hash($senha, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE funcionarios SET nome=?, email=?, senha=?, telefone=?, tipo=? WHERE id=?");
            $stmt->execute([$nome, $email, $hash, $telefone, $tipo, $func_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE funcionarios SET nome=?, email=?, telefone=?, tipo=? WHERE id=?");
            $stmt->execute([$nome, $email, $telefone, $tipo, $func_id]);
        }

        header('Location: funcionarios.php?msg=editado');
        exit;

    case 'toggle_funcionario':
        if ($user['tipo'] != 'loja') {
            echo json_encode(['erro' => 'Sem permissão']);
            exit;
        }
        $func_id = (int) ($_POST['func_id'] ?? 0);
        $ativo   = (int) ($_POST['ativo'] ?? 0);
        $stmt    = $pdo->prepare("UPDATE funcionarios SET ativo=? WHERE id=?");
        $stmt->execute([$ativo, $func_id]);
        header('Location: funcionarios.php');
        exit;

    // ── Notificações ──────────────────────────────────────
    case 'buscar_notificacoes':
        $stmt = $pdo->prepare(
            "SELECT id, mensagem, lida, criado_em FROM notificacoes
             WHERE funcionario_id = ? ORDER BY criado_em DESC LIMIT 20"
        );
        $stmt->execute([$user['id']]);
        $notifs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $nao_lidas = array_filter($notifs, fn($n) => !$n['lida']);
        echo json_encode(['notificacoes' => $notifs, 'nao_lidas' => count($nao_lidas)]);
        break;

    case 'marcar_notificacoes_lidas':
        $stmt = $pdo->prepare("UPDATE notificacoes SET lida = 1 WHERE funcionario_id = ?");
        $stmt->execute([$user['id']]);
        echo json_encode(['sucesso' => true]);
        break;

    default:
        echo json_encode(['erro' => 'Ação inválida']);
}
?>
