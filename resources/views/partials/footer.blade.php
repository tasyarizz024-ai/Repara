<footer class="border-top border-glass py-4 mt-5">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 small text-secondary-repara">
        <div>
            <span class="fw-semibold text-light font-display">REPARA</span>
            <span class="ms-2">Marketplace servis perangkat dengan saran awal AI.</span>
        </div>
        <div class="d-flex flex-wrap gap-3">
            <a class="text-secondary-repara text-decoration-none" href="{{ route('home') }}#transparansi">Transparansi AI</a>
            @if (app()->isLocal())
                <a class="text-secondary-repara text-decoration-none" href="{{ route('ui-kit') }}">Galeri UI Kit</a>
            @endif
        </div>
    </div>
</footer>
