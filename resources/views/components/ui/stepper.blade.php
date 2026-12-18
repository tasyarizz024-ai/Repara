@props([
    'steps' => [],
])

<ol class="repara-stepper">
    @foreach ($steps as $index => $step)
        @php
            $state = $step['state'] ?? 'pending'; // done, current, pending
            $cls = $state === 'done' ? 'is-done' : ($state === 'current' ? 'is-current' : '');
        @endphp
        <li class="repara-step {{ $cls }}">
            <span class="repara-step-dot">
                @if ($state === 'done')
                    <i class="bi bi-check-lg text-success" aria-hidden="true"></i>
                @else
                    {{ $index + 1 }}
                @endif
            </span>
            <span>{{ $step['label'] }}</span>
        </li>
    @endforeach
</ol>
