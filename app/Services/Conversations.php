<?php

namespace App\Services;

use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\DB;

// The conversation list shared by the personal and store messaging pages.
class Conversations
{
    public function sidebar(User $me, ?string $tab): array
    {
        $tab = in_array($tab, ['people', 'stores'], true) ? $tab : 'all';

        $peers = DB::table('personal_messages')->where('sender_id', $me->id)->orWhere('recipient_id', $me->id)
            ->selectRaw('CASE WHEN sender_id = ? THEN recipient_id ELSE sender_id END AS peer_id, MAX(id) AS latest_id', [$me->id])
            ->groupBy('peer_id');
        $personal = User::query()->joinSub($peers, 'peers', 'users.id', '=', 'peers.peer_id')
            ->join('personal_messages as latest', 'latest.id', '=', 'peers.latest_id')
            ->where('users.role', 'user')->where('users.is_active', true)
            ->selectRaw("'person' as kind, users.id as peer_id, latest.body, latest.created_at, latest.id as latest_id")
            ->toBase();

        $storePeers = DB::table('store_messages')->where('customer_id', $me->id)
            ->selectRaw('store_id, MAX(id) as latest_id')->groupBy('store_id');
        $storeThreads = Store::query()->joinSub($storePeers, 'peers', 'stores.id', '=', 'peers.store_id')
            ->join('store_messages as latest', 'latest.id', '=', 'peers.latest_id')
            ->where('stores.status', 'approved')->whereHas('owner', fn ($q) => $q->where('is_active', true)->whereIn('role', ['vendor', 'user']))
            ->selectRaw("'store' as kind, stores.id as peer_id, latest.body, latest.created_at, latest.id as latest_id")
            ->toBase();

        $source = match ($tab) {
            'people' => $personal,
            'stores' => $storeThreads,
            default => $personal->unionAll($storeThreads),
        };
        $threads = DB::query()->fromSub($source, 'threads')
            ->orderByDesc('created_at')->orderByDesc('latest_id')->orderBy('kind')
            ->paginate(30)->withQueryString();

        return [
            'tab' => $tab,
            'threads' => $threads,
            'users' => User::whereIn('id', $threads->getCollection()->where('kind', 'person')->pluck('peer_id'))->get()->keyBy('id'),
            'stores' => Store::whereIn('id', $threads->getCollection()->where('kind', 'store')->pluck('peer_id'))->get()->keyBy('id'),
            'unread' => DB::table('personal_messages')->where('recipient_id', $me->id)->whereNull('read_at')
                ->selectRaw('sender_id, COUNT(*) AS total')->groupBy('sender_id')->pluck('total', 'sender_id'),
            'storeUnread' => DB::table('store_messages')->where('customer_id', $me->id)->where('from_store', true)->whereNull('read_at')
                ->selectRaw('store_id, COUNT(*) AS total')->groupBy('store_id')->pluck('total', 'store_id'),
        ];
    }
}
