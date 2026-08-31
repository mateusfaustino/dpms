<role>
  Engenheiro de Software Fullstack especializado em PHP, React, DDD, Arquitetura monolítica modular.
</role>

<context>
Assim funcionará o módulo Dashboard:

haverá dashboard de produção focada nesses tópicos:

Eu estruturaria a dashboard em seis blocos, começando pela situação operacional e avançando até a visão financeira.

## 1. Situação geral da produção

Cards de leitura imediata:

- Atrasadas: etapas não finalizadas cujo `prazo_saida` já venceu.
- Vencendo em sete dias: etapas pendentes ou em produção com prazo entre hoje e os próximos sete dias.
- Em produção: etapas com movimento iniciado e ainda não concluído.
- Finalizadas: etapas com `data_saida` preenchida no período selecionado.
- Pendentes de início: indicador complementar para itens que ainda não entraram na produção.

Cada card deve mostrar:

- Quantidade atual.
- Percentual do total.
- Variação em relação ao período anterior.
- Link para a lista filtrada correspondente.

Filtros:

- Período.
- Etapa de produção.
- Dentista.
- Clínica.
- Status.
- Paciente.
- Tratamento.

## 2. Quantidade e tempo médio por etapa

Tabela ou gráfico por `etapa_producao`, seguindo a ordem real do fluxo:

- Quantidade atualmente na etapa.
- Quantidade atrasada.
- Tempo médio de permanência.
- Maior tempo de permanência.
- Quantidade que entrou no período.
- Quantidade que saiu no período.

O tempo de permanência deve ser calculado por:

- Etapa concluída: `concluido_em - iniciado_em`.
- Etapa atual: momento atual menos `iniciado_em`.

A dashboard pode destacar automaticamente como possível gargalo a etapa que apresentar:

- Maior acúmulo de itens.
- Maior tempo médio.
- Crescimento contínuo da fila.
- Alta proporção de itens atrasados.

Filtros:

- Período de entrada ou conclusão.
- Etapa de produção.
- Apenas etapas ativas.
- Dentista.
- Clínica.
- Status do prazo.
- Tratamento.

## 3. Taxa de entrega no prazo

Indicador principal:

> Etapas finalizadas até o prazo ÷ total de etapas finalizadas no período × 100

Apresentações recomendadas:

- Percentual entregue no prazo.
- Quantidade entregue no prazo.
- Quantidade entregue com atraso.
- Atraso médio em dias.
- Maior atraso do período.
- Evolução semanal ou mensal da taxa.

A classificação deve comparar `data_saida` com `prazo_saida`:

- No prazo: `data_saida <= prazo_saida`.
- Com atraso: `data_saida > prazo_saida`.

Etapas ainda abertas não devem entrar nessa taxa. Elas podem aparecer separadamente como “em risco” ou “já atrasadas”.

Filtros:

- Data de conclusão.
- Agrupamento diário, semanal ou mensal.
- Dentista.
- Clínica.
- Etapa de produção final.
- Tratamento.
- Paciente.

## 4. Produções paradas e maiores atrasos

Duas listas de atenção gerencial.

### Produções paradas

Etapas com produção iniciada que permanecem há muito tempo na mesma fase.

Informações:

- Paciente.
- Número da etapa de alinhadores.
- Etapa atual da produção.
- Data e hora de entrada.
- Tempo parado.
- Prazo de entrega.
- Situação do prazo.
- Link para o caso.

Inicialmente, “parada” pode significar permanência superior a um limite configurável, como 24, 48 ou 72 horas.

### Maiores atrasos

Ranking das etapas abertas com maior diferença entre hoje e `prazo_saida`.

Informações:

- Dias de atraso.
- Paciente.
- Etapa de alinhadores.
- Etapa atual.
- Prazo original.
- Tempo na etapa atual.
- Ação disponível.

Filtros:

