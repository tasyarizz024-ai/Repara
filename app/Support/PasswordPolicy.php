<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PasswordPolicy implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $password = (string) $value;
        $minLength = (int) config('password_policy.min_length', 8);

        if (mb_strlen($password) < $minLength) {
            $fail("Kata sandi minimal harus {$minLength} karakter.");

            return;
        }

        if (config('password_policy.require_uppercase', true) && ! preg_match('/[A-Z]/', $password)) {
            $fail('Kata sandi harus memuat minimal satu huruf besar (A-Z).');

            return;
        }

        if (config('password_policy.require_lowercase', true) && ! preg_match('/[a-z]/', $password)) {
            $fail('Kata sandi harus memuat minimal satu huruf kecil (a-z).');

            return;
        }

        if (config('password_policy.require_number', true) && ! preg_match('/[0-9]/', $password)) {
            $fail('Kata sandi harus memuat minimal satu angka (0-9).');

            return;
        }

        $common = array_map('strtolower', config('password_policy.common_passwords', []));
        if (in_array(strtolower($password), $common, true)) {
            $fail('Kata sandi terlalu umum. Gunakan kombinasi yang lebih unik.');
        }
    }
}
