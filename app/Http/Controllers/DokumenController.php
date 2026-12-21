<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\Dokumen;
use App\Services\Dokumen\DokumenBebas;
use App\Services\Dokumen\DokumenGenerator;
use App\Services\Dokumen\InvoiceData;
use App\Services\Dokumen\SuratJalanData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class DokumenController extends Controller
{
    /** Riwayat dokumen yang sudah diterbitkan. */
    public function index()
    {
        $query = Dokumen::with('pembuat:id,name')
            ->withCount(['barangKeluar'])
            ->latest('id')
            ->limit(200);

        // Staff hanya melihat surat jalan (invoice memuat harga)
        if (auth()->user()->role === 'staff') {
            $query->where('jenis', 'SJ');
        }

        $dokumen = $query->get();

        return view('dokumen.index', compact('dokumen'));
    }

    // ------------------------------------------------------------ Surat Jalan

    public function buatSuratJalan()
    {
        $sudahPunya = DB::table('dokumen_barang_keluar')
            ->where('jenis', 'SJ')
            ->select('barang_keluar_id');

        $tersedia = BarangKeluar::with('barang:id,kode,nama,satuan')
            ->whereNotIn('id', $sudahPunya)
            ->latest('id')
            ->get();

        return view('dokumen.surat-jalan', compact('tersedia'));
    }

    public function simpanSuratJalan(Request $request)
    {
        $request->validate([
            'barang_keluar'   => 'required|array|min:1',
            'barang_keluar.*' => 'integer',
        ], [
            'barang_keluar.required' => 'Pilih minimal satu barang keluar.',
        ]);

        $dokumen = SuratJalanData::terbitkan($request->input('barang_keluar'), $request->user()->id);

        \App\Models\ActivityLog::catat('dokumen.surat_jalan', "Menerbitkan surat jalan {$dokumen->nomor}");

        return redirect()->route('dokumen.index')
            ->with('success', "Surat jalan {$dokumen->nomor} berhasil dibuat. Klik Unduh untuk mengambil filenya.");
    }

    // ---------------------------------------------------------------- Invoice

    public function buatInvoice()
    {
        $suratJalan = InvoiceData::suratJalanTersedia();

        return view('dokumen.invoice', compact('suratJalan'));
    }

    public function simpanInvoice(Request $request)
    {
        $request->validate(['surat_jalan' => 'required|integer'], [
            'surat_jalan.required' => 'Pilih satu surat jalan.',
        ]);

        $dokumen = InvoiceData::terbitkan((int) $request->input('surat_jalan'), $request->user()->id);

        \App\Models\ActivityLog::catat('dokumen.invoice', "Menerbitkan invoice {$dokumen->nomor}");

        return redirect()->route('dokumen.index')
            ->with('success', "Invoice {$dokumen->nomor} berhasil dibuat. Klik Unduh untuk mengambil filenya.");
    }

    private const BEBAS = [
        'po'  => ['kode' => 'PO',  'judul' => 'Buat Purchase Order'],
    ];

    public function buatBebas(string $jenis)
    {
        abort_unless(isset(self::BEBAS[$jenis]), 404);

        return view('dokumen.bebas', [
            'jenis'      => $jenis,
            'judul'      => self::BEBAS[$jenis]['judul'],
            'namaBarang' => Barang::orderBy('nama')->pluck('nama'),
        ]);
    }

    public function simpanBebas(Request $request, string $jenis)
    {
        abort_unless(isset(self::BEBAS[$jenis]), 404);

        $aturan = [
            'kepada'             => 'required|string|max:150',
            'catatan'            => 'nullable|string|max:1000',
            'baris'              => 'required|array|min:1|max:50',
            'baris.*.nama'       => 'required|string|max:200',
            'baris.*.satuan'     => 'nullable|string|max:30',
            'baris.*.keterangan' => 'nullable|string|max:255',
        ];

        $aturan += $jenis === 'po'
            ? ['baris.*.jumlah' => 'required|integer|min:1']
            : ['baris.*.harga'  => 'required|integer|min:0'];

        $data = $request->validate($aturan, [
            'kepada.required'         => 'Isi tujuan dokumen.',
            'baris.required'          => 'Tambahkan minimal satu baris.',
            'baris.*.nama.required'   => 'Nama barang pada setiap baris wajib diisi.',
            'baris.*.jumlah.required' => 'Jumlah pada setiap baris wajib diisi.',
            'baris.*.harga.required'  => 'Harga pada setiap baris wajib diisi.',
        ]);

        $dokumen = DokumenBebas::terbitkan(self::BEBAS[$jenis]['kode'], $data, $request->user()->id);

        return redirect()->route('dokumen.index')
            ->with('success', "Dokumen {$dokumen->nomor} berhasil dibuat. Klik Unduh untuk mengambil filenya.");
    }

    // ---------------------------------------------------------- Unduh & batal

    /** File dibuat ulang dari data saat diminta, tidak disimpan di server. */
    public function unduh(Dokumen $dokumen)
    {
        // Staff hanya boleh mencetak surat jalan
        if (auth()->user()->role === 'staff' && $dokumen->jenis !== 'SJ') {
            abort(403);
        }

        if ($dokumen->status === 'batal') {
            return back()->with('error', 'Dokumen ini sudah dibatalkan dan tidak bisa diunduh.');
        }

        $spreadsheet = match ($dokumen->jenis) {
            'SJ'    => DokumenGenerator::suratJalan($dokumen),
            'INV'   => DokumenGenerator::invoice($dokumen),
            'PO'    => DokumenGenerator::purchaseOrder($dokumen),
            default => abort(404),
        };

        $awalan = ['SJ' => 'Surat-Jalan', 'INV' => 'Invoice', 'PO' => 'Purchase-Order'][$dokumen->jenis];
        $nama   = $awalan . '-' . str_replace('/', '-', $dokumen->nomor) . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $nama, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** Hanya admin (dibatasi di route). Nomor tetap tercatat, barangnya dibebaskan. */
    public function batal(Request $request, Dokumen $dokumen)
    {
        if ($dokumen->status === 'batal') {
            return back()->with('error', 'Dokumen ini sudah dibatalkan.');
        }

        if ($dokumen->jenis === 'SJ' && $dokumen->invoiceAktif()->exists()) {
            return back()->with('error', 'Surat jalan ini sudah punya invoice. Batalkan invoicenya lebih dulu.');
        }

        DB::transaction(function () use ($dokumen, $request) {
            $dokumen->barangKeluar()->detach();
            $dokumen->update([
                'status'          => 'batal',
                'dibatalkan_oleh' => $request->user()->id,
            ]);
        });

        \App\Models\ActivityLog::catat('dokumen.batal', "Membatalkan dokumen {$dokumen->nomor}");

        return back()->with('success', "Dokumen {$dokumen->nomor} dibatalkan. Nomornya tetap tercatat.");
    }
}
