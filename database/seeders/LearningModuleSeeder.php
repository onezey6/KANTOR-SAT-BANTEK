<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\LearningModule;
use App\Models\Room;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class LearningModuleSeeder extends Seeder
{
    /**
     * Seed initial Satuan Bantek learning modules stored securely on the private disk.
     */
    public function run(): void
    {
        $superAdmin = User::query()->where('role', User::ROLE_SUPER_ADMIN)->first();
        $roomsBySlug = Room::query()->pluck('id', 'slug');

        $modules = [
            [
                'slug' => 'pengenalan-tupoksi-satuan-bantek-pasgegana',
                'room_slug' => null,
                'title' => 'Pengenalan Tugas Pokok, Fungsi & Visi-Misi Satuan Bantek Pasgegana',
                'category' => 'Teknis Bantek',
                'summary' => 'Materi dasar kedudukan Satuan Bantuan Teknis di bawah Danpas Gegana, fungsi bantuan teknis Gegana, serta 6 sasaran prioritas satuan.',
                'description' => "Modul pembelajaran ini memaparkan peran strategis Satuan Bantuan Teknis Pasukan Gegana sebagai unsur pelaksana utama di bawah Danpas Gegana Korbrimob Polri.\n\nCakupan materi:\n1. Kedudukan, Tugas Pokok, dan Fungsi Bantuan Teknis Gegana.\n2. Visi, Misi, serta 5 Tujuan Strategis Satuan Bantek Pasgegana.\n3. Landasan Tri Brata, Catur Prasetya, Motto Setia Tabah Waspada, dan Satya Acitya Lokatara.\n4. Sinergi 10 ruangan kerja dalam mendukung kesiapsiagaan operasional.",
                'visibility' => LearningModule::VISIBILITY_ALL_PERSONNEL,
                'filename' => 'Modul-01-Tupoksi-Satuan-Bantek-Pasgegana.pdf',
            ],
            [
                'slug' => 'sop-pengamanan-dan-piket-senpi-12-jam',
                'room_slug' => 'logistik',
                'title' => 'SOP Pengamanan Gudang, Barcode & Piket Senjata Api 12 Jam',
                'category' => 'Senpi & Logistik',
                'summary' => 'Pedoman penggunaan terminal scan barcode masuk/keluar, shift piket 08:00–20:00 & 20:00–08:00 WIB, validasi SIMSA, serta perawatan berkala senpi.',
                'description' => "Panduan operasional bagi petugas gudang, petugas piket, dan pemegang senjata api di lingkungan Satuan Bantuan Teknis.\n\nCakupan materi:\n1. Prosedur pengeluaran dan pengembalian senjata api berbasis barcode.\n2. Pengaturan shift piket 12 jam (Pagi 08:00–20:00 WIB & Malam 20:00–08:00 WIB) beserta batas peringatan pengembalian.\n3. Validasi masa berlaku SIMSA, kontrol amunisi, dan stock opname berkala.\n4. Standar kebersihan, pemeriksaan keamanan gudang, dan pelaporan apel kekuatan.",
                'visibility' => LearningModule::VISIBILITY_ALL_PERSONNEL,
                'filename' => 'Modul-02-SOP-Piket-Senpi-Logistik.pdf',
            ],
            [
                'slug' => 'prosedur-operasional-posko-dan-bantuan-teknis',
                'room_slug' => 'ops',
                'title' => 'Prosedur Operasional Posko Siaga & Penggelaran Bantuan Teknis',
                'category' => 'Operasional',
                'summary' => 'Standar kesiapsiagaan penanggulangan gangguan Kamtibmas intensitas tinggi, koordinasi BKO, pengamanan event nasional/internasional, dan Anev.',
                'description' => "Materi pembelajaran operasional bagi personel Ruang Ops dan unit pelaksana di lapangan.\n\nCakupan materi:\n1. Kesiapsiagaan personel on-call 1x24 jam dan pergeseran pasukan.\n2. Prosedur dukungan teknis fungsi Gegana (Jibom, KBRN, Wanteror, dan bantuan teknis).\n3. Tata cara penindakan gangguan Kamtibmas intensitas tinggi secara humanis dan menjunjung tinggi HAM.\n4. Konsolidasi personel, peralatan, dan pelaksanaan Analisa & Evaluasi (Anev) pasca penugasan.",
                'visibility' => LearningModule::VISIBILITY_ALL_PERSONNEL,
                'filename' => 'Modul-03-Prosedur-Operasional-Posko-Bantek.pdf',
            ],
            [
                'slug' => 'pembinaan-disiplin-etika-profesi-dan-zona-integritas',
                'room_slug' => 'provost',
                'title' => 'Pembinaan Disiplin, Etika Profesi & Budaya Integritas Personel',
                'category' => 'Pembinaan & Disiplin',
                'summary' => 'Pedoman penegakan disiplin internal, pengawasan melekat (Waskat), tata tertib administrasi, dan pembangunan Zona Integritas menuju WBK/WBBM.',
                'description' => "Materi pembinaan mental, disiplin, dan akuntabilitas di lingkungan Satuan Bantuan Teknis Pasukan Gegana.\n\nCakupan materi:\n1. Implementasi Tri Brata, Catur Prasetya, dan Etika Profesi Brimob.\n2. Pengawasan melekat (Waskat) sebelum, saat, dan sesudah pelaksanaan tugas.\n3. Pencegahan pelanggaran disiplin dan penyalahgunaan wewenang.\n4. Penguatan tata kelola Good Governance dan Zona Integritas menuju WBK/WBBM.",
                'visibility' => LearningModule::VISIBILITY_ALL_PERSONNEL,
                'filename' => 'Modul-04-Pembinaan-Disiplin-Zona-Integritas.pdf',
            ],
        ];

        foreach ($modules as $item) {
            $storagePath = 'learning-modules/'.$item['filename'];

            if (! Storage::disk('local')->exists($storagePath)) {
                $html = $this->renderPdfHtml($item['title'], $item['category'], $item['summary'], $item['description']);
                $pdfBinary = Pdf::loadHTML($html)->setPaper('a4')->output();
                Storage::disk('local')->put($storagePath, $pdfBinary);
            }

            $fileSize = (int) Storage::disk('local')->size($storagePath);
            $roomId = $item['room_slug'] !== null ? ($roomsBySlug[$item['room_slug']] ?? null) : null;

            LearningModule::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'room_id' => $roomId,
                    'uploaded_by' => $superAdmin?->id,
                    'title' => $item['title'],
                    'category' => $item['category'],
                    'summary' => $item['summary'],
                    'description' => $item['description'],
                    'file_path' => $storagePath,
                    'original_name' => $item['filename'],
                    'file_type' => 'pdf',
                    'file_size' => $fileSize,
                    'visibility' => $item['visibility'],
                    'is_published' => true,
                ]
            );
        }
    }

    private function renderPdfHtml(string $title, string $category, string $summary, string $description): string
    {
        $escapedTitle = e($title);
        $escapedCategory = e($category);
        $escapedSummary = e($summary);
        $formattedDesc = nl2br(e($description));

        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 12px; line-height: 1.65; margin: 36px; }
        .kop { border-bottom: 3px solid #065f46; padding-bottom: 12px; margin-bottom: 24px; }
        .kop-sub { font-size: 10px; letter-spacing: 1.5px; color: #047857; font-weight: bold; }
        .kop-main { font-size: 16px; font-weight: bold; color: #022c22; margin-top: 2px; }
        .badge { display: inline-block; padding: 3px 10px; background: #ecfdf5; border: 1px solid #10b981; color: #065f46; font-size: 10px; font-weight: bold; border-radius: 4px; margin-bottom: 10px; }
        h1 { font-size: 18px; color: #0f172a; margin: 0 0 12px 0; }
        .box { background: #f8fafc; border-left: 4px solid #ca8a04; padding: 12px 14px; margin-bottom: 20px; }
        .content { font-size: 12px; color: #1e293b; }
        .footer { position: fixed; bottom: 18px; left: 36px; right: 36px; border-top: 1px solid #cbd5e1; padding-top: 8px; font-size: 9px; color: #64748b; }
    </style>
</head>
<body>
    <div class="kop">
        <div class="kop-sub">PASUKAN GEGANA KORBRIMOB POLRI</div>
        <div class="kop-main">SATUAN BANTUAN TEKNIS — SATYA ACITYA LOKATARA</div>
    </div>
    <div class="badge">MODUL PEMBELAJARAN // {$escapedCategory}</div>
    <h1>{$escapedTitle}</h1>
    <div class="box"><strong>Ringkasan Materi:</strong><br>{$escapedSummary}</div>
    <div class="content">{$formattedDesc}</div>
    <div class="footer">Dokumen Pembelajaran Internal Satuan Bantuan Teknis Pasukan Gegana &bull; Hanya untuk Personel Terdaftar</div>
</body>
</html>
HTML;
    }
}
