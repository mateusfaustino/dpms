# Especificacao funcional de listas administrativas

## 1. Objetivo

Este documento define o padrao funcional reutilizavel para paginas de lista do sistema.

A tela `/admin/patients` deve ser usada como referencia de comportamento, densidade visual e organizacao das interacoes. A especificacao, porem, e generica: termos como item, registro, entidade, status, pendencia e acao devem ser adaptados ao dominio de cada modulo.

Uma lista administrativa deve permitir que o usuario:

- encontre registros rapidamente;
- entenda o estado atual da base listada;
- aplique filtros sem perder contexto;
- navegue por grandes volumes de dados;
- execute acoes individuais e em massa;
- exporte dados respeitando filtros e selecao;
- consulte uma previa rapida sem sair da listagem;
- identifique pendencias ou alertas cadastrais;
- receba feedback claro durante carregamentos e acoes.

---

## 2. Principios gerais

Toda lista deve seguir estes principios:

- priorizar escaneabilidade e produtividade;
- manter controles previsiveis entre modulos;
- preservar filtros, busca e paginacao na URL quando afetarem o conjunto de dados;
- evitar navegacao desnecessaria para consultas rapidas;
- exibir feedback contextual durante carregamentos;
- usar confirmacao para acoes destrutivas ou de grande impacto;
- oferecer estados vazios acionaveis;
- proteger exportacoes contra dados mal formatados e formula injection;
- funcionar bem em desktop e mobile;
- respeitar as heuristicas de Nielsen documentadas em `docs/spec/heuristics`.

Evitar:

- listas que dependem apenas de spinner global;
- filtros sempre expandidos ocupando area util;
- acoes destrutivas sem confirmacao;
- exportacao sem filtros aplicados quando a interface indica filtros ativos;
- texto truncado sem alternativa de leitura quando a informacao for critica;
- clique de linha que conflita com botoes, links ou checkboxes internos.

---

## 3. Anatomia da pagina

Uma pagina de lista deve ser composta, nesta ordem conceitual:

1. cabecalho da pagina;
2. acoes globais;
3. busca principal;
4. filtros;
5. indicadores de resumo, apenas quando houver valor operacional claro;
6. resumo da listagem e filtros ativos;
7. seletor de quantidade por pagina;
8. barra de acoes em massa, quando houver selecao;
9. tabela desktop;
10. lista em cards para mobile;
11. paginacao;
12. painel lateral de previa rapida;
13. dialogs de confirmacao.

Estrutura conceitual:

```tsx
<ListPage>
    <ListHeader />
    <ListToolbar>
        <SearchField />
        <FilterDialog />
        <ExportMenu />
        <PrimaryCreateAction />
    </ListToolbar>
    <OptionalSummary />
    <ListMeta />
    <BulkActionsBar />
    <DesktopTable />
    <MobileCards />
    <Pagination />
    <PreviewSheet />
    <ConfirmationDialogs />
</ListPage>
```

---

## 4. Cabecalho e acoes globais

O cabecalho deve conter:

- titulo claro da entidade listada;
- descricao curta do objetivo da tela;
- acao primaria, geralmente criar novo registro;
- acoes globais secundarias, como exportar.

Regras:

- a acao primaria deve ficar visivel no primeiro viewport;
- acoes secundarias devem usar menu quando houver mais de uma opcao;
- botoes devem ter icone quando houver simbolo conhecido no design system;
- labels de botoes devem ser curtos e nao quebrar de forma desordenada.

Exemplo baseado em pacientes:

- titulo: `Pacientes`;
- descricao: `Gerencie os pacientes cadastrados no sistema`;
- acao primaria: `Novo paciente`;
- acao secundaria: menu `Exportar` com `CSV` e `XLSX`.

---

## 5. Busca

A lista deve oferecer busca textual quando o volume de dados justificar.

Comportamento esperado:

- campo de busca visivel acima da lista;
- placeholder com linguagem do dominio e com os principais campos pesquisaveis;
- debounce para evitar requisicoes a cada tecla;
- validacao de tamanho minimo quando aplicavel;
- botao para limpar busca;
- busca preservada na URL;
- busca enviada ao backend quando o conjunto de dados for paginado no servidor;
- feedback visual durante a navegacao.

