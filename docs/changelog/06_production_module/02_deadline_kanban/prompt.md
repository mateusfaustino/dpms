<role>
  Engenheiro de Software Fullstack especializado em PHP, React, DDD, Arquitetura monolítica modular.
</role>

<context>
Assim funcionará a funcionalidade de kanbam de prazos do módulo ProductionManagement:

Nessa funcionalidade haverá 3 tipos de visualização:
- Período
- Semana a semana
- mês a mês

haverá um select para o usuário selecionar qual visão ele quer.

Na visão de Período, haverá um kanban mostrando as etapa_alinhadores_pares com o prazo atrasado, prazo para hoje, para essa semana, para a próxima semana, para esse mês, para os próximos meses.

Na visão de Semana a semana, haverá um kanban mostrando as etapa_alinhadores_pares com o prazo atrasado, o prazo  das 5 próximas semanas, contando com a atual. Essa lista poderá ser paginada podendo mostrar outras semanas à frente.

Na visão de Semana a semana, haverá um kanban mostrando as etapa_alinhadores_pares com o prazo atrasado, o prazo  dos 5 próximos meses, contando com o atual. Essa lista poderá ser paginada podendo mostrar outros meses à frente.

Esse Kanban será no estilo quadros do trello onde cada quadro é um período de acordo com o tipo de visualização citado e o card é uma etapa_alinhadores_pares no mesmo modelo que em /admin/cases/{id} na parte de Etapas de alinhadores pares.

No card haverá também o nome do paciente e o numero da etapa de alinhador par.
haverá também em qual etapa de podução ele se encontra

Haverá os mesmos botões implementados em /admin/cases/{id} na parte de Etapas de alinhadores pares.

</context>

<goal>
 Criar um painel administrativo.
</goal>

<instructions>
    1. Seguindo as diretrizzes do DDD descritas em docs\spec\DDD\AI_diretrizes_DDD_monolito_modular.md, crie o módulo ProductionManagement.
    2. Crie as opções de Menu no app\Modules\AdminPanel\Presentation\Http\Infrastructure\Config\Menu.php
    3. Crie as novas permissions do módulo em app\Modules\PermissionsManagement\Infrastructure\Config\Roles.php nas roles ADMIN, dev e production

</instructions>


<rules>
  - No frontend siga as diretrizes das 10 Heurísticas de nielsen descritas nos arquivos da pasta docs\spec\heuristics
  - No backend siga as diretrizes do arquivo docs\spec\DDD\AI_diretrizes_DDD_monolito_modular.md
  - Seguir SOLID, Clean Code e PSR-12 (em PHP) ou padrões equivalentes.
  - Garantir segurança contra vulnerabilidades comuns (OWASP Top 10).
  - Estruturar em camadas (Controller, Service, Repository).
</rules>

