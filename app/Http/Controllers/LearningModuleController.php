<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\LearningModule;
use App\Models\LearningModuleDownload;
use App\Models\Room;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LearningModuleController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $search = trim((string) $request->input('q', ''));
        $selectedCategory = trim((string) $request->input('category', ''));
        $selectedRoom = $request->input('room');

        $query = LearningModule::query()
            ->with(['room:id,code,name,slug', 'uploader:id,name,username'])
            ->accessibleBy($user)
            ->latest('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($selectedCategory !== '') {
            $query->where('category', $selectedCategory);
        }

        if ($selectedRoom === 'general') {
            $query->whereNull('room_id');
        } elseif (is_numeric($selectedRoom)) {
            $query->where('room_id', (int) $selectedRoom);
        }

        $modules = $query->paginate(12)->withQueryString();
        $rooms = Room::query()->where('is_active', true)->orderBy('id')->get(['id', 'code', 'name', 'slug']);

        return view('modules.index', [
            'modules' => $modules,
            'categories' => LearningModule::CATEGORIES,
            'rooms' => $rooms,
            'search' => $search,
            'selectedCategory' => $selectedCategory,
            'selectedRoom' => (string) ($selectedRoom ?? ''),
            'canManage' => $this->canManageAny($user),
            'isModuleOnly' => $user->isModuleOnly(),
            'dashboardUrl' => $this->resolveDashboardUrl($user),
            'dashboardLabel' => $this->resolveDashboardLabel($user),
        ]);
    }

    public function show(Request $request, LearningModule $learningModule): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($learningModule->canBeAccessedBy($user), 403, 'Anda tidak memiliki izin mengakses modul pembelajaran ini.');

        $learningModule->load(['room:id,code,name,slug', 'uploader:id,name,username']);

        $recentDownloads = $learningModule->canBeManagedBy($user)
            ? $learningModule->downloads()->with('user:id,name,username,room_id')->latest('downloaded_at')->limit(10)->get()
            : collect();

        return view('modules.show', [
            'module' => $learningModule,
            'recentDownloads' => $recentDownloads,
            'canManageModule' => $learningModule->canBeManagedBy($user),
            'isModuleOnly' => $user->isModuleOnly(),
            'dashboardUrl' => $this->resolveDashboardUrl($user),
            'dashboardLabel' => $this->resolveDashboardLabel($user),
        ]);
    }

    public function preview(Request $request, LearningModule $learningModule): BinaryFileResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($learningModule->canBeAccessedBy($user), 403, 'Anda tidak memiliki izin melihat pratinjau modul ini.');
        abort_unless($learningModule->isPdf(), 404, 'Pratinjau langsung hanya tersedia untuk dokumen PDF.');
        abort_unless(Storage::disk('local')->exists($learningModule->file_path), 404, 'File modul tidak ditemukan di penyimpanan.');

        $safeFilename = str_replace('"', '', $learningModule->original_name);

        return response()->file(Storage::disk('local')->path($learningModule->file_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$safeFilename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function download(Request $request, LearningModule $learningModule): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($learningModule->canBeAccessedBy($user), 403, 'Anda tidak memiliki izin mengunduh modul pembelajaran ini.');
        abort_unless(Storage::disk('local')->exists($learningModule->file_path), 404, 'File modul tidak ditemukan di penyimpanan.');

        $learningModule->increment('download_count');

        LearningModuleDownload::query()->create([
            'learning_module_id' => $learningModule->id,
            'user_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
            'downloaded_at' => now('Asia/Jakarta'),
        ]);

        AuditLogger::log(
            action: 'download_learning_module',
            tableName: 'learning_modules',
            recordId: $learningModule->id,
            description: sprintf('Unduh modul pembelajaran "%s" oleh %s (%s)', $learningModule->title, $user->name, $user->username),
            roomId: $learningModule->room_id ?? $user->room_id,
            user: $user,
        );

        return Storage::disk('local')->download($learningModule->file_path, $learningModule->original_name);
    }

    public function manage(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->canManageAny($user), 403, 'Hanya Super Admin atau Admin Ruangan yang dapat mengelola modul pembelajaran.');

        $modulesQuery = LearningModule::query()
            ->with(['room:id,code,name,slug', 'uploader:id,name,username'])
            ->latest('id');

        if (! $user->isSuperAdmin()) {
            $modulesQuery->where('room_id', $user->room_id);
        }

        $modules = $modulesQuery->paginate(15);
        $rooms = Room::query()->where('is_active', true)->orderBy('id')->get(['id', 'code', 'name', 'slug']);

        $downloadsQuery = LearningModuleDownload::query()
            ->with(['module:id,title,slug,room_id', 'user:id,name,username'])
            ->latest('downloaded_at')
            ->limit(15);

        if (! $user->isSuperAdmin()) {
            $downloadsQuery->whereHas('module', fn ($q) => $q->where('room_id', $user->room_id));
        }

        return view('modules.manage', [
            'modules' => $modules,
            'rooms' => $rooms,
            'categories' => LearningModule::CATEGORIES,
            'recentDownloads' => $downloadsQuery->get(),
            'dashboardUrl' => $this->resolveDashboardUrl($user),
            'dashboardLabel' => $this->resolveDashboardLabel($user),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->canManageAny($user), 403, 'Hanya Super Admin atau Admin Ruangan yang dapat mengunggah modul pembelajaran.');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', Rule::in(LearningModule::CATEGORIES)],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:5000'],
            'visibility' => ['required', 'string', Rule::in([
                LearningModule::VISIBILITY_ALL_PERSONNEL,
                LearningModule::VISIBILITY_ROOM_ONLY,
            ])],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'file' => ['required', 'file', 'mimes:pdf,ppt,pptx,doc,docx', 'max:25600'],
        ]);

        $roomId = $user->isSuperAdmin()
            ? (! empty($validated['room_id']) ? (int) $validated['room_id'] : null)
            : $user->room_id;

        if ($validated['visibility'] === LearningModule::VISIBILITY_ROOM_ONLY && $roomId === null) {
            return back()
                ->withErrors(['room_id' => 'Pilih ruangan tujuan jika visibilitas diatur ke Khusus Ruangan.'])
                ->withInput();
        }

        $uploadedFile = $request->file('file');
        $storedPath = Storage::disk('local')->putFile('learning-modules', $uploadedFile);

        $baseSlug = Str::slug($validated['title']);
        $slug = $baseSlug !== '' ? $baseSlug : 'modul-bantek';
        $counter = 1;
        while (LearningModule::withTrashed()->where('slug', $slug)->exists()) {
            $slug = ($baseSlug !== '' ? $baseSlug : 'modul-bantek').'-'.$counter;
            $counter++;
        }

        $module = LearningModule::query()->create([
            'room_id' => $roomId,
            'uploaded_by' => $user->id,
            'title' => $validated['title'],
            'slug' => $slug,
            'category' => $validated['category'],
            'summary' => $validated['summary'] ?? null,
            'description' => $validated['description'] ?? null,
            'file_path' => $storedPath,
            'original_name' => $uploadedFile->getClientOriginalName(),
            'file_type' => strtolower((string) $uploadedFile->getClientOriginalExtension()),
            'file_size' => (int) $uploadedFile->getSize(),
            'visibility' => $validated['visibility'],
            'is_published' => true,
        ]);

        AuditLogger::log(
            action: 'create_learning_module',
            tableName: 'learning_modules',
            recordId: $module->id,
            description: sprintf('Unggah modul pembelajaran "%s" oleh %s', $module->title, $user->name),
            roomId: $module->room_id ?? $user->room_id,
            user: $user,
        );

        return redirect()
            ->route('modules.manage')
            ->with('status', sprintf('Modul pembelajaran "%s" berhasil diunggah dan tersimpan di penyimpanan privat.', $module->title));
    }

    public function update(Request $request, LearningModule $learningModule): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($learningModule->canBeManagedBy($user), 403, 'Anda tidak memiliki izin mengubah modul pembelajaran ini.');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', Rule::in(LearningModule::CATEGORIES)],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:5000'],
            'visibility' => ['required', 'string', Rule::in([
                LearningModule::VISIBILITY_ALL_PERSONNEL,
                LearningModule::VISIBILITY_ROOM_ONLY,
            ])],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'is_published' => ['nullable', 'boolean'],
            'file' => ['nullable', 'file', 'mimes:pdf,ppt,pptx,doc,docx', 'max:25600'],
        ]);

        $roomId = $user->isSuperAdmin()
            ? (! empty($validated['room_id']) ? (int) $validated['room_id'] : null)
            : $user->room_id;

        if ($validated['visibility'] === LearningModule::VISIBILITY_ROOM_ONLY && $roomId === null) {
            return back()
                ->withErrors(['room_id' => 'Pilih ruangan tujuan jika visibilitas diatur ke Khusus Ruangan.'])
                ->withInput();
        }

        $payload = [
            'room_id' => $roomId,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'summary' => $validated['summary'] ?? null,
            'description' => $validated['description'] ?? null,
            'visibility' => $validated['visibility'],
            'is_published' => $request->has('is_published') ? $request->boolean('is_published') : $learningModule->is_published,
        ];

        if ($request->hasFile('file')) {
            $oldPath = $learningModule->file_path;
            $uploadedFile = $request->file('file');
            $payload['file_path'] = Storage::disk('local')->putFile('learning-modules', $uploadedFile);
            $payload['original_name'] = $uploadedFile->getClientOriginalName();
            $payload['file_type'] = strtolower((string) $uploadedFile->getClientOriginalExtension());
            $payload['file_size'] = (int) $uploadedFile->getSize();

            if ($oldPath !== '' && Storage::disk('local')->exists($oldPath)) {
                Storage::disk('local')->delete($oldPath);
            }
        }

        $learningModule->update($payload);

        AuditLogger::log(
            action: 'update_learning_module',
            tableName: 'learning_modules',
            recordId: $learningModule->id,
            description: sprintf('Perbarui modul pembelajaran "%s" oleh %s', $learningModule->title, $user->name),
            roomId: $learningModule->room_id ?? $user->room_id,
            user: $user,
        );

        return redirect()
            ->route('modules.manage')
            ->with('status', sprintf('Modul pembelajaran "%s" berhasil diperbarui.', $learningModule->title));
    }

    public function destroy(Request $request, LearningModule $learningModule): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($learningModule->canBeManagedBy($user), 403, 'Anda tidak memiliki izin menghapus modul pembelajaran ini.');

        $title = $learningModule->title;
        $roomId = $learningModule->room_id ?? $user->room_id;
        $moduleId = $learningModule->id;

        $learningModule->delete();

        AuditLogger::log(
            action: 'delete_learning_module',
            tableName: 'learning_modules',
            recordId: $moduleId,
            description: sprintf('Hapus modul pembelajaran "%s" oleh %s', $title, $user->name),
            roomId: $roomId,
            user: $user,
        );

        return redirect()
            ->route('modules.manage')
            ->with('status', sprintf('Modul pembelajaran "%s" berhasil dihapus.', $title));
    }

    private function canManageAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->role === User::ROLE_ADMIN_RUANG;
    }

    private function resolveDashboardUrl(User $user): ?string
    {
        if ($user->isModuleOnly()) {
            return null;
        }

        if ($user->isSuperAdmin()) {
            return route('super-admin.portal');
        }

        $user->loadMissing('room');

        if ($user->room !== null) {
            return route('rooms.dashboard', ['room' => $user->room->slug]);
        }

        return route('home');
    }

    private function resolveDashboardLabel(User $user): ?string
    {
        if ($user->isModuleOnly()) {
            return null;
        }

        if ($user->isSuperAdmin()) {
            return 'Portal Super Admin';
        }

        $user->loadMissing('room');

        return $user->room !== null ? $user->room->name : 'Beranda';
    }
}
