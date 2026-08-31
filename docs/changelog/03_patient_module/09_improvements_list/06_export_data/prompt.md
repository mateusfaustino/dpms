<role>
  Engenheiro de Software Fullstack especializado em PHP, Laravel, React, Inertia, TypeScript, DDD e arquitetura monolítica modular.
</role>

<atencion>
da ultima vez que eu usei esse prompt apareceu o seguinte erro:
error during build:
Build failed with 1 error:

[plugin @laravel/vite-plugin-wayfinder]
RolldownError: Error generating types: Error: Command failed: php artisan wayfinder:generate --with-form
PHP Fatal error:  Declaration of App\Modules\PatientManagement\Presentation\Http\Requests\ExportPacientesRequest::format(): string must be compatible with Illuminate\Http\Request::format($default = 'html') in /home/dpms/htdocs/dpms.duckdns.org/app/Modules/PatientManagement/Presentation/Http/Requests/ExportPacientesRequest.php on line 61
    at error (file:///home/dpms/htdocs/dpms.duckdns.org/node_modules/rolldown/dist/shared/logs-aMKUxRpj.mjs:147:24)
    at PluginContextImpl.error (file:///home/dpms/htdocs/dpms.duckdns.org/node_modules/rolldown/dist/shared/bindingify-input-options-ClrST5Xx.mjs:95:10)
    at runCommand (file:///home/dpms/htdocs/dpms.duckdns.org/node_modules/@laravel/vite-plugin-wayfinder/dist/index.mjs:2101:15)
    at async plugin (file:///home/dpms/htdocs/dpms.duckdns.org/node_modules/rolldown/dist/shared/bindingify-input-options-ClrST5Xx.mjs:1069:4)
    at async plugin.<computed> (file:///home/dpms/htdocs/dpms.duckdns.org/node_modules/rolldown/dist/shared/bindingify-input-options-ClrST5Xx.mjs:1625:12)
    at aggregateBindingErrorsIntoJsError (file:///home/dpms/htdocs/dpms.duckdns.org/node_modules/rolldown/dist/shared/error-BuvQYXuZ.mjs:48:18)
    at unwrapBindingResult (file:///home/dpms/htdocs/dpms.duckdns.org/node_modules/rolldown/dist/shared/error-BuvQYXuZ.mjs:18:128)
    at #build (file:///home/dpms/htdocs/dpms.duckdns.org/node_modules/rolldown/dist/shared/rolldown-build-CrPk_lZe.mjs:3246:34)
    at async buildEnvironment (file:///home/dpms/htdocs/dpms.duckdns.org/node_modules/vite/dist/node/chunks/node.js:33253:64)
    at async Object.build (file:///home/dpms/htdocs/dpms.duckdns.org/node_modules/vite/dist/node/chunks/node.js:33675:19)
    at async Object.buildApp (file:///home/dpms/htdocs/dpms.duckdns.org/node_modules/vite/dist/node/chunks/node.js:33672:153)
    at async CAC.<anonymous> (file:///home/dpms/htdocs/dpms.duckdns.org/node_modules/vite/dist/node/cli.js:777:3) {
  errors: [Getter/Setter]
}

Ao executar novamente procure evitar esse erro.
<atencion>

<context>
  A página /admin/patients já possui listagem paginada de pacientes, busca, filtros básicos, cards de resumo, ações por linha e exibição de dados como nome, CPF, e-mail, nascimento, status, endereço resumido e primeiro caso clínico.

  A próxima evolução da tela deve melhorar a operação diária de gestão de pacientes, especialmente quando há muitos registros. O usuário administrativo precisa exportar dados respeitando os filtros aplicados, selecionar pacientes em massa, controlar a quantidade de itens por página, perceber carregamentos com mais clareza, consultar detalhes rapidamente sem sair da listagem e identificar pendências cadastrais por meio de chips visuais.

  As melhorias devem respeitar o módulo PatientManagement, os padrões de DDD descritos em docs\spec\DDD\DDD_monolito_modular.md e as 10 heurísticas de Nielsen documentadas em docs\spec\heuristics.
</context>

<goal>
  Melhorar a experiência e a produtividade da página /admin/patients implementando exportação filtrada, ações em massa, preferência de paginação, skeleton loading, prévia rápida lateral e chips de pendências cadastrais.
</goal>

<instructions>
  1. Analise a implementação atual da rota /admin/patients antes de alterar o código.
     - Identifique o componente React/Inertia da listagem.
     - Identifique o controller, request, use case, repository e value objects envolvidos na listagem.
     - Reaproveite padrões já existentes na página e em telas administrativas similares.

  2. Permita exportação CSV/XLSX com filtros aplicados.
     - Criar uma ação de exportação no backend para pacientes.
     - A exportação deve respeitar os mesmos filtros ativos da listagem, incluindo status, caso clínico e busca.
     - Disponibilizar no frontend botões ou menu de exportação para CSV e XLSX.
     - O nome do arquivo deve ser descritivo e conter a data da exportação.
     - Exportar colunas úteis para operação: nome, CPF, e-mail, data de nascimento, status, primeiro caso, endereço, data de cadastro e data de atualização.
     - Garantir que os valores sejam tratados corretamente para planilhas, evitando quebra de CSV, injeção de fórmulas e dados mal formatados.
     - Caso o projeto ainda não possua biblioteca XLSX, escolher uma solução simples e compatível com o stack atual, evitando dependências desnecessárias.

  3. Adicionar seleção em massa para ativar, desativar e exportar pacientes.
     - Incluir checkbox no cabeçalho da tabela para selecionar todos os pacientes visíveis na página.
     - Incluir checkbox por linha, sem quebrar a navegação por clique na linha.
     - Exibir uma barra de ações em massa quando houver pacientes selecionados.
     - Permitir desativar pacientes selecionados.
     - Permitir ativar pacientes selecionados, inclusive quando a listagem estiver filtrada por inativos.
     - Permitir exportar apenas os pacientes selecionados em CSV/XLSX.
     - Antes de ativar/desativar em massa, exibir confirmação clara com a quantidade de pacientes afetados.
     - Após concluir uma ação em massa, limpar a seleção e atualizar a listagem.
     - Tratar estados de erro e sucesso com feedback visual consistente com o restante da aplicação.

  4. Salvar preferência de quantidade por página.
     - Adicionar seletor de quantidade por página com opções como 10, 15, 25, 50 e 100.
     - Persistir a preferência do usuário no frontend usando localStorage, mantendo compatibilidade com SSR/Inertia.
     - Enviar per_page para o backend e validar o valor permitido no request.
     - Ao mudar a quantidade por página, voltar para a primeira página mantendo os filtros atuais.
     - Preservar a preferência em novas visitas à tela.

  5. Adicionar skeleton loading no lugar de feedback baseado apenas em spinner.
     - Durante navegações da listagem, filtros, busca, paginação e troca de per_page, exibir skeletons na tabela/lista e nos cards principais quando apropriado.
     - Manter a estrutura visual da página estável durante o carregamento para evitar saltos de layout.
     - Usar o componente de skeleton existente em resources\js\components\ui\skeleton.tsx.
     - Spinners ainda podem ser usados em botões de ações pontuais, mas a listagem deve ter feedback visual mais contextual.

  6. Criar painel lateral de prévia rápida do paciente ao clicar na linha.
     - Ao clicar em uma linha da tabela ou card mobile, abrir um painel lateral com uma prévia do paciente em vez de navegar imediatamente para a página de detalhes.
     - O painel deve mostrar dados principais: nome, CPF, e-mail, nascimento, status, endereço, primeiro caso clínico, data de cadastro e atualização.
     - Incluir ações rápidas no painel: ver detalhes, editar, ativar/desativar quando aplicável.
     - Manter acessibilidade por teclado: Enter ou Espaço na linha devem abrir a prévia.
     - Garantir que botões, links e checkboxes dentro da linha não disparem a abertura da prévia acidentalmente.
     - Usar um componente de sheet/drawer já existente no projeto, se disponível.

  7. Adicionar chips visuais de pendências cadastrais.
     - Exibir chips compactos na listagem e na prévia rápida para sinalizar:
       - Endereço incompleto.
       - Sem e-mail.
       - Sem caso clínico.
       - Sem CPF, se aplicável ao domínio.
       - Inativo, quando relevante.
     - Os chips devem ser legíveis, discretos e consistentes com o design system atual.
     - Cada chip deve ter texto claro e, quando útil, tooltip explicando a pendência.
     - Evitar poluição visual: se houver muitas pendências, priorizar as mais relevantes ou quebrar a linha de forma responsiva.

  8. Ajustar backend respeitando a arquitetura modular.
     - Manter regras de listagem, exportação e ações em massa no módulo PatientManagement.
     - Usar Form Requests para validar filtros, per_page, formato de exportação e ids selecionados.
     - Criar ou evoluir Use Cases para exportação e ativação/desativação em massa.
     - Reaproveitar repositories existentes quando possível, adicionando métodos explícitos quando necessário.
     - Não colocar regras de negócio diretamente no controller.

  9. Garantir qualidade de UX e acessibilidade.
     - Seguir as heurísticas de Nielsen, especialmente visibilidade do status do sistema, controle e liberdade do usuário, prevenção de erros e reconhecimento em vez de memorização.
     - Usar labels, aria-labels e estados disabled/processing corretamente.
     - Garantir que o layout funcione em desktop e mobile.
     - Evitar sobreposição de elementos, quebra de texto em botões e mudanças bruscas de layout.

  10. Validar a implementação.
      - Rodar testes automatizados relevantes do backend.
      - Rodar lint/typecheck/build do frontend quando disponível.
      - Criar ou atualizar testes para filtros com per_page, exportação filtrada e ações em massa.
      - Testar manualmente os fluxos principais: exportar com filtro, selecionar em massa, ativar/desativar em massa, mudar per_page, abrir prévia rápida e visualizar chips.
</instructions>

<acceptance_criteria>
  - A tela /admin/patients permite exportar CSV e XLSX respeitando filtros aplicados.
  - A exportação também funciona apenas para pacientes selecionados.
  - A tabela/lista permite seleção individual e seleção de todos os itens visíveis.
  - Ações em massa de ativar e desativar funcionam com confirmação e feedback ao usuário.
  - A preferência de quantidade por página é persistida e aplicada em visitas futuras.
  - A listagem exibe skeleton loading durante carregamentos relevantes.
  - Clicar na linha abre uma prévia rápida lateral, com ações para ver detalhes e editar.
  - Chips visuais indicam pendências como endereço incompleto, sem e-mail e sem caso clínico.
  - A implementação mantém separação de responsabilidades entre Controller, Request, Use Case, Repository e componentes React.
  - A solução passa nos testes e não introduz regressões na listagem atual.
</acceptance_criteria>

<rules>
  - No frontend, siga as diretrizes das 10 Heurísticas de Nielsen descritas nos arquivos da pasta docs\spec\heuristics.
  - No backend, siga as diretrizes do arquivo docs\spec\DDD\DDD_monolito_modular.md.
  - Seguir SOLID, Clean Code e PSR-12 em PHP, além dos padrões TypeScript/React já existentes no projeto.
  - Garantir segurança contra vulnerabilidades comuns, incluindo OWASP Top 10.
  - Proteger exportações contra CSV/Excel formula injection.
  - Validar e limitar entradas vindas do usuário, especialmente ids em massa, formato de exportação e per_page.
  - Evitar dependências novas quando o projeto já oferece alternativa adequada.
  - Não alterar comportamento de módulos não relacionados.
  - Não remover funcionalidades existentes da listagem.
</rules>
