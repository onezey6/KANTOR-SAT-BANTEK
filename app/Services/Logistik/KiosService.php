<?php

declare(strict_types=1);

namespace App\Services\Logistik;

use App\Enums\Logistik\FaceResult;
use App\Enums\Logistik\GateScanKind;
use App\Enums\Logistik\GateScanResult;
use App\Enums\Logistik\ItemCondition;
use App\Enums\Logistik\ItemStatus;
use App\Enums\Logistik\LoanStatus;
use App\Enums\Logistik\LoanType;
use App\Enums\Logistik\PiketShiftStatus;
use App\Enums\Logistik\ScanDirection;
use App\Models\Logistik\LogBaDocument;
use App\Models\Logistik\LogGateScan;
use App\Models\Logistik\LogItem;
use App\Models\Logistik\LogKiosDevice;
use App\Models\Logistik\LogLoan;
use App\Models\Logistik\LogLoanItem;
use App\Models\Logistik\LogPiketShift;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class KiosService
{
    public function __construct(
        private LoanService $loans,
        private BeritaAcaraService $documents,
        private EvidenceService $evidence,
        private FaceService $faces,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function state(LogKiosDevice $device): array
    {
        return session($this->stateKey($device), $this->blankState());
    }

    public function reset(LogKiosDevice $device): void
    {
        session()->forget($this->stateKey($device));
    }

    /**
     * @param  array<int, mixed>|null  $faceDescriptor
     * @return array<string, mixed>
     */
    public function handleScan(LogKiosDevice $device, User $operator, string $code, ?string $photoData, ?array $faceDescriptor = null): array
    {
        $code = trim($code);

        if ($code === '') {
            throw ValidationException::withMessages(['code' => 'Kode hasil scan kosong.']);
        }

        $roomId = $device->room_id;
        $state = $this->state($device);

        if (! empty($state['document_id'])) {
            $state = $this->blankState();
        }

        if (! empty($state['face_block']) && $this->findUser($code) === null) {
            $state['message'] = [
                'type' => 'danger',
                'text' => 'Verifikasi wajah belum diselesaikan. Lakukan override dengan alasan, atau scan ulang kartu pemilik.',
            ];

            return $this->saveState($device, $state);
        }

        $shift = $this->ensureShift($roomId, $operator);
        $state['shift_id'] = $shift->id;

        $photo = $this->evidence->capture($photoData);
        $base = [
            'room_id' => $roomId,
            'piket_shift_id' => $shift->id,
            'kios_device_id' => $device->id,
            'operator_user_id' => $operator->id,
            'direction' => $device->direction->value,
            'raw_code' => Str::limit($code, 100, ''),
            'scanned_at' => now(),
        ];

        if ($photo !== null) {
            $base += [
                'photo_path' => $photo['path'],
                'photo_sha256' => $photo['sha256'],
                'photo_mime' => $photo['mime'],
                'photo_bytes' => $photo['bytes'],
            ];
        }

        $loan = ! empty($state['loan_id'])
            ? LogLoan::with(['borrower', 'items.item.category', 'items.accessories'])->where('room_id', $roomId)->find($state['loan_id'])
            : null;
        $person = ! empty($state['user_id']) ? User::find($state['user_id']) : null;

        // 1. Belum ada peminjaman dipilih.
        if ($loan === null) {
            $matchedUser = $this->findUser($code);

            if ($matchedUser !== null) {
                $face = $this->faces->analyze($roomId, $matchedUser, $faceDescriptor);
                $override = ($state['face_override_user_id'] ?? null) === $matchedUser->id;

                if ($face['result']->blocks() && ! $override) {
                    $scan = LogGateScan::query()->create($base + $this->faceFields($face) + [
                        'user_id' => $matchedUser->id,
                        'kind' => GateScanKind::Kartu->value,
                        'result' => GateScanResult::Gagal->value,
                        'message' => $face['message'],
                    ]);

                    $state['user_id'] = null;
                    $state['loan_id'] = null;
                    $state['face'] = $this->faceState($face);
                    $state['face_block'] = $this->faceBlock($matchedUser, $scan, $face);
                    $state['message'] = [
                        'type' => 'danger',
                        'text' => 'Wajah tidak cocok dengan pemilik kartu '.$matchedUser->displayName().'. '
                            .$face['message'].' Periksa orangnya, lalu override dengan alasan bila sesuai.',
                    ];

                    return $this->saveState($device, $state);
                }

                $result = $override ? FaceResult::Override : $face['result'];
                $faceNote = $result === FaceResult::Override ? 'Override wajah dicatat.' : $face['message'];

                $state['user_id'] = $matchedUser->id;
                $state['face_block'] = null;
                $state['face_override_user_id'] = null;
                $state['face'] = $this->faceState($face, $result);

                $eligible = $this->eligibleLoans($roomId, $matchedUser, $device->direction);
                $scan = LogGateScan::query()->create($base + $this->faceFields($face, $result) + [
                    'user_id' => $matchedUser->id,
                    'kind' => GateScanKind::Kartu->value,
                    'result' => GateScanResult::Ok->value,
                    'message' => 'Kartu dikenali: '.$matchedUser->displayName().' — '.$faceNote,
                ]);

                if ($eligible->count() === 1) {
                    $loan = $eligible->first();
                    $state['loan_id'] = $loan->id;
                    $state['message'] = [
                        'type' => 'success',
                        'text' => 'Kartu '.$matchedUser->displayName().' — peminjaman '.$loan->code.' dipilih. Scan barang satu per satu. '.$faceNote,
                    ];
                } elseif ($eligible->count() > 1) {
                    $state['message'] = [
                        'type' => 'warning',
                        'text' => 'Kartu dikenali. Terdapat '.$eligible->count().' peminjaman aktif — scan nomor pengajuan atau pilih pada panel. '.$faceNote,
                    ];
                } else {
                    $scan->update(['result' => GateScanResult::Peringatan->value, 'message' => 'Tidak ada peminjaman aktif']);
                    $state['message'] = [
                        'type' => 'warning',
                        'text' => 'Kartu dikenali, tetapi tidak ada peminjaman '
                            .($device->direction === ScanDirection::Keluar ? 'yang menunggu diserahkan' : 'yang sedang berjalan').'. '.$faceNote,
                    ];
                }

                return $this->saveState($device, $state);
            }

            // Bukan kartu: mungkin nomor pengajuan.
            $foundLoan = LogLoan::with(['borrower'])->where('room_id', $roomId)->where('code', $code)->first();

            if ($foundLoan !== null) {
                try {
                    $this->assertSelectable($foundLoan, $device->direction);
                } catch (ValidationException $e) {
                    LogGateScan::query()->create($base + [
                        'kind' => GateScanKind::Dokumen->value,
                        'result' => GateScanResult::Peringatan->value,
                        'loan_id' => $foundLoan->id,
                        'message' => $e->getMessage(),
                    ]);

                    $state['message'] = ['type' => 'warning', 'text' => $e->getMessage()];

                    return $this->saveState($device, $state);
                }

                $borrower = $foundLoan->borrower;
                $face = null;
                $faceResult = null;
                $faceNote = '';

                if ($borrower !== null) {
                    $face = $this->faces->analyze($roomId, $borrower, $faceDescriptor);
                    $override = ($state['face_override_user_id'] ?? null) === $borrower->id;

                    if ($face['result']->blocks() && ! $override) {
                        $scan = LogGateScan::query()->create($base + $this->faceFields($face) + [
                            'loan_id' => $foundLoan->id,
                            'user_id' => $borrower->id,
                            'kind' => GateScanKind::Dokumen->value,
                            'result' => GateScanResult::Gagal->value,
                            'message' => $face['message'],
                        ]);

                        $state['user_id'] = null;
                        $state['loan_id'] = null;
                        $state['face'] = $this->faceState($face);
                        $state['face_block'] = $this->faceBlock($borrower, $scan, $face, $foundLoan->id);
                        $state['message'] = [
                            'type' => 'danger',
                            'text' => 'Wajah tidak cocok dengan pemilik pengajuan '.$foundLoan->code.'. '
                                .$face['message'].' Periksa orangnya, lalu override dengan alasan bila sesuai.',
                        ];

                        return $this->saveState($device, $state);
                    }

                    $faceResult = $override ? FaceResult::Override : $face['result'];
                    $faceNote = $faceResult === FaceResult::Override ? 'Override wajah dicatat.' : $face['message'];
                    $state['face'] = $this->faceState($face, $faceResult);
                    $state['face_block'] = null;
                    $state['face_override_user_id'] = null;
                }

                $state['loan_id'] = $foundLoan->id;
                $state['user_id'] = $foundLoan->borrower_user_id;

                LogGateScan::query()->create($base + ($face !== null ? $this->faceFields($face, $faceResult) : []) + [
                    'loan_id' => $foundLoan->id,
                    'user_id' => $foundLoan->borrower_user_id,
                    'kind' => GateScanKind::Dokumen->value,
                    'result' => GateScanResult::Ok->value,
                    'message' => 'Peminjaman '.$foundLoan->code,
                ]);

                $state['message'] = [
                    'type' => 'success',
                    'text' => 'Peminjaman '.$foundLoan->code.' ('.$foundLoan->borrower?->displayName().') dipilih. Scan barang. '.$faceNote,
                ];

                return $this->saveState($device, $state);
            }

            // Kios keluar: buat peminjaman piket shift otomatis dari barang yang discan.
            if ($device->direction === ScanDirection::Keluar) {
                $item = $this->findItem($roomId, $code);

                if ($item === null) {
                    LogGateScan::query()->create($base + [
                        'kind' => GateScanKind::Tolak->value,
                        'result' => GateScanResult::Gagal->value,
                        'message' => 'Kode tidak dikenali',
                    ]);

                    $state['message'] = ['type' => 'danger', 'text' => 'Kode "'.$code.'" tidak dikenali. Scan kartu piket terlebih dahulu.'];

                    return $this->saveState($device, $state);
                }

                if ($person === null) {
                    LogGateScan::query()->create($base + [
                        'item_id' => $item->id,
                        'kind' => GateScanKind::Tolak->value,
                        'result' => GateScanResult::Gagal->value,
                        'message' => 'Kartu peminjam belum discan',
                    ]);

                    $state['message'] = ['type' => 'warning', 'text' => 'Scan kartu piket peminjam terlebih dahulu, baru scan barang.'];

                    return $this->saveState($device, $state);
                }

                $loan = $this->loans->createShiftLoan($roomId, $operator, $person, $item);

                return $this->saveState($device, $this->scanIntoLoan($device, $state, $loan, $item, $base, 'Peminjaman piket '.$loan->code.' dibuat.'));
            }

            LogGateScan::query()->create($base + [
                'kind' => GateScanKind::Tolak->value,
                'result' => GateScanResult::Gagal->value,
                'message' => 'Kode tidak dikenali',
            ]);

            $state['message'] = ['type' => 'danger', 'text' => 'Kode "'.$code.'" tidak dikenali.'];

            return $this->saveState($device, $state);
        }

        // 2. Sudah ada peminjaman dipilih: cocokkan barang.
        $line = $this->findLoanLine($loan, $code);

        if ($line !== null) {
            if (isset($state['scans'][$line->id])) {
                LogGateScan::query()->create($base + [
                    'loan_id' => $loan->id,
                    'loan_item_id' => $line->id,
                    'item_id' => $line->item_id,
                    'kind' => GateScanKind::Barang->value,
                    'result' => GateScanResult::Peringatan->value,
                    'message' => 'Barang sudah discan sebelumnya',
                ]);

                $state['message'] = [
                    'type' => 'warning',
                    'text' => $line->item?->code.' sudah discan sebelumnya.',
                ];

                return $this->saveState($device, $state);
            }

            $scan = LogGateScan::query()->create($base + [
                'loan_id' => $loan->id,
                'loan_item_id' => $line->id,
                'item_id' => $line->item_id,
                'user_id' => $loan->borrower_user_id,
                'kind' => GateScanKind::Barang->value,
                'result' => GateScanResult::Ok->value,
                'message' => 'Barang discan: '.$line->item?->code,
            ]);

            $state['scans'][$line->id] = $scan->id;
            $remaining = $loan->items->filter(fn (LogLoanItem $row): bool => ! isset($state['scans'][$row->id]))->count();

            $state['message'] = [
                'type' => 'success',
                'text' => $line->item?->name.' tercatat.'
                    .($remaining > 0 ? ' Sisa '.$remaining.' barang belum discan.' : ' Semua barang sudah discan — klik Selesaikan.'),
            ];

            return $this->saveState($device, $state);
        }

        // Barang tersedia di luar peminjaman: untuk piket shift boleh ditambahkan.
        $item = $this->findItem($roomId, $code);

        if ($item !== null) {
            if ($device->direction === ScanDirection::Keluar && $loan->loan_type === LoanType::PiketShift) {
                if ($item->status !== ItemStatus::Tersedia || $this->loans->isOnActiveLoan($item->id)) {
                    LogGateScan::query()->create($base + [
                        'loan_id' => $loan->id,
                        'item_id' => $item->id,
                        'kind' => GateScanKind::Tolak->value,
                        'result' => GateScanResult::Gagal->value,
                        'message' => 'Barang tidak tersedia',
                    ]);

                    $state['message'] = ['type' => 'danger', 'text' => $item->code.' tidak tersedia untuk ditambahkan.'];

                    return $this->saveState($device, $state);
                }

                $loan->items()->create(['item_id' => $item->id, 'qty' => 1]);
                $loan = $loan->refresh()->load(['borrower', 'items.item.category', 'items.accessories']);

                return $this->saveState($device, $this->scanIntoLoan($device, $state, $loan, $item, $base, 'Barang ditambahkan ke peminjaman '.$loan->code.'.'));
            }

            LogGateScan::query()->create($base + [
                'loan_id' => $loan->id,
                'item_id' => $item->id,
                'kind' => GateScanKind::Tolak->value,
                'result' => GateScanResult::Peringatan->value,
                'message' => 'Barang bukan bagian peminjaman ini',
            ]);

            $state['message'] = [
                'type' => 'danger',
                'text' => $item->code.' bukan bagian dari peminjaman '.$loan->code.'.',
            ];

            return $this->saveState($device, $state);
        }

        LogGateScan::query()->create($base + [
            'loan_id' => $loan->id,
            'kind' => GateScanKind::Tolak->value,
            'result' => GateScanResult::Gagal->value,
            'message' => 'Kode tidak dikenali',
        ]);

        $state['message'] = ['type' => 'danger', 'text' => 'Kode "'.$code.'" tidak dikenali.'];

        return $this->saveState($device, $state);
    }

    /**
     * @return array<string, mixed>
     */
    public function selectLoan(LogKiosDevice $device, LogLoan $loan, User $operator): array
    {
        abort_if((int) $loan->room_id !== (int) $device->room_id, 403);
        $this->assertSelectable($loan, $device->direction);

        $state = $this->state($device);

        if (empty($state['user_id'])) {
            throw ValidationException::withMessages([
                'loan' => 'Scan kartu piket terlebih dahulu agar wajah peminjam dapat diverifikasi.',
            ]);
        }

        if ((int) $state['user_id'] !== (int) $loan->borrower_user_id) {
            throw ValidationException::withMessages([
                'loan' => 'Peminjaman ini bukan milik orang yang kartunya sudah discan.',
            ]);
        }

        $state['loan_id'] = $loan->id;
        $state['user_id'] = $loan->borrower_user_id;
        $state['shift_id'] ??= $this->ensureShift($device->room_id, $operator)->id;
        $state['message'] = [
            'type' => 'success',
            'text' => 'Peminjaman '.$loan->code.' dipilih. Scan barang satu per satu.',
        ];
        $state['document_id'] = null;

        return $this->saveState($device, $state);
    }

    /**
     * @return array<string, mixed>
     */
    public function setCondition(LogKiosDevice $device, int $loanItemId, string $condition): array
    {
        $state = $this->state($device);

        if (! isset($state['scans'][$loanItemId])) {
            throw ValidationException::withMessages(['condition' => 'Barang belum discan.']);
        }

        $value = ItemCondition::tryFrom($condition);

        if ($value === null) {
            throw ValidationException::withMessages(['condition' => 'Kondisi tidak valid.']);
        }

        $state['conditions'][$loanItemId] = $value->value;
        $state['message'] = ['type' => 'success', 'text' => 'Kondisi barang diperbarui menjadi '.$value->label().'.'];

        return $this->saveState($device, $state);
    }

    /**
     * Catat override wajah oleh operator, lalu minta kartu discan ulang.
     *
     * @return array<string, mixed>
     */
    public function overrideFace(LogKiosDevice $device, User $operator, string $reason): array
    {
        $state = $this->state($device);
        $block = $state['face_block'] ?? null;

        if (! is_array($block) || empty($block['user_id'])) {
            throw ValidationException::withMessages([
                'face' => 'Tidak ada pemeriksaan wajah yang menunggu override.',
            ]);
        }

        $person = User::find($block['user_id']);

        if ($person === null) {
            throw ValidationException::withMessages([
                'face' => 'Pengguna pada pemeriksaan wajah tidak ditemukan.',
            ]);
        }

        $shift = $this->ensureShift($device->room_id, $operator);

        LogGateScan::query()->create([
            'room_id' => $device->room_id,
            'piket_shift_id' => $shift->id,
            'kios_device_id' => $device->id,
            'operator_user_id' => $operator->id,
            'user_id' => $person->id,
            'loan_id' => $block['pending_loan_id'] ?? null,
            'direction' => $device->direction->value,
            'raw_code' => Str::limit($person->badge_code ?: $person->username, 100, ''),
            'kind' => GateScanKind::Wajah->value,
            'result' => GateScanResult::Peringatan->value,
            'face_result' => FaceResult::Override->value,
            'face_distance' => $block['distance'] ?? null,
            'face_score' => $block['score'] ?? null,
            'message' => Str::limit('Override wajah oleh '.$operator->displayName().': '.$reason, 255, ''),
            'scanned_at' => now(),
        ]);

        AuditLogger::log(
            action: 'face_override',
            tableName: 'log_gate_scans',
            recordId: $person->id,
            description: sprintf('Override verifikasi wajah untuk %s di %s: %s', $person->displayName(), $device->name, $reason),
            roomId: $device->room_id,
            user: $operator,
        );

        $state['face_override_user_id'] = $person->id;
        $state['face_block'] = null;
        $state['face'] = null;
        $state['message'] = [
            'type' => 'warning',
            'text' => 'Override wajah dicatat. Scan ulang kartu '.$person->displayName().' untuk melanjutkan.',
        ];

        return $this->saveState($device, $state);
    }

    public function finish(LogKiosDevice $device, User $operator): LogBaDocument
    {
        $state = $this->state($device);

        if (empty($state['loan_id'])) {
            throw ValidationException::withMessages(['loan' => 'Belum ada peminjaman yang dipilih.']);
        }

        $loan = LogLoan::with(['borrower', 'items.item.category', 'items.accessories'])
            ->where('room_id', $device->room_id)
            ->find($state['loan_id']);

        if ($loan === null) {
            throw ValidationException::withMessages(['loan' => 'Peminjaman tidak ditemukan.']);
        }

        $missing = $loan->items->filter(fn (LogLoanItem $line): bool => ! isset($state['scans'][$line->id]));

        if ($missing->isNotEmpty()) {
            throw ValidationException::withMessages([
                'loan' => 'Masih ada '.$missing->count().' barang belum discan: '
                    .$missing->map(fn (LogLoanItem $line): ?string => $line->item?->code)->implode(', ').'.',
            ]);
        }

        $scans = LogGateScan::with(['item', 'user'])
            ->whereIn('id', array_values($state['scans']))
            ->orderBy('scanned_at')
            ->get();

        $evidence = $scans
            ->filter(fn (LogGateScan $scan): bool => $scan->hasPhoto())
            ->map(fn (LogGateScan $scan): array => [
                'path' => (string) $scan->photo_path,
                'caption' => trim(implode(' · ', array_filter([
                    $scan->item?->code,
                    $scan->item?->name,
                    $scan->scanned_at?->locale('id')->translatedFormat('d/m/Y H:i'),
                    $scan->user?->displayName(),
                    $device->name,
                ]))),
            ])
            ->values()
            ->all();

        if ($device->direction === ScanDirection::Keluar) {
            $loan = $this->loans->handover($loan, $operator);
        } else {
            $loan = $this->loans->receive($loan, $state['conditions'] ?? [], [], $operator);
        }

        $document = $this->documents->issue(
            $loan,
            $device->direction->finishDocumentType(),
            $operator,
            $evidence,
        );

        LogGateScan::query()->whereIn('id', array_values($state['scans']))->update([
            'document_id' => $document->id,
            'loan_id' => $loan->id,
        ]);

        $state = $this->blankState();
        $state['shift_id'] = $this->ensureShift($device->room_id, $operator)->id;
        $state['document_id'] = $document->id;
        $state['message'] = [
            'type' => 'success',
            'text' => $device->direction->finishDocumentType()->label().' '.$document->number.' berhasil diterbitkan.',
        ];

        $this->saveState($device, $state);

        return $document;
    }

    public function closeShift(int $roomId, User $operator): void
    {
        LogPiketShift::query()
            ->where('room_id', $roomId)
            ->where('user_id', $operator->id)
            ->open()
            ->get()
            ->each(fn (LogPiketShift $shift): bool => $shift->update([
                'status' => PiketShiftStatus::Tutup->value,
                'ended_at' => now(),
            ]));
    }

    public function ensureShift(int $roomId, User $operator): LogPiketShift
    {
        $shift = LogPiketShift::query()
            ->where('room_id', $roomId)
            ->where('user_id', $operator->id)
            ->open()
            ->latest('started_at')
            ->first();

        if ($shift !== null) {
            return $shift;
        }

        return LogPiketShift::query()->create([
            'room_id' => $roomId,
            'user_id' => $operator->id,
            'started_at' => now(),
            'status' => PiketShiftStatus::Buka->value,
        ]);
    }

    /**
     * Data untuk panel kanan kios.
     *
     * @return array<string, mixed>
     */
    public function panelData(LogKiosDevice $device): array
    {
        $state = $this->state($device);

        $loan = ! empty($state['loan_id'])
            ? LogLoan::with(['borrower', 'items.item.category', 'items.accessories'])
                ->where('room_id', $device->room_id)
                ->find($state['loan_id'])
            : null;

        $person = ! empty($state['user_id']) ? User::find($state['user_id']) : null;

        $scans = LogGateScan::with('item')
            ->whereIn('id', ! empty($state['scans']) ? array_values($state['scans']) : [0])
            ->get()
            ->keyBy('loan_item_id');

        $progress = $loan !== null
            ? $loan->items->map(fn (LogLoanItem $line): array => [
                'line' => $line,
                'scan' => $scans->get($line->id),
                'condition' => $state['conditions'][$line->id] ?? $line->condition_out?->value ?? ItemCondition::Baik->value,
            ])->values()->all()
            : [];

        $candidates = $person !== null ? $this->eligibleLoans($device->room_id, $person, $device->direction) : collect();
        $faceBlock = $state['face_block'] ?? null;

        return [
            'device' => $device,
            'state' => $state,
            'shift' => ! empty($state['shift_id']) ? LogPiketShift::find($state['shift_id']) : null,
            'person' => $person,
            'loan' => $loan,
            'progress' => $progress,
            'candidates' => $candidates,
            'document' => ! empty($state['document_id']) ? LogBaDocument::find($state['document_id']) : null,
            'conditions' => ItemCondition::options(),
            'face' => $state['face'] ?? null,
            'faceBlock' => $faceBlock,
            'faceScan' => is_array($faceBlock) && ! empty($faceBlock['scan_id']) ? LogGateScan::find($faceBlock['scan_id']) : null,
            'faceThreshold' => $this->faces->threshold($device->room_id),
            'canFinish' => $loan !== null && $progress !== [] && collect($progress)->every(fn (array $row): bool => $row['scan'] !== null),
        ];
    }

    /**
     * @return Collection<int, LogLoan>
     */
    public function eligibleLoans(int $roomId, User $user, ScanDirection $direction): Collection
    {
        $statuses = $direction === ScanDirection::Keluar
            ? [LoanStatus::Disetujui->value]
            : [LoanStatus::Dipinjam->value, LoanStatus::Terlambat->value];

        return LogLoan::query()
            ->with(['borrower', 'items.item'])
            ->where('room_id', $roomId)
            ->where('borrower_user_id', $user->id)
            ->whereIn('status', $statuses)
            ->has('items')
            ->latest()
            ->get();
    }

    public function assertSelectable(LogLoan $loan, ScanDirection $direction): void
    {
        $allowed = $direction === ScanDirection::Keluar
            ? $loan->status === LoanStatus::Disetujui
            : in_array($loan->status, [LoanStatus::Dipinjam, LoanStatus::Terlambat], true);

        if (! $allowed) {
            $needed = $direction === ScanDirection::Keluar
                ? 'sudah disetujui dan belum diserahkan'
                : 'sedang dipinjam';

            throw ValidationException::withMessages([
                'loan' => 'Peminjaman '.$loan->code.' tidak bisa diproses di kios ini (status harus '.$needed.').',
            ]);
        }

        if ($loan->items()->count() === 0) {
            throw ValidationException::withMessages([
                'loan' => 'Peminjaman '.$loan->code.' tidak memiliki barang.',
            ]);
        }
    }

    private function findUser(string $code): ?User
    {
        return User::query()
            ->where('is_active', true)
            ->where(fn ($query) => $query
                ->where('badge_code', $code)
                ->orWhere('nip', $code)
                ->orWhere('username', $code))
            ->first();
    }

    private function findItem(int $roomId, string $code): ?LogItem
    {
        return LogItem::query()
            ->where('room_id', $roomId)
            ->where(fn ($query) => $query
                ->where('code', $code)
                ->orWhere('barcode', $code)
                ->orWhere('serial_number', $code)
                ->orWhere('registration_number', $code))
            ->first();
    }

    private function findLoanLine(LogLoan $loan, string $code): ?LogLoanItem
    {
        return $loan->items->first(function (LogLoanItem $line) use ($code): bool {
            $item = $line->item;

            if ($item === null) {
                return false;
            }

            return in_array(strtoupper($code), array_filter(array_map(
                fn (?string $value): ?string => $value !== null && $value !== '' ? strtoupper($value) : null,
                [$item->code, $item->barcode, $item->serial_number, $item->registration_number],
            )), true);
        });
    }

    /**
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private function scanIntoLoan(LogKiosDevice $device, array $state, LogLoan $loan, LogItem $item, array $base, string $prefix): array
    {
        $loan = $loan->refresh()->load(['borrower', 'items.item.category', 'items.accessories']);
        $line = $loan->items->firstWhere('item_id', $item->id);

        if ($line === null) {
            $state['message'] = ['type' => 'danger', 'text' => 'Barang gagal ditambahkan ke peminjaman.'];

            return $this->saveState($device, $state);
        }

        $scan = LogGateScan::query()->create($base + [
            'loan_id' => $loan->id,
            'loan_item_id' => $line->id,
            'item_id' => $item->id,
            'user_id' => $loan->borrower_user_id,
            'kind' => GateScanKind::Barang->value,
            'result' => GateScanResult::Ok->value,
            'message' => 'Barang discan: '.$item->code,
        ]);

        $state['loan_id'] = $loan->id;
        $state['user_id'] = $loan->borrower_user_id;
        $state['scans'][$line->id] = $scan->id;
        $state['message'] = ['type' => 'success', 'text' => $prefix.' '.$item->name.' tercatat.'];

        return $this->saveState($device, $state);
    }

    /**
     * @param  array<string, mixed>  $face
     * @return array<string, mixed>
     */
    private function faceFields(array $face, ?FaceResult $result = null): array
    {
        $result ??= $face['result'];

        return [
            'face_result' => $result->value,
            'face_distance' => $face['distance'],
            'face_score' => $face['score'],
        ];
    }

    /**
     * @param  array<string, mixed>  $face
     * @return array<string, mixed>
     */
    private function faceState(array $face, ?FaceResult $result = null): array
    {
        $result ??= $face['result'];

        return [
            'result' => $result->value,
            'distance' => $face['distance'],
            'score' => $face['score'],
            'threshold' => $face['threshold'],
            'message' => $result === FaceResult::Override ? 'Override wajah oleh operator.' : $face['message'],
        ];
    }

    /**
     * @param  array<string, mixed>  $face
     * @return array<string, mixed>
     */
    private function faceBlock(User $person, LogGateScan $scan, array $face, ?int $pendingLoanId = null): array
    {
        return [
            'user_id' => $person->id,
            'name' => $person->displayName(),
            'scan_id' => $scan->id,
            'pending_loan_id' => $pendingLoanId,
            'distance' => $face['distance'],
            'score' => $face['score'],
            'threshold' => $face['threshold'],
            'message' => $face['message'],
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private function saveState(LogKiosDevice $device, array $state): array
    {
        session()->put($this->stateKey($device), $state);

        return $state;
    }

    private function stateKey(LogKiosDevice $device): string
    {
        return 'logistik.kios.state.'.$device->id;
    }

    /**
     * @return array<string, mixed>
     */
    private function blankState(): array
    {
        return [
            'shift_id' => null,
            'user_id' => null,
            'loan_id' => null,
            'scans' => [],
            'conditions' => [],
            'document_id' => null,
            'face' => null,
            'face_block' => null,
            'face_override_user_id' => null,
            'message' => null,
        ];
    }
}
