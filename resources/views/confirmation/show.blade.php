@extends('layouts.app')

@section('title', 'Pesanan Siap Dikirim')

@section('content')
    <div class="max-w-lg mx-auto">
        <div class="bg-surface-container-low border border-outline-variant rounded-2xl p-6 text-center mb-5">
            <div class="w-14 h-14 rounded-full bg-primary-container/20 border border-primary-container flex items-center justify-center mx-auto mb-3">
                <span class="material-symbols-outlined text-primary text-[28px]">chat</span>
            </div>
            @if ($snapshot && ($snapshot['whatsappUrl'] ?? null))
                <h1 class="text-xl font-bold text-on-surface mb-1">Satu Langkah Lagi!</h1>
                <p class="text-sm text-on-surface-variant">Terima kasih, <span class="font-semibold text-on-surface">{{ $snapshot['customerName'] }}</span>. Tekan tombol di bawah buat kirim pesananmu ke admin via WhatsApp - admin akan balas langsung di chat buat konfirmasi alamat &amp; ongkir (kalau diantar).</p>
            @elseif ($snapshot)
                <h1 class="text-xl font-bold text-on-surface mb-1">Belum Bisa Dikirim</h1>
                <p class="text-sm text-on-surface-variant">Maaf, nomor WA admin belum diatur. Silakan hubungi kedai secara langsung dulu ya.</p>
            @else
                <h1 class="text-xl font-bold text-on-surface mb-1">Sesi Sudah Berakhir</h1>
                <p class="text-sm text-on-surface-variant">Rincian pesanan sebelumnya sudah tidak tersimpan. Silakan pesan ulang.</p>
            @endif
        </div>

        @if ($snapshot)
            <div class="bg-surface-container-low border border-outline-variant rounded-2xl p-5 mb-5">
                <h2 class="font-semibold text-on-surface mb-3">Rincian Pesanan</h2>
                <div class="flex flex-col gap-2 mb-3">
                    @foreach ($snapshot['items'] as $item)
                        <div class="flex justify-between text-sm">
                            <div>
                                <div class="text-on-surface">{{ $item['qty'] }}x {{ $item['name'] }}</div>
                                @foreach ($item['modifiers'] as $mod)
                                    <div class="text-on-surface-variant text-xs">{{ $mod['groupName'] }}: {{ $mod['optionName'] }}</div>
                                @endforeach
                            </div>
                            <span class="text-on-surface-variant whitespace-nowrap">Rp{{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="border-t border-outline-variant/50 pt-3 flex justify-between">
                    <span class="font-semibold text-on-surface">Total Sementara</span>
                    <span class="font-bold text-primary">Rp{{ number_format($snapshot['total'], 0, ',', '.') }}</span>
                </div>
                <p class="text-xs text-on-surface-variant mt-1">
                    {{ $snapshot['fulfillmentMethod'] === 'delivery' ? 'Diantar ke: '.$snapshot['deliveryAddress'].'. Ongkir dikonfirmasi admin lewat chat.' : 'Ambil sendiri di kedai.' }}
                </p>
            </div>
        @endif

        @if ($snapshot && ($snapshot['whatsappUrl'] ?? null))
            <a href="{{ $snapshot['whatsappUrl'] }}" target="_blank" rel="noopener"
               class="flex items-center justify-center gap-2 w-full rounded-full bg-[#25D366] text-white font-bold py-3 mb-3">
                <span class="material-symbols-outlined">chat</span>
                Kirim Pesanan via WhatsApp
            </a>
        @endif

        <a href="{{ route('menu.index') }}" class="block text-center w-full rounded-full bg-primary-container text-on-primary-container font-bold py-3">
            Pesan Lagi
        </a>
    </div>
@endsection
