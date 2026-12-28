{{ $history->links() }}
@foreach($history->getCollection()->reverse()->values() as $message)
    @php($date = \Illuminate\Support\Carbon::parse($message->created_at))
    @if($loop->first || $day !== $date->toDateString())
        <div class="inbox-day"><time datetime="{{ $date->toDateString() }}">{{ $date->translatedFormat('d M Y') }}</time></div>
    @endif
    @php($day = $date->toDateString())
    <div class="owner-inbox-bubble {{ $message->from_store ? 'is-sent' : '' }}" data-message-id="{{ $message->id }}">
        <p dir="auto">{{ $message->body }}</p>
        <small><time datetime="{{ $date->toIso8601String() }}">{{ $date->format('H:i') }}</time></small>
    </div>
@endforeach
