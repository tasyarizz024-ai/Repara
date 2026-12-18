@props([
    'title',
    'subtitle' => null,
    'breadcrumbs' => [],
])

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
    <div>
        @if (count($breadcrumbs) > 0)
            <nav aria-label="Breadcrumb" class="mb-2">
                <ol class="breadcrumb mb-0 small">
                    @foreach ($breadcrumbs as $crumb)
                        @if (!empty($crumb['url']) && !$loop->last)
                            <li class="breadcrumb-item">
                                <a class="text-secondary-repara text-decoration-none" href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                            </li>
                        @else
                            <li class="breadcrumb-item active text-primary" aria-current="page">{{ $crumb['label'] }}</li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif
        <h1 class="h3 mb-1">{{ $title }}</h1>
        @if ($subtitle)
            <p class="text-secondary-repara mb-0">{{ $subtitle }}</p>
        @endif
    </div>
    @if (isset($actions))
        <div class="d-flex flex-wrap gap-2">
            {{ $actions }}
        </div>
    @endif
</div>
