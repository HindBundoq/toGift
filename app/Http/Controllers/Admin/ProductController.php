<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Store;
use App\Models\Category;
use App\Notifications\VendorActivity;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->toString();
        $blocked = $request->query('view') === 'blocked';
        $status = $blocked ? 'blocked' : $request->string('status')->toString();

        $filters = $request->validate([
            'store' => ['nullable', 'integer', 'exists:stores,id'],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        return view('pages.admin.products', [
            'stores' => Store::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
            'filters' => $filters,
            'blocked' => $blocked,
            'products' => Product::with(['store', 'category'])
                ->when($search !== '', fn ($q) => $q->where(fn ($query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhereHas('store', fn ($store) => $store->where('name', 'like', "%{$search}%"))))
                ->when(in_array($status, ['active', 'inactive', 'blocked'], true), fn ($q) => $q->where('status', $status))
                ->when($filters['store'] ?? null, fn ($q, $id) => $q->where('store_id', $id))
                ->when($filters['category'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
                ->latest()->paginate(20)->withQueryString(),
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function show(Request $request, Product $product): View
    {
        return view($request->boolean('drawer') ? 'pages.admin._product-details' : 'pages.admin.product-show', [
            'product' => $product->load(['store', 'category']),
        ]);
    }

    public function block(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:block,unblock'],
            'reason' => ['required_if:action,block', 'nullable', 'string', 'max:500'],
        ]);
        DB::transaction(function () use ($product, $data) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $blocking = $data['action'] === 'block';
            if (($locked->status === 'blocked') === $blocking) {
                return;
            }
            $locked->status = $blocking ? 'blocked' : 'inactive';
            $locked->blocked_reason = $blocking ? $data['reason'] : null;
            $locked->save();
            $locked->store->owner->notify(new VendorActivity(
                $blocking ? 'product_blocked' : 'product_unblocked',
                $locked->id,
                $locked->name,
                $data['reason'] ?? null,
            ));
        });

        return back()->with('success', __('admin_gifts.saved'));
    }
}
