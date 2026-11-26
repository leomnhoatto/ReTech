<?php
class Sistema {
    public function __construct(private PDO $pdo) {}
    public function repo(string $t): Repositorio { return new Repositorio($this->pdo,$t); }
    public function cliente(array $d): Cliente { $classe=$d['tipo']==='PF'?PessoaFisica::class:PessoaJuridica::class; return new $classe($d['nome'],$d['documento'],$d['telefone'],$d['endereco']); }
    public function equipamento(array $d): Equipamento { $classe=match($d['tipo']) {'Computador'=>Computador::class,'Notebook'=>Notebook::class,'Impressora'=>Impressora::class,default=>throw new InvalidArgumentException('Tipo inválido.')}; return new $classe($d['marca'],$d['modelo'],$d['detalhes']); }
    private function exigir(bool $condicao,string $mensagem): void { if(!$condicao) throw new RuntimeException($mensagem); }
    public function executar(string $acao,array $d): void {
        $this->pdo->beginTransaction();
        try {
            $e=$this->repo('equipamentos');
            switch($acao) {
                case 'cliente': $this->repo('clientes')->inserir($this->cliente($d)->dados()); break;
                case 'equipamento': $this->repo('clientes')->buscar((int)$d['cliente_id']); $e->inserir($this->equipamento($d)->dados()+['cliente_id'=>(int)$d['cliente_id']]); break;
                case 'servico': case 'coleta': case 'compra':
                    $id=(int)$d['equipamento_id']; $eq=$e->buscar($id); $cid=(int)$eq['cliente_id'];
                    $this->exigir($eq['estado']==='Cliente' && $cid>0,'Equipamento não disponível para esta operação.');
                    $base=['cliente_id'=>$cid,'equipamento_id'=>$id];
                    if($acao==='servico') {
                        $os=new OrdemServico($this->cliente($this->repo('clientes')->buscar($cid)),$this->equipamento($eq),$d['defeito']);
                        $this->repo('ordens_servico')->inserir($base+['defeito'=>$d['defeito']]); $e->atualizar($id,['estado'=>'Manutenção']);
                    } elseif($acao==='coleta') {
                        $this->exigir(in_array($d['motivo'],['Descarte','Venda','Manutenção'],true),'Motivo inválido.');
                        $this->repo('coletas')->inserir($base+['motivo'=>$d['motivo']]); $e->atualizar($id,['estado'=>'Coleta']);
                    } else {
                        $this->exigir(is_numeric($d['valor']) && $d['valor']>0,'Valor inválido.');
                        $this->repo('compras')->inserir($base+['valor'=>$d['valor']]); $e->atualizar($id,['estado'=>'Estoque','cliente_id'=>null]);
                    } break;
                case 'atualizar_servico':
                    $r=$this->repo('ordens_servico'); $os=$r->buscar((int)$d['id']);
                    $this->exigir($os['situacao']!=='Entregue','Serviço já entregue.');
                    $this->exigir(in_array($d['situacao'],['Aberta','Em manutenção','Concluído','Entregue'],true) && is_numeric($d['valor']) && $d['valor']>=0,'Dados inválidos.');
                    $r->atualizar((int)$d['id'],['situacao'=>$d['situacao'],'servico'=>$d['servico'],'valor'=>$d['valor']]);
                    if($d['situacao']==='Entregue') $e->atualizar((int)$os['equipamento_id'],['estado'=>'Cliente']); break;
                case 'finalizar_coleta':
                    $r=$this->repo('coletas'); $c=$r->buscar((int)$d['id']); $this->exigir($c['situacao']==='Pendente','Coleta já finalizada.');
                    $dest=$d['destino']; $this->exigir(in_array($dest,['Cliente','Estoque','Descarte'],true),'Destino inválido.');
                    $this->exigir($dest==='Cliente' || $c['motivo']==='Descarte','Para venda ou manutenção, devolva ao cadastro do cliente e registre a operação correspondente.');
                    $r->atualizar((int)$d['id'],['situacao'=>'Finalizada','destino'=>$dest]);
                    $e->atualizar((int)$c['equipamento_id'],['estado'=>$dest,'cliente_id'=>$dest==='Cliente'?$c['cliente_id']:null]); break;
                case 'venda':
                    $cid=(int)$d['cliente_id']; $this->repo('clientes')->buscar($cid); $v=new Venda($cid);
                    foreach($d['selecionados']??[] as $id) { $id=(int)$id; $eq=$e->buscar($id); $this->exigir($eq['estado']==='Estoque','Equipamento indisponível.'); $v->adicionar($id,(float)($d['precos'][$id]??0)); }
                    $this->exigir(count($v->itens())>0,'Selecione equipamentos.');
                    $vid=$this->repo('vendas')->inserir(['cliente_id'=>$v->cliente(),'total'=>$v->total()]);
                    foreach($v->itens() as $item) { $this->repo('itens_venda')->inserir($item+['venda_id'=>$vid]); $e->atualizar($item['equipamento_id'],['estado'=>'Cliente','cliente_id'=>$cid]); } break;
                default: throw new InvalidArgumentException('Operação inválida.');
            }
            $this->pdo->commit();
        } catch(Throwable $erro) { $this->pdo->rollBack(); throw $erro; }
    }
}
