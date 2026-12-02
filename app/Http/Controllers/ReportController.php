<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function __construct(
        protected ReportService $reportService
    ) {}

    /**
     * Halaman Rekapitulasi Transaksi per Periode
     */
    public function index(Request $request)
    {
        $preset = $request->input('preset', 'today');
        $type = $request->input('type', 'all');

        $today = Carbon::today();
        switch ($preset) {
            case '7_days':
                $startDate = $today->copy()->subDays(6)->toDateString();
                $endDate = $today->toDateString();
                break;
            case 'this_month':
                $startDate = $today->copy()->startOfMonth()->toDateString();
                $endDate = $today->copy()->endOfMonth()->toDateString();
                break;
            case 'last_month':
                $startDate = $today->copy()->subMonth()->startOfMonth()->toDateString();
                $endDate = $today->copy()->subMonth()->endOfMonth()->toDateString();
                break;
            case 'custom':
                $validated = $request->validate([
                    'start_date' => 'required|date',
                    'end_date' => 'required|date|after_or_equal:start_date',
                ], [
                    'start_date.date' => 'Format tanggal awal tidak valid.',
                    'end_date.date' => 'Format tanggal akhir tidak valid.',
                    'end_date.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
                ]);
                $startDate = $validated['start_date'];
                $endDate = $validated['end_date'];
                break;
            case 'today':
            default:
                $preset = 'today';
                $startDate = $today->toDateString();
                $endDate = $today->toDateString();
                break;
        }

        $reportData = $this->reportService->getTransactionSummary($startDate, $endDate, $type);

        return view('reports.index', array_merge($reportData, [
            'preset' => $preset,
            'selected_type' => $type,
        ]));
    }

    /**
     * Unduh & Cetak Rekapitulasi PDF Resmi (A4 Landscape)
     */
    public function downloadPdf(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'type' => 'nullable|in:all,sale,partner_out,purchase',
        ], [
            'start_date.date' => 'Format tanggal awal tidak valid.',
            'end_date.date' => 'Format tanggal akhir tidak valid.',
            'end_date.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
        ]);

        $startDate = $validated['start_date'];
        $endDate = $validated['end_date'];
        $type = $validated['type'] ?? 'all';

        $reportData = $this->reportService->getTransactionSummary($startDate, $endDate, $type);
        $settings = Setting::pluck('value', 'key');
        $printedBy = auth()->user()->name;
        $printDate = now()->translatedFormat('d F Y, H:i');

        $pdf = Pdf::loadView('reports.pdf', array_merge($reportData, [
            'settings' => $settings,
            'printed_by' => $printedBy,
            'print_date' => $printDate,
        ]))->setPaper('a4', 'landscape');

        $filename = "Rekap-Transaksi-{$startDate}-sd-{$endDate}.pdf";

        if ($request->input('action') === 'stream') {
            return $pdf->stream($filename);
        }

        return $pdf->download($filename);
    }
}
