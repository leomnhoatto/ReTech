<?php
interface RepositorioInterface {
    public function inserir(array $dados): int;
    public function listar(): array;
    public function buscar(int $id): array;
    public function atualizar(int $id,array $dados): void;
}
class Repositorio implements RepositorioInterface {
    public function __construct(private PDO $pdo,private string $tabela) {
        if (!in_array($tabela,['clientes','equipamentos','ordens_servico','coletas','compras','vendas','itens_venda'],true)) throw new InvalidArgumentException('Tabela inválida.');
    }
    public function inserir(array $dados): int {
        $campos=implode(',',array_keys($dados));
        $marcas=implode(',',array_fill(0,count($dados),'?'));
        $this->pdo->prepare("INSERT INTO $this->tabela ($campos) VALUES ($marcas)")->execute(array_values($dados));
        return (int)$this->pdo->lastInsertId();
    }
    public function listar(): array { return $this->pdo->query("SELECT * FROM $this->tabela ORDER BY id DESC")->fetchAll(); }
    public function buscar(int $id): array {
        $s=$this->pdo->prepare("SELECT * FROM $this->tabela WHERE id=? FOR UPDATE"); $s->execute([$id]);
        $r=$s->fetch(); if (!$r) throw new RuntimeException('Registro não encontrado.'); return $r;
    }
    public function atualizar(int $id,array $dados): void {
        $campos=implode(',',array_map(fn($c)=>"$c=?",array_keys($dados)));
        $this->pdo->prepare("UPDATE $this->tabela SET $campos WHERE id=?")->execute([...array_values($dados),$id]);
    }
}
