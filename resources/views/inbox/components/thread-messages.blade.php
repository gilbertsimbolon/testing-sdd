@php
    $today = now()->startOfDay();
    $previousDay = null;
@endphp
@foreach ($messages as $message)
    @php
        $day = $message->sent_at?->copy()->startOfDay();
        $dayKey = $day?->toDateString();
    @endphp
    @if ($dayKey !== null && $dayKey !== $previousDay)
        @php
            $dayLabel = match (true) {
                $day->equalTo($today) => 'Today',
                $day->equalTo($today->copy()->subDay()) => 'Yesterday',
                $day->year === $today->year => $day->format('M j'),
                default => $day->format('M j, Y'),
            };
            $previousDay = $dayKey;
        @endphp
        <div class="thread-day" data-thread-day="{{ $dayKey }}"><span><i class="bx bx-calendar"></i> {{ $dayLabel }}</span></div>
    @endif
    @include('inbox.components.message-bubble', ['message' => $message, 'isLastMessage' => ($markLast ?? true) && $loop->last])
@endforeach
