<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\Logistik\LogKiosDevice;
use App\Models\Logistik\LogLoan;
use App\Models\User;
use App\Services\Logistik\KiosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KiosController extends Controller
{
    use ResolvesCurrentRoom;

    public function __construct(private KiosService $kios) {}

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');

        $devices = LogKiosDevice::query()
            ->with('location')
            ->where('room_id', $room->id)
            ->orderBy('direction')
            ->orderBy('name')
            ->get();

        return view('rooms.logistik.kios.index', [
            'room' => $room,
            'devices' => $devices,
        ]);
    }

    public function show(Request $request, LogKiosDevice $device): View
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $device);
        abort_unless($device->is_active, 403, 'Perangkat kios sedang dinonaktifkan.');

        $device->forceFill(['last_seen_at' => now()])->saveQuietly();
        $panel = $this->kios->panelData($device);

        return view('rooms.logistik.kios.show', [
            'room' => $room,
            ...$panel,
        ]);
    }

    public function scan(Request $request, LogKiosDevice $device): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $device);
        abort_unless($device->is_active, 403, 'Perangkat kios sedang dinonaktifkan.');

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:100'],
            'photo_data' => ['nullable', 'string'],
            'face_descriptor' => ['nullable', 'string'],
        ]);

        $descriptor = null;
        if (! empty($validated['face_descriptor'])) {
            $decoded = json_decode($validated['face_descriptor'], true);
            if (is_array($decoded)) {
                $descriptor = $decoded;
            }
        }

        /** @var User $operator */
        $operator = $request->user();
        $this->kios->handleScan($device, $operator, $validated['code'], $validated['photo_data'] ?? null, $descriptor);

        return redirect()->route('rooms.logistik.kios.show', $device->token);
    }

    public function selectLoan(Request $request, LogKiosDevice $device): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $device);

        $validated = $request->validate([
            'loan_id' => ['required', 'integer', 'exists:log_loans,id'],
        ]);

        $loan = LogLoan::query()->where('room_id', $room->id)->findOrFail((int) $validated['loan_id']);
        /** @var User $operator */
        $operator = $request->user();

        $this->kios->selectLoan($device, $loan, $operator);

        return redirect()->route('rooms.logistik.kios.show', $device->token);
    }

    public function condition(Request $request, LogKiosDevice $device): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $device);

        $validated = $request->validate([
            'loan_item_id' => ['required', 'integer'],
            'condition' => ['required', 'string'],
        ]);

        $this->kios->setCondition($device, (int) $validated['loan_item_id'], $validated['condition']);

        return redirect()->route('rooms.logistik.kios.show', $device->token);
    }

    public function overrideFace(Request $request, LogKiosDevice $device): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $device);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:250'],
        ]);

        /** @var User $operator */
        $operator = $request->user();
        $this->kios->overrideFace($device, $operator, $validated['reason']);

        return redirect()->route('rooms.logistik.kios.show', $device->token);
    }

    public function finish(Request $request, LogKiosDevice $device): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $device);

        /** @var User $operator */
        $operator = $request->user();
        $this->kios->finish($device, $operator);

        return redirect()->route('rooms.logistik.kios.show', $device->token);
    }

    public function reset(Request $request, LogKiosDevice $device): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $device);

        $this->kios->reset($device);

        return redirect()->route('rooms.logistik.kios.show', $device->token);
    }

    public function closeShift(Request $request, LogKiosDevice $device): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $device);

        /** @var User $operator */
        $operator = $request->user();
        $this->kios->closeShift($room->id, $operator);
        $this->kios->reset($device);

        return redirect()
            ->route('rooms.logistik.kios.index')
            ->with('status', 'Shift piket kios berhasil ditutup.');
    }
}
