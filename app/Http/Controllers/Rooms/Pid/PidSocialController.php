<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Pid;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\Pid\PidContent;
use App\Models\Pid\PidSocialAccount;
use App\Models\Pid\PidSocialPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PidSocialController extends Controller
{
    use ResolvesCurrentRoom;

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'pid');

        $accounts = PidSocialAccount::query()
            ->where('room_id', $room->id)
            ->orderBy('platform')
            ->orderBy('account_name')
            ->get();

        $mediaItems = PidContent::query()
            ->where('room_id', $room->id)
            ->latest('event_date')
            ->latest()
            ->limit(60)
            ->get();

        $posts = PidSocialPost::query()
            ->with(['content', 'account', 'user:id,name'])
            ->where('room_id', $room->id)
            ->latest()
            ->paginate(12);

        return view('rooms.pid.social', [
            'room' => $room,
            'accounts' => $accounts,
            'mediaItems' => $mediaItems,
            'posts' => $posts,
            'selectedContentId' => $request->integer('content_id'),
        ]);
    }

    public function storeAccount(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'pid');

        $validated = $request->validate([
            'platform' => ['required', 'in:tiktok,instagram,whatsapp,youtube,facebook,x'],
            'account_name' => ['required', 'string', 'max:120'],
            'handle' => ['required', 'string', 'max:120'],
            'status' => ['required', 'in:siap,perlu_api,nonaktif'],
            'api_token' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        PidSocialAccount::query()->create([
            'room_id' => $room->id,
            'platform' => $validated['platform'],
            'account_name' => trim($validated['account_name']),
            'handle' => trim($validated['handle']),
            'status' => $validated['status'],
            'api_token' => ! empty($validated['api_token']) ? trim($validated['api_token']) : null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('status', 'Akun sosial media PID berhasil ditambahkan.');
    }

    public function destroyAccount(Request $request, PidSocialAccount $account): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'pid');
        $this->assertRoomOwnership($room, $account);

        $account->delete();

        return back()->with('status', 'Akun sosial media PID berhasil dihapus.');
    }

    public function storePost(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'pid');

        $validated = $request->validate([
            'platform' => ['required', 'in:tiktok,instagram,whatsapp,youtube,facebook,x'],
            'social_account_id' => ['nullable', 'integer', Rule::exists('pid_social_accounts', 'id')->where('room_id', $room->id)],
            'pid_content_id' => ['nullable', 'integer', Rule::exists('pid_contents', 'id')->where('room_id', $room->id)],
            'new_file' => ['nullable', 'file', 'max:204800', 'mimes:jpg,jpeg,png,webp,gif,mp4,mov,webm,avi,mkv,pdf'],
            'new_title' => ['nullable', 'string', 'max:200'],
            'caption' => ['required', 'string', 'max:3000'],
            'hashtags' => ['nullable', 'string', 'max:500'],
        ]);

        $contentId = $validated['pid_content_id'] ?? null;

        if ($request->hasFile('new_file')) {
            $file = $request->file('new_file');
            $mime = (string) $file->getClientMimeType();
            $detectedType = str_starts_with($mime, 'image/')
                ? 'foto'
                : (str_starts_with($mime, 'video/') ? 'video' : 'dokumen');

            $filePath = Storage::disk('local')->putFile('rooms/pid/contents', $file);
            $content = PidContent::query()->create([
                'room_id' => $room->id,
                'user_id' => $request->user()?->id,
                'category' => 'rilis_media',
                'activity_type' => 'Rilis & Publikasi',
                'title' => trim((string) ($validated['new_title'] ?? '')) ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                'event_date' => now('Asia/Jakarta')->toDateString(),
                'pic_name' => $request->user()?->name,
                'media_type' => $detectedType,
                'status' => 'publik',
                'file_path' => $filePath,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $mime,
                'file_size' => $file->getSize(),
                'description' => trim($validated['caption']),
            ]);
            $contentId = $content->id;
        }

        PidSocialPost::query()->create([
            'room_id' => $room->id,
            'user_id' => $request->user()?->id,
            'pid_content_id' => $contentId,
            'social_account_id' => $validated['social_account_id'] ?? null,
            'platform' => $validated['platform'],
            'caption' => trim($validated['caption']),
            'hashtags' => ! empty($validated['hashtags']) ? trim($validated['hashtags']) : null,
            'status' => 'siap_upload',
        ]);

        return back()->with('status', 'Draf publikasi & caption berhasil disiapkan! Gunakan tombol Salin Caption & Buka Upload di bawah.');
    }

    public function markPublished(Request $request, PidSocialPost $post): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'pid');
        $this->assertRoomOwnership($room, $post);

        $validated = $request->validate([
            'post_url' => ['nullable', 'url', 'max:255'],
        ]);

        $post->update([
            'status' => 'terpublikasi',
            'post_url' => $validated['post_url'] ?? $post->post_url,
            'published_at' => now(),
        ]);

        return back()->with('status', 'Status publikasi ditandai sudah terbit.');
    }

    public function destroyPost(Request $request, PidSocialPost $post): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'pid');
        $this->assertRoomOwnership($room, $post);

        $post->delete();

        return back()->with('status', 'Catatan publikasi sosmed berhasil dihapus.');
    }
}