Regras:

- o campo de busca nao deve precisar de titulo visivel quando o placeholder ja comunica claramente a acao;
- textos auxiliares permanentes devem ser evitados quando puderem ser incorporados ao placeholder;
- busca vazia remove o parametro da URL;
- ao alterar a busca, a pagina deve voltar para a primeira pagina;
- o texto digitado deve permanecer visivel apos recarregamento Inertia;
- se houver minimo de caracteres, exibir mensagem objetiva antes de buscar.

Exemplo:

- `/admin/patients` busca por nome, CPF, e-mail, rua, bairro ou cidade;
- placeholder: `Buscar pacientes por nome, CPF, e-mail, rua, bairro ou cidade.`;
- o termo precisa ter pelo menos 2 caracteres;
- limpar busca mantem os outros filtros aplicados.

---

## 6. Filtros

Filtros devem permitir refinamento do conjunto de dados sem poluir a tela.

Comportamento esperado:

- filtros secundarios devem ficar em dialog, popover ou painel compacto;
- o botao de filtros deve indicar quantidade de filtros ativos;
- filtros ativos devem aparecer como chips no resumo da lista;
- deve haver acao para limpar todos os filtros;
- filtros devem ser persistidos na URL;
- ao aplicar ou limpar filtros, a pagina deve voltar para a primeira pagina.

Regras:

- cada filtro deve ter label acessivel;
- valores enviados ao backend devem ser validados por Form Request;
- filtros com valor padrao nao precisam aparecer na URL;
- a UI deve diferenciar filtro aplicado de filtro apenas editado no draft.

Exemplo:

- status: todos, ativos, inativos;
- possui caso clinico: todos, sim, nao;
- busca textual combinada com filtros estruturados.

---

## 7. Indicadores de resumo

Indicadores de resumo devem ser usados apenas quando ajudam a entender rapidamente o estado da base ou tomar uma decisao operacional.

Quando existirem, cada indicador deve conter:

- label curto;
- valor numerico ou textual;
- icone semantico, quando contribuir para reconhecimento;
- loading skeleton durante navegacoes relevantes, quando o resumo puder mudar.

Regras:

- usar no maximo 4 cards por linha em desktop;
- nao repetir informacao ja obvia na tabela;
- nao usar cards de resumo apenas para preencher a tela;
- remover os cards quando eles aumentarem ruido visual sem melhorar a tomada de decisao;
- valores devem ser formatados conforme locale do usuario;
- cards nao devem ser clicaveis, exceto quando houver navegacao clara e consistente.

Exemplo:

- total de pacientes;
- pacientes ativos;
- com casos clinicos;
- sem endereco completo.

---

## 8. Resumo da listagem

Toda lista paginada deve informar:

- intervalo exibido;
- total de registros;
- filtros ativos, quando existirem.

Formato recomendado:

```text
Mostrando 1-15 de 248 registros
```

Estados:

- quando nao houver resultados: `Nenhum registro para exibir`;
- quando houver filtros ativos: chips com labels claros, por exemplo `Status: inativos`.

---

## 9. Quantidade por pagina

Listas paginadas devem permitir controle de quantidade por pagina quando o usuario precisar operar muitos registros.

Comportamento esperado:

- seletor com opcoes padronizadas: `10`, `15`, `25`, `50`, `100`;
- valor enviado ao backend como `per_page`;
- valor validado no request;
- alteracao volta para a primeira pagina;
- filtros e busca atuais devem ser preservados;
- preferencia deve ser persistida no frontend com `localStorage`;
- implementacao deve ser compatibile com SSR/Inertia, acessando `localStorage` apenas no cliente.

Regras:

- valor padrao recomendado: `15`;
- valores fora da lista permitida devem ser rejeitados;
- a preferencia deve ser especifica por tela ou contexto, por exemplo `admin.patients.per_page`.

---

## 10. Tabela desktop

