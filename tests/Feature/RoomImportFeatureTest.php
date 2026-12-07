<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Room;
use App\Models\RoomImportBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use ZipArchive;

class RoomImportFeatureTest extends TestCase
{
    use RefreshDatabase;

    private Room $logistik;

    private Room $ops;

    private User $logistikAdmin;

    private User $opsAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logistik = Room::query()->create([
            'code' => 'LOG',
            'name' => 'Ruang Logistik',
            'slug' => 'logistik',
            'icon' => 'crosshair',
            'is_active' => true,
        ]);

        $this->ops = Room::query()->create([
            'code' => 'OPS',
            'name' => 'Ruang Ops',
            'slug' => 'ops',
            'icon' => 'compass',
            'is_active' => true,
        ]);

        $this->logistikAdmin = User::query()->create([
            'name' => 'Admin Logistik',
            'username' => 'admin_logistik',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_ADMIN_RUANG,
            'room_id' => $this->logistik->id,
            'is_active' => true,
        ]);

        $this->opsAdmin = User::query()->create([
            'name' => 'Admin Ops',
            'username' => 'admin_ops',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_ADMIN_RUANG,
            'room_id' => $this->ops->id,
            'is_active' => true,
        ]);
    }

    public function test_csv_preview_commit_show_export_and_room_isolation(): void
    {
        $csv = "no,uraian,jumlah\n1,Giat Siaga,12\n2,Patroli,5\n";
        $file = UploadedFile::fake()->createWithContent('data-ops.csv', $csv);

        $this->actingAs($this->opsAdmin)
            ->post(route('rooms.import.preview', $this->ops->slug), [
                'title' => 'Rekap Data Ops',
                'target_module' => 'general',
                'file' => $file,
            ])
            ->assertRedirect(route('rooms.import.index', $this->ops->slug));

        $this->actingAs($this->opsAdmin)
            ->post(route('rooms.import.commit', $this->ops->slug))
            ->assertRedirect(route('rooms.import.index', $this->ops->slug));

        $batch = RoomImportBatch::query()->where('room_id', $this->ops->id)->firstOrFail();
        $this->assertSame(2, $batch->row_count);

        $this->actingAs($this->opsAdmin)
            ->get(route('rooms.import.show', [$this->ops->slug, $batch->id]))
            ->assertOk()
            ->assertSee('Giat Siaga');

        $this->actingAs($this->opsAdmin)
            ->get(route('rooms.import.export', [$this->ops->slug, $batch->id]))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        // Isolasi: admin_ops tidak boleh buka import milik logistik
        $this->actingAs($this->opsAdmin)
            ->get(route('rooms.import.index', $this->logistik->slug))
            ->assertForbidden();
    }

    public function test_xlsx_import_to_logistik_items_and_docx_table_import(): void
    {
        // 1. Real XLSX into Logistik Items
        $xlsxPath = tempnam(sys_get_temp_dir(), 'test_xlsx_').'.xlsx';
        $zip = new ZipArchive;
        $zip->open($xlsxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('xl/sharedStrings.xml', '<?xml version="1.0" encoding="UTF-8"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>kode</t></si><si><t>nama_barang</t></si><si><t>stok</t></si><si><t>IMP-XLS-01</t></si><si><t>Tenda Komando</t></si></sst>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c><c r="C1" t="s"><v>2</v></c></row><row r="2"><c r="A2" t="s"><v>3</v></c><c r="B2" t="s"><v>4</v></c><c r="C2"><v>7</v></c></row></sheetData></worksheet>');
        $zip->close();

        $xlsxFile = new UploadedFile($xlsxPath, 'barang.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($this->logistikAdmin)
            ->post(route('rooms.import.preview', $this->logistik->slug), [
                'title' => 'Import Excel Barang',
                'target_module' => 'logistik_items',
                'file' => $xlsxFile,
            ])
            ->assertRedirect(route('rooms.import.index', $this->logistik->slug));

        $this->actingAs($this->logistikAdmin)
            ->post(route('rooms.import.commit', $this->logistik->slug))
            ->assertRedirect(route('rooms.import.index', $this->logistik->slug));

        $this->assertDatabaseHas('log_items', [
            'room_id' => $this->logistik->id,
            'code' => 'IMP-XLS-01',
            'name' => 'Tenda Komando',
            'quantity' => 7,
        ]);

        // 2. Real DOCX table into Ops
        $docxPath = tempnam(sys_get_temp_dir(), 'test_docx_').'.docx';
        $dZip = new ZipArchive;
        $dZip->open($docxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $dZip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:tbl><w:tr><w:tc><w:p><w:r><w:t>Personel</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Tugas</w:t></w:r></w:p></w:tc></w:tr><w:tr><w:tc><w:p><w:r><w:t>Bripka Rudi</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Pengamanan</w:t></w:r></w:p></w:tc></w:tr></w:tbl></w:body></w:document>');
        $dZip->close();

        $docxFile = new UploadedFile($docxPath, 'tabel.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);

        $this->actingAs($this->opsAdmin)
            ->post(route('rooms.import.preview', $this->ops->slug), [
                'title' => 'Import Word Tabel',
                'target_module' => 'general',
                'file' => $docxFile,
            ])
            ->assertRedirect(route('rooms.import.index', $this->ops->slug));

        $this->actingAs($this->opsAdmin)
            ->post(route('rooms.import.commit', $this->ops->slug))
            ->assertRedirect(route('rooms.import.index', $this->ops->slug));

        $this->assertDatabaseHas('room_import_batches', [
            'room_id' => $this->ops->id,
            'title' => 'Import Word Tabel',
            'file_type' => 'docx',
            'row_count' => 1,
        ]);

        @unlink($xlsxPath);
        @unlink($docxPath);
    }
}
