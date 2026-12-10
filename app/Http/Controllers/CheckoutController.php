<?php

namespace App\Http\Controllers;

use App\Support\GuestCart;
use App\Support\PosApi;
use App\Support\PosApiException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function show(GuestCart $cart): View|RedirectResponse
    {
        if ($cart->isEmpty()) {
            return redirect()->route('menu.index')->with('error', 'Keranjang masih kosong, pilih menu dulu ya.');
        }

        return view('checkout.show', [
            'items' => $cart->hydrated(),
            'subtotal' => $cart->subtotal(),
        ]);
    }

    /**
     * TIDAK pernah bikin order di backend (lihat AGENTS.md simple-pos-backoffice) -
     * cuma minta dihitung+diformat jadi pesan WA, lalu customer sendiri yg kirim ke
     * admin dari tombol di halaman konfirmasi. Order beneran masuk sistem nanti
     * kalau admin input manual di app, setelah deal lewat chat WA itu.
     */
    public function store(Request $request, GuestCart $cart, PosApi $api): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'fulfillment_method' => ['required', 'in:pickup,delivery'],
            'delivery_address' => ['required_if:fulfillment_method,delivery', 'nullable', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($cart->isEmpty()) {
            return redirect()->route('menu.index')->with('error', 'Keranjang masih kosong, pilih menu dulu ya.');
        }

        $snapshotItems = $cart->hydrated();

        try {
            $result = $api->buildOrderMessage([
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'fulfillment_method' => $validated['fulfillment_method'],
                'delivery_address' => $validated['delivery_address'] ?? null,
                'note' => $validated['note'] ?? null,
                'items' => $cart->toOrderItems(),
            ]);
        } catch (PosApiException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // Disimpan (bukan flash) supaya halaman konfirmasi tetap tampil kalau
        // customer refresh - key TETAP (gak ada order_number, karena emang gak
        // ada order yg dibuat), jadi cuma simpan snapshot checkout TERAKHIR.
        session()->put('last_order_snapshot', [
            'total' => $result['total'] ?? null,
            'customerName' => $validated['customer_name'],
            'fulfillmentMethod' => $validated['fulfillment_method'],
            'deliveryAddress' => $validated['delivery_address'] ?? null,
            'items' => $snapshotItems,
            'whatsappUrl' => $result['whatsappUrl'] ?? null,
        ]);

        $cart->clear();

        return redirect()->route('order.confirmation');
    }
}