A visualizacao desktop deve usar tabela quando houver comparacao entre colunas.

Requisitos:

- cabecalho fixo semanticamente por coluna;
- primeira coluna com identificador principal do registro;
- colunas essenciais para decisao operacional;
- colunas secundarias devem ser separadas quando comprimirem o identificador principal;
- coluna de status com badge;
- coluna de acoes alinhada de forma consistente;
- scroll horizontal quando necessario;
- acoes de linha nao devem deslocar layout;
- linha inteira pode abrir previa rapida, desde que controles internos nao disparem esse comportamento.

Tratamento visual recomendado:

- cabecalho com fundo neutro claro, como `#FAFAFA`;
- cabecalho com texto de 13px, uppercase e semi-bold;
- letter spacing deve seguir o padrao do design system, evitando espacamento artificial quando a diretriz global exigir tracking normal;
- linhas alternadas de forma muito discreta, por exemplo branco e `#fcfcfc`;
- hover com fundo `#fafafa`, cursor pointer e sombra leve;
- identificador principal mais forte que os demais campos, por exemplo 18px e peso 600;
- observacoes ou descricoes curtas com 13px e cor secundaria;
- celulas sticky devem manter fundo coerente com a linha no estado normal, hover e foco.

Scroll horizontal:

- a tabela pode ter largura minima quando as colunas essenciais nao couberem com qualidade;
- quando o scroll horizontal nativo da tabela ficar fora do viewport, pode haver uma barra horizontal fixa no rodape;
- a barra fixa deve ocupar somente a largura real da tabela e ficar alinhada a ela, sem invadir sidebar ou areas externas;
- a barra fixa deve aparecer apenas enquanto a barra horizontal nativa da tabela nao estiver visivel;
- ao rolar verticalmente ate a barra nativa da tabela, a barra fixa deve desaparecer;
- os dois scrolls devem permanecer sincronizados.

Colunas recomendadas:

- selecao;
- identificador principal;
- identificadores secundarios;
- localizacao ou agrupamento operacional, quando relevante;
- contato ou metadado relevante;
- data importante;
- status;
- acoes.

Exemplo de pacientes:

- checkbox;
- paciente;
- endereco com bairro e cidade;
- CPF;
- e-mail;
- nascimento;
- cadastro;
- atualizacao;
- status;
- acoes.

---

## 11. Lista mobile

Em telas pequenas, a tabela deve ser substituida por cards compactos.

Cada card deve conter:

- checkbox de selecao, quando houver selecao em massa;
- identificador principal;
- informacoes secundarias essenciais;
- status;
- chips de pendencia;
- acoes individuais em area separada;
- clique no card para abrir previa rapida.

Regras:

- evitar tabela horizontal como experiencia principal no mobile;
- manter informacoes suficientes para operar sem abrir detalhes a todo momento;
- botoes e checkboxes dentro do card nao devem abrir a previa acidentalmente.

---

## 12. Selecao em massa

Listas operacionais devem oferecer selecao em massa quando houver acoes aplicaveis a multiplos registros.

Comportamento esperado:

- checkbox no cabecalho seleciona todos os itens visiveis na pagina atual;
- checkbox por linha/card seleciona item individual;
- estado indeterminado quando apenas parte dos itens visiveis estiver selecionada;
- selecao deve ser limpa apos navegacao, filtro, busca, troca de pagina ou conclusao de acao;
- barra de acoes em massa aparece apenas quando ha selecao.

Barra de acoes em massa deve exibir:

- quantidade de itens selecionados;
- acoes disponiveis;
- exportacao dos selecionados, quando aplicavel;
- acao para limpar selecao.

Regras:

- acoes destrutivas ou de impacto devem exigir confirmacao;
- confirmacao deve informar quantidade de itens afetados;
- backend deve validar `ids` como array, tamanho maximo e existencia dos registros;
- limites devem evitar operacoes acidentais muito grandes.

Exemplo:

- ativar selecionados;
- desativar selecionados;
- exportar selecionados em CSV/XLSX.

---

## 13. Acoes por linha

