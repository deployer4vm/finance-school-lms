<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\DeliveryInput;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Models\SupportTicket;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use SynApps\Modules\Commerce\Models\Order;

class DeliverySetupController extends Controller
{
    public const STATUSES = ['Backlog', 'Ready', 'In progress', 'Blocked', 'Decision needed', 'Verified locally', 'Done'];

    private const FEATURES = [
        'pilot' => ['Pilot curriculum and review', 'Kurikulum final, peserta pilot, instructor, reviewer, dan kriteria acceptance.'],
        'assessment' => ['Assessment expansion', 'Pretest, bank soal, quiz per modul, rubrik, dan aturan pembahasan hasil. Practical Assignment dan final assessment tersedia di Course Editor.'],
        'catalog' => ['Catalog and launch content', 'Profil instructor, artikel, FAQ, kontak, landing page, aset branding, dan konten SEO.'],
        'payment' => ['Payment provider', 'Provider terpilih, sandbox merchant, metode, webhook, inquiry, refund, dan format rekonsiliasi. Simpan referensi secret manager, jangan masukkan kredensial.'],
        'commerce' => ['Commercial policies', 'Harga, periode akses, isi katalog plan, renewal, voucher, refund, dan kebijakan overlap.'],
        'certificate' => ['Certificate policy', 'Template resmi, identitas issuer, wording, dan aturan sertifikat Learning Path.'],
        'institutions' => ['Institutions and seats', 'Pilot roster, seat, tenggat, dan laporan tersedia di Institutions. Siapkan template impor, undangan, kebijakan retensi, serta kebutuhan portal atau tenant khusus.'],
        'library' => ['Library and publication assets', 'PDF berlisensi, metadata buku, artikel, aturan akses dan download. Tambahkan konten melalui Resources.'],
        'live' => ['Live training', 'Jadwal, link yang dikelola host, kapasitas, prosedur attendance, dan materi. Tambahkan jadwal melalui Resources.'],
        'community' => ['Engagement and notifications', 'Kebijakan Q&A dan moderasi, bookmark, preferensi, template reminder, dan channel komunikasi.'],
        'contributor' => ['Contributor onboarding', 'Kriteria verifikasi, alur persetujuan, dan peran editorial yang boleh diajukan.'],
        'growth' => ['Gamification', 'Daily Quizzes dan Achievements sudah tersedia. Siapkan kalender soal, review konten, aturan XP/badge final, dan kebijakan leaderboard bila diaktifkan.'],
        'wallet' => ['Learning wallet', 'Keputusan fitur opsional, definisi coin, reward, top-up dan reversal.'],
        'sponsorship' => ['Sponsorship and donations', 'Sponsorship sudah menangani alokasi akses dan laporan agregat. Siapkan kriteria penerima, perjanjian sponsor, privasi donor, dan keputusan provider serta receipt untuk donasi uang.'],
        'operations' => ['Production operations', 'Host, email, queue, backup/restore, monitoring, rencana migration, dan smoke test staging.'],
    ];

    public function __construct(private CourseEditorialAccess $access) {}

    public function index(Request $request): View
    {
        $actor = $this->access->actor($request, 'academy.operations.read');
        $canEdit = $actor->can('academy.operations.update');
        $features = self::FEATURES;
        $inputs = DeliveryInput::all()->keyBy('feature');

        return view('academy::backend.delivery', compact('canEdit', 'features', 'inputs'));
    }

    public function save(Request $request, string $feature): RedirectResponse
    {
        $actor = $this->access->actor($request, 'academy.operations.update');
        abort_unless(array_key_exists($feature, self::FEATURES), 404);
        $data = $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)],
            'owner' => ['nullable', 'string', 'max:120'],
            'reference' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ]);

        $timestamp = now();
        DB::table('academy_delivery_inputs')->upsert([
            ['feature' => $feature, 'updated_by' => $actor->id, 'created_at' => $timestamp, 'updated_at' => $timestamp,
                'status' => $data['status'], 'owner' => $data['owner'] ?? null,
                'reference' => $data['reference'] ?? null, 'notes' => $data['notes'] ?? null],
        ], ['feature'], ['status', 'owner', 'reference', 'notes', 'updated_by', 'updated_at']);

        return redirect()->to(route('backend.academy.delivery.index').'#'.$feature)->with('success', 'Delivery setup saved.');
    }

    public function report(Request $request): View
    {
        $this->access->actor($request, 'academy.operations.read');
        $metrics = $this->metrics();

        return view('academy::backend.operational-report', compact('metrics'));
    }

    public function export(Request $request): StreamedResponse
    {
        $this->access->actor($request, 'academy.operations.read');
        $metrics = $this->metrics();

        return response()->streamDownload(function () use ($metrics): void {
            $file = fopen('php://output', 'wb');
            fputcsv($file, ['Metric', 'Count'], escape: '');
            foreach ($metrics as $label => $value) {
                fputcsv($file, [$label, $value], escape: '');
            }
            fclose($file);
        }, 'finance-school-summary.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function metrics(): array
    {
        return [
            'Published courses' => Course::query()->inCatalog()->count(),
            'Learning enrollments' => Enrollment::whereIn('status', ['active', 'in_progress', 'completed'])->count(),
            'Completed enrollments' => Enrollment::where('status', 'completed')->count(),
            'Pending orders' => Order::where('status', 'pending')->count(),
            'Confirmed orders' => Order::where('status', 'paid')->count(),
            'Refunded orders' => Order::where('status', 'refunded')->count(),
            'Open support requests' => SupportTicket::whereIn('status', ['open', 'in_progress'])->count(),
        ];
    }
}
