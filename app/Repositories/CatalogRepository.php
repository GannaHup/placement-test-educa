<?php

namespace Orderly\Repositories;

use Medoo\Medoo;

final class CatalogRepository
{
    private $db;
    public function __construct(Medoo $db)
    {
        $this->db = $db;
    }
    public function all(): array
    {
        return $this->db->select('products', '*', ['ORDER' => ['id' => 'ASC']]);
    }
    public function selected(array $ids): array
    {
        return $this->db->select('products', ['id','price'], ['id' => $ids]);
    }
}
