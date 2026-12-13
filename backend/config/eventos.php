<?php

/*
|--------------------------------------------------------------------------
| Regras de negócio da agenda de eventos
|--------------------------------------------------------------------------
|
| Valores ajustáveis sem mudar código. Veja docs/MODELAGEM.md (seção 4).
|
*/

return [

    // Evento sem término cadastrado dura este número de horas.
    'duracao_padrao_horas' => 6,

    // A "noite" vira às 5h: um evento à 1h da manhã ainda conta como "hoje".
    'hora_virada_do_dia' => 5,

    // Raio padrão (km) da busca "perto de mim".
    'raio_padrao_km' => 25,

    'perfil_publico' => [
        // Abaixo disso o perfil do público não aparece (anonimato).
        'minimo_presencas' => 10,

        // Grupos (gênero ou faixa) com menos pessoas entram em "outros".
        'minimo_por_grupo' => 3,

        // Percentuais arredondados de tantos em tantos pontos.
        'arredondamento' => 5,

        // Início de cada faixa etária: [18, 25, 35, 45] => 18–24, 25–34, 35–44, 45+.
        'faixas_etarias' => [18, 25, 35, 45],
    ],

    'termometro' => [
        // Peso de cada sinal na nota de 0 a 100 (docs/MODELAGEM.md, seção 4).
        'pesos' => [
            'presencas' => 50,      // vou (+ fração das talvez) comparadas à média do local
            'visualizacoes' => 25,  // visualizações únicas comparadas à média do local
            'historico' => 25,      // média do local comparada à média da cidade
        ],

        // Quanto vale um "talvez" perto de um "vou".
        'peso_talvez' => 0.5,

        // Histórico: últimos N eventos já iniciados do local, dentro de tantos meses.
        'eventos_historico' => 20,
        'meses_historico' => 12,

        // Média assumida para quem ainda não tem histórico. Ela também entra na média de quem tem
        // pouco histórico, valendo "peso_referencia" eventos, para um único evento não distorcer a nota.
        'referencia' => [
            'presencas' => 15,
            'visualizacoes' => 80,
        ],
        'peso_referencia' => 3,

        // Sem pelo menos um destes, o termômetro fica vazio ("esquentando").
        'minimo' => [
            'presencas' => 3,
            'visualizacoes' => 20,
        ],
    ],

    'idade_minima' => 18,

    // Dados do responsável que entram nos termos de uso e na política de privacidade (LegalSeeder).
    // Mudar depois de publicado exige nova versão dos documentos, com novo aceite.
    'legal' => [
        'controlador' => env('LEGAL_CONTROLADOR', '[RAZÃO SOCIAL OU NOME], inscrito no CNPJ/CPF [NÚMERO]'),
        'contato' => env('LEGAL_CONTATO', '[E-MAIL DE PRIVACIDADE]'),
        'foro' => env('LEGAL_FORO', '[CIDADE/UF]'),
    ],

];
