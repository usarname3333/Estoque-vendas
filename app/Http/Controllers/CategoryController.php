<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\AuditLog;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));

        $categories = Category::query()
            ->withCount('products')
            ->when($term !== '', fn ($q) => $q->where('name', 'like', "%{$term}%"))
            ->when($request->query('status') === 'active', fn ($q) => $q->where('active', true))
            ->when($request->query('status') === 'inactive', fn ($q) => $q->where('active', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('categories.index', ['categories' => $categories]);
    }

    public function create(): View
    {
        return view('categories.form', ['category' => new Category(['active' => true])]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = Category::create($request->validated());

        AuditLog::record($request->user(), 'category.created', $category, ['name' => $category->name]);

        return redirect()->route('categories.index')->with('success', 'Categoria cadastrada.');
    }

    public function edit(Category $category): View
    {
        return view('categories.form', ['category' => $category]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        AuditLog::record($request->user(), 'category.updated', $category, ['name' => $category->name]);

        return redirect()->route('categories.index')->with('success', 'Categoria atualizada.');
    }

    /** Categorias em uso não podem ser excluídas; use a desativação. */
    public function destroy(Request $request, Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return back()->with('error', 'Esta categoria possui produtos vinculados e não pode ser excluída. Desative-a, se preferir.');
        }

        $category->delete();

        AuditLog::record($request->user(), 'category.deleted', null, ['name' => $category->name]);

        return redirect()->route('categories.index')->with('success', 'Categoria excluída.');
    }
}
