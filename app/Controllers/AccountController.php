<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Core\Response;
use App\Core\Database;
use App\Models\User;
use App\Models\Order;

final class AccountController extends Controller
{
    public function index(): string
    {
        return $this->view('account/dashboard', [
            'title'  => 'My Account',
            'user'   => Auth::user(),
            'orders' => array_slice((new Order())->forUser((int) Auth::id()), 0, 5),
        ]);
    }

    public function orders(): string
    {
        return $this->view('account/orders', [
            'title'  => 'My Orders',
            'orders' => (new Order())->forUser((int) Auth::id()),
        ]);
    }

    public function orderDetail(array $params): string
    {
        $orderModel = new Order();
        $order = $orderModel->byNumber((string) ($params['number'] ?? ''));
        if (!$order || (int) $order['user_id'] !== (int) Auth::id()) {
            Response::abort(404, 'Order not found.');
        }
        return $this->view('account/order_detail', [
            'title'   => 'Order ' . $order['order_number'],
            'order'   => $order,
            'items'   => $orderModel->items((int) $order['id']),
            'history' => $orderModel->statusHistory((int) $order['id']),
        ]);
    }

    public function updateProfile(): string
    {
        $userModel = new User();
        $userModel->update((int) Auth::id(), [
            'name'  => $this->request->str('name'),
            'phone' => $this->request->str('phone'),
        ]);
        Session::flash('success', 'Profile updated.');
        $this->back();
    }

    public function addresses(): string
    {
        return $this->view('account/addresses', [
            'title'     => 'Address Book',
            'addresses' => (new User())->addresses((int) Auth::id()),
        ]);
    }

    public function saveAddress(): string
    {
        $errors = $this->validate($this->request->all(), [
            'full_name' => 'required|max:120',
            'phone'     => 'required|max:20',
            'line1'     => 'required|max:200',
            'city'      => 'required|max:100',
            'state'     => 'required|max:100',
            'pincode'   => 'required|max:12',
        ]);
        if ($errors) {
            Session::flash('error', reset($errors));
            $this->back();
        }
        $db = Database::instance();
        $isDefault = $this->request->int('is_default') ? 1 : 0;
        if ($isDefault) {
            $db->execute('UPDATE addresses SET is_default = 0 WHERE user_id = ?', [Auth::id()]);
        }
        $db->execute(
            'INSERT INTO addresses (user_id,label,full_name,phone,line1,line2,city,state,pincode,country,is_default,created_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
            [
                Auth::id(),
                $this->request->str('label') ?: 'Home',
                $this->request->str('full_name'),
                $this->request->str('phone'),
                $this->request->str('line1'),
                $this->request->str('line2'),
                $this->request->str('city'),
                $this->request->str('state'),
                $this->request->str('pincode'),
                $this->request->str('country') ?: 'India',
                $isDefault,
                date('Y-m-d H:i:s'),
            ]
        );
        Session::flash('success', 'Address saved.');
        $this->back();
    }

    public function deleteAddress(): string
    {
        Database::instance()->execute(
            'DELETE FROM addresses WHERE id = ? AND user_id = ?',
            [$this->request->int('id'), Auth::id()]
        );
        Session::flash('success', 'Address removed.');
        $this->back();
    }
}