Cada registro pode ter acoes individuais.

Regras:

- acoes primarias de leitura podem ficar no painel de previa;
- quando houver multiplas acoes, preferir um menu compacto de acoes por linha;
- o menu de acoes pode usar icone `mais acoes` ou equivalente, como `...`;
- acoes como ver detalhes, editar, ativar e desativar devem ficar dentro do menu quando o botao textual competir visualmente com os dados da linha;
- o menu pode abrir por clique e, em desktop, tambem por hover, desde que continue acessivel por teclado;
- acoes destrutivas devem abrir dialog de confirmacao;
- botoes devem parar propagacao do clique da linha;
- links devem ter `href` real quando navegam;
- botoes devem ter `aria-label` e tooltip ou label visivel quando usarem apenas icone.

Exemplo:

- editar;
- ver detalhes;
- ativar/desativar.

---

## 14. Previa rapida lateral

Ao clicar em uma linha ou card, a lista deve preferir abrir uma previa rapida em painel lateral quando o usuario precisa consultar dados sem perder contexto.

O painel deve conter:

- titulo com identificador principal;
- status;
- chips de pendencia;
- principais campos do registro;
- datas relevantes;
- acoes rapidas;
- link para detalhes completos;
- link para edicao, quando permitido.

Comportamento:

- `Enter` e `Espaco` na linha/card devem abrir a previa;
- `Esc` deve fechar o painel;
- foco deve ser gerenciado pelo componente de sheet/drawer;
- fechar o painel deve manter a lista no mesmo estado;
- acoes internas nao devem fechar ou abrir outra navegacao sem intencao clara.

Exemplo de campos para pacientes:

- nome;
- CPF;
- e-mail;
- nascimento;
- status;
- endereco;
- primeiro caso clinico;
- data de cadastro;
- data de atualizacao.

---

## 15. Chips de pendencia

Chips devem sinalizar problemas ou informacoes importantes que afetam a operacao diaria.

Regras:

- texto curto e claro;
- visual discreto, mas com tom semantico quando houver alerta operacional;
- tooltip quando a pendencia precisar de explicacao;
- exibicao compacta na tabela/card;
- exibicao tambem na previa rapida;
- limitar quantidade visivel quando houver muitas pendencias.

Tratamento visual recomendado:

- pendencias criticas ou de cadastro incompleto podem usar tom de alerta suave;
- exemplo para pendencia de endereco: texto `Endereco incompleto`, icone/indicador de alerta, fundo `#FFF7ED`, texto `#C2410C` e sem borda;
- evitar chips com aparencia de botao quando eles nao forem clicaveis;
- chips nao devem depender apenas da cor; o texto deve comunicar a pendencia.

Exemplos:

- endereco incompleto;
- sem e-mail;
- sem caso clinico;
- sem CPF;
- inativo.

Cada dominio deve definir suas proprias pendencias, mas deve manter o mesmo padrao visual e interativo.

---

## 16. Exportacao

Listas administrativas devem permitir exportacao quando os dados forem usados fora do sistema.

Comportamento esperado:

- exportar dados respeitando filtros ativos;
- exportar apenas selecionados quando houver selecao;
- oferecer formatos `CSV` e `XLSX` quando ambos forem suportados;
- nome do arquivo deve ser descritivo e conter a data da exportacao;
- exportacao deve ser feita no backend para garantir autorizacao, filtros e consistencia.

Regras de seguranca e qualidade:

- validar formato solicitado;
- validar ids selecionados;
- limitar quantidade de ids enviados em massa;
- sanitizar celulas contra formula injection;
- preservar texto numerico com zeros a esquerda;
- formatar documentos sensiveis como texto, por exemplo CPF `000.000.000-62`;
- escapar CSV corretamente;
- usar encoding compativel com planilhas, como BOM UTF-8 quando necessario;
- nao exportar campos sensiveis sem necessidade operacional.

Colunas devem ser definidas por dominio. Em listas cadastrais, recomenda-se:

- nome ou identificador;
- documento ou codigo;
- contato;
- datas relevantes;
- status;
- resumo de relacionamento principal;
- data de cadastro;
- data de atualizacao.

