<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Security;
use App\Models\Category;

final class CategoryController extends Controller
{
    public function index(): string
    {
        $model = new Category();
        return $this->adminView('admin/categories/index', [
            'title'      => 'Categories',
            'tree'       => $model->tree(),
            'flat'       => $model->all('sort_order, name'),
        ]);
    }

    public function store(): string
    {
        $name = $this->request->str('name');
        if ($name === '') {
            Session::flash('error', 'Name is required.');
            $this->back();
        }
        (new Category())->create([
            'parent_id'    => $this->request->int('parent_id') ?: null,
            'name'         => $name,
            'slug'         => slugify($this->request->str('slug') ?: $name),
            'description'  => $this->request->str('description'),
            'icon'         => $this->request->str('icon'),
            'sort_order'   => $this->request->int('sort_order'),
            'is_active'    => $this->request->int('is_active', 1) ? 1 : 0,
            'show_in_menu' => $this->request->int('show_in_menu', 1) ? 1 : 0,
        ]);
        Session::flash('success', 'Category added.');
        $this->back();
    }

    public function update(array $params): string
    {
        $name = $this->request->str('name');
        (new Category())->update((int) $params['id'], [
            'parent_id'    => $this->request->int('parent_id') ?: null,
            'name'         => $name,
            'slug'         => slugify($this->request->str('slug') ?: $name),
            'description'  => $this->request->str('description'),
            'icon'         => $this->request->str('icon'),
            'sort_order'   => $this->request->int('sort_order'),
            'is_active'    => $this->request->int('is_active', 1) ? 1 : 0,
            'show_in_menu' => $this->request->int('show_in_menu', 1) ? 1 : 0,
        ]);
        Session::flash('success', 'Category updated.');
        $this->back();
    }

    public function destroy(array $params): string
    {
        (new Category())->delete((int) $params['id']);
        Session::flash('success', 'Category deleted.');
        $this->redirect('/admin/categories');
    }
}
