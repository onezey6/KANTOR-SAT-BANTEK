<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\Logistik\LogSetting;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    use ResolvesCurrentRoom;

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');

        $settings = [
            'instansi_nama' => LogSetting::getValue($room->id, 'instansi_nama', 'SATUAN BANTEK — RUANGAN LOGISTIK'),
            'instansi_alamat' => LogSetting::getValue($room->id, 'instansi_alamat', 'Markas Komando Satuan Bantek'),
            'instansi_kota' => LogSetting::getValue($room->id, 'instansi_kota', 'Jakarta'),
            'document_place' => LogSetting::getValue($room->id, 'document_place', 'Jakarta'),
            'pejabat_nama' => LogSetting::getValue($room->id, 'pejabat_nama', 'Kepala Urusan Logistik'),
            'pejabat_pangkat' => LogSetting::getValue($room->id, 'pejabat_pangkat', 'AKP'),
            'pejabat_jabatan' => LogSetting::getValue($room->id, 'pejabat_jabatan', 'Kaur Logistik'),
            'pejabat_nip' => LogSetting::getValue($room->id, 'pejabat_nip', '-'),
            'document_number_format' => LogSetting::getValue($room->id, 'document_number_format', '{seq}/{prefix}/{month_roman}/{year}'),
            'document_copies' => LogSetting::getValue($room->id, 'document_copies', '3'),
            'face_match_threshold' => LogSetting::getValue($room->id, 'face_match_threshold', '0.60'),
        ];

        return view('rooms.logistik.settings.index', [
            'room' => $room,
            'settings' => $settings,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');

        $validated = $request->validate([
            'instansi_nama' => ['required', 'string', 'max:180'],
            'instansi_alamat' => ['required', 'string', 'max:255'],
            'instansi_kota' => ['required', 'string', 'max:100'],
            'document_place' => ['required', 'string', 'max:100'],
            'pejabat_nama' => ['required', 'string', 'max:120'],
            'pejabat_pangkat' => ['nullable', 'string', 'max:60'],
            'pejabat_jabatan' => ['required', 'string', 'max:120'],
            'pejabat_nip' => ['nullable', 'string', 'max:50'],
            'document_number_format' => ['required', 'string', 'max:100'],
            'document_copies' => ['required', 'integer', 'min:1', 'max:10'],
            'face_match_threshold' => ['required', 'numeric', 'min:0.20', 'max:0.95'],
        ]);

        foreach ($validated as $key => $value) {
            LogSetting::setValue($room->id, $key, (string) ($value ?? ''));
        }

        AuditLogger::log(
            action: 'update',
            tableName: 'log_settings',
            recordId: $room->id,
            description: 'Memperbarui pengaturan instansi, penomoran BA, dan ambang batas wajah Ruang Logistik',
            roomId: $room->id,
        );

        return redirect()
            ->route('rooms.logistik.settings.index')
            ->with('status', 'Pengaturan Ruang Logistik berhasil disimpan.');
    }
}
