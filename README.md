# Eletrônica do Marcão - OS + WhatsApp + IA

Pasta completa, com as alterações já aplicadas. IMPORTANTE: o arquivo style.css NÃO está aqui
(não veio nos dados enviados); mantenha o seu style.css atual na mesma pasta.

## Passo a passo
1. Envie esta pasta para o servidor (junto com o seu style.css).
2. No phpMyAdmin (aba SQL), rode o conteúdo de `banco_completo.sql` (cria tudo do zero).
3. Na pasta do site: `composer require setasign/fpdf` (cria a pasta vendor/).
4. Preencha as chaves em `config_wa.php`.
5. Permissão de escrita na pasta `storage/pdfs`.
6. Webhook na Meta: https://SEU-DOMINIO/webhook.php (verify token = WA_VERIFY_TOKEN; campo "messages").
7. Template `nova_ordem_servico` (Utility, pt_BR):
   - Cabeçalho: Documento (PDF)
   - Corpo: 🛠 *Nova OS #{{1}}*\nServiço: {{2}}\nLocal: {{3}}\nCliente: {{4}}\nProblema: {{5}}
   - Botões de resposta rápida: "Pegar OS" e "Concluir serviço" (nessa ordem)
8. Em Funcionários, cadastre o telefone dos técnicos com DDD (tipo Técnico).
