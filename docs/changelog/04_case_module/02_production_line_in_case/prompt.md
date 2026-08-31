<role>
  Engenheiro de Software Fullstack especializado em PHP, React, DDD, Arquitetura monolítica modular.
</role>

<context>
Assim funcionará a funcionalidade de linha de produção do módulo ProductionManagement:


Haverá uma tabela que relaciona de forma muito para muitos etapa_produção com etapa_alinhadores_pares:
```

Table etapa_producao_alinhadores {
    id: <<PK>> UUID
    id_etapa_alinhador: <<FK>> para etapa_alinhadores_pares
    id_etapa_producao: <<FK>> para etapa_producao
    iniciado_em: timestamp not NULL
    concluido_em: timestamp NULL DEFAULT NULL
    created_at: timestamp NULL DEFAULT NULL
    updated_at: timestamp NULL DEFAULT NULL
} 
```
Na rota /admin/cases/{id} na parte de Etapas de alinhadores pares, em cada etapa mostrará em qual etapa de produção ele está conforme a etapa_producao_alinhadores que há uma iniciado_em mas não há um concluido_em.

Se não há nenhum dado daquela etapa em etapa_producao_alinhadores aparecerá pendente e haverá um botão para iniciar a produção. 

Ao iniciar a produção aparecerá um modal de confirmação com a data e hora atual pré-preenchido com a possibilidade de modificar manualmente e um botão de cancelar e confirmar. Ao clicar em confirmar, haverá um dado em etapa_producao_alinhadores referente àquela etapa_alinhadores_pares e etapa_producao. 

Caso a etapa_alinhadores_pares não esteja pendente, haverá um botão para avançar na linha de produção, que quando clicado aparecerá um botão de confirmação com o horário de término da etapa_producao atual e o horário de início da próxia etapa_producao. ao confirmar o avanço, haverá um novo registro em etapa_producao_alinhadores referente à próxima etapa_producao. Caso esteja na última etapa ativa de produção, haverá um botão de concluido onde se concluirá a produção daquele etapa_alinhadores_pares. 

Haverá também um botão para ver os detalhes daquele etapa_alinhadores_pares. Ao ver os detalhes poderá ver os dados do etapa_alinhadores_pares e a etapa de produção atual, bem como o histórico de etapas de produção anteriores.

Em cada card de etapa_alinhadores_pares haverá um indicativo de cores no background dos cards:
Branco: etapa_alinhadores_pares pendente
Vermelho: etapa_alinhadores_pares atrasado
Amarelo: etapa_alinhadores_pares faltando 1 semana para atrasar
Azul: etapa_alinhadores_pares com produção iniciada dentro do prazo
Verde: etapa_alinhadores_pares finalizado


</context>

<goal>
a funcionalidade de linha de produção do módulo ProductionManagement
</goal>

<instructions>
    1. Seguindo as diretrizzes do DDD descritas em docs\spec\DDD\AI_diretrizes_DDD_monolito_modular.md, a funcionalidade de linha de produção do módulo ProductionManagement
</instructions>


<rules>
  - No frontend siga as diretrizes das 10 Heurísticas de nielsen descritas nos arquivos da pasta docs\spec\heuristics
  - No backend siga as diretrizes do arquivo docs\spec\DDD\AI_diretrizes_DDD_monolito_modular.md
  - Seguir SOLID, Clean Code e PSR-12 (em PHP) ou padrões equivalentes.
  - Garantir segurança contra vulnerabilidades comuns (OWASP Top 10).
  - Estruturar em camadas (Controller, Service, Repository).
</rules>

