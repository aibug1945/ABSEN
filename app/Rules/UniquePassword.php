<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Hash;

// === ATURAN VALIDASI: PASSWORD TIDAK BOLEH SAMA DENGAN AKUN LAIN === //
class UniquePassword implements ValidationRule
{
    public function __construct(
        private readonly ?int $ignoreUserId = null
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        $query = User::query()->select(['id', 'password']);

        if ($this->ignoreUserId !== null) {
            $query->where('id', '!=', $this->ignoreUserId);
        }

        foreach ($query->cursor() as $user) {
            if (Hash::check($value, $user->password)) {
                $fail('Kombinasi password ini tidak dapat digunakan. Silakan buat password lain yang berbeda.');
                return;
            }
        }
    }
}
