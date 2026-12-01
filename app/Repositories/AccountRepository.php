<?php

namespace Orderly\Repositories;

use Medoo\Medoo;

final class AccountRepository
{
    private $db;
    public function __construct(Medoo $db)
    {
        $this->db = $db;
    }
    public function find(string $email)
    {
        return $this->db->get('users', ['id','name','email','password'], ['email' => $email]);
    }
    public function byId(int $id)
    {
        return $this->db->get('users', ['id','name','email'], ['id' => $id]);
    }
    public function create(string $name, string $email, string $hash): array
    {
        $this->db->insert('users', ['name' => $name, 'email' => $email, 'password' => $hash]);
        return $this->byId((int) $this->db->id());
    }
    public function countAttempt(string $bucket): int
    {
        $this->db->query("INSERT INTO login_limits (bucket,attempts,started_at) VALUES (:key,1,UTC_TIMESTAMP())
            ON DUPLICATE KEY UPDATE attempts=IF(started_at < UTC_TIMESTAMP()-INTERVAL 10 MINUTE,1,attempts+1),
            started_at=IF(attempts=1,UTC_TIMESTAMP(),started_at)", [':key' => $bucket]);
        return (int) $this->db->get('login_limits', 'attempts', ['bucket' => $bucket]);
    }
    public function clear(string $bucket)
    {
        $this->db->delete('login_limits', ['bucket' => $bucket]);
    }
}
