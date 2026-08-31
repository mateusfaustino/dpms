1. Adicionar botão “Voltar para detalhes”  
   Em edição, voltar para `/admin/patients/{id}` pode ser mais natural do que sempre voltar para a lista.

2. Padronizar com a tela de criação  
   A edição deveria usar a mesma estrutura visual da criação: seções em blocos claros, dicas de formato, máscaras, feedback de envio e layout responsivo.

3. Agrupar o formulário em seções  
   Separar `Dados pessoais`, `Contatos existentes` e `Ações` melhora a escaneabilidade e reduz carga cognitiva.

4. Usar `textarea` para Primeiro Caso  
   Como é uma descrição de até 255 caracteres, `textarea` comunica melhor o tipo de conteúdo do que um input de linha única.

5. Aplicar máscaras em CPF  
   O campo CPF deveria exibir `000.000.000-00` enquanto mantém dados limpos para envio, reduzindo erro de digitação.

6. Exibir feedback ao salvar  
   O botão já desabilita com `processing`, mas deveria mostrar `Salvando...` com spinner para visibilidade do status do sistema.

7. Prevenir perda acidental de alterações  
   Se o usuário clicar em `Cancelar` com campos alterados, abrir um modal de confirmação antes de sair.

8. Mostrar o que foi alterado ou indicar estado sem alterações  
   Desabilitar `Salvar alterações` enquanto nada mudou, ou exibir “Sem alterações pendentes”, evita ações desnecessárias.

9. Melhorar exibição de contatos existentes  
   Hoje os contatos são read-only e simples. Poderiam usar uma seção visual consistente, estado vazio, formatação de telefone e badges para `WhatsApp`/`Inativo`.

10. Explicar contato read-only  
   Se contatos ainda não podem ser editados nessa tela, a UI deveria dizer isso de forma curta: “A edição de contatos será feita em fluxo separado” ou ocultar controles ambíguos.

11. Melhorar responsividade dos contatos  
   A linha `flex` pode apertar no mobile. Melhor usar grid/coluna em telas pequenas.

12. Acessibilidade e labels  
   Campos devem ter `aria-invalid` quando houver erro, e ações como cancelar/salvar devem ter estados claros para leitores de tela.

13. Validar visualmente o mínimo necessário  
   Sem substituir o backend, pode bloquear envio quando `nome` estiver vazio ou CPF tiver quantidade claramente inválida de dígitos.

