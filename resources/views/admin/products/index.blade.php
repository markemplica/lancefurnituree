@extends('layouts.app')
@section('title', 'Manage catalog')
@section('content')
<header class="page-heading admin-catalog-heading">
    <div>
        <p class="section-kicker">Catalog records</p>
        <h1>Furniture catalog</h1>
        <a class="btn btn-primary mt-2" href="{{ route('admin.products.create') }}">Add furniture</a>
    </div>
<form class="admin-catalog-search" method="GET" action="{{ route('admin.products.index') }}" data-report-filters>
    <label class="form-label" for="admin-product-search">Search furniture</label>
    <div class="d-flex gap-2">
    <x-search-field id="admin-product-search" :value="request('q')" placeholder="Search name or category" aria-describedby="admin-product-search-help" />
    <button class="btn btn-dark">Search</button>
    </div>
    <div class="form-text" id="admin-product-search-help">Results appear as you type.</div>
    <div class="small text-danger" data-report-search-error role="status" hidden></div>
</form>
</header>

<div data-report-results aria-live="polite">
<div class="table-responsive">
    <table class="table align-middle admin-catalog-table">
        <thead><tr><th>Product</th><th>Material</th><th>Price</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        @forelse($products as $product)
            <tr data-catalog-product="{{ $product->id }}">
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <img src="{{ $product->image_url }}" alt="" width="64" height="64" data-product-image>
                        <div><strong data-product-name>{{ $product->name }}</strong><div class="small text-muted" data-product-category>{{ $product->category }}</div></div>
                    </div>
                </td>
                <td><span data-product-wood>{{ $product->wood_type }}</span><br><span class="small text-muted" data-product-finish>{{ $product->varnish_finish }}</span></td>
                <td>PHP <span data-product-price>{{ number_format($product->price, 2) }}</span></td>
                <td><span class="status status-{{ $product->status }}" data-product-status>{{ $product->status }}</span></td>
                <td class="text-end">
                    <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                        <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.products.edit', array_merge(['product' => $product, 'page' => $products->currentPage()], request()->only('q'))) }}">Edit</a>
                        @if($product->status === 'active')
                            <form method="POST" action="{{ route('admin.products.destroy', $product) }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-warning" data-confirm="Deactivate this furniture? Customers will no longer see it, and its history will be kept.">Deactivate</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.products.status', $product) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="active">
                                <button class="btn btn-sm btn-outline-success">Activate</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('admin.products.destroy-permanently', $product) }}">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"
                                @disabled($product->reservations_count > 0)
                                title="{{ $product->reservations_count > 0 ? 'Reservation history exists; deactivate this item instead.' : 'Delete this item and its catalog activity.' }}"
                                data-confirm="Delete this furniture and its catalog activity, favorites, recommendation history, views, and previews? This cannot be undone.">
                                Delete
                            </button>
                        </form>
                    </div>
                    @if($product->reservations_count > 0)
                        <div class="small text-muted mt-1">Has reservation history; deactivate instead of deleting.</div>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5">No catalog items found.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $products->links() }}
</div>
@endsection
