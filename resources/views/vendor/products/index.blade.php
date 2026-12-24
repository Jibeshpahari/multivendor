@extends('vendor.layout.app', [
    'title' => 'Products',
    'sub_title' => 'Manage the products listed in your store.',
])

@section('content')
    <section class="vendor-empty-state" aria-labelledby="products-empty-title">
        <div class="vendor-empty-state-icon" aria-hidden="true">
            <i class="fa-solid fa-box-open"></i>
        </div>
        <h2 id="products-empty-title">No products yet</h2>
        <p>Your store products will appear here when they are available.</p>
    </section>
@endsection