---

## 17. Paginacao

A paginacao deve ser numerica.

Requisitos:

- botao primeira pagina;
- botao pagina anterior;
- paginas numericas proximas da atual;
- ellipsis quando houver intervalo oculto;
- botao proxima pagina;
- botao ultima pagina;
- `aria-current="page"` na pagina atual;
- botoes desabilitados quando nao aplicaveis.

Regras:

- nao usar apenas texto `Pagina 1 de 2`;
- paginacao deve preservar busca, filtros e `per_page`;
- durante navegacao, controles devem ser desabilitados;
- se houver apenas uma pagina, a paginacao pode ser omitida.

---

## 18. Estados de carregamento

Listas devem usar skeleton loading para carregamentos que afetam a estrutura da lista.

Usar skeleton em:

- tabela desktop;
- cards mobile;
- indicadores de resumo, quando mudam com filtros;
- regioes onde a estrutura visual deve permanecer estavel.

Usar spinner em:

- botoes de acoes pontuais;
- confirmacoes em processamento;
- acoes por linha.

Regras:

- o layout nao deve saltar durante carregamento;
- skeletons devem aproximar o tamanho dos conteudos reais;
- controles que disparam nova navegacao devem ficar desabilitados durante processamento relevante;
- feedback de sucesso ou erro deve ser exibido por toast ou padrao equivalente do sistema.

---

## 19. Estados vazios

A lista deve diferenciar pelo menos dois estados vazios:

### Sem registros cadastrados

Quando nao existe nenhum registro no dominio ou no escopo padrao.

Deve exibir:

- mensagem clara;
- acao primaria para criar o primeiro registro, quando permitido.

### Sem resultados para filtros

Quando filtros ou busca nao retornam dados.

Deve exibir:

- mensagem clara;
- orientacao para revisar filtros;
- acao para limpar filtros ou busca.

---

## 20. Acessibilidade

Requisitos minimos:

- inputs com `label`;
- botoes icon-only com `aria-label`;
- linha/card clicavel com `role="button"` quando abre previa;
- suporte a `Enter` e `Espaco` para abrir previa;
- `Esc` fecha dialogs e sheets;
- foco visivel;
- checkboxes com labels acessiveis;
- badges e chips nao devem depender apenas de cor;
- tooltips devem complementar, nao substituir, texto essencial;
- dialogs de confirmacao devem ter titulo e descricao;
- controles internos da linha devem interromper propagacao de clique.

---

## 21. Contrato backend recomendado

Listas paginadas devem ter um caso de uso de aplicacao para listagem e um request para validacao.

Fluxo recomendado:

```text
React Page
  -> Controller
  -> Form Request
  -> Use Case
  -> Repository
  -> Domain / Value Objects
```

Controller:

- recebe request validado;
- chama use case;
- serializa dados para Inertia;
- nao contem regra de negocio.

Form Request:

- valida busca;
- valida filtros;
- valida pagina;
- valida `per_page`;
- valida formato de exportacao;
- valida ids de acoes em massa.

Use Case:

- orquestra listagem, exportacao e acoes;
- aplica regras do caso de uso;
- chama repositorios.

Repository:

- encapsula filtros de persistencia;
- compartilha a mesma query base entre listagem e exportacao quando possivel;
- oferece metodos explicitos para exportacao e acoes em massa.

Value Object de filtros:

- representa filtros normalizados;
- define constantes de valores permitidos;
- evita espalhar strings de filtro pela aplicacao.

---

## 22. Contrato de dados recomendado

Resposta Inertia minima:

```ts
type ListPageProps<TItem, TFilters, TSummary> = {
    items: {
        data: TItem[];
        total: number;
        per_page: number;
        current_page: number;
    };
    filters: TFilters;
    summary?: TSummary;
};
```

Cada item deve conter:

- `id`;
- campos exibidos diretamente na lista;
- campos necessarios para a previa rapida;
- status ou flags relevantes;
- datas formataveis;
- dados usados pelos chips de pendencia.

