<?php

namespace Orderly\Repositories;

use Medoo\Medoo;

final class PaymentRepository
{
    private $db;
    public function __construct(Medoo $db)
    {
        $this->db = $db;
    }
    public function history(int $order): array
    {
        return $this->db->select('payments', '*', ['order_id' => $order,'ORDER' => ['id' => 'DESC']]);
    }
    public function current(int $order)
    {
        return $this->db->query("SELECT * FROM payments WHERE order_id=:id
            ORDER BY (status='success') DESC,id DESC LIMIT 1", [':id' => $order])->fetch();
    }
    public function byReference(string $reference, bool $lock = false)
    {
        return $this->db->query('SELECT * FROM payments WHERE provider_reference=:ref' .
            ($lock ? ' FOR UPDATE' : ''), [':ref' => $reference])->fetch();
    }
    public function openForOrder(int $order)
    {
        return $this->db->get('payments', '*', ['order_id' => $order, 'checkout_open' => 1]);
    }

    public function claimProviderCheck(int $id): bool
    {
        return $this->db->query('UPDATE payments SET provider_checked_at=UTC_TIMESTAMP(), updated_at=updated_at
            WHERE id=:id AND (provider_checked_at IS NULL OR provider_checked_at <= UTC_TIMESTAMP() - INTERVAL 5 SECOND)',
            [':id' => $id])->rowCount() === 1;
    }
    public function reserve(array $order, string $provider): array
    {
        $ref = 'PAY-' . strtoupper(bin2hex(random_bytes(12)));
        $this->db->insert('payments', ['order_id' => $order['id'], 'provider_reference' => $ref,
            'provider' => $provider, 'amount' => $order['total_amount']]);
        return $this->byReference($ref);
    }
    public function update(int $id, array $values)
    {
        $this->db->update('payments', $values, ['id' => $id]);
    }

    public function rejectUnbound(int $id): void
    {
        $this->db->update('payments', ['status' => 'failed', 'checkout_open' => 0],
            ['id' => $id, 'checkout_open' => 1, 'checkout_token' => null, 'provider_transaction_id' => null]);
    }

    public function recent(int $user): array
    {
        return $this->db->query('SELECT p.*, o.order_number FROM payments p JOIN orders o ON o.id=p.order_id
            WHERE o.user_id=:user ORDER BY p.updated_at DESC, p.id DESC LIMIT 6', [':user' => $user])->fetchAll();
    }
}
