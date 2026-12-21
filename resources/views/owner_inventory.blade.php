@extends('layouts.app')

@section('title', 'Dashboard Owner')
@section('subtitle', 'Nilai persediaan dan pergerakan barang gudang')

@section('content')
@php
    $rp  = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $pil = 'rounded-lg px-3 py-1.5 text-sm font-semibold';
@endphp

{{-- Pilihan periode --}}
<div class="mb-6 flex flex-wrap items-center gap-2">
    <span class="mr-1 text-sm text-muted">Periode:</span>
    @foreach ([3, 6, 12] as $p)
        <a href="{{ url('/owner/inventory') }}?periode={{ $p }}"
           class="{{ $pil }} {{ $periode === $p ? 'bg-brand text-app' : 'bg-surface-2 text-slate-100 hover:bg-line' }}">
            {{ $p }} bulan
        </a>
    @endforeach
</div>

{{-- Kartu ringkasan --}}
<div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ([
        ['label' => 'Total Nilai Aset Gudang',            'nilai' => $rp($ringkasan['aset']),        'ikon' => 'fa-coins',                'warna' => 'bg-brand/15 text-brand'],
        ['label' => 'Total Jenis Barang',                 'nilai' => $ringkasan['jenis'],            'ikon' => 'fa-boxes-stacked',        'warna' => 'bg-indigo-500/15 text-indigo-300'],
        ['label' => 'Perlu Restock',                      'nilai' => $ringkasan['restock'],          'ikon' => 'fa-triangle-exclamation', 'warna' => 'bg-amber-500/15 text-amber-300'],
        ['label' => "Nilai Barang Keluar ({$periode} bln)", 'nilai' => $rp($ringkasan['nilaiKeluar']), 'ikon' => 'fa-arrow-trend-up',       'warna' => 'bg-sky-500/15 text-sky-300'],
    ] as $k)
        <div class="min-w-0 overflow-hidden rounded-xl border border-line bg-surface p-5">
            <div class="flex items-start justify-between gap-3">
                <p class="text-sm text-muted">{{ $k['label'] }}</p>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $k['warna'] }}">
                    <i class="fa-solid {{ $k['ikon'] }}"></i>
                </span>
            </div>
            <p class="mt-3 truncate text-2xl font-bold text-slate-100">{{ $k['nilai'] }}</p>
        </div>
    @endforeach
</div>

{{-- Grafik --}}
<div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
    <div class="min-w-0 overflow-hidden rounded-xl border border-line bg-surface p-5">
        <h2 class="font-semibold text-slate-100">Barang Masuk dibanding Keluar</h2>
        <p class="mb-4 text-xs text-muted">Total jumlah per bulan, {{ $periode }} bulan terakhir</p>
        <div class="h-72"><canvas id="chartTren"></canvas></div>
    </div>

    <div class="min-w-0 overflow-hidden rounded-xl border border-line bg-surface p-5">
        <h2 class="font-semibold text-slate-100">Nilai Aset per Kategori</h2>
        <p class="mb-4 text-xs text-muted">Stok dikali harga satuan saat ini</p>
        <div id="kosongKategori"></div>
        <div class="h-72"><canvas id="chartKategori"></canvas></div>
    </div>
</div>

{{-- Fast moving dan slow moving --}}
<div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
    <div class="min-w-0 overflow-hidden rounded-xl border border-line bg-surface">
        <div class="border-b border-line px-5 py-4">
            <h2 class="font-semibold text-slate-100">Barang Paling Cepat Keluar</h2>
            <p class="text-xs text-muted">Fast-moving, berdasarkan jumlah keluar dalam {{ $periode }} bulan</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Barang</th>
                        <th class="px-5 py-3 text-right font-semibold">Keluar</th>
                        <th class="px-5 py-3 text-right font-semibold">Sisa Stok</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($fast as $b)
                        <tr>
                            <td class="px-5 py-3 text-slate-100">
                                {{ $b['nama'] }}
                                <span class="block text-xs text-muted">{{ $b['kode'] }}</span>
                            </td>
                            <td class="px-5 py-3 text-right font-semibold text-red-400">{{ number_format($b['keluar'], 0, ',', '.') }} {{ $b['satuan'] }}</td>
                            <td class="px-5 py-3 text-right text-slate-300">{{ number_format($b['stok'], 0, ',', '.') }} {{ $b['satuan'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-5 py-10 text-center text-muted">Belum ada barang keluar pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="min-w-0 overflow-hidden rounded-xl border border-line bg-surface">
        <div class="border-b border-line px-5 py-4">
            <h2 class="font-semibold text-slate-100">Barang Menumpuk</h2>
            <p class="text-xs text-muted">Slow-moving, stok ada tetapi jarang keluar dalam {{ $periode }} bulan</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Barang</th>
                        <th class="px-5 py-3 text-right font-semibold">Stok</th>
                        <th class="px-5 py-3 text-right font-semibold">Keluar</th>
                        <th class="px-5 py-3 text-right font-semibold">Nilai Tertahan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($slow as $b)
                        <tr>
                            <td class="px-5 py-3 text-slate-100">
                                {{ $b['nama'] }}
                                <span class="block text-xs text-muted">{{ $b['kode'] }}</span>
                            </td>
                            <td class="px-5 py-3 text-right text-slate-300">{{ number_format($b['stok'], 0, ',', '.') }} {{ $b['satuan'] }}</td>
                            <td class="px-5 py-3 text-right text-slate-300">{{ number_format($b['keluar'], 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right font-semibold text-amber-300">{{ $rp($b['nilai']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-muted">Tidak ada barang yang menumpuk.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var chart = @json($chart);
    var teks  = '#475569';
    var garis = 'rgba(15,23,42,0.1)';
    var warna = ['#059669', '#064e3b', '#f59e0b', '#3b82f6', '#a855f7', '#14b8a6', '#ec4899', '#eab308'];

    if (typeof Chart === 'undefined') {
        document.getElementById('chartTren').parentNode.innerHTML =
            '<p class="py-24 text-center text-sm text-muted">Grafik gagal dimuat. Periksa koneksi internet.</p>';
        return;
    }

    // Perbandingan barang masuk dan keluar per bulan
    new Chart(document.getElementById('chartTren'), {
        type: 'bar',
        data: {
            labels: chart.bulan,
            datasets: [
                { label: 'Barang Masuk',  data: chart.masuk,  backgroundColor: '#059669', borderRadius: 4 },
                { label: 'Barang Keluar', data: chart.keluar, backgroundColor: '#f59e0b', borderRadius: 4 }
            ]
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { color: teks, boxWidth: 14 } } },
            scales: {
                x: { ticks: { color: teks }, grid: { display: false } },
                y: { beginAtZero: true, ticks: { precision: 0, color: teks }, grid: { color: garis } }
            }
        }
    });

    // Nilai aset per kategori
    var kanvas = document.getElementById('chartKategori');
    if (chart.kategori.label.length === 0) {
        kanvas.parentNode.innerHTML = '<p class="py-24 text-center text-sm text-muted">Belum ada nilai aset untuk ditampilkan.</p>';
    } else {
        new Chart(kanvas, {
            type: 'doughnut',
            data: {
                labels: chart.kategori.label,
                datasets: [{ data: chart.kategori.nilai, backgroundColor: warna, borderWidth: 0 }]
            },
            options: {
                maintainAspectRatio: false,
                cutout: '60%',
                plugins: {
                    legend: { position: 'right', labels: { color: teks, boxWidth: 14 } },
                    tooltip: {
                        callbacks: {
                            label: function (c) {
                                return c.label + ': Rp ' + Number(c.parsed).toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>
@endpush