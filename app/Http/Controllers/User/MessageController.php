<?php
namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Conversations;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    private function me(Request $request): User
    {
        $me = $request->user();
        abort_unless($me->isPersonal() && $me->is_active, 403);
        return $me;
    }

    private function thread(Request $request, User $user)
    {
        $me = $this->me($request);
        abort_unless($user->isPersonal() && $user->is_active && $user->id !== $me->id, 404);
        return DB::table('personal_messages')->where(function ($q) use ($me, $user) {
            $q->where(fn ($pair) => $pair->where('sender_id', $me->id)->where('recipient_id', $user->id))
              ->orWhere(fn ($pair) => $pair->where('sender_id', $user->id)->where('recipient_id', $me->id));
        });
    }

    public function index(Request $request, Conversations $conversations)
    {
        return view('pages.user.messages', $conversations->sidebar($this->me($request), $request->query('tab')));
    }

    public function show(Request $request, User $user, Conversations $conversations)
    {
        $this->thread($request, $user);
        return view('pages.user.messages', $conversations->sidebar($request->user(), $request->query('tab')) + ['activePeer' => $user]);
    }

    public function poll(Request $request, User $user)
    {
        $query = $this->thread($request, $user);
        $after = $request->validate(['after'=>'nullable|integer|min:0'])['after'] ?? 0;
        $rows = $after ? $query->where('id','>',$after)->orderBy('id')->limit(100)->get() : $query->orderByDesc('id')->limit(100)->get()->reverse()->values();
        DB::table('personal_messages')->where('sender_id',$user->id)->where('recipient_id',$request->user()->id)->whereIn('id',$rows->pluck('id'))->whereNull('read_at')->update(['read_at'=>now()]);
        return response()->json($rows->map(fn ($row) => ['id'=>$row->id,'body'=>$row->body,'mine'=>(int)$row->sender_id === (int)$request->user()->id,'created_at'=>Carbon::parse($row->created_at)->toIso8601String()]))->header('Cache-Control','no-store');
    }

    public function store(Request $request, User $user)
    {
        $this->thread($request, $user);
        $data = $request->validate(['body'=>'required|string|max:2000']);
        DB::table('personal_messages')->insert(['sender_id'=>$request->user()->id,'recipient_id'=>$user->id,'body'=>$data['body'],'created_at'=>now(),'updated_at'=>now()]);
        return response()->json(['ok'=>true],201);
    }
}
