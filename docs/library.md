# Biblioteca e importação

Reutilize uma grelha noutra disciplina ou prepare critérios numa folha de cálculo. A importação **acrescenta** os critérios no fim da grelha atual.

## Copiar de outro Workshop

1. Guarde a grelha antes de sair do editor. Durante a configuração, abra a biblioteca de grelhas.
2. Escolha um Workshop visível em que também possa editar a grelha.
3. Pré-visualize notas, pesos, regras e perguntas. Confirme uma vez e volte a abrir a grelha de destino.

A cópia transfere texto simples e regras. Anexos e formatação rica ficam de fora. A importação fecha após a primeira revisão concluída.

## Importar CSV ou Excel

[Descarregar o exemplo CSV](/exemplo.csv) com três critérios. Use UTF-8 no CSV. Em XLSX, coloque os critérios na primeira folha. O limite é de 1 MiB e 100 critérios.

| Coluna | Como preencher |
| --- | --- |
| `description` | Enunciado do critério. |
| `grade` | Máximo, 0 para comentário ou ID negativo de uma escala disponível no destino. |
| `weight` | Peso permitido pelo Workshop. |
| `required` | 1 para obrigatório ou 0 para usar uma condição. |
| `condition` | `never`, `below` ou `above`. Use `never` com obrigatoriedade permanente. |
| `threshold` | Limite da condição. |
| `minwords` | Inteiro entre 0 e 9999. |
| `guidance` | Pergunta orientadora. |
| `questions`, `levels` | Uma pergunta ou nível por linha na mesma célula. |

Mantenha os nomes e a ordem das colunas. Em CSV, use aspas para células com vírgulas ou quebras de linha. Depois de carregar, verifique a pré-visualização antes de confirmar.

## Voltar a usar

Exporte a grelha atual em CSV na biblioteca. Guarde uma cópia antes de alterar níveis ou pesos. Se mudar de site, confirme os identificadores das escalas no destino.
