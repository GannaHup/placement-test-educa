<?php

namespace Orderly\Controllers;

use Orderly\Infrastructure\Problem;
use Orderly\Infrastructure\View;
use Orderly\Repositories\OrderRepository;
use Orderly\Services\PaymentService;
use Orderly\Services\Payment\Checkout;
use Psr\Log\LoggerInterface;

final class PaymentController
{
    private $view;
    private $orders;
    private $service;
    private $logger;
    private $clientKey;

    public function __construct(View $view, OrderRepository $orders, PaymentService $service, LoggerInterface $logger, string $clientKey)
    {
        $this->view = $view;
        $this->orders = $orders;
        $this->service = $service;
        $this->logger = $logger;
        $this->clientKey = $clientKey;
    }

    public function page($req, $res, $args)
    {
        $order = $this->orders->owned((int) $args['id'], $req->getAttribute('userId'));
        $state = $this->service->status($order['id'], $req->getAttribute('userId'));
        $payment = $state['payment'];
        if ($state['status'] === 'success') {
            return $res->withRedirect($state['result_url'], 303);
        }
        return $this->view->render($res->withHeader('Cache-Control', 'no-store'), 'orders/payment', [
            'title' => 'Checkout', 'order' => $order, 'payment' => $payment, 'paymentState' => $state,
            'clientKey' => $this->clientKey,
            'checkoutActive' => $payment && $payment['status'] === 'pending'
                && $payment['checkout_open'] && $payment['checkout_token'],
            'checkoutExpired' => $payment && Checkout::isExpired($payment),
        ]);
    }

    public function start($req, $res, $args)
    {
        $payment = $this->service->start((int) $args['id'], $req->getAttribute('userId'));
        $path = $payment['status'] !== 'pending' || Checkout::isExpired($payment) ? 'result' : 'payment';
        return $res->withRedirect('/orders/' . (int) $args['id'] . '/' . $path, 303);
    }

    public function result($req, $res, $args)
    {
        $order = $this->orders->owned((int) $args['id'], $req->getAttribute('userId'));
        $state = $this->service->status($order['id'], $req->getAttribute('userId'));
        return $this->view->render($res->withHeader('Cache-Control', 'no-store'), 'orders/result', [
            'title' => 'Payment result', 'order' => $order, 'payment' => $state['payment'], 'paymentState' => $state,
        ]);
    }

    public function status($req, $res, $args)
    {
        $state = $this->service->status((int) $args['id'], $req->getAttribute('userId'));
        unset($state['payment']);
        return $res->withJson($state)->withHeader('Cache-Control', 'no-store');
    }

    public function returned($req, $res, $args)
    {
        return $res->withRedirect($this->service->returnTarget($args['reference']), 303)
            ->withHeader('Cache-Control', 'no-store')->withHeader('Referrer-Policy', 'no-referrer');
    }

    public function webhook($req, $res)
    {
        $body = $req->getBody()->read(65537);
        if (strlen($body) > 65536) {
            throw new Problem('Notification too large.', 413);
        }
        $event = $this->service->notify($body);
        if ($event !== null) {
            $this->logger->info('Midtrans payment webhook processed', $event);
        }
        return $res->withJson(['received' => true], 200);
    }
}
