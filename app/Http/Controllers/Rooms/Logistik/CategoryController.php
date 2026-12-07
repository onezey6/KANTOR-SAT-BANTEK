<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\Logistik\LogCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    use ResolvesCurrentRoom;

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');

        $categories = LogCategory::query()
            ->withCount('items')
            ->where('room_id', $room->id)
            ->orderBy('code')
            ->paginate(15);

        return view('rooms.logistik.categories.index', [
            'room' => $room,
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('log_categories', 'code')->where('room_id', $room->id)],
            'name' => ['required', 'string', 'max:120'],
            'is_serialized' => ['nullable', 'boolean'],
            'needs_maintenance' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        LogCategory::query()->create([
            'room_id' => $room->id,
            'code' => strtoupper(trim($validated['code'])),
            'name' => $validated['name'],
            'is_serialized' => $request->boolean('is_serialized'),
            'needs_maintenance' => $request->boolean('needs_maintenance'),
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()
            ->route('rooms.logistik.categories.index')
            ->with('status', 'Kategori barang logistik berhasil ditambahkan.');
    }

    public function update(Request $request, LogCategory $category): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $category);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('log_categories', 'code')->where('room_id', $room->id)->ignore($category->id)],
            'name' => ['required', 'string', 'max:120'],
            'is_serialized' => ['nullable', 'boolean'],
            'needs_maintenance' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $category->update([
            'code' => strtoupper(trim($validated['code'])),
            'name' => $validated['name'],
            'is_serialized' => $request->boolean('is_serialized'),
            'needs_maintenance' => $request->boolean('needs_maintenance'),
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()
            ->route('rooms.logistik.categories.index')
            ->with('status', 'Kategori barang logistik berhasil diperbarui.');
    }

    public function destroy(Request $request, LogCategory $category): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $category);

        if ($category->items()->exists()) {
            return redirect()
                ->route('rooms.logistik.categories.index')
                ->withErrors(['category' => 'Kategori masih digunakan oleh data barang inventaris.']);
        }

        $category->delete();

        return redirect()
            ->route('rooms.logistik.categories.index')
            ->with('status', 'Kategori barang logistik berhasil dihapus.');
    }
}
