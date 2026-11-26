<?php
abstract class Cliente {
    public function __construct(private string $nome, private string $documento, private string $telefone, private string $endereco) {
        if (trim($nome)==='' || trim($documento)==='') throw new InvalidArgumentException('Informe nome e documento.');
    }
    abstract public function tipo(): string;
    public function dados(): array { return ['nome'=>$this->nome,'documento'=>$this->documento,'telefone'=>$this->telefone,'endereco'=>$this->endereco,'tipo'=>$this->tipo()]; }
}
class PessoaFisica extends Cliente { public function tipo(): string { return 'PF'; } }
class PessoaJuridica extends Cliente { public function tipo(): string { return 'PJ'; } }
abstract class Equipamento {
    public function __construct(private string $marca, private string $modelo, private string $detalhes) {
        if (trim($marca)==='' || trim($modelo)==='') throw new InvalidArgumentException('Informe marca e modelo.');
    }
    abstract public function tipo(): string;
    abstract public function descricao(): string;
    protected function nome(): string { return $this->marca.' '.$this->modelo; }
    protected function detalhes(): string { return $this->detalhes; }
    public function dados(): array { return ['marca'=>$this->marca,'modelo'=>$this->modelo,'detalhes'=>$this->detalhes,'tipo'=>$this->tipo()]; }
}
class Computador extends Equipamento {
    public function tipo(): string { return 'Computador'; }
    public function descricao(): string { return $this->nome().' | Configuração: '.$this->detalhes(); }
}
class Notebook extends Equipamento {
    public function tipo(): string { return 'Notebook'; }
    public function descricao(): string { return $this->nome().' | Configuração/bateria: '.$this->detalhes(); }
}
class Impressora extends Equipamento {
    public function tipo(): string { return 'Impressora'; }
    public function descricao(): string { return $this->nome().' | Impressão: '.$this->detalhes(); }
}
class OrdemServico {
    public function __construct(private Cliente $cliente, private Equipamento $equipamento, private string $defeito) {
        if (trim($defeito)==='') throw new InvalidArgumentException('Informe o defeito.');
    }
    public function resumo(): string { return $this->cliente->dados()['nome'].' - '.$this->equipamento->descricao().' - '.$this->defeito; }
}
class Estoque {
    private array $equipamentos=[];
    public function adicionar(Equipamento $equipamento): void { $this->equipamentos[]=$equipamento; }
    public function listar(): array { return array_map(fn(Equipamento $e)=>$e->descricao(),$this->equipamentos); }
}
class ItemVenda {
    public function __construct(private int $equipamento, private float $valor) { if ($valor<=0) throw new InvalidArgumentException('Valor de venda deve ser positivo.'); }
    public function dados(): array { return ['equipamento_id'=>$this->equipamento,'valor'=>$this->valor]; }
}
class Venda {
    private array $itens=[];
    public function __construct(private int $cliente) {}
    public function adicionar(int $equipamento,float $valor): void {
        foreach($this->itens as $item) if($item->dados()['equipamento_id']===$equipamento) throw new InvalidArgumentException('Equipamento repetido.');
        $this->itens[]=new ItemVenda($equipamento,$valor);
    }
    public function itens(): array { return array_map(fn(ItemVenda $i)=>$i->dados(),$this->itens); }
    public function total(): float { return array_sum(array_column($this->itens(),'valor')); }
    public function cliente(): int { return $this->cliente; }
}
