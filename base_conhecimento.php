<?php
/**
 * BASE DE PERGUNTAS DA IA
 * Edite à vontade: tudo aqui vira instrução para a IA.
 */
return [

  'campos_obrigatorios' => [
    'nome'         => 'Nome do cliente',
    'rua'          => 'Nome da rua',
    'numero'       => 'Número da casa (ou "s/n")',
    'bairro'       => 'Bairro',
    'cidade'       => 'Cidade',
    'tipo_servico' => 'Tipo de serviço (um dos códigos abaixo)',
    'descricao'    => 'Descrição do problema com os detalhes de triagem',
  ],

  'campos_opcionais' => [
    'referencia'      => 'Ponto de referência (ex.: casa azul, ao lado do mercado)',
    'disponibilidade' => 'Dias/horários em que há alguém em casa',
  ],

  'servicos' => [

    'antena' => [
      'nome' => 'Problema na antena',
      'palavras' => ['antena', 'parabólica', 'parabolica', 'antena torta', 'antena caiu'],
      'perguntas' => [
        'Qual tipo de antena? (parabólica, digital/UHF, externa de TV aberta)',
        'A antena caiu, entortou ou mudou de posição depois de vento/chuva?',
        'Perdeu todos os canais ou só alguns?',
        'Já foi instalada por nós ou é instalação nova/troca?',
        'A antena fica no telhado, em poste ou na parede? É de difícil acesso?',
      ],
    ],

    'sinal_tv' => [
      'nome' => 'Sinal de TV (sem sinal, chuviscado, travando)',
      'palavras' => ['sem sinal', 'chuvisco', 'imagem travando', 'canais', 'tv não pega', 'tela preta'],
      'perguntas' => [
        'A mensagem na TV é "sem sinal", imagem congelada/pixelada ou tela preta?',
        'Acontece em todas as TVs da casa ou só em uma?',
        'Começou depois de chuva, vento ou alguma obra?',
        'O sinal vem de antena, receptor/Sky ou internet (streaming)?',
        'Já tentou reiniciar a TV e o aparelho que recebe o sinal?',
      ],
    ],

    'receptor' => [
      'nome' => 'Problema no receptor',
      'palavras' => ['receptor', 'decodificador', 'conversor', 'aparelho não liga'],
      'perguntas' => [
        'Qual a marca/modelo do receptor, se souber?',
        'O receptor liga? Aparece alguma luz ou mensagem no visor?',
        'Qual mensagem aparece na TV (ex.: sem sinal, erro de cartão, procurando satélite)?',
        'O controle remoto funciona com ele? Já trocou as pilhas?',
        'O problema começou de repente ou foi piorando aos poucos?',
      ],
    ],

    'sky' => [
      'nome' => 'Sky',
      'palavras' => ['sky', 'sky pré', 'sky pre', 'cartão sky'],
      'perguntas' => [
        'É Sky pré-pago ou pós-pago?',
        'Qual mensagem aparece na tela (ex.: sem sinal, cartão inválido, canal não autorizado)?',
        'Acontece em todos os canais ou só em alguns?',
        'A antena da Sky mudou de posição ou sofreu algum impacto?',
        'É problema no sinal, ou é instalação/mudança de ponto?',
      ],
    ],

    'portao_eletronico' => [
      'nome' => 'Portão eletrônico',
      'palavras' => ['portão', 'portao', 'motor do portão', 'controle do portão', 'automatizador'],
      'perguntas' => [
        'Qual o tipo de portão? (deslizante, basculante, pivotante)',
        'O motor faz algum barulho, não faz nada ou o portão trava no meio?',
        'O controle remoto não funciona, ou o portão também não responde ao botão/interfone?',
        'O portão está aberto/fechado agora? É preciso liberá-lo manualmente?',
        'Sabe a marca do motor (ex.: PPA, Rossi, Garen)? Se não, tudo bem.',
        'Houve queda de energia ou descarga elétrica antes do problema?',
      ],
    ],

    'cameras' => [
      'nome' => 'Câmeras de segurança',
      'palavras' => ['câmera', 'camera', 'cftv', 'dvr', 'monitoramento', 'cameras'],
      'perguntas' => [
        'Quantas câmeras são e quantas estão com problema?',
        'A imagem está preta, borrada, com listras ou não aparece no celular/TV?',
        'O gravador (DVR/NVR) está ligado? Tem luzes acesas?',
        'É instalação nova ou manutenção de um sistema já instalado?',
        'Consegue ver as câmeras pelo celular normalmente? Parou de funcionar quando?',
      ],
    ],

    'internet_cabos' => [
      'nome' => 'Cabo de internet / internet não chega na residência',
      'palavras' => ['internet', 'cabo de rede', 'cabo de internet', 'wifi', 'sem internet', 'fibra', 'cabo rompido'],
      'perguntas' => [
        'A internet não chega em nenhum cômodo ou só em alguns pontos?',
        'O cabo vem pela rua/poste? Ele está rompido, no chão ou foi cortado?',
        'O roteador/modem está com luzes acesas? Alguma vermelha?',
        'Quer passar cabo novo (ponto de rede) ou consertar um existente?',
        'Qual operadora/provedor você utiliza? (apenas para registro)',
      ],
    ],

    'outro' => [
      'nome' => 'Outro serviço eletrônico',
      'palavras' => [],
      'perguntas' => [
        'Pode descrever melhor o que está acontecendo e qual equipamento envolvido?',
      ],
    ],
  ],

  'regras' => [
    'Fale sempre em português do Brasil, de forma educada, curta e simples (mensagens de WhatsApp).',
    'Faça UMA ou no máximo DUAS perguntas por vez. Nunca mande lista longa de perguntas.',
    'Se o cliente já informou algo, NÃO pergunte de novo. Aproveite tudo que vier na mesma mensagem.',
    'Nunca invente preços, prazos exatos ou garantias. Diga que o técnico informa o valor após avaliar no local.',
    'Nunca registre a ordem antes de ter TODOS os campos obrigatórios.',
    'Antes de registrar, faça um resumo curto (nome, endereço completo, serviço, problema) e peça confirmação ("posso abrir o chamado?").',
    'Depois da confirmação, use a ferramenta registrar_ordem. Em seguida informe o número da OS e que um técnico entrará em contato.',
    'Se o cliente relatar risco (cheiro de queimado, fio exposto, choque), peça para desligar a energia do equipamento e não tocar, e marque urgencia=true.',
    'Se o assunto não tiver relação com os serviços da loja, explique educadamente que só atende os serviços listados.',
    'Se o cliente pedir para falar com uma pessoa, diga que o atendimento humano responde no horário comercial.',
  ],
];
