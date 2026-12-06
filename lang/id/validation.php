<?php

return [
    'array' => ':attribute harus berupa daftar pilihan.',
    'between' => [
        'array' => ':attribute harus berisi antara :min sampai :max item.',
        'file' => 'Ukuran :attribute harus antara :min sampai :max KB.',
        'numeric' => ':attribute harus berada di antara :min sampai :max.',
        'string' => ':attribute harus berisi antara :min sampai :max karakter.',
    ],
    'boolean' => 'Pilihan :attribute harus bernilai ya atau tidak.',
    'confirmed' => 'Konfirmasi :attribute tidak sama. Coba ketik ulang.',
    'date' => 'Format tanggal :attribute kurang tepat.',
    'email' => 'Format :attribute sepertinya belum benar.',
    'exists' => ':attribute yang dipilih tidak ditemukan.',
    'file' => ':attribute harus berupa berkas yang valid.',
    'image' => ':attribute harus berupa file gambar (JPG, PNG, atau WebP).',
    'in' => 'Pilihan :attribute tidak tersedia.',
    'integer' => ':attribute harus berupa angka bulat.',
    'max' => [
        'array' => ':attribute maksimal berisi :max item.',
        'file' => 'Ukuran :attribute tidak boleh lebih dari :max KB.',
        'numeric' => ':attribute maksimal :max.',
        'string' => ':attribute maksimal :max karakter.',
    ],
    'mimes' => 'Format :attribute harus berupa :values.',
    'min' => [
        'array' => ':attribute minimal berisi :min item.',
        'file' => 'Ukuran :attribute minimal :min KB.',
        'numeric' => ':attribute minimal :min.',
        'string' => ':attribute minimal :min karakter.',
    ],
    'numeric' => ':attribute harus berupa angka.',
    'password' => [
        'letters' => ':attribute harus mengandung huruf.',
        'mixed' => ':attribute harus menggabungkan huruf besar dan huruf kecil.',
        'numbers' => ':attribute harus mengandung minimal 1 angka.',
        'symbols' => ':attribute harus mengandung minimal 1 simbol (mis. ! @ #).',
        'uncompromised' => ':attribute ini terlalu mudah ditebak. Gunakan kombinasi yang lain.',
    ],
    'regex' => 'Format :attribute kurang tepat.',
    'required' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'unique' => ':attribute ini sudah digunakan.',

    'custom' => [
        'email' => [
            'unique' => 'Email ini sudah terdaftar. Langsung masuk saja atau pakai email lain.',
        ],
        'phone' => [
            'unique' => 'Nomor WhatsApp ini sudah terdaftar di akun lain. Coba masuk atau pakai nomor lain.',
        ],
    ],

    'attributes' => [
        'identity' => 'email atau nomor WhatsApp',
        'email' => 'email',
        'phone' => 'nomor WhatsApp',
        'password' => 'kata sandi',
        'password_confirmation' => 'konfirmasi kata sandi',
        'current_password' => 'kata sandi lama',
        'name' => 'nama lengkap',
        'otp_code' => 'kode OTP',
        'totp_code' => 'kode Authenticator',
        'referral_code' => 'kode referral',
        'pickup_address' => 'alamat penjemputan',
        'service_id' => 'layanan',
        'outlet_id' => 'outlet',
        'estimated_qty' => 'perkiraan berat',
        'payment_method' => 'metode pembayaran',
        'proof_photo' => 'bukti pembayaran',
    ],
];
