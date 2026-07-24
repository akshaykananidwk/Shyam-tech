<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Database;
use App\Models\Review;

final class ReviewController extends Controller
{
    public function index(): string
    {
        return $this->adminView('admin/reviews/index', [
            'title'   => 'Reviews',
            'pending' => (new Review())->pending(),
            'approved'=> Database::instance()->select(
                'SELECT r.*, p.name AS product_name FROM reviews r JOIN products p ON p.id = r.product_id WHERE r.is_approved = 1 ORDER BY r.id DESC LIMIT 50'
            ),
        ]);
    }

    public function approve(array $params): string
    {
        (new Review())->update((int) $params['id'], ['is_approved' => 1]);
        Session::flash('success', 'Review approved.');
        $this->back();
    }

    public function destroy(array $params): string
    {
        (new Review())->delete((int) $params['id']);
        Session::flash('success', 'Review deleted.');
        $this->back();
    }
}
