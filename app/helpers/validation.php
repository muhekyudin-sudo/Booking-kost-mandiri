<?php
declare(strict_types=1);

/**
 * Aturan: required|max:255|min:8|email|int|in:a,b|same:field|unique:tabel,kolom[,ignore_id]
 * Return: array error per field (kosong = valid)
 */
function validate(array $data, array $rules): array
{
    $errors = [];
    foreach ($rules as $field => $ruleStr) {
        $value = $data[$field] ?? null;
        if ($value !== null && !is_scalar($value)) {
            $errors[$field] = "$field tidak valid.";
            continue;
        }
        if (is_string($value)) $value = trim($value);
        $empty = ($value === null || $value === '');

        foreach (explode('|', $ruleStr) as $rule) {
            [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);

            if ($name === 'required' && $empty) { $errors[$field] = "$field wajib diisi."; break; }
            if ($empty) continue;

            $fail = match ($name) {
                'max'   => mb_strlen((string) $value) > (int) $arg ? "$field maksimal $arg karakter." : null,
                'min'   => mb_strlen((string) $value) < (int) $arg ? "$field minimal $arg karakter." : null,
                'email' => filter_var($value, FILTER_VALIDATE_EMAIL) === false ? "$field harus berupa email valid." : null,
                'int'   => filter_var($value, FILTER_VALIDATE_INT) === false ? "$field harus berupa angka bulat." : null,
                'in'    => !in_array((string) $value, explode(',', (string) $arg), true) ? "$field tidak valid." : null,
                'same'  => $value !== ($data[$arg] ?? null) ? "$field tidak sama dengan $arg." : null,
                'unique'=> validate_unique((string) $value, (string) $arg) ? null : "$field sudah digunakan.",
                default => null,
            };
            if ($fail) { $errors[$field] = $fail; break; }
        }
    }
    return $errors;
}

function validate_unique(string $value, string $arg): bool
{
    [$table, $col, $ignoreId] = array_pad(explode(',', $arg), 3, null);
    // nama tabel/kolom tidak bisa di-bind, jadi whitelist ketat
    if (!preg_match('/^[a-z_]+$/', (string) $table) || !preg_match('/^[a-z_]+$/', (string) $col)) {
        throw new InvalidArgumentException('Aturan unique tidak valid.');
    }
    $sql = "SELECT 1 FROM `$table` WHERE `$col` = ?" . ($ignoreId ? ' AND id <> ?' : '') . ' LIMIT 1';
    $stmt = db()->prepare($sql);
    $stmt->execute($ignoreId ? [$value, (int) $ignoreId] : [$value]);
    return $stmt->fetchColumn() === false;
}


/**
 * Validasi bersama untuk nama, nomor telepon, dan password.
 * Dipakai oleh pendaftaran, pengaturan profil, reset password, dan kasir resepsionis.
 * Masing-masing mengembalikan [nilai_bersih, pesan_error|null].
 */
function check_person_name(mixed $raw, string $label = 'Nama'): array
{
    $name = is_string($raw) ? trim((string) preg_replace('/\s+/u', ' ', $raw)) : '';
    if ($name === '')               return [$name, "$label wajib diisi."];
    if (mb_strlen($name) < 2)       return [$name, "$label minimal 2 karakter."];
    if (mb_strlen($name) > 100)     return [$name, "$label maksimal 100 karakter."];
    if (!preg_match('/\p{L}/u', $name)) {
        return [$name, "$label harus mengandung huruf, tidak boleh hanya angka atau simbol."];
    }
    // Huruf (termasuk aksen), spasi, titik, koma, apostrof, dan tanda hubung. Angka tidak diizinkan.
    if (!preg_match("/^[\p{L}\p{M}][\p{L}\p{M} .,'’-]*$/u", $name)) {
        return [$name, "$label hanya boleh berisi huruf, spasi, titik, koma, apostrof, dan tanda hubung."];
    }
    return [$name, null];
}

function check_phone(mixed $raw, bool $required = true): array
{
    $input = is_string($raw) ? trim($raw) : '';
    // Spasi, tanda hubung, titik, dan kurung dibuang agar "0812-3456-7890" ikut valid.
    $phone = (string) preg_replace('/[\s().-]/', '', $input);
    if ($phone === '') {
        return [$phone, $required ? 'Nomor telepon wajib diisi.' : null];
    }
    // Hanya angka (boleh diawali +). Format HP Indonesia: 08xx..., 628xx..., atau +628xx...
    if (!preg_match('/^(?:\+62|62|0)8\d{8,12}$/', $phone)) {
        return [$phone, 'Nomor telepon tidak valid. Hanya angka, contoh: 081234567890 atau +6281234567890.'];
    }
    return [$phone, null];
}

function check_password(mixed $password, mixed $confirmation = null, bool $checkConfirmation = true, string $label = 'Password'): ?string
{
    if (!is_string($password) || $password === '') return "$label wajib diisi.";
    if (preg_match('/\s/u', $password))   return "$label tidak boleh mengandung spasi.";
    if (mb_strlen($password) < 8)         return "$label minimal 8 karakter.";
    if (strlen($password) > 72)           return "$label maksimal 72 byte.";
    if ($checkConfirmation && (!is_string($confirmation) || !hash_equals($password, $confirmation))) {
        return 'Konfirmasi password tidak cocok.';
    }
    return null;
}
