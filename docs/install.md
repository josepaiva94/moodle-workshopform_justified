# Instalar e atualizar

Este guia destina-se à administração do site. A versão **2.0.1** foi testada no Moodle 5.2.6 com PHP 8.3 e PostgreSQL 16.

<a class="install-link" href="/moodle-workshopform_justified/downloads/workshopform_justified-2.0.1.zip" download>Descarregar 2.0.1 em ZIP</a>

## Antes de começar

- Confirme que está a usar o Moodle 5.2 e que a atividade Workshop está disponível. A estratégia de avaliação acumulativa fornecida com o Moodle é necessária. Pode usar este plugin sem instalar o relatório Revisões da turma.
- Faça uma cópia de segurança da base de dados, dos ficheiros e do código. Ensaie a atualização numa instalação de teste.
- Use o ZIP desta página. Inclui uma única pasta `justified/`, pronta a instalar.

## Instalar pelo Moodle

1. Abra **Administração do site → Módulos → Instalar módulos**.
2. Envie o ficheiro `workshopform_justified-2.0.1.zip`. Confirme que o componente identificado é `workshopform_justified`.
3. Leia a validação e conclua a atualização da base de dados. Abra uma atividade de teste e escolha a nova estratégia.

## Instalar no servidor

Extraia o ZIP de modo a obter `public/mod/workshop/form/justified/version.php`. Execute os comandos na raiz da instalação, com o utilizador do serviço web. Escolha um único método de instalação.

```sh
php admin/cli/upgrade.php --non-interactive
php admin/cli/purge_caches.php
```

## Verificar o resultado

Crie um Workshop de teste. Na lista de estratégias, escolha **Avaliação acumulativa com justificações**. Crie um critério e pré-visualize a grelha. Confirme com um estudante de teste que uma justificação obrigatória em branco impede a entrega.

## Atualizar com segurança

Confirme a versão instalada na lista de módulos. Ao substituir os ficheiros, conserve o nome da pasta e deixe o Moodle aplicar as migrações. Ao passar da versão 1 para a 2, os critérios e a obrigatoriedade existente são preservados. Os campos adicionais começam vazios. Para reverter uma atualização com migrações, reponha o código e a base de dados correspondentes à mesma cópia.

[Conferir permissões e dados](./access.md) · [Guia de utilização](./index.md)
