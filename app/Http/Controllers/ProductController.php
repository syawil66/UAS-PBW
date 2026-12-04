<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Katalog produk dengan pencarian nama dan filter kategori.
     */
    public function index(Request $request)
    {
        $searchQuery = $request->query('q');
        $search = is_string($searchQuery) ? mb_substr(trim($searchQuery), 0, 100) : '';

        $categoryQuery = $request->query('category');
        $categorySlug = is_string($categoryQuery) ? trim($categoryQuery) : '';

        $categories = Category::withCount('products')->orderBy('name')->get();

        $selectedCategory = $categorySlug !== ''
            ? $categories->firstWhere('slug', $categorySlug)
            : null;

        $products = Product::query()
            ->with('category')
            ->when($search !== '', function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%');
            })
            ->when($selectedCategory, function ($query) use ($selectedCategory) {
                $query->where('category_id', $selectedCategory->id);
            })
            ->orderBy('name')
            ->get();

        return view('shop.index', [
            'categories' => $categories,
            'products' => $products,
            'search' => $search,
            'categorySlug' => $selectedCategory?->slug ?? '',
            'selectedCategory' => $selectedCategory,
        ]);
    }

    public function showCategory(Category $category)
    {
        $products = $category->products()->orderBy('name')->get();

        return view('shop.category', [
            'category' => $category,
            'products' => $products,
        ]);
    }

    public function show(Product $product)
    {
        $product->load('category');

        $relatedProducts = Product::where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->inRandomOrder()
            ->take(3)
            ->get();

        return view('shop.show', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
        ]);
    }
}