Regras:

- backend deve enviar dados ja suficientes para a previa rapida quando isso nao expuser informacao sensivel;
- formatos de data devem ser consistentes;
- frontend pode formatar exibicao local, mas nao deve inferir regra de negocio complexa.

---

## 23. Regras de UX por operacao

### Aplicar filtro

- manter busca atual, salvo decisao explicita do usuario;
- resetar pagina para 1;
- fechar dialog de filtros;
- mostrar skeleton.

### Limpar filtros

- remover filtros nao padrao;
- limpar busca se a acao for global;
- resetar pagina para 1;
- limpar selecao.

### Trocar pagina

- preservar filtros, busca e `per_page`;
- limpar selecao;
- mostrar skeleton.

### Trocar quantidade por pagina

- persistir preferencia;
- preservar filtros e busca;
- resetar pagina para 1;
- limpar selecao.

### Executar acao em massa

- exigir selecao;
- confirmar quantidade afetada;
- desabilitar botoes enquanto processa;
- exibir feedback;
- limpar selecao;
- atualizar listagem.

### Exportar

- respeitar filtros atuais;
- quando houver ids selecionados e o usuario escolher exportar selecionados, exportar apenas esses ids;
- nao alterar estado visual da lista.

---

## 24. Criterios de aceite para novas listas

Uma nova lista administrativa atende a esta especificacao quando:

### Estrutura e navegacao

- A tela possui cabecalho com titulo, descricao e acao primaria clara.
- A tela possui busca principal quando a entidade pode ter muitos registros.
- A busca usa placeholder descritivo com os campos pesquisaveis relevantes.
- A busca evita titulo e texto auxiliar permanentes quando o placeholder ja comunica a funcao.
- A busca aplica debounce ou mecanismo equivalente para evitar requisicoes excessivas.
- A busca permite limpar o termo digitado sem remover filtros estruturados, salvo quando o usuario acionar limpar tudo.
- A tela permite aplicar filtros estruturados relevantes ao dominio.
- O botao de filtros indica visualmente quando existem filtros ativos.
- Os filtros ativos aparecem como chips ou labels reconheciveis no resumo da listagem.
- A tela permite limpar filtros ativos.
- Busca, filtros, pagina atual e `per_page` sao preservados na URL quando alteram o conjunto de dados.
- Ao alterar busca, filtros ou `per_page`, a listagem volta para a primeira pagina.
- Ao trocar apenas a pagina, busca, filtros e `per_page` sao preservados.

### Dados e resumo

- A tela exibe o intervalo e o total de registros, por exemplo `Mostrando 1-15 de 248 registros`.
- A tela exibe estados vazios diferentes para base sem registros e filtros sem resultado.
- O estado vazio sem registros oferece acao primaria quando a criacao for permitida.
- O estado vazio por filtro oferece acao para limpar filtros ou busca.
- Indicadores de resumo aparecem apenas quando ajudam a operacao da lista.
- Indicadores de resumo exibem skeleton durante carregamentos que possam alterar seus valores.
- Indicadores de resumo sao removidos quando nao melhoram a decisao operacional.

### Paginacao e quantidade por pagina

- A tela usa paginacao numerica, nao apenas texto `Pagina X de Y`.
- A paginacao possui controles para primeira, anterior, paginas proximas, proxima e ultima pagina.
- A pagina atual e indicada com `aria-current="page"`.
- Controles de paginacao ficam desabilitados durante navegacoes relevantes.
- A tela permite controlar quantidade por pagina quando a lista for paginada.
- As opcoes padrao de `per_page` sao `10`, `15`, `25`, `50` e `100`, salvo justificativa do dominio.
- O valor de `per_page` e validado no backend.
- A preferencia de `per_page` e persistida no frontend e aplicada em visitas futuras.
- A persistencia de `per_page` e compativel com SSR/Inertia, acessando `localStorage` apenas no cliente.

### Visualizacao desktop e mobile

