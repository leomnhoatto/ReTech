<?php
session_start();
require 'classes/Modelo.php'; require 'classes/Repositorio.php'; require 'classes/Sistema.php';
try { $s=new Sistema(require 'config.php'); } catch(PDOException $e) { exit('Não foi possível conectar. Importe sql/banco.sql e confira config.php e o MySQL.'); }
$_SESSION['token']??=bin2hex(random_bytes(24));
$menus=['inicio'=>'Início','clientes'=>'Clientes','equipamentos'=>'Equipamentos','ordens_servico'=>'Serviços','coletas'=>'Coletas','compras'=>'Compras','estoque'=>'Estoque','vendas'=>'Vendas'];
$p=$_GET['p']??'inicio'; if(!isset($menus[$p])) $p='inicio';
if($_SERVER['REQUEST_METHOD']==='POST') {
    try { if(!hash_equals($_SESSION['token'],$_POST['token']??'')) throw new RuntimeException('Sessão inválida.'); $s->executar($_POST['acao'],$_POST); $_SESSION['msg']='Operação concluída.'; }
    catch(Throwable $e) { $_SESSION['msg']=$e instanceof PDOException?'Não foi possível salvar. Verifique os dados e possíveis duplicidades.':$e->getMessage(); }
    header('Location: ?p='.$p); exit;
}
function h($v): string { return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); }
function campo($nome,$rotulo,$tipo='text',$valor='') { echo '<label>'.h($rotulo).'<input required name="'.h($nome).'" type="'.h($tipo).'" value="'.h($valor).'"'.($tipo==='number'?' min="0" step="0.01"':'').'></label>'; }
function escolha($nome,$rotulo,$opcoes) { echo '<label>'.h($rotulo).'<select required name="'.h($nome).'">'; foreach($opcoes as $k=>$v) echo '<option value="'.h($k).'">'.h($v).'</option>'; echo '</select></label>'; }
function abrir($acao) { echo '<form method="post"><input type="hidden" name="token" value="'.h($_SESSION['token']).'"><input type="hidden" name="acao" value="'.h($acao).'">'; }
function fechar($texto='Salvar') { echo '<button>'.h($texto).'</button></form>'; }
function tabela($linhas) { if(!$linhas){echo '<p>Nenhum registro.</p>';return;} echo '<div class="rolagem"><table><thead><tr>'; foreach(array_keys($linhas[0]) as $k) echo '<th>'.h(str_replace('_',' ',$k)).'</th>'; echo '</tr></thead><tbody>'; foreach($linhas as $r){echo '<tr>';foreach($r as $v)echo '<td>'.h($v??'—').'</td>';echo '</tr>';} echo '</tbody></table></div>'; }
$clientes=$s->repo('clientes')->listar(); $equip=$s->repo('equipamentos')->listar(); $opClientes=array_column($clientes,'nome','id'); $opEquip=[]; $estoque=new Estoque(); $disponiveis=[];
foreach($equip as $eq){$obj=$s->equipamento($eq); if($eq['estado']==='Cliente') $opEquip[$eq['id']]='#'.$eq['id'].' '.$obj->descricao().' — '.($opClientes[$eq['cliente_id']]??''); if($eq['estado']==='Estoque'){ $estoque->adicionar($obj); $disponiveis[]=$eq; }}
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ReTech</title><link rel="stylesheet" href="estilo.css"></head><body><aside><h2>ReTech</h2><small>Assistência e reaproveitamento</small><nav><?php foreach($menus as $k=>$v): ?><a class="<?= $p===$k?'ativo':'' ?>" href="?p=<?=h($k)?>"><?=h($v)?></a><?php endforeach; ?></nav></aside><main><h1><?=h($menus[$p])?></h1><?php if(isset($_SESSION['msg'])){echo '<p class="mensagem">'.h($_SESSION['msg']).'</p>';unset($_SESSION['msg']);} ?>
<?php
switch($p){
case 'inicio': echo '<p>Gestão de manutenção, coleta e comércio de equipamentos usados.</p><div class="indicadores">'; foreach(['Clientes'=>count($clientes),'Equipamentos'=>count($equip),'Em estoque'=>count($disponiveis),'Ordens de serviço'=>count($s->repo('ordens_servico')->listar())] as $k=>$v) echo '<section><strong>'.h($v).'</strong><p>'.h($k).'</p></section>'; echo '</div>'; break;
case 'clientes': abrir('cliente'); escolha('tipo','Tipo',['PF'=>'Pessoa física','PJ'=>'Pessoa jurídica']); campo('nome','Nome / razão social'); campo('documento','CPF / CNPJ'); campo('telefone','Telefone'); campo('endereco','Endereço'); fechar(); tabela($clientes); break;
case 'equipamentos': abrir('equipamento'); escolha('cliente_id','Proprietário',$opClientes); escolha('tipo','Tipo',array_combine(['Computador','Notebook','Impressora'],['Computador','Notebook','Impressora'])); campo('marca','Marca'); campo('modelo','Modelo'); campo('detalhes','Configuração / tecnologia'); fechar(); tabela($equip); break;
case 'ordens_servico': abrir('servico'); escolha('equipamento_id','Equipamento',$opEquip); campo('defeito','Defeito relatado'); fechar('Abrir ordem'); $linhas=$s->repo($p)->listar(); tabela($linhas); foreach($linhas as $r){if($r['situacao']==='Entregue')continue; abrir('atualizar_servico'); echo '<h3>Ordem #'.h($r['id']).'</h3><input type="hidden" name="id" value="'.h($r['id']).'">'; escolha('situacao','Nova situação',array_combine(['Aberta','Em manutenção','Concluído','Entregue'],['Aberta','Em manutenção','Concluído','Entregue'])); campo('servico','Serviço','text',$r['servico']?:'A avaliar'); campo('valor','Valor','number',$r['valor']); fechar('Atualizar');} break;
case 'coletas': abrir('coleta'); escolha('equipamento_id','Equipamento',$opEquip); escolha('motivo','Motivo',['Descarte'=>'Descarte','Venda'=>'Venda','Manutenção'=>'Manutenção']); fechar('Solicitar coleta'); $linhas=$s->repo($p)->listar(); tabela($linhas); foreach($linhas as $r){if($r['situacao']!=='Pendente')continue; abrir('finalizar_coleta'); echo '<h3>Coleta #'.h($r['id']).'</h3><input type="hidden" name="id" value="'.h($r['id']).'">'; escolha('destino','Destino autorizado',['Cliente'=>'Liberar para operação do cliente','Estoque'=>'Doação autorizada para revenda','Descarte'=>'Descarte adequado autorizado']); fechar('Finalizar');} break;
case 'compras': abrir('compra'); escolha('equipamento_id','Equipamento',$opEquip); campo('valor','Valor pago','number'); fechar('Comprar'); tabela($s->repo($p)->listar()); break;
case 'estoque': foreach($estoque->listar() as $desc) echo '<p>'.h($desc).'</p>'; tabela($disponiveis); break;
case 'vendas': abrir('venda'); escolha('cliente_id','Comprador',$opClientes); foreach($disponiveis as $eq){$id=$eq['id'];echo '<div class="item"><label><input type="checkbox" name="selecionados[]" value="'.h($id).'"> '.h($s->equipamento($eq)->descricao()).'</label><label>Preço R$ <input type="number" min="0" step="0.01" name="precos['.h($id).']"></label></div>';} fechar('Registrar venda'); tabela($s->repo('vendas')->listar()); echo '<h2>Itens vendidos</h2>'; tabela($s->repo('itens_venda')->listar()); break;
}
?></main></body></html>
