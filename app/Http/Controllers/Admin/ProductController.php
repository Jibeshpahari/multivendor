<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $title = "Product List";
        $search = true;
        $nav = [
            [
                'url' => route('admin.login.view'),
                'name' => 'Dashboard'
            ],
            [
                'name' => $title
            ]
        ];

        $products = Product::query()->with('productMedia')->paginate($request->integer('per_page', 20));

        return view('admin.product.index', compact('title', 'search', 'nav', 'products'));
    }

    public function add()
    {
        $title = "Add Product";
        $nav = [
            [
                'url'  => route('admin.products.index'),
                'name' => 'Product Listing'
            ],
            [
                'name' => $title
            ]
        ];

        $categories = Category::approved()->active()->get();
        $vendors = User::with('vendorProfile')->where('role', 'vendor')->orderBy('name')->get();
        $product = new Product();
        $notes = [];

        return view('admin.product.form', compact('title', 'nav', 'categories', 'vendors', 'product', 'notes'));
    }

    public function edit(Product $product)
    {
        $title = "Edit Product";
        $nav = [
            [
                'url'  => route('admin.products.index'),
                'name' => 'Product Listing'
            ],
            [
                'name' => $title
            ]
        ];

        $categories = Category::approved()->active()->get();
        $vendors = User::with('vendorProfile')->where('role', 'vendor')->orderBy('name')->get();
        $media = $this->getMedia($product);
        $notes = [];

        return view('admin.product.form', compact('title', 'nav', 'categories', 'vendors', 'product', 'media', 'notes'));
    }

    public function save(ProductRequest $request, ProductService $service, ?Product $product = null)
    {
        $productId = $request->validated('product_id');
        $product ??= $productId ? Product::findOrFail($productId) : null;
        $data = $request->safe()->except('product_id');
        $product = $service->save($data, $product);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Product saved successfully.');
    }

    public function addToMedia(Request $request, ?Product $product = null)
    {
        $request->validate([
            'media' => 'required|file|mimes:jpg,jpeg,png,webp,mp4|max:10240',
        ]);

        if (!$product) {
            $product = Product::create([
                'vendor_id' => auth('web')->id(),
                'name'      => 'Untitled product',
                'slug'      => (string) Str::uuid(),
                'status'    => 'draft',
            ]);
        }

        $file = $request->file('media');
        $path = $file->optimize('webp')->store("products/{$product->slug}", 'public');

        $media = $product->productMedia()->create([
            'path' => $path,
            'type' => $file->getMimeType(),
        ]);

        return response()->json([
            'product_id' => $product->id,
            'media'      => [
                'id'   => $media->id,
                'name' => $file->getClientOriginalName(),
                'url'  => asset('storage/' . $path),
                'type' => $media->type,
            ],
        ], 201);
    }

    protected function getMedia(Product $product, ?string $type = null, ?int $variantId = null, ?int $limit = null, bool $ordered = true): Collection
    {
        return $product->productMedia()
            ->ofType($type)
            ->forVariant($variantId)
            // ->when($ordered, fn($q) => $q->ordered())
            ->when($limit, fn($q) => $q->limit($limit))
            ->get();
    }

    public function delete(Product $product)
    {
        $product->delete();
        return redirect()->route('admin.products.index')->with('success', 'Product deleted successfully.');
    }
}
