<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VendorController extends Controller
{
    public function index()
    {
        return view('vendor.dashboard.index');
    }

    public function categories(Request $request)
    {
        $filters = $request->validate([
            'tab' => ['nullable', 'in:approved,requests'],
            'status' => ['nullable', 'in:pending,approved,rejected'],
            'date_sort' => ['nullable', 'in:date_asc,date_desc,name_asc,name_desc'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'per_page' => ['nullable', 'integer', 'in:5,10,20,25,50'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $activeTab = $filters['tab'] ?? 'approved';
        $perPage = (int) ($filters['per_page'] ?? 10);
        $vendorId = $request->user()->id;

        $applyFilters = function ($query, bool $requests) use ($filters) {
            return $query
                ->when($requests && isset($filters['status']), fn($query) => $query->where('status', $filters['status']))
                ->when(filled($filters['search'] ?? null), function ($query) use ($filters) {
                    $search = trim($filters['search']);

                    $query->where(function ($query) use ($search) {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('slug', 'like', "%{$search}%")
                            ->orWhereHas('parent', fn($parentQuery) => $parentQuery->where('name', 'like', "%{$search}%"));
                    });
                })
                ->when(isset($filters['start_date']), fn($query) => $query->whereDate('created_at', '>=', $filters['start_date']))
                ->when(isset($filters['end_date']), fn($query) => $query->whereDate('created_at', '<=', $filters['end_date']))
                ->when(true, fn($query) => match ($filters['date_sort'] ?? null) {
                    'date_asc' => $query->orderBy('updated_at'),
                    'name_asc' => $query->orderBy('name'),
                    'name_desc' => $query->orderByDesc('name'),
                    default => $query->orderByDesc('updated_at'),
                });
        };

        $approvedCategories = $applyFilters(Category::approved()
            ->where('is_active', true)
            ->with('parent')
            ->withCount([
                'children',
                'products as products_count' => fn($query) => $query->where('vendor_id', $vendorId),
            ]), false)
            ->paginate($perPage, ['*'], 'approved_page')
            ->withQueryString();

        $myRequests = $applyFilters(Category::where('vendor_id', $vendorId)
            ->with('parent'), true)
            ->paginate($perPage, ['*'], 'requests_page')
            ->withQueryString();

        $editingRequestId = $request->session()->getOldInput('category_request_id');
        $editingRequest = $editingRequestId
            ? Category::where('id', $editingRequestId)
                ->where('vendor_id', $vendorId)
                ->whereIn('status', ['pending', 'rejected'])
                ->first()
            : null;

        $approvedCount = Category::approved()->where('is_active', true)->count();
        $requestCounts = Category::where('vendor_id', $vendorId)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $requestCount = $requestCounts->sum();
        $parentCategories = Category::approved()
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->orderBy('name')
            ->get(['id', 'name']);
        return view('vendor.categories.index', compact(
            'approvedCategories',
            'myRequests',
            'approvedCount',
            'requestCount',
            'requestCounts',
            'parentCategories',
            'activeTab',
            'filters',
            'editingRequest'
        ));
    }

    public function checkCategoryName(Request $request)
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'exclude' => ['nullable', 'integer'],
        ]);

        $duplicate = Category::whereIn('status', ['approved', 'pending'])
            ->whereRaw('LOWER(name) = ?', [Str::lower(trim($validated['name']))])
            ->when($request->filled('exclude'), fn($query) => $query->where('id', '!=', $request->integer('exclude')))
            ->exists();

        return response()->json([
            'available' => !$duplicate,
            'message' => $duplicate
                ? 'A category with this name already exists or is awaiting review.'
                : 'This category name is available to request.',
        ]);
    }

    public function storeCategoryRequest(Request $request)
    {
        $validated = $this->validateCategoryRequest($request);
        $slug = $this->uniqueCategorySlug($validated['name']);

        Category::create([
            'vendor_id' => $request->user()->id,
            'parent_id' => $validated['parent_id'] ?? null,
            'name' => trim($validated['name']),
            'slug' => $slug,
            'request_reason' => $validated['request_reason'] ?? null,
            'example_products' => $validated['example_products'] ?? null,
            'status' => 'pending',
            'is_active' => false,
        ]);

        return redirect()
            ->route('vendor.categories.index', ['tab' => 'requests'])
            ->with('success', 'Your category request was sent for review.');
    }

    public function updateCategoryRequest(Request $request, Category $category)
    {
        $this->ensureOwnEditableRequest($request, $category);
        $validated = $this->validateCategoryRequest($request, $category);

        $category->update([
            'parent_id' => $validated['parent_id'] ?? null,
            'name' => trim($validated['name']),
            'slug' => $this->uniqueCategorySlug($validated['name'], $category->id),
            'request_reason' => $validated['request_reason'] ?? null,
            'example_products' => $validated['example_products'] ?? null,
            'rejection_reason' => null,
            'status' => 'pending',
            'is_active' => false,
        ]);

        return redirect()
            ->route('vendor.categories.index', ['tab' => 'requests'])
            ->with('success', $category->wasChanged('status')
                ? 'Your category request was resubmitted for review.'
                : 'Your pending category request was updated.');
    }

    public function deleteCategoryRequest(Request $request, Category $category)
    {
        $this->ensureOwnPendingRequest($request, $category);
        $category->delete();

        return redirect()
            ->route('vendor.categories.index', ['tab' => 'requests'])
            ->with('success', 'Your pending category request was deleted.');
    }

    private function validateCategoryRequest(Request $request, ?Category $category = null): array
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where(fn($query) => $query
                    ->where('status', 'approved')
                    ->where('is_active', true)
                    ->whereNull('parent_id')),
            ],
            'request_reason' => ['nullable', 'string', 'max:1000'],
            'example_products' => ['nullable', 'string', 'max:500'],
        ]);

        $duplicate = Category::whereIn('status', ['approved', 'pending'])
            ->whereRaw('LOWER(name) = ?', [Str::lower(trim($validated['name']))])
            ->when($category, fn($query) => $query->where('id', '!=', $category->id))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'name' => 'A category with this name already exists or is awaiting review.',
            ]);
        }

        return $validated;
    }

    private function ensureOwnEditableRequest(Request $request, Category $category): void
    {
        abort_unless(
            $category->vendor_id === $request->user()->id && in_array($category->status, ['pending', 'rejected'], true),
            404
        );
    }

    private function ensureOwnPendingRequest(Request $request, Category $category): void
    {
        abort_unless(
            $category->vendor_id === $request->user()->id && $category->status === 'pending',
            404
        );
    }

    private function uniqueCategorySlug(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($name) ?: 'category';
        $slug = $baseSlug;
        $suffix = 2;

        while (Category::where('slug', $slug)
            ->when($ignoreId, fn($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    public function products()
    {
        return view('vendor.products.index');
    }
}
