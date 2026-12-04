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

        display: flex;
        align-items: center;
        gap: 20px;
    }

    .shop-header h1::before {
        content: '<';
        font-size: 40px;
        font-weight: 200;
        cursor: pointer;
        transition: transform 0.2s;
    }
    .shop-header h1:hover::before {
        transform: translateX(-5px);
    }
</style>

<div class="container">

    <div class="shop-header">
        <h1>{{ $category->name }}</h1>
    </div>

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
                    <a href="{{ route('product.show', $product) }}">
                        {{ $product->name }}
                    </a>
                </h3>

                <p class="price">Rp{{ number_format((float) $product->price, 0, ',', '.') }}</p>
                <form action="{{ route('cart.add') }}" method="POST">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    @if ($product->stock > 0)
                        <button type="submit" class="btn-white">Add To Cart</button>
                    @else
                        <button type="button" class="btn-white" disabled style="opacity: .5; cursor: not-allowed;">Stok Habis</button>
                    @endif
                </form>
            </div>
        @empty
            <p style="text-align: center; grid-column: 1 / -1; color: #A0A0A0;">
                Belum ada produk di kategori ini.
            </p>
        @endforelse

    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const backButtonTrigger = document.querySelector('.shop-header h1');
        if (backButtonTrigger) {
            backButtonTrigger.addEventListener('click', function(e) {
                if (e.target.tagName === 'H1' || e.target.tagName === '::before') {
                    window.history.back();
                }
            });
        }
    });
</script>
@endsection