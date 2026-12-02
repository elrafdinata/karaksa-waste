<?php

return [
    // Nomor WhatsApp pengurus untuk pesanan (format 62812xxxxxxx). Isi lewat SHOP_WHATSAPP di .env.
    'whatsapp' => preg_replace('/\D+/', '', (string) env('SHOP_WHATSAPP', '')),
];
