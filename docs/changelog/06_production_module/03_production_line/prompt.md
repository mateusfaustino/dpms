<role>
  Engenheiro de Software Fullstack especializado em PHP, React, DDD, Arquitetura monolítica modular.
</role>

<context>
Assim funcionará a funcionalidade de linha de produção do módulo ProductionManagement na rota /admin/production/line:

Na rota /admin/production/line haverá um kanban mostrando etapa_alinhadores_pares dentro das etapa_producao

Esse Kanban será no estilo quadros do trello onde cada quadro é uma etapa de produção e o card é uma etapa_alinhadores_pares no mesmo modelo que em /admin/cases/{id} na parte de Etapas de alinhadores pares.

No card haverá também o nome do paciente e o numero da etapa de alinhador par.
haverá também os prazos.

Haverá os mesmos botões implementados em /admin/cases/{id} na parte de Etapas de alinhadores pares.

Em cada card de etapa_alinhadores_pares haverá um indicativo de cores no background dos cards:
Branco: etapa_alinhadores_pares pendente
Vermelho: etapa_alinhadores_pares atrasado
Amarelo: etapa_alinhadores_pares faltando 1 semana para atrasar
Azul: etapa_alinhadores_pares com produção iniciada dentro do prazo
Verde: etapa_alinhadores_pares finalizado



</context>

<goal>
a funcionalidade de linha de produção do módulo ProductionManagement na rota /admin/production/line
</goal>

<instructions>
    1. Seguindo as diretrizzes do DDD descritas em docs\spec\DDD\AI_diretrizes_DDD_monolito_modular.md, a funcionalidade de linha de produção do módulo ProductionManagement na rota /admin/production/line
</instructions>


<rules>
  - No frontend siga as diretrizes das 10 Heurísticas de nielsen descritas nos arquivos da pasta docs\spec\heuristics
  - No backend siga as diretrizes do arquivo docs\spec\DDD\AI_diretrizes_DDD_monolito_modular.md
  - Seguir SOLID, Clean Code e PSR-12 (em PHP) ou padrões equivalentes.
  - Garantir segurança contra vulnerabilidades comuns (OWASP Top 10).
  - Estruturar em camadas (Controller, Service, Repository).
</rules>

