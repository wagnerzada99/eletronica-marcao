// Funções dos modais
function openModal(modalId) {
    document.getElementById(modalId).style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Fechar modal clicando fora
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        closeModal(event.target.id);
    }
}

// Nova ordem
document.getElementById('form-nova-ordem')?.addEventListener('submit', function(e) {
    e.preventDefault();

    const formData = new FormData(this);
    formData.append('acao', 'nova_ordem');

    fetch('acoes.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.sucesso && data.nova_ordem) {
            closeModal('nova-ordem-modal');
            openModal('notificacao-modal');
            setTimeout(() => location.reload(), 2000);
        }
    });
});

// Pegar ordem
function pegarOrdem(ordemId) {
    if (!confirm('Deseja pegar esta ordem?')) return;

    fetch('acoes.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `acao=pegar_ordem&ordem_id=${ordemId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.sucesso) location.reload();
    });
}

// Concluir ordem (pede o valor do conserto)
function concluirOrdem(ordemId) {
    const valor = prompt('Valor cobrado pelo conserto (R$):');
    if (valor === null || valor.trim() === '') return;

    fetch('acoes.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `acao=concluir_ordem&ordem_id=${ordemId}&valor=${encodeURIComponent(valor)}`
    })
    .then(r => r.json())
    .then(d => d.sucesso ? location.reload() : alert(d.erro || 'Não foi possível concluir.'));
}

// Filtrar ordens
function filtrarOrdens() {
    const filtro = document.getElementById('filtro-status').value;
    const cards = document.querySelectorAll('.ordem-card');

    cards.forEach(card => {
        if (!filtro || card.dataset.status === filtro) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

// ── Notificações ──────────────────────────────────────────

function carregarNotificacoes() {
    fetch('acoes.php?acao=buscar_notificacoes')
        .then(r => r.json())
        .then(data => {
            const badge = document.getElementById('notif-count');
            const lista = document.getElementById('notif-lista');
            if (!badge || !lista) return;

            const count = data.nao_lidas || 0;
            badge.textContent = count;
            badge.style.display = count > 0 ? 'inline' : 'none';

            if (!data.notificacoes || data.notificacoes.length === 0) {
                lista.innerHTML = '<p class="notif-empty">Nenhuma notificação.</p>';
                return;
            }

            lista.innerHTML = data.notificacoes.map(n => `
                <div class="notif-item ${n.lida == '0' ? 'nao-lida' : ''}">
                    <div>${escapeHtml(n.mensagem)}</div>
                    <div class="notif-time">${formatarData(n.criado_em)}</div>
                </div>
            `).join('');
        })
        .catch(() => {});
}

function toggleNotificacoes() {
    const dd = document.getElementById('notif-dropdown');
    if (!dd) return;
    const aberto = dd.style.display === 'block';
    dd.style.display = aberto ? 'none' : 'block';
    if (!aberto) carregarNotificacoes();
}

function marcarLidas() {
    fetch('acoes.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'acao=marcar_notificacoes_lidas'
    }).then(() => carregarNotificacoes());
}

// Fecha o dropdown ao clicar fora
document.addEventListener('click', function(e) {
    const wrapper = document.getElementById('notif-wrapper');
    if (wrapper && !wrapper.contains(e.target)) {
        const dd = document.getElementById('notif-dropdown');
        if (dd) dd.style.display = 'none';
    }
});

function escapeHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function formatarData(str) {
    if (!str) return '';
    const d = new Date(str.replace(' ', 'T'));
    return d.toLocaleString('pt-BR', { day:'2-digit', month:'2-digit', hour:'2-digit', minute:'2-digit' });
}
