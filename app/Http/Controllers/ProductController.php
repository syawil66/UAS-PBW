<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;

class ProductController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('products')->get();

        return view('shop.index', ['categories' => $categories]);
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
