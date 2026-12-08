<?php

namespace App\Http\Controllers;

use App\Models\BankMutation;
use App\Models\Invoice;
use Illuminate\Http\Request;

class BankMutationController extends Controller
{
    // Menampilkan daftar mutasi masuk & keluar (untuk dashboard nanti)
    public function index()
    {
        $mutations = BankMutation::with('invoice:id,invoice_number,status')
            ->latest('transaction_date')
            ->get();

        $totalIn = BankMutation::where('type', 'in')->sum('amount');
        $totalOut = BankMutation::where('type', 'out')->sum('amount');

        return response()->json([
            'summary' => [
                'total_in' => $totalIn,
                'total_out' => $totalOut,
                'net_balance' => $totalIn - $totalOut,
            ],
            'mutations' => $mutations,
        ]);
    }

    // Endpoint penerima notifikasi email BRImo (dari Google Apps Script / simulasi)
    public function handleBrimoWebhook(Request $request)
    {
        // Validasi token rahasia sederhana agar endpoint tidak sembarang ditembak orang
        $secret = env('MUTATION_WEBHOOK_SECRET', 'rahasia-brimo-123');
        if ($request->header('X-Webhook-Secret') !== $secret) {
            return response()->json(['message' => 'Unauthorized webhook secret'], 401);
        }

        $subject = $request->input('subject', '');
        $body = $request->input('body', '');
        $fullText = $subject . "\n" . $body;

        if (empty(trim($fullText))) {
            return response()->json(['message' => 'Payload kosong'], 400);
        }

        // 1. Deteksi Arah Transaksi (Dana Masuk vs Dana Keluar)
        $lowerText = strtolower($fullText);
        $type = 'out'; // Default keluar jika bukan penerimaan
        if (
            str_contains($lowerText, 'transaksi masuk') ||
            str_contains($lowerText, 'dana masuk') ||
            str_contains($lowerText, 'transfer masuk') ||
            str_contains($lowerText, 'pembayaran qris berhasil diterima') ||
            str_contains($lowerText, 'kredit')
        ) {
            $type = 'in';
        }

        // 2. Ekstrak Nominal Rupiah dari Teks Email BRImo
        // Menangkap pola seperti: Rp 250.000,00 | Rp250.000 | IDR 250,000.00
        $amount = 0;
        if (preg_match('/(?:Rp|IDR)\.?\s*([0-9.,]+)/i', $fullText, $matches)) {
            $rawNumber = $matches[1];

            // Hilangkan bagian sen di belakang (,00 atau .00)
            $rawNumber = preg_replace('/[,.]\d{2}$/', '', $rawNumber);
            // Bersihkan semua pemisah ribuan (titik atau koma)
            $cleanNumber = preg_replace('/[^0-9]/', '', $rawNumber);
            $amount = (float) $cleanNumber;
        }

        if ($amount <= 0) {
            return response()->json([
                'message' => 'Nominal transaksi tidak terdeteksi dari teks email',
                'raw' => $fullText
            ], 422);
        }

        // 3. Cek kecocokan otomatis dengan Invoice berstatus 'unpaid' (khusus dana masuk)
        $matchedInvoice = null;
        if ($type === 'in') {
            // Prioritas 1: Cek apakah nomor invoice tertulis di berita transfer / deskripsi
            $unpaidInvoices = Invoice::where('status', 'unpaid')->get();
            foreach ($unpaidInvoices as $inv) {
                if (stripos($fullText, $inv->invoice_number) !== false && (float) $inv->total == $amount) {
                    $matchedInvoice = $inv;
                    break;
                }
            }

            // Prioritas 2: Jika nomor invoice tidak ditulis pengirim, cocokkan berdasarkan nominal persis
            if (!$matchedInvoice) {
                $matchedInvoice = Invoice::where('status', 'unpaid')
                    ->where('total', $amount)
                    ->orderBy('created_at', 'asc')
                    ->first();
            }

            // Jika cocok, otomatis ubah status invoice menjadi 'paid'
            if ($matchedInvoice) {
                $matchedInvoice->update(['status' => 'paid']);
            }
        }

        // 4. Simpan ke tabel bank_mutations
        $mutation = BankMutation::create([
            'type' => $type,
            'amount' => $amount,
            'description' => trim($subject) ?: 'Notifikasi Transaksi BRImo',
            'transaction_date' => now(),
            'invoice_id' => $matchedInvoice?->id,
            'raw_payload' => json_encode($request->all()),
        ]);

        return response()->json([
            'message' => 'Mutasi rekening berhasil dicatat',
            'data' => $mutation,
            'invoice_matched' => $matchedInvoice ? $matchedInvoice->invoice_number : null,
        ], 201);
    }
}
