<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;

final class WishlistController extends Controller
{
    public function index(): string
    {
        $items = Database::instance()->select(
            'SELECT p.* FROM wishlists w JOIN products p ON p.id = w.product_id WHERE w.user_id = ? ORDER BY w.id DESC',
            [Auth::id()]
        );
        return $this->view('account/wishlist', ['title' => 'My Wishlist', 'products' => $items]);
    }

    public function toggle(): string
    {
        $productId = $this->request->int('product_id');
        $userId = Auth::id();
        $db = Database::instance();
        $exists = $db->scalar('SELECT id FROM wishlists WHERE user_id = ? AND product_id = ?', [$userId, $productId]);
        if ($exists) {
            $db->execute('DELETE FROM wishlists WHERE id = ?', [$exists]);
            $this->json(['ok' => true, 'added' => false, 'message' => 'Removed from wishlist.']);
        }
        $db->execute('INSERT INTO wishlists (user_id, product_id, created_at) VALUES (?,?,?)', [$userId, $productId, date('Y-m-d H:i:s')]);
        $this->json(['ok' => true, 'added' => true, 'message' => 'Saved to wishlist.']);
    }
}
