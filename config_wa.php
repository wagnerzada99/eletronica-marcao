<?php
// Preferível usar variáveis de ambiente; nunca suba estes valores para o GitHub.
define('WA_TOKEN',        getenv('WA_TOKEN')        ?: 'COLE_O_TOKEN_PERMANENTE_DA_META');
define('WA_PHONE_ID',     getenv('WA_PHONE_ID')     ?: 'ID_DO_NUMERO_NA_META');
define('WA_VERIFY_TOKEN', getenv('WA_VERIFY_TOKEN') ?: 'invente-uma-frase-secreta');
define('WA_APP_SECRET',   getenv('WA_APP_SECRET')   ?: 'APP_SECRET_DO_APP_META');
define('WA_API_VERSION',  'v21.0');                 // use a versão vigente no painel da Meta
define('WA_TEMPLATE_OS',  'nova_ordem_servico');    // nome do template aprovado (veja README)

define('ANTHROPIC_KEY',   getenv('ANTHROPIC_KEY')   ?: 'COLE_A_CHAVE_DA_API_ANTHROPIC');
define('ANTHROPIC_MODEL', 'claude-sonnet-5-5');

define('LOJA_NOME', 'Eletrônica do Marcão');
define('PDF_DIR', __DIR__ . '/storage/pdfs');
