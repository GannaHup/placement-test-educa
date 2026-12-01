<?php

namespace Orderly\Controllers;

use Orderly\Infrastructure\Problem;
use Orderly\Infrastructure\View;
use Orderly\Repositories\CatalogRepository;
use Orderly\Repositories\OrderRepository;
use Orderly\Repositories\PaymentRepository;
use Orderly\Services\OrderService;

final class WorkspaceController
{
    private $view;
    private $catalog;
    private $orders;
    private $payments;
    private $service;

    public function __construct(
        View $view,
        CatalogRepository $catalog,
        OrderRepository $orders,
        PaymentRepository $payments,
        OrderService $service
    ) {
        $this->view = $view;
        $this->catalog = $catalog;
        $this->orders = $orders;
        $this->payments = $payments;
        $this->service = $service;
    }

    public function dashboard($req, $res)
    {
        $id = $req->getAttribute('userId');
        return $this->view->render($res, 'dashboard/index', [
            'title' => 'Dashboard',
            'metrics' => $this->orders->metrics($id),
            'recent' => $this->payments->recent($id)
        ]);
    }

    public function products($req, $res)
    {
        return $this->view->render($res, 'products/index', ['title' => 'Products', 'products' => $this->catalog->all()]);
    }

    public function form($req, $res)
    {
        $id = filter_var($req->getQueryParam('product'), FILTER_VALIDATE_INT);
        return $this->orderForm($res, ['products' => $id ? [$id] : []]);
    }
    private function orderForm($res, array $input, string $error = '', int $status = 200)
    {
        return $this->view->render($res, 'orders/create', [
            'title' => 'Create order',
            'products' => $this->catalog->all(),
            'input' => $input,
            'error' => $error,
            'key' => bin2hex(random_bytes(16))
        ], $status);
    }

    public function create($req, $res)
    {
        $body = (array) $req->getParsedBody();
        try {
            $id = $this->service->create($req->getAttribute('userId'), $body);
        } catch (Problem $error) {
            return $this->orderForm($res, $body, $error->getMessage(), $error->getCode());
        }
        return $res->withRedirect('/orders/' . $id, 303);
    }

    public function history($req, $res)
    {
        $status = $req->getQueryParam('status', '');
        if (!in_array($status, ['', 'unpaid', 'success', 'pending', 'failed'], true)) {
            throw new Problem('Unknown order filter.', 400);
        }
        $page = filter_var($req->getQueryParam('page', 1), FILTER_VALIDATE_INT) ?: 1;
        $data = $this->orders->history($req->getAttribute('userId'), $status, $page);
        return $this->view->render($res, 'orders/history', $data + ['title' => 'Orders', 'status' => $status]);
    }

    public function detail($req, $res, $args)
    {
        $order = $this->orders->owned((int) $args['id'], $req->getAttribute('userId'));
        return $this->view->render(
            $res,
            'orders/detail',
            [
                'title' => 'Order detail',
                'order' => $order,
                'items' => $this->orders->items($order['id']),
                'history' => $this->payments->history($order['id']),
                'current' => $this->payments->current($order['id'])
            ]
        );
    }
}
