<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\LogFirearm;
use App\Models\Logistik\LogItem;
use App\Models\Logistik\LogLoan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrashController extends Controller
{
    use ResolvesCurrentRoom;

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');

        $trashedItems = LogItem::onlyTrashed()
            ->with(['category', 'location'])
            ->where('room_id', $room->id)
            ->latest('deleted_at')
            ->get();

        $trashedLoans = LogLoan::onlyTrashed()
            ->with(['borrower'])
            ->where('room_id', $room->id)
            ->latest('deleted_at')
            ->get();

        $trashedFirearms = LogFirearm::onlyTrashed()
            ->where('room_id', $room->id)
            ->latest('deleted_at')
            ->get();

        return view('rooms.logistik.trash.index', [
            'room' => $room,
            'trashedItems' => $trashedItems,
            'trashedLoans' => $trashedLoans,
            'trashedFirearms' => $trashedFirearms,
        ]);
    }

    public function restoreItem(Request $request, int $id): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $item = LogItem::onlyTrashed()->where('room_id', $room->id)->findOrFail($id);
        $item->restore();

        return back()->with('status', "Barang \"{$item->name}\" berhasil dipulihkan dari sampah.");
    }

    public function forceDeleteItem(Request $request, int $id): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $item = LogItem::onlyTrashed()->where('room_id', $room->id)->findOrFail($id);
        $name = $item->name;
        $item->forceDelete();

        return back()->with('status', "Barang \"{$name}\" telah dihapus permanen.");
    }

    public function restoreLoan(Request $request, int $id): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $loan = LogLoan::onlyTrashed()->where('room_id', $room->id)->findOrFail($id);
        $loan->restore();

        return back()->with('status', "Peminjaman \"{$loan->code}\" berhasil dipulihkan dari sampah.");
    }

    public function forceDeleteLoan(Request $request, int $id): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $loan = LogLoan::onlyTrashed()->where('room_id', $room->id)->findOrFail($id);
        $code = $loan->code;
        $loan->forceDelete();

        return back()->with('status', "Peminjaman \"{$code}\" telah dihapus permanen.");
    }

    public function restoreFirearm(Request $request, int $id): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $firearm = LogFirearm::onlyTrashed()->where('room_id', $room->id)->findOrFail($id);
        $firearm->restore();

        return back()->with('status', "Master senpi \"{$firearm->serial_number}\" berhasil dipulihkan dari sampah.");
    }

    public function forceDeleteFirearm(Request $request, int $id): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $firearm = LogFirearm::onlyTrashed()->where('room_id', $room->id)->findOrFail($id);
        $serial = $firearm->serial_number;
        $firearm->forceDelete();

        return back()->with('status', "Master senpi \"{$serial}\" telah dihapus permanen.");
    }

    public function restoreAll(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');

        $itemCount = LogItem::onlyTrashed()->where('room_id', $room->id)->count();
        $loanCount = LogLoan::onlyTrashed()->where('room_id', $room->id)->count();
        $firearmCount = LogFirearm::onlyTrashed()->where('room_id', $room->id)->count();

        LogItem::onlyTrashed()->where('room_id', $room->id)->restore();
        LogLoan::onlyTrashed()->where('room_id', $room->id)->restore();
        LogFirearm::onlyTrashed()->where('room_id', $room->id)->restore();

        return back()->with('status', "Berhasil memulihkan {$itemCount} barang, {$loanCount} peminjaman, dan {$firearmCount} master senpi dari sampah.");
    }

    public function emptyTrash(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');

        LogItem::onlyTrashed()->where('room_id', $room->id)->forceDelete();
        LogLoan::onlyTrashed()->where('room_id', $room->id)->forceDelete();
        LogFirearm::onlyTrashed()->where('room_id', $room->id)->forceDelete();

        return back()->with('status', 'Kotak sampah Ruang Logistik telah dikosongkan permanen.');
    }
}
