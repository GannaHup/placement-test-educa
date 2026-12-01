<?php

namespace Orderly\Repositories;

use Medoo\Medoo;
use Orderly\Infrastructure\Problem;

final class OrderRepository
{
    private $db;
    public function __construct(Medoo $db)
    {
        $this->db = $db;
    }

    public function owned(int $id, int $user, bool $lock = false): array
    {
        $row = $this->db->query(
            'SELECT * FROM orders WHERE id=:id AND user_id=:user' . ($lock ? ' FOR UPDATE' : ''),
            [':id' => $id, ':user' => $user]
        )->fetch();
        if (!$row) {
            throw new Problem('Order not found.', 404);
        }
        return $row;
    }

    public function byRequest(int $user, string $key)
    {
        return $this->db->get('orders', 'id', ['user_id' => $user, 'request_key' => $key]);
    }

    public function lockForPayment(int $id): void
    {
        $this->db->query('SELECT id FROM orders WHERE id=:id FOR UPDATE', [':id' => $id])->fetchColumn();
    }

    public function save(int $user, string $key, array $items, int $total): int
    {
        $this->db->insert('orders', ['user_id' => $user, 'request_key' => $key,
            'order_number' => 'ORD-' . strtoupper(bin2hex(random_bytes(6))), 'total_amount' => $total]);
        $id = (int) $this->db->id();
        foreach ($items as &$item) {
            $item['order_id'] = $id;
        }
        unset($item);
        $this->db->insert('order_items', $items);
        return $id;
    }

    public function items(int $order): array
    {
        return $this->db->query('SELECT i.*, p.name FROM order_items i JOIN products p ON p.id=i.product_id
            WHERE i.order_id=:id ORDER BY i.id', [':id' => $order])->fetchAll();
    }

    // A successful attempt wins; otherwise the latest attempt describes the order.
    private function summarySql(): string
    {
        // Aggregate attempts once for this user's orders instead of sorting them per row.
        return "SELECT o.*, COALESCE(current_payment.status,'unpaid') AS payment_status
            FROM orders o
            LEFT JOIN (
                SELECT p.order_id, COALESCE(MAX(CASE WHEN p.status='success' THEN p.id END),MAX(p.id)) AS payment_id
                FROM payments p JOIN orders owned ON owned.id=p.order_id
                WHERE owned.user_id=:payment_user GROUP BY p.order_id
            ) latest ON latest.order_id=o.id
            LEFT JOIN payments current_payment ON current_payment.id=latest.payment_id
            WHERE o.user_id=:user";
    }

    public function history(int $user, string $status, int $page, int $size = 10): array
    {
        $sql = ' FROM (' . $this->summarySql() . ') s';
        $params = [':user' => $user, ':payment_user' => $user];
        if ($status !== '') {
            $sql .= ' WHERE s.payment_status=:status';
            $params[':status'] = $status;
        }
        $count = (int) $this->db->query('SELECT COUNT(*)' . $sql, $params)->fetchColumn();
        $pages = max(1, (int) ceil($count / $size));
        $page = min(max(1, $page), $pages);
        $rows = $this->db->query('SELECT *' . $sql . ' ORDER BY id DESC LIMIT ' . $size .
            ' OFFSET ' . (($page - 1) * $size), $params)->fetchAll();
        return compact('rows', 'count', 'page', 'pages');
    }

    public function metrics(int $user): array
    {
        $rows = $this->db->query('SELECT payment_status, COUNT(*) AS n, SUM(total_amount) AS amount FROM (' .
            $this->summarySql() . ') s GROUP BY payment_status', [':user' => $user, ':payment_user' => $user])->fetchAll();
        $distribution = ['success' => 0, 'pending' => 0, 'failed' => 0, 'unpaid' => 0];
        $amount = 0;
        foreach ($rows as $row) {
            $distribution[$row['payment_status']] = (int) $row['n'];
            if ($row['payment_status'] === 'success') {
                $amount = (int) $row['amount'];
            }
        }
        $total = array_sum($distribution);
        return ['total' => $total, 'paid' => $distribution['success'], 'unpaid' => $total - $distribution['success'],
            'amount' => $amount, 'distribution' => $distribution];
    }
}