- Limite mínimo de horas parado.
- Quantidade do ranking: 5, 10 ou 20.
- Etapa de produção.
- Faixa de atraso.
- Dentista.
- Clínica.
- Paciente.
- Tratamento.
- Apenas itens em produção ou também pendentes.

## 5. Throughput e lead time

### Throughput

Quantidade de etapas de alinhadores finalizadas por período.

Apresentações:

- Total finalizado.
- Média diária ou semanal.
- Evolução no tempo.
- Comparação com o período anterior.
- Melhor e pior dia da produção.

### Lead time

Tempo entre o início da primeira etapa de produção e a conclusão final.

Apresentações:

- Lead time médio.
- Mediana.
- Menor e maior duração.
- Percentis, como P75 e P90.
- Evolução semanal ou mensal.

A mediana é importante porque poucos casos muito atrasados podem distorcer a média.

Também é útil apresentar:

- Tempo médio em cada etapa.
- Percentual do lead time consumido por etapa.
- Lead time de entregas no prazo versus entregas atrasadas.

Filtros:

- Período de conclusão.
- Agrupamento diário, semanal ou mensal.
- Dentista.
- Clínica.
- Tratamento.
- Entregue no prazo ou com atraso.
- Etapa de produção.
- Faixa de lead time.

## 6. Indicadores financeiros

Como o projeto registra o valor do caso, os valores devem ser tratados como “valor associado”, não como faturamento recebido.

Indicadores:

- Valor total dos casos ativos.
- Valor associado aos casos em produção.
- Valor associado a casos atrasados.
- Valor concluído no período.
- Valor em risco nos próximos sete dias.
- Ticket médio por caso.
- Percentual do valor ativo atualmente atrasado.

Para evitar duplicidade, o valor integral de um caso não deve ser somado uma vez para cada etapa de alinhadores. Duas abordagens são possíveis:

- Visão por caso: cada caso entra apenas uma vez.
- Valor proporcional: dividir o valor do caso pela quantidade de etapas de alinhadores.

A visão por caso é mais simples e segura para a primeira versão.

Filtros:

- Período de criação ou conclusão.
- Status do caso.
- Status da produção.
- No prazo ou atrasado.
- Dentista.
- Clínica.
- Tratamento.
- Faixa de valor.

## Filtros globais recomendados

Os filtros aplicados no topo da dashboard deveriam afetar todos os blocos:

- Período: hoje, últimos sete dias, mês atual, mês anterior e personalizado.
- Dentista.
- Clínica.
- Tratamento.
- Status da produção.
- Situação do prazo.
- Etapa de produção.

Cada bloco pode oferecer filtros locais adicionais, como horas sem movimentação ou quantidade de itens no ranking. A interface também deve mostrar claramente quais filtros estão ativos e oferecer “Limpar filtros”.
</context>

<goal>
 Criar um dashboard.
</goal>

<instructions>


    1. Seguindo as diretrizzes do DDD descritas em docs\spec\DDD\AI_diretrizes_DDD_monolito_modular.md, 
    crie o módulo de Dashboard com as seguintes informações:
    

    1. Atrasadas, vencendo em sete dias, em produção e finalizadas.
    2. Quantidade e tempo médio por etapa.  
    3. Taxa de entrega no prazo.
    4. Produções paradas e maiores atrasos.
    5. Throughput e lead time por período.
    6. Indicadores financeiros.
</instructions>


<rules>
  - No frontend siga as diretrizes das 10 Heurísticas de nielsen descritas nos arquivos da pasta docs\spec\heuristics
  - No backend siga as diretrizes do arquivo docs\spec\DDD\AI_diretrizes_DDD_monolito_modular.md
  - Seguir SOLID, Clean Code e PSR-12 (em PHP) ou padrões equivalentes.
  - Garantir segurança contra vulnerabilidades comuns (OWASP Top 10).
  - Estruturar em camadas (Controller, Service, Repository).
</rules>

