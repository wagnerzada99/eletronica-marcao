<?php
require_once 'config.php';
$user = checkLogin($pdo);
if (!$user) { header('Location: login.php'); exit; }
if ($user['tipo'] != 'loja') { header('Location: index.php'); exit; }

$periodos = [
    'diario' => 'Diário (hoje)', 'semanal' => 'Semanal (7 dias)', 'quinzenal' => 'Quinzenal (15 dias)',
    'mensal' => 'Mensal (30 dias)', 'trimestral' => 'Trimestral (90 dias)', 'semestral' => 'Semestral (180 dias)',
    'anual' => 'Anual (365 dias)', 'anos' => 'Múltiplos anos', 'custom' => 'Datas personalizadas',
];
$dias = ['diario' => 0, 'semanal' => 6, 'quinzenal' => 14, 'mensal' => 29, 'trimestral' => 89, 'semestral' => 179, 'anual' => 364];

$p = $_GET['periodo'] ?? 'mensal';
if (!isset($periodos[$p])) $p = 'mensal';
$hoje = date('Y-m-d');

if (isset($dias[$p])) {
    $ini = date('Y-m-d', strtotime("-{$dias[$p]} days")); $fim = $hoje;
} elseif ($p === 'anos') {
    $a1 = (int)($_GET['ano_ini'] ?? date('Y') - 1); $a2 = (int)($_GET['ano_fim'] ?? date('Y'));
    if ($a1 > $a2) [$a1, $a2] = [$a2, $a1];
    $ini = "$a1-01-01"; $fim = "$a2-12-31";
} else {
    $ini = $_GET['ini'] ?? date('Y-m-01'); $fim = $_GET['fim'] ?? $hoje;
}
$de = "$ini 00:00:00"; $ate = "$fim 23:59:59";

// ── Limpar histórico: apaga SOMENTE ordens já concluídas ──────────────
$aviso = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'limpar_historico') {
    if (mb_strtoupper(trim($_POST['confirmacao'] ?? '')) !== 'LIMPAR') {
        $aviso = 'erro';
    } else {
        $escopo = $_POST['escopo'] ?? 'periodo';
        if ($escopo === 'tudo') {            // todas as ordens, qualquer status
            $filtro = '1=1'; $par = [];
        } elseif ($escopo === 'todas') {     // todas as concluídas
            $filtro = "status='concluida'"; $par = [];
        } else {                             // concluídas do período mostrado
            $filtro = "status='concluida' AND COALESCE(concluida_em, criado_em) BETWEEN ? AND ?"; $par = [$de, $ate];
        }
        $pdo->prepare("DELETE FROM notificacoes WHERE ordem_id IN (SELECT id FROM ordens_servico WHERE $filtro)")->execute($par);
        $del = $pdo->prepare("DELETE FROM ordens_servico WHERE $filtro");
        $del->execute($par);
        if ($escopo === 'tudo') $pdo->exec("DELETE FROM notificacoes"); // limpa também as notificações
        $volta = array_diff_key($_GET, ['msg' => 1, 'n' => 1]) + ['msg' => 'limpo', 'n' => $del->rowCount()];
        header('Location: relatorios.php?' . http_build_query($volta));
        exit;
    }
}
$totalConcluidas = (int)$pdo->query("SELECT COUNT(*) FROM ordens_servico WHERE status='concluida'")->fetchColumn();
$totalOrdens = (int)$pdo->query("SELECT COUNT(*) FROM ordens_servico")->fetchColumn();

// Abertas no período
$q = $pdo->prepare("SELECT status, COUNT(*) n FROM ordens_servico WHERE criado_em BETWEEN ? AND ? GROUP BY status");
$q->execute([$de, $ate]);
$porStatus = array_column($q->fetchAll(PDO::FETCH_ASSOC), 'n', 'status');
$totalAbertas = array_sum($porStatus);

// Financeiro: considera a data de conclusão
$q = $pdo->prepare("SELECT COUNT(*) n, COALESCE(SUM(valor),0) total FROM ordens_servico WHERE status='concluida' AND concluida_em BETWEEN ? AND ?");
$q->execute([$de, $ate]);
$fin = $q->fetch(PDO::FETCH_ASSOC);
$ticket = $fin['n'] ? $fin['total'] / $fin['n'] : 0;

