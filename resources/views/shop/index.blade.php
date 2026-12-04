@extends('layouts.app')

@section('content')

<style>
    .shop-header {
        padding-top: 50px;
        padding-bottom: 30px;
    }
    .shop-header h1 {
        font-family: serif;
        font-size: 60px;
        font-weight: normal;
        text-align: center;
    }

    .category-card {
        background: #2a2a2a;
        border-radius: 15px;
        border: 1px solid #444;
        overflow: hidden;
        text-align: center;
        transition: transform 0.3s ease;
    }
    .category-card:hover {
        transform: translateY(-5px);
    }

    .category-card img {
        width: 100%;
        aspect-ratio: 16 / 10;
        object-fit: cover;
    }

    .category-card h3 {
        font-size: 28px;
        font-weight: normal;
        font-family: serif;
        color: #E6E0D4;
        margin: 20px;
    }

    .search-panel {
        background: #2a2a2a;
        border: 1px solid #444;
        border-radius: 15px;
        padding: 25px;
        margin-bottom: 40px;
    }

    .search-form {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        align-items: center;
    }

    .search-form input,
    .search-form select {
        flex: 1 1 220px;
        padding: 12px 15px;
        border-radius: 8px;
        border: 1px solid #555;
        background: #1f1f1f;
        color: #E6E0D4;
        font-size: 15px;
    }

    .search-form button,
    .search-reset {
        padding: 12px 25px;
        border-radius: 30px;
        border: none;
        font-weight: bold;
        font-size: 15px;
        cursor: pointer;
    }

    .search-form button {
        background: #E6E0D4;
        color: #1A1A1A;
    }

    .search-reset {
        background: transparent;
        border: 1px solid #555;
        color: #E6E0D4;
        text-decoration: none;
        display: inline-block;
    }

    .result-info {
        color: #A0A0A0;
        margin-bottom: 20px;
        text-align: center;
    }

    .section-title {
        font-family: serif;
        font-weight: normal;
        font-size: 36px;
        text-align: center;
        margin: 50px 0 30px;
    }
</style>

<div class="container">

    <div class="shop-header">
        <h1>{{ $search !== '' || $selectedCategory ? 'Find Your Treat' : 'Our Bakery' }}</h1>
    </div>

    <div class="search-panel">
        <form class="search-form" action="{{ route('shop.index') }}" method="GET">
            <input
                type="text"
                name="q"
                value="{{ $search }}"
                placeholder="Cari produk berdasarkan nama..."
                aria-label="Cari produk"
                maxlength="100"
            >

            <select name="category" aria-label="Filter kategori">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->slug }}" {{ $categorySlug === $category->slug ? 'selected' : '' }}>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>

            <button type="submit">Cari</button>

            @if ($search !== '' || $selectedCategory)
                <a href="{{ route('shop.index') }}" class="search-reset">Reset</a>
            @endif
        </form>
    </div>

    @if ($search !== '' || $selectedCategory)
        <p class="result-info">
            {{ $products->count() }} produk ditemukan
            @if ($search !== '')
                untuk "{{ $search }}"
            @endif
            @if ($selectedCategory)
                di kategori {{ $selectedCategory->name }}
            @endif
        </p>
    @endif

    <div class="product-grid">
        @forelse ($products as $product)
            <div class="product-card">
                <a href="{{ route('product.show', $product) }}">
                    @if ($product->image_path)
                        <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}">
                    @else
                        <div style="aspect-ratio: 1 / 1; display: flex; align-items: center; justify-content: center; background: #333; border-radius: 10px; margin-bottom: 15px; color: #777;">
                            Tanpa gambar
                        </div>
                    @endif
                </a>

                <h3>
                    <a href="{{ route('product.show', $product) }}">{{ $product->name }}</a>
                </h3>

                <p style="color: #A0A0A0; font-size: 14px; margin-bottom: 5px;">
                    {{ $product->category->name ?? 'Tanpa kategori' }}
                </p>
                <p class="price">Rp{{ number_format((float) $product->price, 0, ',', '.') }}</p>

                @if (auth()->check())
                    <form action="{{ route('cart.add') }}" method="POST">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        @if ($product->stock > 0)
                            <button type="submit" class="btn-white">Add To Cart</button>
                        @else
                            <button type="button" class="btn-white" disabled style="opacity: .5; cursor: not-allowed;">Stok Habis</button>
                        @endif
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn-white">Login untuk membeli</a>
                @endif
            </div>
        @empty
            <p style="text-align: center; grid-column: 1 / -1; color: #A0A0A0;">
                Tidak ada produk yang cocok dengan pencarian Anda.
            </p>
        @endforelse
    </div>

    <h2 class="section-title">Kategori</h2>

    <div class="product-grid" style="grid-template-columns: repeat(2, 1fr);">

        @forelse ($categories as $category)
            <a href="{{ route('shop.category', $category->slug) }}" class="category-card">
                @if ($category->image_path)
                    <img src="{{ asset('storage/' . $category->image_path) }}" alt="{{ $category->name }}">
                @else
                    <div style="aspect-ratio: 16 / 10; display: flex; align-items: center; justify-content: center; background: #333; color: #777;">
                        Tanpa gambar
                    </div>
                @endif
                <h3>{{ $category->name }}</h3>
                <p style="color: #A0A0A0; margin: 0 20px 20px; font-size: 14px;">
                    {{ $category->products_count }} produk
                </p>
            </a>
        @empty
            <p style="text-align: center; grid-column: 1 / -1; color: #A0A0A0;">
                Belum ada kategori untuk ditampilkan.
            </p>
        @endforelse

    </div>

</div>
@endsection
