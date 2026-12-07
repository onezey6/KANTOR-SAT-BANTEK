<?php

declare(strict_types=1);

namespace App\Services\Logistik;

use App\Enums\Logistik\BaDocumentStatus;
use App\Enums\Logistik\BaDocumentType;
use App\Models\Logistik\LogBaDocument;
use App\Models\Logistik\LogLoan;
use App\Models\Logistik\LogSetting;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BeritaAcaraService
{
    public function __construct(
        private DocumentNumberService $numbers,
        private EvidenceService $evidence,
    ) {}

    /**
     * @param  array<int, array{path: string, caption?: string}>  $evidence
     */
    public function issue(LogLoan $loan, BaDocumentType $type, ?User $issuer = null, array $evidence = []): LogBaDocument
    {
        return DB::transaction(function () use ($loan, $type, $issuer, $evidence): LogBaDocument {
            $existing = $loan->documents()->where('type', $type->value)->first();

            if ($existing !== null) {
                return $existing;
            }

            $loan->loadMissing([
                'borrower',
                'approver',
                'items.item.category',
                'items.item.location',
                'items.accessories',
            ]);

            $year = (int) now()->year;
            [$number, $sequence] = $this->numbers->nextDocumentNumber($loan->room_id, $type, $year);

            $document = LogBaDocument::query()->create([
                'room_id' => $loan->room_id,
                'type' => $type,
                'number' => $number,
                'year' => $year,
                'sequence' => $sequence,
                'loan_id' => $loan->id,
                'subject_user_id' => $loan->borrower_user_id,
                'issued_by' => $issuer?->id ?? $loan->approved_by,
                'issued_at' => now(),
                'valid_until' => $type === BaDocumentType::PinjamPakai ? $loan->due_date : null,
                'status' => BaDocumentStatus::Terbit,
                'verification_code' => (string) Str::uuid(),
            ]);

            $snapshot = $this->snapshot($loan, $type, $number, (string) $document->verification_code, $issuer ?? $loan->approver, $evidence);
            $document->content_snapshot = $snapshot;
            $document->pdf_path = $this->render($document, $snapshot);
            $document->save();

            return $document;
        });
    }

    public function regenerate(LogBaDocument $document): string
    {
        $document->pdf_path = $this->render($document);
        $document->save();

        return $document->pdf_path;
    }

    /**
     * @param  array<string, mixed>|null  $snapshot
     */
    public function render(LogBaDocument $document, ?array $snapshot = null): string
    {
        $snapshot ??= $document->content_snapshot ?? [];

        if (! empty($snapshot['attachments'])) {
            foreach ($snapshot['attachments'] as $index => $attachment) {
                $snapshot['attachments'][$index]['data_uri'] = $this->evidence->dataUri($attachment['path'] ?? null);
            }
        }

        $pdf = Pdf::loadView('rooms.logistik.documents.pdf.berita-acara', ['doc' => $snapshot])
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('isRemoteEnabled', false)
            ->setOption('isHtml5ParserEnabled', true);

        $path = 'rooms/logistik/ba-documents/'.$document->year.'/'.str_replace(['/', '\\'], '-', $document->number).'.pdf';

        Storage::disk('local')->put($path, $pdf->output());

        return $path;
    }

    /**
     * @param  array<int, array{path: string, caption?: string}>  $evidence
     * @return array<string, mixed>
     */
    private function snapshot(LogLoan $loan, BaDocumentType $type, string $number, string $verificationCode, ?User $issuer, array $evidence = []): array
    {
        $verificationUrl = route('verification.show', $verificationCode);

        $qr = (new PngWriter)->write(new QrCode(
            data: $verificationUrl,
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 320,
            margin: 0,
        ))->getString();

        $roomId = $loan->room_id;

        return [
            'number' => $number,
            'type' => $type->value,
            'type_title' => $type->title(),
            'type_label' => $type->label(),
            'loan_code' => $loan->code,
            'loan_type' => $loan->loan_type->label(),
            'issued_day' => now()->locale('id')->translatedFormat('l'),
            'issued_date' => now()->locale('id')->translatedFormat('d F Y'),
            'place' => LogSetting::getValue($roomId, 'document_place', LogSetting::getValue($roomId, 'instansi_kota', 'Jakarta')),
            'instansi' => [
                'nama' => LogSetting::getValue($roomId, 'instansi_nama', 'SATUAN BANTEK — RUANGAN LOGISTIK'),
                'alamat' => LogSetting::getValue($roomId, 'instansi_alamat', 'Markas Komando Satuan Bantek'),
                'kota' => LogSetting::getValue($roomId, 'instansi_kota', 'Jakarta'),
            ],
            'pejabat' => [
                'nama' => LogSetting::getValue($roomId, 'pejabat_nama', 'Kepala Urusan Logistik'),
                'pangkat' => LogSetting::getValue($roomId, 'pejabat_pangkat', 'AKP'),
                'jabatan' => LogSetting::getValue($roomId, 'pejabat_jabatan', 'Kepala Logistik'),
                'nip' => LogSetting::getValue($roomId, 'pejabat_nip', '-'),
            ],
            'peminjam' => [
                'nama' => $loan->borrower?->name,
                'pangkat' => $loan->borrower?->rank_name,
                'jabatan' => $loan->borrower?->position,
                'nip' => $loan->borrower?->nip,
                'badge' => $loan->borrower?->badge_code,
                'unit' => $loan->borrower?->unit,
            ],
            'items' => $loan->items->map(fn ($line): array => [
                'code' => $line->item?->code,
                'name' => $line->item?->name,
                'serial_number' => $line->item?->serial_number,
                'registration_number' => $line->item?->registration_number,
                'qty' => $line->qty,
                'qty_returned' => $line->qty_returned,
                'condition' => $type === BaDocumentType::Pengembalian
                    ? ($line->condition_in?->label() ?? $line->condition_out?->label() ?? $line->item?->condition?->label())
                    : ($line->condition_out?->label() ?? $line->item?->condition?->label()),
                'condition_out' => $line->condition_out?->label(),
                'condition_in' => $line->condition_in?->label(),
                'accessories' => $line->accessories->map(fn ($acc): array => [
                    'name' => $acc->name,
                    'qty' => $acc->qty_out,
                ])->all(),
            ])->all(),
            'purpose' => $loan->purpose,
            'destination' => $loan->destination,
            'start_date' => $loan->start_date?->locale('id')->translatedFormat('d F Y'),
            'due_date' => $loan->due_date?->locale('id')->translatedFormat('d F Y'),
            'verification_url' => $verificationUrl,
            'qr_data_uri' => 'data:image/png;base64,'.base64_encode($qr),
            'copies' => max(1, (int) (LogSetting::getValue($roomId, 'document_copies', '3') ?? '3')),
            'issued_by' => $issuer?->displayName(),
            'attachments' => collect($evidence)
                ->filter(fn (array $row): bool => ! empty($row['path']))
                ->map(fn (array $row): array => [
                    'path' => $row['path'],
                    'caption' => $row['caption'] ?? null,
                ])
                ->values()
                ->all(),
        ];
    }
}
