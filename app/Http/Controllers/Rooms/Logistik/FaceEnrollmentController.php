<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Logistik\FaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FaceEnrollmentController extends Controller
{
    use ResolvesCurrentRoom;

    public function __construct(private FaceService $faces) {}

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');

        $users = User::query()
            ->commandUsers()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('rooms.logistik.faces.index', [
            'room' => $room,
            'users' => $users,
        ]);
    }

    public function edit(Request $request, User $user): View
    {
        $room = $this->resolveRoom($request, 'logistik');

        return view('rooms.logistik.faces.edit', [
            'room' => $room,
            'person' => $user,
        ]);
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');

        $validated = $request->validate([
            'descriptor' => ['required', 'string'],
            'photo_data' => ['nullable', 'string'],
        ]);

        $descriptor = json_decode($validated['descriptor'], true);
        if (! is_array($descriptor)) {
            return back()->withErrors(['descriptor' => 'Format descriptor wajah tidak valid.']);
        }

        $this->faces->storeReference($room->id, $user, $descriptor, $validated['photo_data'] ?? null);

        return redirect()
            ->route('rooms.logistik.faces.index')
            ->with('status', 'Data wajah untuk '.$user->displayName().' berhasil didaftarkan.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');

        $this->faces->clearReference($room->id, $user);

        return redirect()
            ->route('rooms.logistik.faces.index')
            ->with('status', 'Data wajah untuk '.$user->displayName().' berhasil dihapus.');
    }

    public function photo(Request $request, User $user): StreamedResponse
    {
        $this->resolveRoom($request, 'logistik');

        abort_if(
            $user->face_photo_path === null || ! Storage::disk('local')->exists($user->face_photo_path),
            404,
            'Foto referensi wajah tidak ditemukan.'
        );

        return Storage::disk('local')->response($user->face_photo_path);
    }
}
