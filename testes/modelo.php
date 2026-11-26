<?php
require __DIR__.'/../classes/Modelo.php';
function verificar(bool $ok,string $nome): void { if(!$ok) throw new RuntimeException($nome); echo "OK: $nome\n"; }
$c=new PessoaFisica('Ana','123','999','Rua A');
$e=new Impressora('Epson','L3150','Jato de tinta');
verificar($c->dados()['tipo']==='PF','Herança de cliente');
verificar(str_contains($e->descricao(),'Impressão'),'Polimorfismo');
$o=new OrdemServico($c,$e,'Falha'); verificar(str_contains($o->resumo(),'Ana'),'Associação');
$estoque=new Estoque(); $estoque->adicionar($e); verificar(count($estoque->listar())===1,'Agregação');
$v=new Venda(1); $v->adicionar(1,100); $v->adicionar(2,200); verificar($v->total()===300.0,'Composição e total');
try { $v->adicionar(1,100); throw new LogicException('Duplicidade aceita'); } catch(InvalidArgumentException $e) { echo "OK: validação de duplicidade\n"; }
