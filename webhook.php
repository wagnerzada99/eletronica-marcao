<?php
// URL cadastrada na Meta: https://SEU-DOMINIO/webhook.php
require_once __DIR__ . '/config.php';      // (já inclui config_wa.php e libs após o patch)

// 1) Verificação inicial da Meta
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (($_GET['hub_mode'] ?? $_GET['hub.mode'] ?? '') === 'subscribe'
        && ($_GET['hub_verify_token'] ?? $_GET['hub.verify_token'] ?? '') === WA_VERIFY_TOKEN) {
        echo $_GET['hub_challenge'] ?? $_GET['hub.challenge'] ?? '';
    } else { http_response_code(403); }
    exit;
}

// 2) Valida assinatura
$raw = file_get_contents('php://input');
$sig = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';
if (!hash_equals('sha256=' . hash_hmac('sha256', $raw, WA_APP_SECRET), $sig)) { http_response_code(403); exit; }

// Responde 200 rápido e continua processando
http_response_code(200);
echo 'OK';
if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
ignore_user_abort(true);
set_time_limit(120);

$data = json_decode($raw, true);
foreach ($data['entry'] ?? [] as $entry) {
    foreach ($entry['changes'] ?? [] as $change) {
        $v = $change['value'] ?? [];
        $nomePerfil = $v['contacts'][0]['profile']['name'] ?? '';
        foreach ($v['messages'] ?? [] as $msg) {
            try { processarMensagem($pdo, $msg, $nomePerfil); }
            catch (Throwable $e) { error_log('webhook: ' . $e->getMessage()); }
        }
    }
}

function processarMensagem(PDO $pdo, array $msg, string $nomePerfil): void {
    // idempotência
    $ins = $pdo->prepare("INSERT IGNORE INTO wa_msgs (msg_id) VALUES (?)");
    $ins->execute([$msg['id']]);
    if (!$ins->rowCount()) return;

    $from = $msg['from'];
    $tipo = $msg['type'];

    // texto ou clique em botão
    $texto = ''; $payload = '';
    if ($tipo === 'text') $texto = trim($msg['text']['body']);
    elseif ($tipo === 'button') $payload = $msg['button']['payload'] ?? '';
    elseif ($tipo === 'interactive') $payload = $msg['interactive']['button_reply']['id'] ?? '';

    // É um funcionário?
    $func = null;
    foreach ($pdo->query("SELECT * FROM funcionarios WHERE ativo=1 AND telefone <> ''") as $f) {
        if (waMesmoNumero($f['telefone'], $from)) { $func = $f; break; }
    }
    if ($func) { tratarFuncionario($pdo, $func, $from, $texto, $payload); return; }

    // Cliente
    if ($tipo !== 'text') {
        waEnviarTexto($from, "Olá! Por enquanto consigo ler apenas mensagens de texto. Pode me contar por escrito o que está acontecendo? 🙂");
        return;
    }
    waEnviarTexto($from, atenderCliente($pdo, $from, $nomePerfil, $texto));
}

function tratarFuncionario(PDO $pdo, array $f, string $from, string $texto, string $payload): void {
    $cmd = null; $id = 0; $valorTxt = '';

    if ($payload && preg_match('/^(pegar|concluir)_(\d+)$/', $payload, $m)) { $cmd = $m[1]; $id = (int)$m[2]; }
    elseif (preg_match('/^(pegar|concluir)\s+#?(\d+)(?:\s+(.+))?$/iu', $texto, $m)) {
        $cmd = strtolower($m[1]); $id = (int)$m[2]; $valorTxt = $m[3] ?? '';
    }

    // Está respondendo o valor de uma conclusão pendente?
    if (!$cmd && $texto !== '') {
        $st = $pdo->prepare("SELECT ordem_id FROM estados_tecnico WHERE telefone=?");
        $st->execute([substr(preg_replace('/\D/', '', $from), -8)]);
        $pend = $st->fetchColumn();
        if ($pend) {
            $valor = parseValor($texto);
            if ($valor === null) { waEnviarTexto($from, "Não entendi o valor. Envie só o número, ex.: 150 ou 150,50"); return; }
            concluirComValor($pdo, $f, $from, (int)$pend, $valor);
            return;
        }
        waEnviarTexto($from, "Comandos:\n• *pegar 12* – assumir a OS 12\n• *concluir 12 150,00* – concluir a OS 12 com valor R$ 150,00\nOu use os botões da mensagem da ordem.");
        return;
    }
    if (!$cmd) return;

    if ($cmd === 'pegar') {
        $u = $pdo->prepare("UPDATE ordens_servico SET tecnico_id=?, status='em_andamento' WHERE id=? AND status='pendente'");
        $u->execute([$f['id'], $id]);
        if ($u->rowCount()) {
            waEnviarBotoes($from, "Você assumiu a OS #$id. Boa visita! Quando terminar, toque abaixo.", [['id' => "concluir_$id", 'title' => 'Concluir serviço']]);
        } else {
            waEnviarTexto($from, "A OS #$id não está mais disponível (já foi assumida ou concluída).");
        }
        return;
    }

    // concluir
    $chk = $pdo->prepare("SELECT tecnico_id, status FROM ordens_servico WHERE id=?");
    $chk->execute([$id]);
    $o = $chk->fetch(PDO::FETCH_ASSOC);
    if (!$o || $o['status'] === 'concluida') { waEnviarTexto($from, "A OS #$id já está concluída ou não existe."); return; }
    if ((int)$o['tecnico_id'] !== (int)$f['id']) { waEnviarTexto($from, "Primeiro assuma a OS #$id (envie: pegar $id)."); return; }

    if ($valorTxt !== '' && ($valor = parseValor($valorTxt)) !== null) { concluirComValor($pdo, $f, $from, $id, $valor); return; }

    $pdo->prepare("REPLACE INTO estados_tecnico (telefone, ordem_id) VALUES (?, ?)")
        ->execute([substr(preg_replace('/\D/', '', $from), -8), $id]);
    waEnviarTexto($from, "Qual foi o *valor cobrado* na OS #$id? (ex.: 150 ou 150,50)");
}

function concluirComValor(PDO $pdo, array $f, string $from, int $id, float $valor): void {
    $ok = finalizarOrdem($pdo, $id, (int)$f['id'], $valor);
    $pdo->prepare("DELETE FROM estados_tecnico WHERE telefone=?")->execute([substr(preg_replace('/\D/', '', $from), -8)]);
    waEnviarTexto($from, $ok
        ? "✅ OS #$id concluída! Valor registrado: R$ " . number_format($valor, 2, ',', '.') . ". Obrigado!"
        : "Não consegui concluir a OS #$id. Confira se ela é sua e ainda está em andamento.");
}
