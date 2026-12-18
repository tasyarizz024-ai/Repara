@props([
    'items' => [],
])

<ul class="nav nav-pills gap-2 mb-3" role="tablist">
    @foreach ($items as $item)
        <li class="nav-item" role="presentation">
            <a
                class="nav-link {{ !empty($item['active']) ? 'active btn-repara-primary text-dark' : 'btn-repara-secondary' }}"
                href="{{ $item['href'] ?? '#' }}"
                @if (!empty($item['active'])) aria-current="page" @endif
            >
                {{ $item['label'] }}
            </a>
        </li>
    @endforeach
</ul>
