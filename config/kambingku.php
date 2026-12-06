<?php

/**
 * [PAGE-DESCRIPTION] Konfigurasi operasional resmi KambingKu (Goate Farm Cirebon): nomor WhatsApp supir ampas tahu & kredensial Google Gemini API.
 * [CTRL+F ANCHOR] CONFIG-KAMBINGKU-SUPPLIER-WA
 * [IMAGE-PLACEHOLDER] Tidak memuat file gambar; menyediakan konstanta operasional untuk alert pakan dan diagnosis AI.
 */

return [
    'supplier_ampas_tahu_wa' => env('SUPPLIER_AMPASTAHU_WA', '62895806523737'),
    'milk_daily_target_liters' => (float) env('MILK_DAILY_TARGET_LITERS', 35.0),
    'gemini_api_key' => env('GEMINI_API_KEY'),
    'gemini_model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
];
