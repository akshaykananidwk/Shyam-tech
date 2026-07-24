<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Response;
use App\Models\Order;
use App\Services\InvoicePdf;

final class OrderController extends Controller
{
    public function index(): string
    {
        $page = max(1, $this->request->int('page', 1));
        $status = $this->request->str('status');
        $search = $this->request->str('q');
        $result = (new Order())->paginateAdmin($page, 20, $status, $search);
        return $this->adminView('admin/orders/index', [
            'title'    => 'Orders',
            'orders'   => $result['items'],
            'total'    => $result['total'],
            'page'     => $page,
            'perPage'  => 20,
            'status'   => $status,
            'search'   => $search,
            'statuses' => Order::STATUSES,
        ]);
    }

    public function show(array $params): string
    {
        $model = new Order();
        $order = $model->find((int) $params['id']);
        if (!$order) {
            Response::abort(404);
        }
        return $this->adminView('admin/orders/show', [
            'title'    => 'Order ' . $order['order_number'],
            'order'    => $order,
            'items'    => $model->items((int) $order['id']),
            'history'  => $model->statusHistory((int) $order['id']),
            'statuses' => Order::STATUSES,
        ]);
    }

    public function updateStatus(array $params): string
    {
        $status = $this->request->str('status');
        if (!array_key_exists($status, Order::STATUSES)) {
            Session::flash('error', 'Invalid status.');
            $this->back();
        }
        $model = new Order();
        $model->updateStatus((int) $params['id'], $status, $this->request->str('note'));
        // Optional tracking number + payment status update.
        $tracking = $this->request->str('tracking_number');
        if ($tracking !== '') {
            $model->update((int) $params['id'], ['tracking_number' => $tracking]);
        }
        if ($this->request->str('payment_status') !== '') {
            $model->update((int) $params['id'], ['payment_status' => $this->request->str('payment_status')]);
        }
        Session::flash('success', 'Order updated.');
        $this->back();
    }

    public function invoice(array $params): string
    {
        $model = new Order();
        $order = $model->find((int) $params['id']);
        if (!$order) {
            Response::abort(404);
        }
        $pdf = InvoicePdf::forOrder($order, $model->items((int) $order['id']));
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="invoice-' . $order['order_number'] . '.pdf"');
        echo $pdf;
        exit;
    }

    /** A simple printable shipping label (HTML — print to any label printer). */
    public function shippingLabel(array $params): string
    {
        $model = new Order();
        $order = $model->find((int) $params['id']);
        if (!$order) {
            Response::abort(404);
        }
        return $this->view('admin/orders/label', [
            'title' => 'Shipping label',
            'order' => $order,
        ], null);
    }
}
