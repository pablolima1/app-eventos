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

    'idade_minima' => 18,

];
