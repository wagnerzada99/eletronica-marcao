<!-- Modal Nova Ordem -->
<div id="nova-ordem-modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Nova Ordem de Serviço</h3>
            <span class="close" onclick="closeModal('nova-ordem-modal')">&times;</span>
        </div>
        <form id="form-nova-ordem" method="POST">
            <input type="hidden" name="acao" value="nova_ordem">
            <div class="form-group">
                <label>Título *</label>
                <input type="text" name="titulo" required>
            </div>
            <div class="form-group">
                <label>Tipo de serviço *</label>
                <select name="tipo_servico" required>
                    <option value="antena">Antena</option>
                    <option value="sinal_tv">Sinal de TV</option>
                    <option value="receptor">Receptor</option>
                    <option value="sky">Sky</option>
                    <option value="portao_eletronico">Portão eletrônico</option>
                    <option value="cameras">Câmeras de segurança</option>
                    <option value="internet_cabos">Cabo de internet</option>
                    <option value="outro">Outro</option>
                </select>
            </div>
            <div class="form-group">
                <label>Cliente *</label>
                <input type="text" name="cliente_nome" required>
            </div>
            <div class="form-group">
                <label>Telefone *</label>
                <input type="tel" name="cliente_telefone" required>
            </div>
            <div class="form-group">
                <label>Endereço *</label>
                <input type="text" name="endereco" required>
            </div>
            <div class="form-group">
                <label>Descrição *</label>
                <textarea name="descricao" rows="4" required></textarea>
            </div>
            <div class="form-actions">
                <button type="button" class="btn-secondary" onclick="closeModal('nova-ordem-modal')">Cancelar</button>
                <button type="submit" class="btn-primary">Criar Ordem</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Notificação -->
<div id="notificacao-modal" class="modal notificacao-modal">
    <div class="modal-content">
        <div class="notificacao-sucesso">
            <h3>✅ Nova Ordem Criada!</h3>
            <p>Todos os técnicos foram notificados.</p>
            <button onclick="closeModal('notificacao-modal')" class="btn-primary">OK</button>
        </div>
    </div>
</div>
