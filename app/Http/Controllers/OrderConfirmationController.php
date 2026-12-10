<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class OrderConfirmationController extends Controller
{
    /**
     * Halaman statis "siap dikirim ke admin" - snapshot disimpan di session saat
     * checkout, BUKAN live-fetch ulang ke BE. TIDAK ada order_number (gak ada
     * order yg dibuat di backend sama sekali - lihat CheckoutController). Kalau
     * snapshot sudah tidak ada (mis. session baru/beda device/refresh lama),
     * tampilkan pesan fallback yang tetap ramah.
     */
    public function show(): View
    {
        return view('confirmation.show', [
            'snapshot' => session('last_order_snapshot'),
        ]);
    }
}
