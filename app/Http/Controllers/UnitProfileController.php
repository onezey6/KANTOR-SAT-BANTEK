<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\LearningModule;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class UnitProfileController extends Controller
{
    /**
     * Render the public Satuan Bantuan Teknis Pasukan Gegana profile portal.
     */
    public function index(Request $request): Response|View
    {
        /** @var User|null $user */
        $user = $request->user();

        $rooms = Room::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'code', 'name', 'slug', 'icon', 'description']);

        $modulesQuery = LearningModule::query()
            ->with('room:id,code,name,slug')
            ->latest('id');

        if ($user !== null) {
            $modulesQuery->accessibleBy($user);
        } else {
            $modulesQuery
                ->where('is_published', true)
                ->where('visibility', LearningModule::VISIBILITY_ALL_PERSONNEL);
        }

        $bidangCounts = (clone $modulesQuery)
            ->reorder()
            ->selectRaw('bidang, count(*) as total')
            ->groupBy('bidang')
            ->pluck('total', 'bidang');

        $columns = [
            'id',
            'room_id',
            'title',
            'slug',
            'bidang',
            'folder_name',
            'category',
            'summary',
            'file_type',
            'file_size',
            'visibility',
            'download_count',
            'created_at',
        ];

        $modules = collect();
        foreach (array_keys(LearningModule::BIDANG_OPTIONS) as $bidangKey) {
            $batch = (clone $modulesQuery)
                ->where('bidang', $bidangKey)
                ->limit(4)
                ->get($columns);
            $modules = $modules->merge($batch);
        }

        $dashboardUrl = null;
        $dashboardLabel = null;

        if ($user !== null) {
            if ($user->isModuleOnly()) {
                $dashboardUrl = route('modules.index');
                $dashboardLabel = 'Pustaka Modul';
            } elseif ($user->isSuperAdmin()) {
                $dashboardUrl = route('super-admin.portal');
                $dashboardLabel = 'Portal Super Admin';
            } else {
                $user->loadMissing('room');
                if ($user->room !== null) {
                    $dashboardUrl = route('rooms.dashboard', ['room' => $user->room->slug]);
                    $dashboardLabel = 'Masuk '.$user->room->name;
                }
            }
        }

        $unitOverview = [
            'official_name' => 'Satuan Bantuan Teknis Pasukan Gegana',
            'short_name' => 'Sat Bantek Pasgegana',
            'parent_command' => 'Pasukan Gegana Korbrimob Polri',
            'location' => 'Jl. Komjen. Pol. M. Jasin, Kelapadua, Depok — Korps Brimob Polri',
            'maps_url' => 'https://maps.app.goo.gl/JGFkPEpPwge3ukc57',
            'motto' => 'Setia, Tabah, Waspada',
            'emblem_motto' => 'Satya Acitya Lokatara',
            'doctrine' => 'Tri Brata • Catur Prasetya • Brimob Presisi',
            'role_summary' => 'Satuan Bantuan Teknis Pasukan Gegana merupakan unsur pelaksana utama yang berada di bawah Danpas Gegana, bertugas membina, mengawasi, dan mengendalikan satuan jajaran, meningkatkan kapabilitas personel, serta mengerahkan kekuatan atas perintah Danpas Gegana sebagai penindak gangguan Kamtibmas intensitas tinggi dan pemberi bantuan teknis fungsi Gegana berskala nasional maupun internasional.',
            'commander' => [
                'name' => 'Kombes Pol. Imam Suhadi, S.I.K.',
                'title' => 'Komandan Satuan Bantuan Teknis',
                'subtitle' => 'Pasukan Gegana Korps Brimob Polri',
                'photo' => 'assets/images/dansatbantek.jpg',
                'pasal' => 'Pasal 648 — Dansatbantek',
                'message' => 'Satuan Bantuan Teknis Pasukan Gegana senantiasa hadir sebagai unsur pelaksana utama yang responsif, profesional, dan terintegrasi dalam membina, mengawasi, serta mengendalikan kekuatan bantuan teknis fungsi Gegana guna menjaga keamanan dalam negeri di seluruh wilayah NKRI.',
                'mandates' => [
                    'Membina, mengawasi, dan mengendalikan Detasemen jajaran Satbantek (Den Bantis & Den Bang) serta menyiapkan bantuan perkuatan satuan atas perintah Danpas Gegana Korbrimob.',
                    'Melaksanakan pemberian bantuan teknis fungsi Gegana pada pengamanan event nasional maupun internasional serta bantuan operasi kepolisian pada situasi kontinjensi.',
                    'Menyusun rencana, program, strategi, serta melakukan analisis dan evaluasi pembinaan maupun operasional guna mewujudkan postur Brimob yang Presisi.',
                ],
            ],
            'visi' => 'Terwujudnya Keamanan Dalam Negeri dari Gangguan Keamanan dan Ketertiban Masyarakat Intensitas Tinggi dengan penindakan terhadap kejahatan terorganisir dengan pemberian Bantuan Teknis fungsi Gegana.',
            'misi' => 'Mewujudkan Kehadiran Negara di tengah Masyarakat dengan Tindakan Kepolisian untuk menegakkan Hukum Terbatas dengan Respon Cepat, Tepat dan Tuntas.',
            'mako_gallery' => [
                [
                    'kode' => 'GEDUNG MAKO',
                    'judul' => 'Gedung Mako Satuan Bantuan Teknis',
                    'subjudul' => 'Pusat Komando, Pembinaan & 10 Ruangan Operasional',
                    'image' => 'assets/images/gedung-satbantek.jpg',
                    'badge_class' => 'bg-slate-950/90 border-emerald-400/55 text-emerald-300',
                    'accent' => 'border-emerald-400/35',
                    'deskripsi' => 'Markas Komando Satuan Bantuan Teknis Pasukan Gegana di kawasan Kelapadua, Depok yang menjadi pusat komando Dansatbantek, pembinaan personel, koordinasi Detasemen Bantis & Detasemen Bang, serta pengelolaan 10 ruangan operasional satuan.',
                    'chips' => ['Mako Pasukan Gegana', 'Pusat Komando & Staf', '10 Ruangan Operasional'],
                ],
                [
                    'kode' => 'LAPANGAN & HELIPAD',
                    'judul' => 'Lapangan Apel & Helipad Satuan Bantek',
                    'subjudul' => 'Area Gelar Pasukan, Latihan & Mobilitas Udara Taktis',
                    'image' => 'assets/images/lapangan-satbantek.jpg',
                    'badge_class' => 'bg-slate-950/90 border-yellow-400/60 text-yellow-300',
                    'accent' => 'border-yellow-400/35',
                    'deskripsi' => 'Hamparan lapangan hijau asri di depan Gedung Mako Satuan Bantek yang dilengkapi fasilitas Helipad resmi untuk mendukung apel gelar pasukan, latihan kesiapsiagaan teknis, serta pergerakan cepat bantuan operasi udara.',
                    'chips' => ['Lapangan Apel Resmi', 'Helipad Taktis Pasgegana', 'Area Gelar & Latihan'],
                ],
            ],
            'tujuan' => [
                'Meningkatkan peran utama sebagai penindak Gangguan Keamanan dan Ketertiban Masyarakat Intensitas Tinggi dengan mengutamakan profesionalisme yang responsif.',
                'Menciptakan dan menjaga kondisi sosial yang aman, stabil, dan tertib dari Gangguan Kamtibmas Intensitas Tinggi secara proaktif dan antisipatif.',
                'Meningkatkan kualitas dan kapabilitas seluruh personel agar menjalankan tugas secara profesional dan berintegritas melalui pengembangan SDM yang terintegrasi dan berkelanjutan.',
                'Membangun dan mengembangkan infrastruktur strategis Satuan Bantuan Teknis Pasukan Gegana untuk mendukung operasional yang efisien dan terintegrasi.',
                'Memperkuat tata kelola pemerintahan yang baik dan bersih (Good Governance dan Clean Government) pada Satuan Bantuan Teknis Pasukan Gegana.',
            ],
            'sasaran_prioritas' => [
                [
                    'kode' => 'SP-01',
                    'judul' => 'Keamanan Dalam Negeri Responsif & Prediktif',
                    'uraian' => 'Menjaga dan memelihara keamanan dalam negeri dari gangguan Kamtibmas intensitas tinggi di seluruh wilayah NKRI.',
                ],
                [
                    'kode' => 'SP-02',
                    'judul' => 'Penggelaran Kekuatan Terintegrasi',
                    'uraian' => 'Mewujudkan penggelaran kekuatan Satuan Bantuan Teknis Pasukan Gegana yang berkualitas dan siap operasional.',
                ],
                [
                    'kode' => 'SP-03',
                    'judul' => 'Penegakan Hukum Terbatas Humanis',
                    'uraian' => 'Melaksanakan penindakan gangguan Kamtibmas intensitas tinggi secara humanis, akuntabel, berkeadilan, dan menjunjung HAM.',
                ],
                [
                    'kode' => 'SP-04',
                    'judul' => 'SDM Profesional, Cerdas & Berintegritas',
                    'uraian' => 'Mengelola dan mengembangkan SDM melalui latihan tersertifikasi secara modern, transparan, dan berkelanjutan.',
                ],
                [
                    'kode' => 'SP-05',
                    'judul' => 'Modernisasi Almatsus & Alpalkam',
                    'uraian' => 'Mengembangkan peralatan khusus dan sarana prasarana modern sesuai perkembangan teknologi terkini.',
                ],
                [
                    'kode' => 'SP-06',
                    'judul' => 'Budaya Integritas & Zona Integritas',
                    'uraian' => 'Meningkatkan budaya integritas, kejujuran, kehormatan, serta tata kelola menuju predikat WBK/WBBM.',
                ],
            ],
            'tunggul_list' => [
                [
                    'kode' => 'SATUAN BANTEK',
                    'judul' => 'Tunggul Satuan Bantuan Teknis',
                    'motto' => 'SATYA - ACITYA - LOKATARA',
                    'image' => 'assets/images/tunggul-satbantek.jpg',
                    'accent' => 'border-yellow-400/40',
                    'badge_class' => 'bg-slate-950/90 border-yellow-400/60 text-yellow-300',
                    'makna' => 'Dalam bahasa Sansakerta, Satya berarti Setia, Acitya memiliki arti Ilmu Pengetahuan dan Kemampuan, serta Lokatara diartikan Luar Biasa. Secara harfiah, motto tersebut mengandung makna bahwa setiap anggota Satuan Bantuan Teknis (Bantek) memiliki kesetiaan terhadap bangsa, negara, dan institusi serta memiliki wawasan, ilmu pengetahuan, dan kemampuan yang mumpuni guna mendukung pelaksanaan tugas-tugas operasional Pasukan Gegana di lapangan.',
                    'poin' => [
                        ['istilah' => 'Satya', 'arti' => 'Setia terhadap bangsa, negara, dan institusi Polri.'],
                        ['istilah' => 'Acitya', 'arti' => 'Memiliki wawasan, ilmu pengetahuan, dan kemampuan yang mumpuni.'],
                        ['istilah' => 'Lokatara', 'arti' => 'Luar biasa dalam mendukung pelaksanaan tugas operasional Pasukan Gegana.'],
                    ],
                ],
                [
                    'kode' => 'DEN BANTIS',
                    'judul' => 'Tunggul Detasemen Bantuan Teknis',
                    'motto' => 'TANGGAP - TANGGUH - TRENGGINAS',
                    'image' => 'assets/images/tunggul-den-bantis.jpg',
                    'accent' => 'border-emerald-400/40',
                    'badge_class' => 'bg-slate-950/90 border-emerald-400/55 text-emerald-300',
                    'makna' => 'Motto Tanggap, Tangguh, Trengginas mencerminkan kesiapsiagaan penuh Detasemen Bantuan Teknis (Den Bantis) dalam merespons ancaman dan gangguan Kamtibmas berkadar dan berintensitas tinggi secara sigap, terampil, dan pantang menyerah.',
                    'poin' => [
                        ['istilah' => 'Tanggap', 'arti' => 'Responsif terhadap segala ancaman serta gangguan Kamtibmas berintensitas dan berkadar tinggi.'],
                        ['istilah' => 'Tangguh', 'arti' => 'Mampu mengatasi berbagai ancaman dan gangguan dalam situasi apa pun dilandasi jiwa pantang menyerah.'],
                        ['istilah' => 'Trengginas', 'arti' => 'Sigap dan terampil dalam menangani berbagai ancaman serta gangguan Kamtibmas berkadar dan berintensitas tinggi.'],
                    ],
                ],
                [
                    'kode' => 'DEN BANG',
                    'judul' => 'Tunggul Detasemen Pengembangan',
                    'motto' => 'CEPAT - TERAMPIL - CENDIKIA',
                    'image' => 'assets/images/tunggul-den-bang.jpg',
                    'accent' => 'border-amber-400/40',
                    'badge_class' => 'bg-amber-400/15 border-amber-400/40 text-amber-300',
                    'makna' => 'Motto Cepat, Terampil, Cendikia menjadi pedoman Detasemen Pengembangan (Den Bang) dalam pengkajian, inovasi teknologi, penyusunan SOP, dan peningkatan profesionalisme personel menghadapi dinamika ancaman.',
                    'poin' => [
                        ['istilah' => 'Cepat', 'arti' => 'Cepat dalam menanggapi berbagai tuntutan tugas dan perkembangan ancaman.'],
                        ['istilah' => 'Terampil', 'arti' => 'Mampu dan cekatan dalam menyelesaikan tugas teknis maupun taktis.'],
                        ['istilah' => 'Cendikia', 'arti' => 'Seluruh anggota memiliki kemampuan dan pengetahuan yang mumpuni dalam mendukung pelaksanaan tugas.'],
                    ],
                ],
            ],
            'detasemen' => [
                [
                    'kode' => 'DEN BANTIS',
                    'pasal' => 'Pasal 705',
                    'nama' => 'Detasemen Bantuan Teknis & Taktis (Den Bantis)',
                    'pimpinan' => 'Dipimpin oleh Danden Bantis (bertanggung jawab kepada Dansatbantek)',
                    'ringkasan' => 'Unsur pelaksana dukungan operasional teknis dan taktis langsung kepada satuan jajaran Pasukan Gegana maupun satuan kewilayahan (membantu, melengkapi, melindungi, memperkuat, dan menggantikan).',
                    'tags' => ['Recon & Info Khusus', 'Infiltrasi Darat–Udara–Air', 'Sharp Shooter', 'Evakuasi Force Majeure', 'Drone Intai, DF & Surveillance'],
                    'tugas' => [
                        'Mengoordinasikan penyusunan rencana kerja, rencana kegiatan, dan produk pengaturan tingkat Detasemen.',
                        'Memberikan dukungan bantuan teknis dan taktis operasional kepada satuan jajaran Pasukan Gegana maupun kewilayahan (membantu, melengkapi, melindungi, memperkuat, dan menggantikan).',
                        'Melaksanakan dukungan bantuan teknis (recon) melalui pengumpulan dan penyajian data informasi khusus.',
                        'Memberikan dukungan tugas infiltrasi melalui jalur darat, udara, dan air bagi satuan jajaran Pasukan Gegana.',
                        'Menyediakan bantuan personel Penembak Jitu (Sharp Shooter) pada penugasan khusus berisiko tinggi.',
                        'Melaksanakan penyelamatan darurat (Force Majeure) dan evakuasi pada situasi konflik maupun bencana.',
                        'Memberikan dukungan khusus meliputi Drone Intai, DF (Direction Finder), dan Surveillance.',
                    ],
                ],
                [
                    'kode' => 'DEN BANG',
                    'pasal' => 'Pasal 706',
                    'nama' => 'Detasemen Pengembangan (Den Bang)',
                    'pimpinan' => 'Dipimpin oleh Danden Bang (bertanggung jawab kepada Dansatbantek)',
                    'ringkasan' => 'Unsur penelitian, pengkajian SOP, pengembangan serta inovasi peralatan teknis-taktis, hingga pengujian kelayakan dan uji coba teknologi baru sesuai dinamika ancaman.',
                    'tags' => ['Kajian & SOP Teknis', 'Litbang Taktik & Metode', 'Adaptasi & Inovasi Alat', 'Uji Kelayakan Almatsus', 'Demo & Uji Coba Alat Baru'],
                    'tugas' => [
                        'Mengoordinasikan penyusunan rencana kerja, rencana kegiatan, dan produk pengaturan tingkat Detasemen.',
                        'Menyusun produk khusus berupa kajian, Standar Operasional Prosedur (SOP), dan rekomendasi teknis peningkatan kemampuan personel Pasukan Gegana.',
                        'Melakukan penelitian dan pengkajian metode, taktik, serta teknik penanganan ancaman berkembang sebagai bahan pelatihan personel.',
                        'Mengembangkan peralatan teknis dan taktis melalui adaptasi, modifikasi, maupun inovasi teknologi sesuai dinamika ancaman.',
                        'Melakukan pengujian kelayakan peralatan teknis dan taktis yang dimiliki satuan jajaran Pasukan Gegana.',
                        'Melaksanakan demonstrasi dan uji coba peralatan teknis/taktis baru.',
                        'Melakukan analisa dan evaluasi (Anev) pelaksanaan program kegiatan Detasemen di bidang pembinaan dan operasional.',
                    ],
                ],
            ],
            'core_capabilities' => [
                [
                    'tag' => 'DEN BANTIS • RECON',
                    'title' => 'Bantuan Teknis, Drone & DF',
                    'desc' => 'Pengumpulan informasi khusus (recon), Drone Intai, Direction Finder (DF), dan Surveillance operasi.',
                ],
                [
                    'tag' => 'DEN BANTIS • TAKTIS',
                    'title' => 'Infiltrasi, Sniper & Evakuasi',
                    'desc' => 'Infiltrasi darat–udara–air, dukungan Penembak Jitu (Sharp Shooter), serta penyelamatan darurat Force Majeure.',
                ],
                [
                    'tag' => 'DEN BANG • LITBANG',
                    'title' => 'Kajian, SOP & Taktik Ancaman',
                    'desc' => 'Penyusunan SOP, rekomendasi teknis, dan pengkajian metode/taktik penanganan ancaman berkembang.',
                ],
                [
                    'tag' => 'DEN BANG • INOVASI',
                    'title' => 'Pengembangan & Uji Kelayakan',
                    'desc' => 'Adaptasi, modifikasi, inovasi teknologi peralatan, uji kelayakan Almatsus, dan demonstrasi alat baru.',
                ],
            ],
            'social_links' => [
                [
                    'key' => 'instagram',
                    'name' => 'Instagram',
                    'handle' => '@satbantek_pasgegana',
                    'desc' => 'Dokumentasi kegiatan, latihan & publikasi visual resmi Satuan Bantek.',
                    'url' => 'https://www.instagram.com/satbantek_pasgegana',
                    'accent_bg' => 'from-pink-500/20 via-purple-500/15 to-amber-500/20',
                    'accent_border' => 'hover:border-pink-400/60',
                    'icon_color' => 'text-pink-400',
                ],
                [
                    'key' => 'tiktok',
                    'name' => 'TikTok',
                    'handle' => '@satbantek_pasgegana',
                    'desc' => 'Video singkat operasional, edukasi & aksi kesiapsiagaan personel.',
                    'url' => 'https://www.tiktok.com/@satbantek_pasgegana',
                    'accent_bg' => 'from-cyan-400/20 via-slate-900/40 to-rose-500/20',
                    'accent_border' => 'hover:border-cyan-400/60',
                    'icon_color' => 'text-cyan-300',
                ],
                [
                    'key' => 'facebook',
                    'name' => 'Facebook',
                    'handle' => 'Satbantek Pasgegana',
                    'desc' => 'Halaman resmi informasi publik & rilis kegiatan Satuan Bantuan Teknis.',
                    'url' => 'https://www.facebook.com/Satbantek%20Pasgegana',
                    'accent_bg' => 'from-blue-600/20 to-blue-400/10',
                    'accent_border' => 'hover:border-blue-400/60',
                    'icon_color' => 'text-blue-400',
                ],
                [
                    'key' => 'x',
                    'name' => 'X (Twitter)',
                    'handle' => '@SatbantekPasgegana',
                    'desc' => 'Pembaruan cepat informasi resmi & koordinasi publik Satuan Bantek.',
                    'url' => 'https://x.com/SatbantekPasgegana',
                    'accent_bg' => 'from-slate-200/15 to-slate-500/10',
                    'accent_border' => 'hover:border-slate-300/60',
                    'icon_color' => 'text-slate-100',
                ],
                [
                    'key' => 'threads',
                    'name' => 'Threads',
                    'handle' => '@satbantek_pasgegana',
                    'desc' => 'Pembaruan singkat & interaksi publik resmi Satuan Bantek Pasgegana.',
                    'url' => 'https://www.threads.com/@satbantek_pasgegana',
                    'accent_bg' => 'from-slate-300/15 to-emerald-500/10',
                    'accent_border' => 'hover:border-slate-200/60',
                    'icon_color' => 'text-slate-100',
                ],
                [
                    'key' => 'whatsapp_channel',
                    'name' => 'Saluran WhatsApp',
                    'handle' => 'Channel Resmi Sat Bantek',
                    'desc' => 'Ikuti siaran pembaruan langsung dari Saluran WhatsApp resmi satuan.',
                    'url' => 'https://whatsapp.com/channel/0029Vb7iy3W4dTnDXR6kUl1g',
                    'accent_bg' => 'from-emerald-500/25 to-green-400/10',
                    'accent_border' => 'hover:border-emerald-400/65',
                    'icon_color' => 'text-emerald-400',
                ],
                [
                    'key' => 'whatsapp',
                    'name' => 'WhatsApp Resmi',
                    'handle' => '+62 813-4315-0046',
                    'desc' => 'Layanan kontak cepat WhatsApp resmi Satuan Bantuan Teknis.',
                    'url' => 'https://api.whatsapp.com/send?phone=6281343150046',
                    'accent_bg' => 'from-green-500/25 to-emerald-500/10',
                    'accent_border' => 'hover:border-green-400/65',
                    'icon_color' => 'text-green-400',
                ],
            ],
            'linktree_url' => 'https://linktr.ee/satuanbantuanteknis',
        ];

        $linkHeader = '</llms.txt>; rel="describedby", </>; rel="alternate"; type="text/markdown"';

        if (str_contains(strtolower((string) $request->header('Accept', '')), 'text/markdown')) {
            $markdown = $this->buildMarkdownProfile($unitOverview, $modules);

            return response($markdown, 200, [
                'Content-Type' => 'text/markdown; charset=utf-8',
                'Vary' => 'Accept',
                'Link' => $linkHeader,
            ]);
        }

        return response()
            ->view('profile.home', [
                'rooms' => $rooms,
                'modules' => $modules,
                'bidangCounts' => $bidangCounts,
                'categories' => LearningModule::CATEGORIES,
                'unitOverview' => $unitOverview,
                'dashboardUrl' => $dashboardUrl,
                'dashboardLabel' => $dashboardLabel,
                'isModuleOnly' => $user?->isModuleOnly() ?? false,
            ])
            ->header('Vary', 'Accept')
            ->header('Link', $linkHeader);
    }

    /**
     * Build a clean Markdown representation of the public unit profile for AI agents.
     *
     * @param  array<string, mixed>  $unitOverview
     * @param  Collection<int, LearningModule>  $modules
     */
    private function buildMarkdownProfile(array $unitOverview, Collection $modules): string
    {
        $lines = [
            '# '.$unitOverview['official_name'],
            '',
            '> '.$unitOverview['role_summary'],
            '',
            '- **Komando Induk**: '.$unitOverview['parent_command'],
            '- **Lokasi Mako**: '.$unitOverview['location'],
            '- **Motto**: '.$unitOverview['motto'].' ('.$unitOverview['emblem_motto'].')',
            '- **Komandan Satuan**: '.$unitOverview['commander']['name'].' ('.$unitOverview['commander']['title'].')',
            '',
            '## Visi & Misi',
            '- **Visi**: '.$unitOverview['visi'],
            '- **Misi**: '.$unitOverview['misi'],
            '',
            '## Detasemen Jajaran',
        ];

        foreach ($unitOverview['detasemen'] as $det) {
            $lines[] = '### '.$det['nama'].' ('.$det['pasal'].')';
            $lines[] = $det['ringkasan'];
        }

        $lines[] = '';
        $lines[] = '## Modul Pembelajaran Publik ('.$modules->count().' Terbaru)';
        foreach ($modules as $mod) {
            $lines[] = '- **'.$mod->title.'** ('.($mod->bidang ?? LearningModule::BIDANG_DEN_BANG).' / '.$mod->category.')';
        }

        return implode("\n", $lines)."\n";
    }
}
