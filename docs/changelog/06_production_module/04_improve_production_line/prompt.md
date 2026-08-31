<role>
  Engenheiro de Software Fullstack especializado em PHP, React, DDD, Arquitetura monolítica modular.
</role>

<issue>
Na linha de produção do módulo ProductionManagement na rota /admin/production/line há um erro.

Esse é o histórico de um caso:

Produção
Início: 24/06/2026, 01:44
Término: 24/06/2026, 01:44

Polimento
Início: 27/06/2026, 01:44
Término: null

Pela lógica era para ele estar na faze Polimento, mas aparece como Produção.

mas ele se encontra em produção

Essa tela deverá também ter um quadro inicial de Não iniciada e um quandro final de concluído

No quadro concluído deve-se visualizar os concluídos dos últimos 2 dias.

Na lógica correta, dev levar em consideração os dados da tabela etapa_producao_alinhadores cujo id_etapa_alinhador seja daquela etapa de alinhadores.
A etapa de produção atual é a útlima, cujo iniciado_em está preenchido e concluido_em está nulo. Se todas as etapa estão preenchidas, ele está conluido se não há nenhuma etapa para aquela etapa de alinhador, ele ainda não foi iniciado.


</issue>

<goal>
a funcionalidade de linha de produção do módulo ProductionManagement na rota /admin/production/line
</goal>

<instructions>
    1. Seguindo as diretrizzes do DDD descritas em docs\spec\DDD\AI_diretrizes_DDD_monolito_modular.md, Na linha de produção do módulo ProductionManagement na rota /admin/production/line inclua os quadros Não Iniciado e Concluído

    2. conserte a lógica.
</instructions>


<rules>
  - No frontend siga as diretrizes das 10 Heurísticas de nielsen descritas nos arquivos da pasta docs\spec\heuristics
  - No backend siga as diretrizes do arquivo docs\spec\DDD\AI_diretrizes_DDD_monolito_modular.md
  - Seguir SOLID, Clean Code e PSR-12 (em PHP) ou padrões equivalentes.
  - Garantir segurança contra vulnerabilidades comuns (OWASP Top 10).
  - Estruturar em camadas (Controller, Service, Repository).
</rules>