$q = $pdo->prepare("SELECT COALESCE(tipo_servico,'outro') tipo, COUNT(*) n, COALESCE(SUM(valor),0) total
                    FROM ordens_servico WHERE criado_em BETWEEN ? AND ? GROUP BY tipo ORDER BY n DESC");
$q->execute([$de, $ate]);
$porTipo = $q->fetchAll(PDO::FETCH_ASSOC);

$q = $pdo->prepare("SELECT COALESCE(f.nome,'(sem técnico)') nome, COUNT(*) n, COALESCE(SUM(o.valor),0) total
                    FROM ordens_servico o LEFT JOIN funcionarios f ON f.id=o.tecnico_id
                    WHERE o.status='concluida' AND o.concluida_em BETWEEN ? AND ? GROUP BY nome ORDER BY total DESC");
$q->execute([$de, $ate]);
$porTec = $q->fetchAll(PDO::FETCH_ASSOC);

$q = $pdo->prepare("SELECT o.*, f.nome tecnico FROM ordens_servico o LEFT JOIN funcionarios f ON f.id=o.tecnico_id
                    WHERE o.criado_em BETWEEN ? AND ? ORDER BY o.criado_em DESC");
$q->execute([$de, $ate]);
$lista = $q->fetchAll(PDO::FETCH_ASSOC);

if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=relatorio_{$ini}_{$fim}.csv");
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['OS', 'Criada', 'Concluída', 'Status', 'Serviço', 'Cliente', 'Endereço', 'Técnico', 'Valor', 'Origem'], ';');
    foreach ($lista as $r) fputcsv($o, [$r['id'], $r['criado_em'], $r['concluida_em'], $r['status'], $r['tipo_servico'],
        $r['cliente_nome'], $r['endereco'], $r['tecnico'], number_format((float)$r['valor'], 2, ',', ''), $r['origem']], ';');
    exit;
}
$brl = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');
?>
<!DOCTYPE html>
<html lang="pt-BR"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Relatórios - <?= LOJA_NOME ?></title>
<link rel="stylesheet" href="style.css">
<style>
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin:16px 0}
.kpi{background:#fff;border-radius:10px;padding:16px;box-shadow:0 1px 4px #0002}
.kpi small{color:#777}.kpi strong{display:block;font-size:1.5rem;margin-top:4px}
.rel-form{display:flex;flex-wrap:wrap;gap:10px;align-items:end;margin-bottom:10px}
.rel-form label{font-size:.8rem;color:#666;display:block}
.alert-temp{transition:opacity .6s ease,max-height .6s ease,margin .6s ease,padding .6s ease;max-height:120px;overflow:hidden}
.alert-temp.some{opacity:0;max-height:0;margin:0;padding-top:0;padding-bottom:0}
@media print{.navbar,.rel-form,.no-print{display:none}}
</style></head><body>
<nav class="navbar"><div class="nav-container"><h1>⚡ <?= LOJA_NOME ?></h1>
<div class="user-info"><a href="index.php" class="btn-nav-back">← Ordens</a><a href="logout.php" class="btn-logout">Sair</a></div></div></nav>

<div class="container">
<div class="page-title-bar"><h2>📊 Relatórios</h2></div>

<form class="rel-form" method="GET">
  <div><label>Período</label>
    <select name="periodo" onchange="this.form.submit()">
      <?php foreach ($periodos as $k => $v): ?><option value="<?= $k ?>" <?= $k === $p ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
    </select></div>
  <?php if ($p === 'anos'): ?>
    <div><label>Ano inicial</label><input type="number" name="ano_ini" value="<?= (int)substr($ini, 0, 4) ?>" min="2000" max="2100"></div>
    <div><label>Ano final</label><input type="number" name="ano_fim" value="<?= (int)substr($fim, 0, 4) ?>" min="2000" max="2100"></div>
  <?php elseif ($p === 'custom'): ?>
    <div><label>De</label><input type="date" name="ini" value="<?= htmlspecialchars($ini) ?>"></div>
    <div><label>Até</label><input type="date" name="fim" value="<?= htmlspecialchars($fim) ?>"></div>
  <?php endif; ?>
  <button class="btn-primary" type="submit">Gerar</button>
  <a class="btn-secondary no-print" href="?<?= http_build_query($_GET + ['periodo' => $p]) ?>&csv=1">⬇ Excel/CSV</a>
  <button class="btn-secondary" type="button" onclick="window.print()">🖨 Imprimir / PDF</button>
  <button class="btn-danger btn-sm no-print" type="button" style="padding:.7rem 1rem;font-size:.9rem" onclick="openModal('modal-limpar')">🗑 Limpar histórico</button>
</form>
<?php if (($_GET['msg'] ?? '') === 'limpo'): ?>
  <div class="alert alert-success alert-temp"><?= (int)($_GET['n'] ?? 0) ?> ordem(ns) de serviço removida(s).</div>
<?php endif; ?>
<?php if ($aviso === 'erro'): ?>
  <div class="alert alert-error alert-temp">Para limpar, digite a palavra <strong>limpar</strong> no campo de confirmação.</div>
<?php endif; ?>
<p><strong>Período:</strong> <?= date('d/m/Y', strtotime($ini)) ?> a <?= date('d/m/Y', strtotime($fim)) ?></p>

<div class="cards">
  <div class="kpi"><small>OS abertas</small><strong><?= $totalAbertas ?></strong></div>
  <div class="kpi"><small>Pendentes</small><strong><?= $porStatus['pendente'] ?? 0 ?></strong></div>
  <div class="kpi"><small>Em andamento</small><strong><?= $porStatus['em_andamento'] ?? 0 ?></strong></div>
  <div class="kpi"><small>Concluídas (no período)</small><strong><?= $fin['n'] ?></strong></div>
  <div class="kpi"><small>Faturamento</small><strong><?= $brl($fin['total']) ?></strong></div>
  <div class="kpi"><small>Ticket médio</small><strong><?= $brl($ticket) ?></strong></div>
</div>

<h3>Por tipo de serviço</h3>
<div class="table-wrapper"><table class="func-table"><thead><tr><th>Serviço</th><th>Qtde</th><th>Faturado</th></tr></thead><tbody>
<?php foreach ($porTipo as $r): ?><tr><td><?= htmlspecialchars(nomeServico($r['tipo'])) ?></td><td><?= $r['n'] ?></td><td><?= $brl($r['total']) ?></td></tr><?php endforeach; ?>
<?php if (!$porTipo): ?><tr><td colspan="3">Sem dados.</td></tr><?php endif; ?></tbody></table></div>

<h3 style="margin-top:20px">Por técnico</h3>
<div class="table-wrapper"><table class="func-table"><thead><tr><th>Técnico</th><th>Concluídas</th><th>Faturado</th></tr></thead><tbody>
<?php foreach ($porTec as $r): ?><tr><td><?= htmlspecialchars($r['nome']) ?></td><td><?= $r['n'] ?></td><td><?= $brl($r['total']) ?></td></tr><?php endforeach; ?>
<?php if (!$porTec): ?><tr><td colspan="3">Sem dados.</td></tr><?php endif; ?></tbody></table></div>

<h3 style="margin-top:20px">Ordens do período</h3>
<div class="table-wrapper"><table class="func-table"><thead><tr><th>OS</th><th>Data</th><th>Serviço</th><th>Cliente</th><th>Técnico</th><th>Status</th><th>Valor</th></tr></thead><tbody>
<?php foreach ($lista as $r): ?><tr>
<td>#<?= $r['id'] ?></td><td><?= date('d/m/Y', strtotime($r['criado_em'])) ?></td>
<td><?= htmlspecialchars(nomeServico((string)$r['tipo_servico'])) ?></td><td><?= htmlspecialchars($r['cliente_nome']) ?></td>
<td><?= htmlspecialchars($r['tecnico'] ?? '—') ?></td><td><?= $r['status'] ?></td><td><?= $r['valor'] !== null ? $brl($r['valor']) : '—' ?></td></tr><?php endforeach; ?>
<?php if (!$lista): ?><tr><td colspan="7">Sem ordens neste período.</td></tr><?php endif; ?></tbody></table></div>
</div><!-- Modal Limpar histórico -->
<div id="modal-limpar" class="modal">
  <div class="modal-content">
    <div class="modal-header"><h3>Limpar histórico</h3><span class="close" onclick="closeModal('modal-limpar')">&times;</span></div>
    <form method="POST" action="?<?= htmlspecialchars(http_build_query($_GET)) ?>">
      <input type="hidden" name="acao" value="limpar_historico">
      <div class="alert alert-error">Isso apaga <strong>definitivamente</strong> as ordens de serviço escolhidas abaixo, e o faturamento delas deixa de aparecer nos relatórios. Baixe o CSV antes se quiser guardar uma cópia.</div>
      <div class="form-group">
        <label style="font-weight:500"><input type="radio" name="escopo" value="periodo" checked style="width:auto"> Só as concluídas do período mostrado (<?= (int)$fin['n'] ?>)</label>
        <label style="font-weight:500"><input type="radio" name="escopo" value="todas" style="width:auto"> Todas as concluídas, de todos os períodos (<?= $totalConcluidas ?>)</label>
        <label style="font-weight:500;color:#98233a"><input type="radio" name="escopo" value="tudo" style="width:auto"> <strong>Tudo:</strong> todas as ordens de serviço, inclusive pendentes e em andamento, e as notificações (<?= $totalOrdens ?>)</label>
      </div>
      <div class="form-group">
        <label>Digite <strong>limpar</strong> para confirmar</label>
        <input type="text" name="confirmacao" autocomplete="off" required>
      </div>
      <div class="form-actions">
        <button type="button" class="btn-secondary" onclick="closeModal('modal-limpar')">Cancelar</button>
        <button type="submit" class="btn-primary">Apagar histórico</button>
      </div>
    </form>
  </div>
</div>
<script src="script.js"></script>
<script>
// Mensagens de aviso somem sozinhas após 5 segundos
document.querySelectorAll('.alert-temp').forEach(el => setTimeout(() => el.classList.add('some'), 5000));
// Tira ?msg=...&n=... da URL para a mensagem não voltar ao atualizar a página
if (location.search.includes('msg=')) {
    const u = new URL(location.href);
    u.searchParams.delete('msg'); u.searchParams.delete('n');
    history.replaceState(null, '', u.pathname + (u.search || ''));
}
</script>
</body></html>
