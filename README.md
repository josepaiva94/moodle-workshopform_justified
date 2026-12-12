# Avaliação acumulativa com justificações · 2.0.1

**Accumulative grading with justifications** · Moodle Workshop 5.2 · [José Carlos Paiva](https://github.com/josepaiva94)

Set a justification rule per criterion, ask guiding questions and reuse assessment forms.

[Guia em português](https://josepaiva94.github.io/moodle-workshopform_justified/) · [English guide](https://josepaiva94.github.io/moodle-workshopform_justified/en/) · [Demonstração](https://josepaiva94.github.io/moodle-workshopform_justified/demo.html) · [Download ZIP](https://josepaiva94.github.io/moodle-workshopform_justified/downloads/workshopform_justified-2.0.1.zip)

Estratégia de avaliação do Workshop para Moodle 5.2, testada em 5.2.6. Inclui português de Portugal e inglês. Usa o Workshop e a estratégia de avaliação acumulativa fornecidos pelo Moodle. O relatório Revisões da turma é opcional.

## Instalação e atualização

Instale o ZIP em Administração do site → Módulos → Instalar módulos ou coloque a pasta `justified` em `public/mod/workshop/form/`. Conclua a atualização do Moodle. A atualização da versão 1 mantém os critérios e a obrigatoriedade existente. Os novos campos ficam por preencher. Atividades com outra estratégia mantêm a respetiva grelha.

## Configurar uma grelha

1. Escolha **Avaliação acumulativa com justificações** ao criar a atividade. Abra **Editar grelha de avaliação** com a permissão `mod/workshop:editdimensions`.
2. Indique o critério e escolha a nota máxima, uma escala ou a opção sem nota. A ponderação funciona como na estratégia acumulativa. Um critério sem nota não entra no cálculo conjunto. Se **todos** forem qualitativos, a conclusão da revisão dá o valor interno de 100%, como na estratégia Comentários. Para um exercício exclusivamente formativo, defina a nota do trabalho como zero nas configurações do Workshop.
3. Marque **Exigir justificação escrita** para a exigir sempre. Para a exigir apenas em certas notas, deixe a caixa desmarcada e abra **Mostrar mais**. Escolha *Inferior a* ou *Superior a*. O limite é estrito. Por exemplo, com limite inferior a 6, uma nota de 6 dispensa a justificação. Numa escala, a primeira posição corresponde a 1.
4. Substitua a etiqueta genérica por uma pergunta orientadora. O mínimo de palavras aplica-se à justificação principal quando preenchida ou obrigatória. Zero desliga o mínimo. O revisor vê a contagem e o efeito da nota enquanto escreve. A validação também é feita no servidor.
5. Escreva até dez perguntas adicionais, uma por linha. Comece as obrigatórias com um asterisco. Estas respostas são independentes da justificação principal.
6. Para criar uma rubrica, use uma nota numérica e escreva um nível por linha. Inclua zero e o máximo, sem repetir pontuações. O revisor só pode escolher os níveis indicados. Com o campo vazio, usa-se o menu de notas habitual.
7. Guarde e pré-visualize antes de abrir as entregas. Evite alterar os níveis e as perguntas depois das primeiras revisões. Os enunciados identificam as respostas guardadas. Não é possível remover um critério com revisões.

Exemplo de níveis para um máximo de 10 pontos

```text
0: Não identifica fontes
5: Identifica fontes, sem relacioná-las com a proposta
10: Relaciona as fontes com as decisões tomadas
```

## Biblioteca de grelhas

A biblioteca está disponível a partir do editor. Guarde as alterações antes de sair da grelha. Na fase de configuração, antes da primeira revisão concluída, pode copiar a grelha de outro Workshop visível que tenha autorização para editar, mesmo noutra disciplina. Pode igualmente importar um CSV em UTF-8 ou um XLSX, até 1 MiB e 100 critérios. Use a primeira folha e a linha de cabeçalhos do modelo.

```text
description,grade,weight,required,condition,threshold,minwords,guidance,questions,levels
Fundamentação,10,2,1,never,0,5,Que fontes sustentam a proposta?,,
Clareza,10,1,0,below,6,0,Como melhoraria a estrutura?,,
Sugestões ao autor,0,0,0,never,0,0,,* Que melhoria sugere?,
```

- `grade` indica o máximo ou zero para comentário. Um valor negativo identifica uma escala disponível no destino através do seu ID com sinal negativo.
- `weight` deve ser uma ponderação válida do Workshop. `required` aceita 1 ou 0. Se for 1, use `never` na regra condicional.
- `condition` aceita `never`, `below` ou `above`. `threshold` é o limite da regra e `minwords` admite valores inteiros de 0 a 9999.
- `guidance`, `questions` e `levels` são texto. Use aspas em CSV quando uma célula contém vírgulas ou quebras de linha.

A pré-visualização mostra a nota, as regras e as perguntas. A confirmação acrescenta os critérios ao fim da grelha. A biblioteca copia o texto e as regras, sem anexos ou formatação rica. A grelha atual pode ser exportada em CSV.

## Dados e testes

Os critérios, as regras e os ficheiros do editor acompanham a cópia de segurança do Workshop. As notas e respostas são guardadas nos registos de avaliação do Moodle. As respostas adicionais aparecem no comentário com o respetivo enunciado. Os testes em `tests/` cobrem a edição, a validação, a classificação, a reedição, a importação e a duplicação da atividade.

## Autoria e licença · Author and licence

José Carlos Paiva · 2026. O código original está disponível sob [MIT](LICENSE) ou [GPL v3 ou posterior](COPYING.txt). A documentação original e o site usam MIT. A estratégia inclui adaptações do Moodle sob GPL v3 ou posterior, com os créditos de origem preservados. Consulte [o âmbito de cada licença](NOTICE.md).

Original code is available under MIT or GPL v3 or later. Original documentation is MIT licensed. Moodle-derived files remain under GPL v3 or later. See [NOTICE.md](NOTICE.md) for the scope of each licence.
