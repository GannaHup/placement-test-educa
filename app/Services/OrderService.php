<?php

namespace Orderly\Services;

use Orderly\Infrastructure\Problem;
use Orderly\Infrastructure\Transaction;
use Orderly\Repositories\CatalogRepository;
use Orderly\Repositories\OrderRepository;

final class OrderService
{
    private $tx;
    private $orders;
    private $catalog;
    public function __construct(Transaction $tx, OrderRepository $orders, CatalogRepository $catalog)
    {
        $this->tx = $tx;
        $this->orders = $orders;
        $this->catalog = $catalog;
    }

    public function create(int $user, array $data): int
    {
        $key = $data['request_key'] ?? null;
        if (!is_string($key) || !preg_match('/^[a-f0-9]{32}$/D', $key)) {
            throw new Problem('Reopen the order form and try again.');
        }
        $existing = $this->orders->byRequest($user, $key);
        if ($existing) {
            return (int) $existing;
        }
        $ids = $data['products'] ?? [];
        $quantities = $data['quantity'] ?? [];
        if (!is_array($ids) || !$ids || count($ids) > 100 || !is_array($quantities)) {
            throw new Problem('Select at least one product.');
        }
        $lines = [];
        foreach ($ids as $raw) {
            if (!is_int($raw) && !is_string($raw)) {
                throw new Problem('Select a valid product.');
            }
            $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $inputQuantity = $quantities[$id] ?? null;
            if (!is_int($inputQuantity) && !is_string($inputQuantity)) {
                throw new Problem('Enter a whole number for each selected quantity.');
            }
            $qty = $id ? filter_var(
                $quantities[$id] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 999]]
            ) : false;
            if (!$id || !$qty || isset($lines[$id])) {
                throw new Problem('Select each product once and enter a whole quantity from 1 to 999.');
            }
            $lines[$id] = $qty;
        }
        try {
            return $this->tx->run(function () use ($lines, $user, $key) {
                $products = $this->catalog->selected(array_keys($lines));
                if (count($products) !== count($lines)) {
                    throw new Problem('A selected product is unavailable.');
                }
                $items = [];
                $total = 0;
                foreach ($products as $product) {
                    $qty = $lines[$product['id']];
                    $subtotal = $qty * (int) $product['price'];
                    $total += $subtotal;
                    if (!is_int($total) || $total > 9999999999) {
                        throw new Problem('The order exceeds the supported payment amount.');
                    }
                    $items[] = ['product_id' => $product['id'], 'quantity' => $qty,
                        'unit_price' => $product['price'], 'subtotal' => $subtotal];
                }
                return $this->orders->save($user, $key, $items, $total);
            });
        } catch (\PDOException $error) {
            if ($error->getCode() === '23000' && ($existing = $this->orders->byRequest($user, $key))) {
                return (int) $existing;
            }
            throw $error;
        }
    }
}
