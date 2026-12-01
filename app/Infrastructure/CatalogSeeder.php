<?php

namespace Orderly\Infrastructure;

use Medoo\Medoo;

final class CatalogSeeder
{
    private $db;
    private $tx;

    public function __construct(Medoo $db, Transaction $tx)
    {
        $this->db = $db;
        $this->tx = $tx;
    }

    public function run(): void
    {
        $this->tx->run(function () {
            $this->db->pdo->exec(file_get_contents(dirname(__DIR__, 2) . '/database/seeds/products.sql'));
        });
    }
}
