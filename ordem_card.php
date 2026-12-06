<?php
$cor = '';
$icone = '';
switch($ordem['status']) {
    case 'pendente': $cor = 'orange'; $icone = '⏳'; break;
    case 'em_andamento': $cor = 'blue'; $icone = '🔧'; break;
    case 'concluida': $cor = 'green'; $icone = '✅'; break;
}
?>
<div class="ordem-card status-<?php echo $cor; ?>" data-status="<?php echo $ordem['status']; ?>">
    <div class="ordem-header">
        <h3><?php echo htmlspecialchars($ordem['titulo']); ?></h3>
        <span class="status-badge"><?php echo $icone; ?> <?php echo ucfirst($ordem['status']); ?></span>
    </div>
    <div class="ordem-info">
        <p><strong>Cliente:</strong> <?php echo htmlspecialchars($ordem['cliente_nome']); ?></p>
        <p><strong>Endereço:</strong> <?php echo htmlspecialchars($ordem['endereco']); ?></p>
        <p><strong>Telefone:</strong> <?php echo htmlspecialchars($ordem['cliente_telefone']); ?></p>
        <?php if ($ordem['valor'] !== null): ?>
        <p><strong>Valor:</strong> R$ <?php echo number_format($ordem['valor'], 2, ',', '.'); ?></p>
        <?php endif; ?>
        <p><strong>Descrição:</strong> <?php echo htmlspecialchars(substr($ordem['descricao'], 0, 100)); ?>...</p>
        <div class="ordem-meta">
            <small>Criada: <?php echo date('d/m H:i', strtotime($ordem['criado_em'])); ?><?php echo $ordem['origem'] === 'whatsapp' ? ' · via WhatsApp' : ''; ?></small>
        </div>
    </div>

    <?php if($user['tipo'] == 'tecnico' && $ordem['status'] == 'pendente'): ?>
        <button class="btn-pegar" onclick="pegarOrdem(<?php echo $ordem['id']; ?>)">Pegar Ordem</button>
    <?php elseif($user['tipo'] == 'tecnico' && $ordem['tecnico_id'] == $user['id'] && $ordem['status'] != 'concluida'): ?>
        <button class="btn-concluir" onclick="concluirOrdem(<?php echo $ordem['id']; ?>)">Concluir</button>
    <?php endif; ?>
</div>
