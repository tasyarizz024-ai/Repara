@props([
    'events' => [],
])

<ol class="repara-timeline">
    @foreach ($events as $event)
        <li class="repara-timeline-item">
            <span class="repara-timeline-marker" aria-hidden="true"></span>
            <div class="d-flex flex-wrap justify-content-between gap-2">
                <span class="fw-semibold small">{{ $event['title'] }}</span>
                <span class="font-mono small text-secondary-repara">{{ $event['time'] }}</span>
            </div>
            @if (!empty($event['note']))
                <p class="small text-secondary-repara mb-0 mt-1">{{ $event['note'] }}</p>
            @endif
        </li>
    @endforeach
</ol>
