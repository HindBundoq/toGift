<?php
namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Conversations;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StoreMessageController extends Controller
{
    private function thread(Request $request, Store $store)
    {
        $user = $request->user();
        abort_unless($user->isPersonal() && $user->is_active, 403);
        abort_unless($store->acceptsCustomerMessages() && $store->owner_id !== $user->id, 404);
        return DB::table('store_messages')->where('store_id', $store->id)->where('customer_id', $user->id);
    }
    public function show(Request $request, Store $store, Conversations $conversations)
    {
        $this->thread($request, $store);
        return view('pages.user.messages', $conversations->sidebar($request->user(), $request->query('tab')) + ['activeStore' => $store]);
    }
    public function poll(Request $request, Store $store)
    {
        $query = $this->thread($request, $store);
        $after = $request->validate(['after'=>'nullable|integer|min:0'])['after'] ?? 0;
        $rows = $after ? $query->where('id','>',$after)->orderBy('id')->limit(100)->get() : $query->orderByDesc('id')->limit(100)->get()->reverse()->values();
        $this->thread($request,$store)->where('from_store',true)->whereIn('id',$rows->pluck('id'))->whereNull('read_at')->update(['read_at'=>now()]);
        return response()->json($rows->map(fn($row)=>['id'=>$row->id,'body'=>$row->body,'mine'=>!$row->from_store,'created_at'=>Carbon::parse($row->created_at)->toIso8601String()]))->header('Cache-Control','no-store');
    }
    public function send(Request $request, Store $store)
    {
        $this->thread($request,$store);
        $data = $request->validate(['body'=>'required|string|max:2000']);
        $alreadyUnread = $this->thread($request, $store)->where('from_store', false)->whereNull('read_at')->exists();
        DB::table('store_messages')->insert(['store_id'=>$store->id,'customer_id'=>$request->user()->id,'from_store'=>false,'body'=>$data['body'],'created_at'=>now(),'updated_at'=>now()]);
        if (! $alreadyUnread) {
            $store->owner->notify(new \App\Notifications\VendorActivity('message', $request->user()->id));
        }
        return response()->json(['ok'=>true],201);
    }
}
