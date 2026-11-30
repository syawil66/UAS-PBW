@extends('layouts.app')

@section('content')

<style>
    .product-detail {
        padding-top: 50px;
        padding-bottom: 20px;
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 60px;
        align-items: start;
    }

    .product-detail-image {
        border-radius: 15px;
        overflow: hidden;
        background: #2a2a2a;
        border: 1px solid #444;
    }

    .product-detail-image img {
        width: 100%;
        display: block;
        aspect-ratio: 1 / 1;
        object-fit: cover;
    }

    .product-detail-info h1 {
        font-family: serif;
        font-size: 52px;
        font-weight: normal;
        margin-bottom: 10px;
    }

    .product-detail-category {
        display: inline-block;
        font-size: 14px;
        letter-spacing: 1px;
        text-transform: uppercase;
        color: #C0A98E;
        margin-bottom: 20px;
    }

    .product-detail-price {
        font-size: 28px;
        color: #E6E0D4;
        margin-bottom: 20px;
    }

    .product-detail-description {
        color: #A0A0A0;
        line-height: 1.7;
        margin-bottom: 25px;
        white-space: pre-line;
    }

    .stock-info {
        font-size: 15px;
        margin-bottom: 25px;
        color: #A0A0A0;
    }

    .stock-info.out-of-stock {
        color: #e07777;
    }

    .quantity-field {
        width: 100px;
        padding: 12px;
        border-radius: 8px;
        border: 1px solid #555;
        background: #2a2a2a;
        color: #E6E0D4;
        margin-right: 10px;
    }

    .back-link {
        display: inline-block;
        margin-top: 25px;
        color: #C0A98E;
        font-size: 15px;
    }

    .related-section {
        margin-top: 80px;
    }

    .related-section h2 {
        font-family: serif;
        font-weight: normal;
        font-size: 36px;
        margin-bottom: 30px;
    }

    .alert-error {
        background: #3a1f1f;
        border: 1px solid #7a3a3a;
        color: #f3c6c6;
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 25px;
    }

    @media (max-width: 900px) {
        .product-detail {
            grid-template-columns: 1fr;
            gap: 30px;
        }

        .product-detail-info h1 {
            font-size: 38px;
        }
    }
</style>

<div class="container">

    @if (session('error'))
        <div class="alert-error">{{ session('error') }}</div>
    @endif

    @if (session('success'))
        <div style="background: #1f3a26; border: 1px solid #3a7a4a; color: #c6f3d0; padding: 15px; border-radius: 8px; margin-bottom: 25px;">
            {{ session('success') }}
        </div>
    @endif

    <div class="product-detail">

        <div class="product-detail-image">
            @if ($product->image_path)
                <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}">
            @else
                <div style="aspect-ratio: 1 / 1; display: flex; align-items: center; justify-content: center; color: #777;">
                    Gambar belum tersedia
                </div>
            @endif
        </div>

        <div class="product-detail-info">
            @if ($product->category)
                <a class="product-detail-category" href="{{ route('shop.category', $product->category->slug) }}">
                    {{ $product->category->name }}
                </a>
            @endif

            <h1>{{ $product->name }}</h1>

            <p class="product-detail-price">
                Rp{{ number_format((float) $product->price, 0, ',', '.') }}
            </p>

            <p class="product-detail-description">
                {{ $product->description ?: 'Belum ada deskripsi untuk produk ini.' }}
            </p>

            <p class="stock-info {{ $product->stock > 0 ? '' : 'out-of-stock' }}">
                @if ($product->stock > 0)
                    Stok tersedia: {{ $product->stock }}
                @else
                    Stok habis
                @endif
            </p>

            @auth
                @if ($product->stock > 0)
                    <form action="{{ route('cart.add') }}" method="POST">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <input
                            type="number"
                            name="quantity"
                            class="quantity-field"
                            value="1"
                            min="1"
                            max="{{ $product->stock }}"
                            aria-label="Jumlah"
                        >
                        <button type="submit" class="btn-white">Add To Cart</button>
                    </form>
                @else
                    <button type="button" class="btn-white" disabled style="opacity: .5; cursor: not-allowed;">
                        Stok Habis
                    </button>
                @endif
            @else
                <a href="{{ route('login') }}" class="btn-white">Login untuk membeli</a>
            @endauth

            <a href="{{ route('shop.index') }}" class="back-link">&larr; Kembali ke daftar kategori</a>
        </div>
    </div>

    @if ($relatedProducts->isNotEmpty())
        <section class="related-section">
            <h2>Produk Lainnya</h2>

            <div class="product-grid">
                @foreach ($relatedProducts as $related)
                    <div class="product-card">
                        <a href="{{ route('product.show', $related) }}">
                            @if ($related->image_path)
                                <img src="{{ asset('storage/' . $related->image_path) }}" alt="{{ $related->name }}">
                            @else
                                <div style="aspect-ratio: 1 / 1; display: flex; align-items: center; justify-content: center; color: #777; background: #333; border-radius: 10px; margin-bottom: 15px;">
                                    Tanpa gambar
                                </div>
                            @endif
                        </a>
                        <h3>
                            <a href="{{ route('product.show', $related) }}">{{ $related->name }}</a>
                        </h3>
                        <p class="price">Rp{{ number_format((float) $related->price, 0, ',', '.') }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

</div>

@endsection
