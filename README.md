# Depósito Manager

Sistema de controle de estoque para depósito e mercado pequeno, feito em PHP e MySQL.

Comecei esse projeto porque trabalho com estoque e via muita coisa sendo controlada em caderno ou planilha solta. A ideia é ter num lugar só o que tem no estoque, o que está acabando, o que foi comprado e quanto está sendo gasto.

Aqui está só a base do sistema: login, menu, painel inicial e cadastro de produtos e categorias. A versão completa tem também compras, histórico, curva ABC, fornecedores, previsão de gastos e relatórios, mas essa parte não subi. Então alguns itens do menu não abrem.

## Tecnologias

PHP (PDO), MySQL, HTML, CSS, JavaScript e Chart.js.

## Para rodar

1. Coloque a pasta no `htdocs` do XAMPP
2. Crie um banco chamado `deposito_manager`
3. Ajuste usuário e senha em `config/database.php`
4. Abra `http://localhost/deposito-manager/`

Mais detalhes no `APRESENTACAO.txt`.