- A tela usa tabela em desktop quando ha comparacao entre colunas.
- A tela usa cards compactos em mobile quando a tabela ficaria larga demais.
- A tabela/lista exibe os campos essenciais para decisao operacional.
- A tabela separa campos secundarios em colunas proprias quando eles comprimem o identificador principal.
- O identificador principal possui hierarquia visual mais forte que os demais campos.
- Observacoes ou descricoes curtas usam tratamento secundario e menor.
- O cabecalho da tabela usa fundo neutro claro, texto compacto, uppercase e semi-bold.
- A tabela usa linhas alternadas discretas para melhorar leitura sem poluir a interface.
- O hover da linha usa fundo discreto, cursor pointer e sombra leve.
- A tabela oferece scroll horizontal quando as colunas essenciais nao couberem.
- Quando houver scroll horizontal fixo auxiliar, ele fica alinhado apenas a largura da tabela.
- O scroll horizontal fixo nao sobrepoe sidebar ou areas externas.
- O scroll horizontal fixo aparece somente quando o scroll horizontal nativo da tabela nao esta visivel.
- Ao chegar visualmente ao scroll horizontal nativo da tabela, o scroll fixo desaparece.
- Status e flags importantes usam badges ou chips legiveis.
- Texto longo e truncado possui alternativa de leitura quando for informacao relevante.
- Acoes por linha/card ficam em posicao consistente.
- Botoes, links e checkboxes dentro da linha/card nao disparam abertura da previa acidentalmente.
- O layout nao apresenta sobreposicao de elementos em desktop ou mobile.

### Selecao e acoes em massa

- A tabela/lista permite selecao individual de registros.
- A tabela/lista permite selecionar todos os itens visiveis na pagina atual.
- O checkbox de selecionar todos possui estado indeterminado quando parte dos itens visiveis esta selecionada.
- A barra de acoes em massa aparece apenas quando existe ao menos um item selecionado.
- A barra de acoes em massa informa a quantidade de itens selecionados.
- A barra de acoes em massa permite limpar a selecao.
- Acoes em massa de impacto exigem confirmacao com quantidade de itens afetados.
- Acoes em massa exibem feedback de sucesso ou erro ao usuario.
- A selecao e limpa apos concluir uma acao em massa.
- A selecao e limpa ao navegar, buscar, filtrar, trocar pagina ou trocar `per_page`.
- O backend valida `ids` selecionados, quantidade maxima, formato e existencia dos registros.

### Exportacao

- A tela permite exportar dados quando houver necessidade operacional de uso externo.
- A exportacao respeita busca e filtros aplicados.
- A exportacao permite exportar apenas registros selecionados quando houver selecao.
- A exportacao oferece `CSV` e `XLSX` quando ambos forem suportados pelo stack.
- O nome do arquivo exportado e descritivo e contem a data da exportacao.
- Campos numericos que representam documentos, codigos ou identificadores sao exportados como texto.
- Documentos com zeros a esquerda preservam os zeros na planilha, por exemplo CPF `000.000.000-62`.
- Valores exportados sao protegidos contra CSV/Excel formula injection.
- CSV escapa separadores, aspas e quebras de linha corretamente.
- XLSX define celulas textuais quando o dado nao deve ser interpretado como numero.
- O backend valida o formato solicitado e os ids selecionados.

### Previa rapida e acoes individuais

- Clicar na linha ou card abre uma previa rapida lateral quando a consulta sem sair da lista for relevante.
- `Enter` e `Espaco` na linha/card abrem a previa rapida.
- A previa rapida mostra os dados principais do registro.
- A previa rapida mostra status e chips de pendencia quando existirem.
- A previa rapida oferece acoes para ver detalhes e editar quando essas rotas existirem.
- A previa rapida oferece acoes de ativar/desativar ou equivalentes quando aplicavel.
- Acoes destrutivas ou de impacto abrem dialog de confirmacao.
- Fechar a previa mantem a lista no mesmo estado.
- Acoes individuais na tabela ficam em menu compacto quando botoes textuais chamarem atencao demais ou competirem com os dados.
- O menu de acoes individuais e acessivel por teclado e nao depende exclusivamente de hover.

