Como o seu sistema (dpms) é um **ERP de planejamento e controle da produção de alinhadores de acetato**, o dashboard deve responder quatro perguntas principais:

1. **Estamos entregando no prazo?**
2. **Onde a produção está travando?**
3. **Qual é a capacidade da fábrica?**
4. **Como está o desempenho da operação ao longo do tempo?**

Em vez de simplesmente mostrar números, o dashboard deve contar uma história, seguindo princípios de *Storytelling with Data*: primeiro os indicadores críticos, depois o fluxo da produção e, por fim, análises detalhadas.

---

# Dashboard Executivo

Logo no topo, apenas indicadores (Cards/KPIs).

| Indicador              | O que mede                            | Visual        |
| ---------------------- | ------------------------------------- | ------------- |
| Casos em produção      | Total de ordens abertas               | Card          |
| Casos finalizados hoje | Produção diária                       | Card          |
| Atrasados              | Casos além do prazo                   | Card vermelho |
| Lead Time Médio        | Tempo médio entre entrada e expedição | Card          |
| SLA Cumprido           | % entregue no prazo                   | Card verde    |
| Gargalo Atual          | Etapa com maior fila                  | Card destaque |

---

# Produção ao longo do tempo

## Produção por dia

Mostra quantos alinhadores foram concluídos diariamente.

**Gráfico**

Linha

```
Dia
|
|            *
|         *  *
|      *  *  *
|   *  *  *  *
+-----------------
```

Permite visualizar:

* crescimento
* sazonalidade
* quedas de produção

---

## Casos recebidos x finalizados

Ideal para saber se a fábrica está acumulando demanda.

**Gráfico**

Linha dupla

Recebidos

Finalizados

Quando recebidos > finalizados por muitos dias:

➡ backlog aumentando.

---

# Pipeline da Produção

Talvez o gráfico mais importante.

Cada etapa:

* Recebido
* Modelagem
* Impressão
* Termoformagem
* Recorte
* Acabamento
* Controle de qualidade
* Expedição

Mostrar quantos casos existem em cada etapa.

**Gráfico**

Barra horizontal

```
Recebido          ████ 20
Modelagem         ███████ 35
Impressão         ████████████ 61
Recorte           ██ 8
Expedição         █ 3
```

Isso mostra imediatamente:

👉 Onde existe gargalo.

---

# Tempo médio por etapa

Nem toda etapa demora igual.

Mostrar:

| Etapa      | Tempo Médio |
| ---------- | ----------- |
| Impressão  | 8h          |
| Recorte    | 25 min      |
| Acabamento | 40 min      |

Gráfico:

Barra horizontal

Quanto maior a barra, mais lenta a etapa.

---

# SLA por etapa

Quanto das peças passam por cada etapa dentro do tempo esperado.

Exemplo:

Modelagem

98%

Impressão

82%

Acabamento

96%

Pode usar:

Gauge

ou

Barra de progresso

---

# Lead Time

Tempo entre:

Recebimento

↓

Entrega

Mostrar:

* média
* mediana
* mínimo
* máximo

Gráfico:

Boxplot (se quiser algo analítico)

ou

Histograma

para ver distribuição.

---

# Gargalos

As etapas responsáveis pelos atrasos.

Gráfico:

Pareto

```
Impressão ███████████████
Modelagem ███████
Recorte ███
```

Mostra quais etapas geram 80% dos atrasos.


---

# Tempo parado

Quanto tempo os casos ficam esperando.

Separar:

Tempo produzindo

Tempo esperando

Gráfico:

Barras empilhadas

```
Caso A

████ Produção
██ Espera

Caso B

██ Produção
██████ Espera
```

Excelente para Lean Manufacturing.

---

# Produção por operador

Caso exista responsável pela etapa.

Gráfico:

Ranking

```
Carlos   ██████ 81

João     █████ 69

Maria    ████ 55
```

Pode mostrar:

* quantidade produzida
* tempo médio 

---

# Heatmap da produção

Dias × Horários

```
        Seg Ter Qua Qui Sex

08h      ░░ ███ ███ ██ ░

09h      ███ ███ ███ ███ ██

10h      ████ ███ ███ ███
```

Mostra horários mais produtivos.

---

# Produção por cliente

Laboratórios

Dentistas

Clínicas

Ranking.

Quem mais produz.

Quem mais atrasa.

---

# Tendência do backlog

Gráfico de linha

```
120

110

100

90

80
```

Quanto menor, melhor.

---

# Previsão de entrega

Mostrar:

Hoje

Esta semana

Próximos 7 dias

Quantidade prevista.

Pode ser linha ou barras.

---

# Dashboard de Qualidade

Mostrar:

Primeira aprovação (%)


Erros por operador

Erros por etapa

Tempo até correção

---

# Dashboard Financeiro (caso exista)

Receita produzida

Receita expedida

Ticket médio

Valor em produção

---

# Dashboard Logístico

Pedidos enviados hoje

Em transporte

Atrasados

Tempo médio de envio

---

# Filtros

Todos os gráficos devem responder aos mesmos filtros:

* Data
* Cliente
* Dentista
* Clínica
* Operador
* Máquina
* Etapa
* Status
* Prioridade
* Tipo de alinhador
* Região
* Turno

---

# Layout sugerido

```
┌────────────────────────────────────────────────────┐
│ FILTROS                                             │
├────────────────────────────────────────────────────┤
│ KPIs                                                │
│ Produção │ SLA │ Lead Time │ Atrasos │ Backlog │... │
├────────────────────────────────────────────────────┤
│ Produção por dia         │ Casos recebidos x feitos │
├────────────────────────────────────────────────────┤
│ Pipeline da produção     │ Tempo por etapa          │
├────────────────────────────────────────────────────┤    │
├────────────────────────────────────────────────────┤
│ Heatmap Produção        │ Previsão Entregas        │
└────────────────────────────────────────────────────┘
```

## KPIs recomendados

Se tivesse que escolher apenas os indicadores mais relevantes para um dashboard executivo, seriam:

* **Throughput** (casos concluídos por dia)
* **Backlog** (casos em aberto)
* **Lead Time Médio**
* **Tempo Médio por Etapa**
* **SLA de Entrega (%)**
* **Ordens Atrasadas**
* **WIP (Work In Progress)** por etapa
* **Gargalo Atual**
* **Ocupação das Máquinas**
* **Ocupação dos Operadores**
* **Capacidade Disponível**
* **Previsão de Conclusões para os próximos dias**

Esse conjunto oferece uma visão completa da operação: eficiência, capacidade, cumprimento de prazos e qualidade, permitindo que gestores identifiquem rapidamente problemas e tomem decisões baseadas em dados.
