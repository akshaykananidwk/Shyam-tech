<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Models\User;

final class CustomerController extends Controller
{
    public function index(): string
    {
        $page = max(1, $this->request->int('page', 1));
        $search = $this->request->str('q');
        $model = new User();
        $customers = $model->paginate($page, 20, $search);
        $total = $search !== ''
            ? $model->count('name LIKE ? OR email LIKE ? OR phone LIKE ?', ['%' . $search . '%', '%' . $search . '%', '%' . $search . '%'])
            : $model->count();
        return $this->adminView('admin/customers/index', [
            'title'     => 'Customers',
            'customers' => $customers,
            'total'     => $total,
            'page'      => $page,
            'perPage'   => 20,
            'search'    => $search,
        ]);
    }
}