### Chips de pendencia

- A tela exibe chips visuais para pendencias ou alertas operacionais relevantes.
- Chips possuem texto curto, legivel e consistente com o design system.
- Chips de alerta usam tom semantico suave e nao parecem botoes quando nao sao clicaveis.
- Chips aparecem na tabela/card e na previa rapida quando relevantes.
- Chips possuem tooltip quando a pendencia precisar de explicacao.
- A lista limita ou organiza chips para evitar poluicao visual.

### Estados de carregamento e feedback

- A listagem exibe skeleton loading durante carregamentos de busca, filtro, paginacao e troca de `per_page`.
- Skeletons preservam a estrutura visual para evitar saltos de layout.
- Spinners sao usados apenas em acoes pontuais, como botoes ou dialogs.
- Botoes relevantes ficam desabilitados durante processamento.
- Sucesso e erro sao comunicados por toast, alert ou padrao equivalente da aplicacao.

### Arquitetura e qualidade

- A implementacao mantem separacao de responsabilidades entre Controller, Request, Use Case, Repository e componentes React.
- Controllers permanecem finos e nao contem regra de negocio.
- Form Requests validam filtros, busca, pagina, `per_page`, formato de exportacao e ids selecionados.
- Use Cases orquestram listagem, exportacao e acoes em massa.
- Repositories encapsulam queries e persistencia.
- Filtros complexos usam Value Objects ou estrutura equivalente do modulo.
- A solucao respeita os limites do modulo de dominio.
- A solucao nao altera comportamento de modulos nao relacionados.
- A solucao passa nos testes relevantes de backend.
- A solucao passa em lint, typecheck e build frontend quando disponiveis.
- A solucao nao introduz regressao na listagem existente.

### Exemplo aplicado a `/admin/patients`

- A tela permite exportar CSV e XLSX respeitando filtros aplicados.
- A exportacao tambem funciona apenas para pacientes selecionados.
- A tabela/lista permite selecao individual e selecao de todos os pacientes visiveis.
- Acoes em massa de ativar e desativar funcionam com confirmacao e feedback ao usuario.
- A preferencia de quantidade por pagina e persistida e aplicada em visitas futuras.
- A listagem exibe skeleton loading durante carregamentos relevantes.
- Clicar na linha abre uma previa rapida lateral, com acoes para ver detalhes e editar.
- A tabela desktop possui coluna especifica para endereco, exibindo bairro e cidade.
- A tabela usa header cinza claro, zebra discreta, hover com sombra leve e hierarquia forte no nome.
- O scroll horizontal fixo aparece apenas quando o scroll nativo da tabela nao esta visivel.
- Acoes individuais ficam concentradas no menu de mais acoes.
- Chips visuais indicam pendencias como endereco incompleto, sem e-mail e sem caso clinico.
- A implementacao mantem separacao de responsabilidades entre Controller, Request, Use Case, Repository e componentes React.
- A solucao passa nos testes e nao introduz regressoes na listagem atual.

---

## 25. Exemplo de referencia: `/admin/patients`

A lista de pacientes implementa este padrao com:

- busca por nome, CPF, e-mail e endereco;
- filtros por status e existencia de caso clinico;
- toolbar limpa com busca, filtros, exportacao e acao primaria;
- exportacao CSV/XLSX filtrada;
- exportacao CSV/XLSX de selecionados;
- selecao individual e selecao dos visiveis;
- ativacao e desativacao em massa;
- seletor `per_page` com persistencia local;
- skeletons em tabela e cards mobile;
- painel lateral de previa;
- chips de pendencia cadastral;
- coluna de endereco com bairro e cidade;
- tabela desktop com header claro, zebra discreta e hover com sombra;
- menu compacto de acoes individuais;
- scroll horizontal fixo alinhado a tabela e exibido apenas quando o scroll nativo nao estiver visivel;
- tabela desktop e cards mobile;
- paginacao numerica;
- requests, use cases e repository methods no modulo `PatientManagement`.

Futuras listas devem copiar o comportamento, nao necessariamente os nomes ou campos especificos.
