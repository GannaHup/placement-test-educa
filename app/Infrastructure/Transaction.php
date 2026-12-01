<?php

namespace Orderly\Infrastructure;

use Medoo\Medoo;

final class Transaction
{
    private $db;
    public function __construct(Medoo $db)
    {
        $this->db = $db;
    }

    public function run(callable $work)
    {
        $this->db->pdo->beginTransaction();
        try {
            $result = $work();
            $this->db->pdo->commit();
            return $result;
        } catch (\Throwable $error) {
            $this->db->pdo->rollBack();
            throw $error;
        }
    }
}
