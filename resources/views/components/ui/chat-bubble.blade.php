@props([
    'sender' => 'ai', // ai, user
    'title' => null,
])

<div class="chat-bubble {{ $sender === 'user' ? 'chat-bubble--user' : 'chat-bubble--ai' }}">
    @if ($title)
        <div class="small fw-semibold mb-1 {{ $sender === 'ai' ? 'text-accent' : '' }}">{{ $title }}</div>
    @endif
    <div class="small">{{ $slot }}</div>
    @if ($sender === 'ai')
        <div class="small text-secondary-repara mt-2 pt-2 border-top border-glass">
            <i class="bi bi-info-circle me-1" aria-hidden="true"></i>Saran awal, bukan diagnosis final.
        </div>
    @endif
</div>
