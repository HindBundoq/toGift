<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\AI\GiftCatalog;
use App\Services\ChatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    public function __construct(private ChatService $chat, private GiftCatalog $catalog) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $thread = $this->thread($request);
        $messages = $user->aiMessages()->where('thread_key', $thread)->orderByDesc('id')->paginate(60)->withQueryString();
        $ids = $messages->getCollection()->flatMap(fn ($message) => $message->product_ids ?? [])->unique()->all();

        return view('pages.user.chat', [
            'messages' => $messages,
            'thread' => $thread,
            'newThread' => (string) Str::uuid(),
            'threads' => $user->aiMessages()->where('role', 'user')->oldest('id')->get(['thread_key', 'content', 'thread_title'])->unique('thread_key')->reverse()->values(),
            'orderedMessages' => $messages->getCollection()->reverse()->values(),
            'products' => $this->catalog->availableByIds($ids),
            'wishedIds' => $user->wishlistItems()->active()->pluck('product_id')->all(),
            'configured' => $this->chat->isConfigured(),
        ]);
    }

    public function widgetHistory(Request $request): JsonResponse
    {
        $thread = $this->thread($request);
        if ($thread === null) {
            return response()->json(['messages' => []]);
        }

        $messages = $request->user()->aiMessages()->where('thread_key', $thread)
            ->latest('id')->limit(60)->get()->reverse()->values();
        $productIds = $messages->where('role', 'assistant')->flatMap(fn ($message) => $message->product_ids ?? [])->unique()->values()->all();
        $productMap = $this->widgetProductMap($request, $productIds);

        return response()->json(['messages' => $messages->map(fn ($message) => [
            'role' => $message->role,
            'content' => $message->content,
            'products' => $message->role === 'assistant' ? $this->orderedWidgetProducts($message->product_ids ?? [], $productMap) : [],
        ])]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'message' => ['required_without:image', 'nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=4096,max_height=4096'],
            'personalize' => ['sometimes', 'boolean'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:100000', 'decimal:0,3'],
        ]);

        $thread = $this->thread($request);
        $reply = $this->chat->send($request->user(), $data['message'] ?? __('Find gifts similar to this image.'), isset($data['budget']) ? (string) $data['budget'] : null, $thread, $request->file('image'), $request->boolean('personalize'));

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $reply->content,
                'products' => $this->orderedWidgetProducts($reply->product_ids ?? [], $this->widgetProductMap($request, $reply->product_ids ?? [])),
            ]);
        }

        return redirect()->route('chat.index', ['thread' => $thread])->with('assistant_animate', true)->withFragment('latest');
    }

    private function widgetProductMap(Request $request, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $products = $this->catalog->availableByIds($ids);
        $wishedIds = $request->user()->wishlistItems()->active()
            ->whereIn('product_id', $products->keys())->pluck('product_id')->all();

        return $products->map(fn ($product) => [
            'id' => $product->id,
            'name' => __($product->name),
            'store' => __($product->store->name),
            'price' => number_format((float) $product->price, 3, '.', ''),
            'image' => \App\Support\ImageStore::url($product->image_path),
            'url' => route('products.show', $product),
            'store_url' => route('stores.show', $product->store),
            'wishlist_url' => route('wishlist.store', $product),
            'wished' => in_array($product->id, $wishedIds),
        ])->keyBy('id')->all();
    }

    private function orderedWidgetProducts(array $ids, array $productMap): array
    {
        return collect($ids)->map(fn ($id) => $productMap[$id] ?? null)->filter()->values()->all();
    }

    private function thread(Request $request): ?string
    {
        $value = $request->input('thread');
        abort_unless($value === null || (is_string($value) && Str::isUuid($value)), 404);

        return $value;
    }

    public function rename(Request $request): RedirectResponse
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:80']]);
        $thread = $this->thread($request);
        $messages = $request->user()->aiMessages()->where('thread_key', $thread);
        abort_unless($messages->exists(), 404);
        $messages->update(['thread_title' => $data['title']]);

        return redirect()->route('chat.index', ['thread' => $thread]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->chat->clear($request->user(), $this->thread($request));

        return redirect()->route('chat.index')->with('success', __('Conversation cleared.'));
    }
}
