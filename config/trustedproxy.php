<?php

// Reverse proxy atau load balancer di depan aplikasi: daftar IP/CIDR dipisah koma, atau * kalau
// server hanya bisa dicapai lewat proxy. Kosong = tidak ada proxy, header X-Forwarded-* diabaikan.
return [
    'proxies' => env('TRUSTED_PROXIES'),
];
