<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\LearningModule;
use App\Models\LearningModuleDownload;
use App\Models\Room;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\LearningModulePreviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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
        $selectedBidang = trim((string) $request->input('bidang', ''));
        $selectedFolder = trim((string) $request->input('folder', ''));
        $selectedSubfolder = trim((string) $request->input('subfolder', ''));
        $selectedCategory = trim((string) $request->input('category', ''));
        $selectedFormat = strtolower(trim((string) $request->input('format', '')));
        $selectedRoom = $request->input('room');

        if ($selectedBidang !== '' && ! array_key_exists($selectedBidang, LearningModule::BIDANG_OPTIONS)) {
            $selectedBidang = '';
        }

        $accessibleBase = LearningModule::query()->accessibleBy($user);

        $bidangStats = [];
        foreach (LearningModule::BIDANG_OPTIONS as $bidangKey => $bidangDesc) {
            $rows = (clone $accessibleBase)
                ->where('bidang', $bidangKey)
                ->get(['id', 'folder_name']);

            $folderCount = $rows->pluck('folder_name')
                ->filter(fn ($v): bool => $v !== null && trim((string) $v) !== '')
                ->unique()
                ->count();

            $bidangStats[$bidangKey] = [
                'label' => $bidangKey,
                'description' => $bidangDesc,
                'modules_count' => $rows->count(),
                'folders_count' => $folderCount,
            ];
        }

        $isFiltering = $search !== ''
            || $selectedFormat !== ''
            || $selectedCategory !== ''
            || ($selectedRoom !== null && $selectedRoom !== '');

        if ($isFiltering || $selectedFolder === '' || $selectedFolder === '__umum__') {
            $selectedSubfolder = '';
        }

        $folders = collect();
        $foldersByBidang = collect();
        $subfolders = collect();
        $subfolderModuleIds = [];

        if ($selectedFolder === '' && ! $isFiltering) {
            if ($selectedBidang !== '') {
                $folderRows = (clone $accessibleBase)
                    ->where('bidang', $selectedBidang)
                    ->whereNotNull('folder_name')
                    ->where('folder_name', '!=', '')
                    ->get(['id', 'folder_name', 'file_type', 'file_size', 'created_at']);

                $folders = $this->buildFolderSummaries($folderRows);
            } else {
                $allFolderRows = (clone $accessibleBase)
                    ->whereNotNull('folder_name')
                    ->where('folder_name', '!=', '')
                    ->get(['id', 'bidang', 'folder_name', 'file_type', 'file_size', 'created_at']);

                $groupedByBidang = $allFolderRows->groupBy(fn (LearningModule $mod): string => $mod->bidang ?? LearningModule::BIDANG_DEN_BANG);

                $foldersByBidang = collect(LearningModule::BIDANG_OPTIONS)
                    ->map(function (string $bidangDesc, string $bidangKey) use ($groupedByBidang): ?array {
                        $rows = $groupedByBidang->get($bidangKey);
                        if ($rows === null || $rows->isEmpty()) {
                            return null;
                        }

                        $folderItems = $this->buildFolderSummaries($rows);

                        return [
                            'bidang' => $bidangKey,
                            'description' => $bidangDesc,
                            'folders' => $folderItems,
                            'files_count' => $rows->count(),
                        ];
                    })
                    ->filter()
                    ->values();
            }
        } elseif ($selectedFolder !== '' && $selectedFolder !== '__umum__' && ! $isFiltering) {
            $inFolderQuery = (clone $accessibleBase)
                ->where('folder_name', $selectedFolder);

            if ($selectedBidang !== '') {
                $inFolderQuery->where('bidang', $selectedBidang);
            }

            $inFolderRows = $inFolderQuery->get(['id', 'title', 'file_type', 'file_size', 'created_at']);
            $subfolderModuleIds = $inFolderRows
                ->filter(fn (LearningModule $mod): bool => $this->extractSubfolderFromTitle($mod->title) !== null)
                ->pluck('id')
                ->all();

            if ($selectedSubfolder === '' && $subfolderModuleIds !== []) {
                $subfolders = $this->buildSubfolderSummaries($inFolderRows);
            }
        }

        $query = LearningModule::query()
            ->with(['room:id,code,name,slug', 'uploader:id,name,username'])
            ->accessibleBy($user);

        if ($selectedBidang !== '') {
            $query->where('bidang', $selectedBidang);
        }

        if ($search !== '') {
            $selectedFolder = '';
            $selectedSubfolder = '';
        }

        if ($selectedFolder !== '') {
            if ($selectedFolder === '__umum__') {
                $query->where(function ($q): void {
                    $q->whereNull('folder_name')->orWhere('folder_name', '');
                });
            } else {
                $query->where('folder_name', $selectedFolder);

                if ($selectedSubfolder !== '') {
                    $query->where('title', 'like', '['.$selectedSubfolder.'] %');
                } elseif (! $isFiltering && $subfolders->isNotEmpty() && $subfolderModuleIds !== []) {
                    $query->whereNotIn('id', $subfolderModuleIds);
                }
            }
        } elseif (! $isFiltering && ($folders->isNotEmpty() || $foldersByBidang->isNotEmpty())) {
            $query->where(function ($q): void {
                $q->whereNull('folder_name')->orWhere('folder_name', '');
            });
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('folder_name', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($selectedCategory !== '') {
            $query->where('category', $selectedCategory);
        }

        if ($selectedFormat !== '') {
            $formatGroups = [
                'pdf' => ['pdf'],
                'excel' => ['xlsx', 'xls', 'xlsm', 'csv'],
                'ppt' => ['pptx', 'ppt'],
                'word' => ['docx', 'doc'],
                'video' => ['mp4', 'webm', 'mov', 'm4v', 'wmv', 'mpeg'],
                'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'tif'],
                'archive' => ['zip', 'rar', '7z'],
            ];

            if ($selectedFormat === 'other') {
                $known = array_merge(...array_values($formatGroups));
                $query->whereNotIn(DB::raw('LOWER(file_type)'), $known);
            } elseif (array_key_exists($selectedFormat, $formatGroups)) {
                $query->whereIn(DB::raw('LOWER(file_type)'), $formatGroups[$selectedFormat]);
            } else {
                $query->whereRaw('LOWER(file_type) = ?', [$selectedFormat]);
            }
        }

        if ($selectedRoom === 'general') {
            $query->whereNull('room_id');
        } elseif (is_numeric($selectedRoom)) {
            $query->where('room_id', (int) $selectedRoom);
        }

        $modules = $query->orderBy('folder_name')->orderBy('title')->paginate(24)->withQueryString();
        $rooms = Room::query()->where('is_active', true)->orderBy('id')->get(['id', 'code', 'name', 'slug']);

        return view('modules.index', [
            'modules' => $modules,
            'bidangOptions' => LearningModule::BIDANG_OPTIONS,
            'bidangStats' => $bidangStats,
            'folders' => $folders,
            'foldersByBidang' => $foldersByBidang,
            'subfolders' => $subfolders,
            'isFiltering' => $isFiltering,
            'selectedBidang' => $selectedBidang,
            'selectedFolder' => $selectedFolder,
            'selectedSubfolder' => $selectedSubfolder,
            'categories' => LearningModule::CATEGORIES,
            'rooms' => $rooms,
            'search' => $search,
            'selectedCategory' => $selectedCategory,
            'selectedFormat' => $selectedFormat,
            'selectedRoom' => (string) ($selectedRoom ?? ''),
            'canManage' => $this->canManageAny($user),
            'isModuleOnly' => $user->isModuleOnly(),
            'dashboardUrl' => $this->resolveDashboardUrl($user),
            'dashboardLabel' => $this->resolveDashboardLabel($user),
        ]);
    }

    /**
     * Instant cross-folder search endpoint for learning modules.
     */
    public function quickSearch(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $search = trim((string) $request->input('q', ''));
        $bidang = trim((string) $request->input('bidang', ''));
        $selectedCategory = trim((string) $request->input('category', ''));
        $selectedFormat = strtolower(trim((string) $request->input('format', '')));
        $selectedRoom = $request->input('room');

        if ($search === '') {
            return response()->json(['items' => [], 'total' => 0]);
        }

        $query = LearningModule::query()
            ->with('room:id,name')
            ->accessibleBy($user)
            ->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('folder_name', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });

        if ($bidang !== '' && array_key_exists($bidang, LearningModule::BIDANG_OPTIONS)) {
            $query->where('bidang', $bidang);
        }

        if ($selectedCategory !== '') {
            $query->where('category', $selectedCategory);
        }

        if ($selectedFormat !== '') {
            $formatGroups = [
                'pdf' => ['pdf'],
                'excel' => ['xlsx', 'xls', 'xlsm', 'csv'],
                'ppt' => ['pptx', 'ppt'],
                'word' => ['docx', 'doc'],
                'video' => ['mp4', 'webm', 'mov', 'm4v', 'wmv', 'mpeg'],
                'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'tif'],
                'archive' => ['zip', 'rar', '7z'],
            ];

            if ($selectedFormat === 'other') {
                $known = array_merge(...array_values($formatGroups));
                $query->whereNotIn(DB::raw('LOWER(file_type)'), $known);
            } elseif (array_key_exists($selectedFormat, $formatGroups)) {
                $query->whereIn(DB::raw('LOWER(file_type)'), $formatGroups[$selectedFormat]);
            }
        }

        if ($selectedRoom === 'general') {
            $query->whereNull('room_id');
        } elseif (is_numeric($selectedRoom)) {
            $query->where('room_id', (int) $selectedRoom);
        }

        $total = (clone $query)->count();

        $items = $query
            ->orderBy('folder_name')
            ->orderBy('title')
            ->limit(48)
            ->get(['id', 'room_id', 'title', 'slug', 'bidang', 'folder_name', 'summary', 'description', 'file_type', 'file_size', 'visibility', 'download_count', 'created_at'])
            ->map(function (LearningModule $mod): array {
                $bidangName = $mod->bidang ?? 'Den Bang';
                $summaryText = $mod->summary ?: Str::limit((string) $mod->description, 140);
                $createdAtWib = $mod->created_at?->timezone('Asia/Jakarta');

                return [
                    'id' => $mod->id,
                    'title' => $mod->title,
                    'bidang' => $bidangName,
                    'folder_name' => $mod->folder_name ?: '',
                    'folder_url' => $mod->folder_name
                        ? route('modules.index', ['bidang' => $bidangName, 'folder' => $mod->folder_name])
                        : null,
                    'summary' => $summaryText,
                    'visibility' => $mod->visibility,
                    'file_type' => strtoupper($mod->file_type),
                    'file_size' => $mod->formattedFileSize(),
                    'room_name' => $mod->room ? $mod->room->name : 'Lintas Satuan Bantek',
                    'download_count' => (int) $mod->download_count,
                    'created_at_label' => $createdAtWib ? $createdAtWib->format('d M Y • H:i').' WIB' : '-',
                    'show_url' => route('modules.show', $mod),
                    'download_url' => route('modules.download', $mod),
                ];
            })
            ->values();

        return response()->json([
            'items' => $items,
            'total' => $total,
        ]);
    }

    /**
     * Build sorted folder summary metadata for a collection of modules.
     *
     * @param  Collection<int, LearningModule>  $rows
     * @return Collection<int, array<string, mixed>>
     */
    private function buildFolderSummaries(Collection $rows): Collection
    {
        return $rows->groupBy('folder_name')
            ->map(function ($group, $folderName): array {
                $totalSize = (int) $group->sum('file_size');
                $latestAt = $group->max('created_at');

                return [
                    'name' => (string) $folderName,
                    'count' => $group->count(),
                    'total_size' => $totalSize,
                    'total_size_label' => $this->formatBytes($totalSize),
                    'types' => $group->pluck('file_type')
                        ->filter()
                        ->map(fn ($t): string => strtoupper((string) $t))
                        ->unique()
                        ->values()
                        ->all(),
                    'latest_at' => $latestAt ? Carbon::parse($latestAt)->timezone('Asia/Jakarta')->format('d M Y') : null,
                ];
            })
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2).' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1).' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0).' KB';
        }

        return $bytes.' B';
    }

    public function show(Request $request, LearningModule $learningModule, LearningModulePreviewService $previewService): View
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
            'preview' => $previewService->buildPreview($learningModule),
            'recentDownloads' => $recentDownloads,
            'canManageModule' => $learningModule->canBeManagedBy($user),
            'isModuleOnly' => $user->isModuleOnly(),
            'dashboardUrl' => $this->resolveDashboardUrl($user),
            'dashboardLabel' => $this->resolveDashboardLabel($user),
        ]);
    }

    public function preview(Request $request, LearningModule $learningModule, LearningModulePreviewService $previewService): BinaryFileResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($learningModule->canBeAccessedBy($user), 403, 'Anda tidak memiliki izin melihat pratinjau modul ini.');
        abort_unless($previewService->canStreamInline($learningModule), 404, 'Pratinjau stream hanya tersedia untuk PDF, video, dan gambar.');
        abort_unless(Storage::disk('local')->exists($learningModule->file_path), 404, 'File modul tidak ditemukan di penyimpanan.');

        $safeFilename = str_replace('"', '', $learningModule->original_name);
        $mime = $previewService->resolveMime($learningModule->file_type);

        return response()->file(Storage::disk('local')->path($learningModule->file_path), [
            'Content-Type' => $mime,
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

        $filterBidang = trim((string) $request->input('bidang', ''));
        $filterFolder = trim((string) $request->input('folder', ''));

        $modulesQuery = LearningModule::query()
            ->with(['room:id,code,name,slug', 'uploader:id,name,username'])
            ->when($filterBidang !== '', fn ($q) => $q->where('bidang', $filterBidang))
            ->when($filterFolder !== '', fn ($q) => $q->where('folder_name', $filterFolder))
            ->latest('id');

        if (! $user->isSuperAdmin()) {
            $modulesQuery->where('room_id', $user->room_id);
        }

        $modules = $modulesQuery->paginate(20)->withQueryString();
        $rooms = Room::query()->where('is_active', true)->orderBy('id')->get(['id', 'code', 'name', 'slug']);

        $existingFolders = LearningModule::query()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('room_id', $user->room_id))
            ->whereNotNull('folder_name')
            ->where('folder_name', '!=', '')
            ->distinct()
            ->pluck('folder_name')
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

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
            'bidangOptions' => LearningModule::BIDANG_OPTIONS,
            'categories' => LearningModule::CATEGORIES,
            'existingFolders' => $existingFolders,
            'filterBidang' => $filterBidang,
            'filterFolder' => $filterFolder,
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

        $allowedMimes = 'pdf,ppt,pptx,doc,docx,xls,xlsx,mp4,mov,webm,jpg,jpeg,png,zip';

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:200', 'required_without:files'],
            'bidang' => ['nullable', 'string', Rule::in(array_keys(LearningModule::BIDANG_OPTIONS))],
            'folder_name' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', Rule::in(LearningModule::CATEGORIES)],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:5000'],
            'visibility' => ['required', 'string', Rule::in([
                LearningModule::VISIBILITY_ALL_PERSONNEL,
                LearningModule::VISIBILITY_ROOM_ONLY,
            ])],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'file' => ['nullable', 'file', "mimes:{$allowedMimes}", 'max:102400', 'required_without:files'],
            'files' => ['nullable', 'array', 'max:100', 'required_without:file'],
            'files.*' => ['file', "mimes:{$allowedMimes}", 'max:102400'],
            'relative_paths' => ['nullable', 'array'],
            'relative_paths.*' => ['nullable', 'string', 'max:300'],
        ]);

        $roomId = $user->isSuperAdmin()
            ? (! empty($validated['room_id']) ? (int) $validated['room_id'] : null)
            : $user->room_id;

        if ($validated['visibility'] === LearningModule::VISIBILITY_ROOM_ONLY && $roomId === null) {
            return back()
                ->withErrors(['room_id' => 'Pilih ruangan tujuan jika visibilitas diatur ke Khusus Ruangan.'])
                ->withInput();
        }

        $bidang = $validated['bidang'] ?? LearningModule::BIDANG_DEN_BANG;
        $category = $validated['category'] ?? 'Teknis Bantek';
        $manualFolder = trim((string) ($validated['folder_name'] ?? ''));

        // Batch / Folder Upload Mode
        if ($request->hasFile('files')) {
            $uploadedFiles = $request->file('files');
            $relativePaths = $request->input('relative_paths', []);
            $createdCount = 0;
            $folderSet = [];

            foreach ($uploadedFiles as $idx => $uploadedFile) {
                $relPath = trim((string) ($relativePaths[$idx] ?? ''));
                $derivedFolder = $manualFolder;

                if ($derivedFolder === '' && $relPath !== '' && str_contains($relPath, '/')) {
                    $segments = array_values(array_filter(explode('/', str_replace('\\', '/', $relPath))));
                    if (count($segments) >= 2) {
                        $derivedFolder = trim($segments[count($segments) - 2]);
                    }
                }

                $originalName = $uploadedFile->getClientOriginalName();
                $rawBaseName = pathinfo($originalName, PATHINFO_FILENAME);
                $cleanTitle = Str::limit(trim(str_replace(['_', '-'], ' ', $rawBaseName)) ?: $originalName, 200, '');

                $storedPath = Storage::disk('local')->putFile('learning-modules', $uploadedFile);
                $slug = $this->uniqueSlug($cleanTitle);

                LearningModule::query()->create([
                    'room_id' => $roomId,
                    'uploaded_by' => $user->id,
                    'title' => $cleanTitle,
                    'slug' => $slug,
                    'category' => $category,
                    'bidang' => $bidang,
                    'folder_name' => $derivedFolder !== '' ? Str::limit($derivedFolder, 120, '') : null,
                    'summary' => $validated['summary'] ?? ($derivedFolder !== '' ? "Materi folder {$derivedFolder} ({$bidang})." : null),
                    'description' => $validated['description'] ?? null,
                    'file_path' => $storedPath,
                    'original_name' => $originalName,
                    'file_type' => strtolower((string) $uploadedFile->getClientOriginalExtension()),
                    'file_size' => (int) $uploadedFile->getSize(),
                    'visibility' => $validated['visibility'],
                    'is_published' => true,
                ]);

                $createdCount++;
                if ($derivedFolder !== '') {
                    $folderSet[$derivedFolder] = true;
                }
            }

            AuditLogger::log(
                action: 'create_learning_module',
                tableName: 'learning_modules',
                recordId: null,
                description: sprintf('Unggah batch %d file modul ke bidang %s oleh %s', $createdCount, $bidang, $user->name),
                roomId: $roomId ?? $user->room_id,
                user: $user,
            );

            $folderInfo = count($folderSet) > 0
                ? ' ke '.count($folderSet).' folder ('.implode(', ', array_slice(array_keys($folderSet), 0, 3)).')'
                : '';

            return redirect()
                ->route('modules.manage', ['bidang' => $bidang])
                ->with('status', sprintf('%d berkas modul berhasil diunggah ke Bidang %s%s.', $createdCount, $bidang, $folderInfo));
        }

        // Single File Upload Mode
        $uploadedFile = $request->file('file');
        $storedPath = Storage::disk('local')->putFile('learning-modules', $uploadedFile);
        $title = trim((string) ($validated['title'] ?? ''));
        if ($title === '') {
            $title = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
        }

        $module = LearningModule::query()->create([
            'room_id' => $roomId,
            'uploaded_by' => $user->id,
            'title' => $title,
            'slug' => $this->uniqueSlug($title),
            'category' => $category,
            'bidang' => $bidang,
            'folder_name' => $manualFolder !== '' ? Str::limit($manualFolder, 120, '') : null,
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

    private function uniqueSlug(string $title): string
    {
        $baseSlug = Str::slug($title);
        $slug = $baseSlug !== '' ? $baseSlug : 'modul-bantek';
        $counter = 1;
        while (LearningModule::withTrashed()->where('slug', $slug)->exists()) {
            $slug = ($baseSlug !== '' ? $baseSlug : 'modul-bantek').'-'.$counter;
            $counter++;
        }

        return $slug;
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

        if ($request->input('redirect_to') === 'back') {
            return redirect()
                ->back()
                ->with('status', sprintf('Modul pembelajaran "%s" berhasil dihapus.', $title));
        }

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

    private function extractSubfolderFromTitle(string $title): ?string
    {
        if (preg_match('/^\[([^\]]+)\]\s+(.+)$/u', $title, $matches) !== 1) {
            return null;
        }

        $name = trim($matches[1]);
        if ($name === '' || ctype_digit($name)) {
            return null;
        }

        return $name;
    }

    /**
     * Build sorted subfolder summaries from module title prefixes ([SUBFOLDER] ...).
     *
     * @param  Collection<int, LearningModule>  $rows
     * @return Collection<int, array<string, mixed>>
     */
    private function buildSubfolderSummaries(Collection $rows): Collection
    {
        return $rows
            ->filter(fn (LearningModule $mod): bool => $this->extractSubfolderFromTitle($mod->title) !== null)
            ->groupBy(fn (LearningModule $mod): string => (string) $this->extractSubfolderFromTitle($mod->title))
            ->map(function ($group, $subfolderName): array {
                $totalSize = (int) $group->sum('file_size');
                $latestAt = $group->max('created_at');

                return [
                    'name' => (string) $subfolderName,
                    'count' => $group->count(),
                    'total_size' => $totalSize,
                    'total_size_label' => $this->formatBytes($totalSize),
                    'types' => $group->pluck('file_type')
                        ->filter()
                        ->map(fn ($t): string => strtoupper((string) $t))
                        ->unique()
                        ->values()
                        ->all(),
                    'latest_at' => $latestAt ? Carbon::parse($latestAt)->timezone('Asia/Jakarta')->format('d M Y') : null,
                ];
            })
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }
}
