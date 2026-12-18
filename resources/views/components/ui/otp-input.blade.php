@props([
    'name' => 'otp_code',
    'label' => 'Kode verifikasi 6 digit',
    'hint' => 'Masukkan 6 angka atau tempel langsung dari email Anda.',
])

<div class="mb-3" data-otp-group>
    <label class="form-label fw-medium" for="{{ $name }}-digit-1">{{ $label }}</label>
    <input type="hidden" name="{{ $name }}" value="" data-otp-value>
    <div class="otp-grid">
        @for ($i = 1; $i <= 6; $i++)
            <input
                id="{{ $name }}-digit-{{ $i }}"
                type="text"
                inputmode="numeric"
                pattern="[0-9]*"
                maxlength="1"
                autocomplete="{{ $i === 1 ? 'one-time-code' : 'off' }}"
                class="form-control otp-box"
                aria-label="Digit {{ $i }} dari 6"
                data-otp-digit
            >
        @endfor
    </div>
    @if ($hint)
        <div class="form-text text-secondary-repara">{{ $hint }}</div>
    @endif
</div>
