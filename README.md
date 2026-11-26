# ReTech
Projeto acadêmico de Programação II: gestão de assistência técnica, coleta e comércio de equipamentos usados.

## Instalação no Windows
1. Instale XAMPP com PHP 8 ou superior e MySQL/MariaDB.
2. Extraia a pasta retech para C:\xampp\htdocs\retech.
3. Inicie Apache e MySQL no painel XAMPP.
4. Acesse http://localhost/phpmyadmin e importe sql/banco.sql.
5. Abra http://localhost/retech no navegador.
6. Se necessário, ajuste usuário, senha e porta em config.php. O padrão é root sem senha, porta 3306, somente para ambiente local.
7. Abra a pasta no VS Code para estudar o código.

## Organização
- classes/Modelo.php: entidades e relacionamentos POO.
- classes/Repositorio.php: interface e implementação de persistência reutilizável.
- classes/Sistema.php: regras de negócio e transações.
- config.php: conexão PDO.
- index.php: interface e tratamento de formulários.
- estilo.css: apresentação visual.
- sql/banco.sql: estrutura do banco.
- docs/: documentação e roteiro de demonstração.
- testes/modelo.php: testes independentes do banco. Execute `C:\xampp\php\php.exe testes/modelo.php` na pasta do projeto.

## Limites
Sistema acadêmico local, sem autenticação. Cada coleta registra um equipamento. Compras e doações autorizadas entram no estoque; vendas transferem a propriedade ao comprador. A coleta para manutenção ou venda deve ser finalizada liberando o equipamento para a respectiva operação. 


