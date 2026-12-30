<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\LearningModule;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

class ImportAlmatsusModulesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'modules:import-almatsus {basePath? : Path folder materi di dalam storage/app/private}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Impor massal folder MATERI ALMATSUS BANTEK ke tabel learning_modules dengan pemetaan Den Bang & Den Bantis';

    /**
     * Folder yang masuk ke bidang Den Bang (Pengembangan, Dikbangpes, Siber & Analisis).
     *
     * @var array<string, string>
     */
    private const DEN_BANG_FOLDERS = [
        '1.1. DIKBANGPES SAT BANTEK 2025' => 'Pembinaan & Disiplin',
        '5. PATROLI CYBER' => 'Teknis Bantek',
        '8. IBM ANALISIS' => 'Teknis Bantek',
        '9. CELLEBRITE' => 'Teknis Bantek',
        'CELLEBRITE INSEYETS' => 'Teknis Bantek',
        '19. TOC DATA ANALYS' => 'Operasional',
        '22. Perlengkapan Pengawasan Taktis Modern Brimob Polri T.A. 2024' => 'Teknis Bantek',
        '27. CYBER SECURITY' => 'Teknis Bantek',
    ];

    /**
     * Folder Den Bantis yang lebih tepat berkategori Operasional.
     *
     * @var list<string>
     */
    private const OPERASIONAL_FOLDERS = [
        '10. INTAI TAKTIS',
        '12. SURVAILANCE',
        '23. PENCARIAN, LABEL DAN EVAKUASI KORBAN MATI',
        '25 .INFILTRASI DARAT DAN AIR',
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $localRoot = rtrim(str_replace('\\', '/', Storage::disk('local')->path('')), '/');
        $basePathInput = $this->argument('basePath');
        $basePath = is_string($basePathInput) && trim($basePathInput) !== ''
            ? rtrim(str_replace('\\', '/', trim($basePathInput)), '/')
            : $localRoot.'/learning-modules-almatsus';

        if (! is_dir($basePath)) {
            $this->error("Direktori tidak ditemukan: {$basePath}");

            return self::FAILURE;
        }

        if (! str_starts_with($basePath, $localRoot.'/')) {
            $this->error("Direktori harus berada di dalam disk local ({$localRoot}/...) agar dapat diunduh Laravel.");

            return self::FAILURE;
        }

        $uploaderId = User::query()->where('role', User::ROLE_SUPER_ADMIN)->value('id')
            ?? User::query()->value('id');

        $topDirs = scandir($basePath);
        if ($topDirs === false) {
            $this->error('Gagal membaca isi direktori.');

            return self::FAILURE;
        }

        $imported = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($topDirs as $folderName) {
            if ($folderName === '.' || $folderName === '..') {
                continue;
            }

            $folderFullPath = $basePath.'/'.$folderName;
            if (! is_dir($folderFullPath)) {
                continue;
            }

            [$bidang, $category] = $this->resolveBidangAndCategory($folderName);

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($folderFullPath, RecursiveDirectoryIterator::SKIP_DOTS)
            );

            /** @var SplFileInfo $fileInfo */
            foreach ($iterator as $fileInfo) {
                if (! $fileInfo->isFile()) {
                    continue;
                }

                $filename = $fileInfo->getFilename();
                $lowerName = strtolower($filename);
                if (in_array($lowerName, ['thumbs.db', 'desktop.ini', '.ds_store'], true) || str_starts_with($filename, '~$')) {
                    $skipped++;

                    continue;
                }

                $fullFilePath = str_replace('\\', '/', $fileInfo->getPathname());
                $relativePath = ltrim(substr($fullFilePath, strlen($localRoot)), '/');

                $subRelative = ltrim(substr($fullFilePath, strlen($folderFullPath)), '/');
                $subDir = dirname($subRelative);
                $baseTitle = pathinfo($filename, PATHINFO_FILENAME);
                $cleanTitle = Str::of($baseTitle)->replace(['_', '-'], ' ')->squish()->limit(140, '')->toString();
                if ($cleanTitle === '') {
                    $cleanTitle = $filename;
                }

                if ($subDir !== '.' && $subDir !== '') {
                    $subPrefix = Str::of($subDir)->replace(['\\', '/'], ' / ')->limit(45, '')->toString();
                    $title = Str::limit("[{$subPrefix}] {$cleanTitle}", 200, '');
                } else {
                    $title = Str::limit($cleanTitle, 200, '');
                }

                $ext = strtolower($fileInfo->getExtension());
                if ($ext === '') {
                    $ext = 'file';
                }

                $existing = LearningModule::query()->where('file_path', $relativePath)->first();

                if ($existing !== null) {
                    $existing->update([
                        'bidang' => $bidang,
                        'folder_name' => $folderName,
                        'category' => $category,
                        'title' => $title,
                        'file_size' => (int) $fileInfo->getSize(),
                        'file_type' => Str::limit($ext, 20, ''),
                        'original_name' => Str::limit($filename, 255, ''),
                        'is_published' => true,
                    ]);
                    $updated++;

                    continue;
                }

                LearningModule::query()->create([
                    'room_id' => null,
                    'uploaded_by' => $uploaderId,
                    'title' => $title,
                    'slug' => $this->generateUniqueSlug($folderName.'-'.$cleanTitle),
                    'bidang' => $bidang,
                    'folder_name' => $folderName,
                    'category' => $category,
                    'summary' => "Materi {$folderName} ({$bidang}) — {$filename}",
                    'description' => "Arsip materi Almatsus Satuan Bantek pada folder {$folderName}.",
                    'file_path' => $relativePath,
                    'original_name' => Str::limit($filename, 255, ''),
                    'file_type' => Str::limit($ext, 20, ''),
                    'file_size' => (int) $fileInfo->getSize(),
                    'visibility' => LearningModule::VISIBILITY_ALL_PERSONNEL,
                    'is_published' => true,
                ]);
                $imported++;
            }
        }

        $this->info("Impor selesai: {$imported} modul baru, {$updated} diperbarui, {$skipped} file sistem dilewati.");

        return self::SUCCESS;
    }

    /**
     * Determine bidang and category for a top-level Almatsus folder.
     *
     * @return array{0: string, 1: string}
     */
    private function resolveBidangAndCategory(string $folderName): array
    {
        if (array_key_exists($folderName, self::DEN_BANG_FOLDERS)) {
            return [LearningModule::BIDANG_DEN_BANG, self::DEN_BANG_FOLDERS[$folderName]];
        }

        $category = in_array($folderName, self::OPERASIONAL_FOLDERS, true)
            ? 'Operasional'
            : 'Teknis Bantek';

        return [LearningModule::BIDANG_DEN_BANTIS, $category];
    }

    private function generateUniqueSlug(string $seed): string
    {
        $base = Str::limit(Str::slug($seed), 85, '');
        if ($base === '') {
            $base = 'modul-almatsus';
        }

        return $base.'-'.strtolower(Str::random(6));
    }
}
