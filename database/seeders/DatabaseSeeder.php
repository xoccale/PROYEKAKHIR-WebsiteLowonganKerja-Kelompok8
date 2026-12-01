<?php

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Enums\CompanyVerificationStatus;
use App\Enums\EmploymentType;
use App\Enums\JobListingStatus;
use App\Enums\UserRole;
use App\Enums\WorkSystem;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\Company;
use App\Models\JobCategory;
use App\Models\JobListing;
use App\Models\User;
use App\Services\FileStorageService;
use App\Services\UserRoleSynchronizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Model::unguarded(function (): void {
            $this->seedPloyeeHub();
        });
    }

    private function seedPloyeeHub(): void
    {
        $this->seedAccessControl();

        $demoPassword = (string) env('DEMO_PASSWORD', '');
        if ($demoPassword === '') {
            $demoPassword = Str::random(40);
        }

        $adminPassword = (string) env('ADMIN_PASSWORD', '');
        $admin = User::firstOrCreate(
            ['email' => 'admin@ployeehub.test'],
            ['name' => 'Administrator PloyeeHub', 'password' => $adminPassword !== '' ? $adminPassword : $demoPassword, 'phone' => '081200000001', 'role' => UserRole::Admin, 'is_active' => true],
        );
        if ($admin->role !== UserRole::Admin) {
            $admin->role = UserRole::Admin;
            $admin->save();
        }
        app(UserRoleSynchronizer::class)->sync($admin, UserRole::Admin);
        // Password admin hanya diganti bila ADMIN_PASSWORD diisi secara eksplisit di .env.
        if ($adminPassword !== '' && ! Hash::check($adminPassword, $admin->password)) {
            $admin->password = $adminPassword;
            $admin->save();
        }

        $companyData = [
            ['PT Nusantara Digital Finansial', 'Teknologi Finansial', 'Jakarta', CompanyVerificationStatus::Verified],
            ['PT Kirim Cepat Logistik', 'Logistik', 'Bandung', CompanyVerificationStatus::Pending],
            ['PT Reka Cipta Kreatif', 'Desain dan Kreatif', 'Yogyakarta', CompanyVerificationStatus::Verified],
            ['PT Sehat Bersama Teknologi', 'Layanan Kesehatan', 'Surabaya', CompanyVerificationStatus::Verified],
            ['PT Pangan Tumbuh Makmur', 'Makanan dan Minuman', 'Semarang', CompanyVerificationStatus::Rejected],
            ['PT Arunika Data Solusi', 'Teknologi Informasi', 'Jakarta', CompanyVerificationStatus::Pending],
            ['PT Sumber Daya Lestari', 'Energi dan Lingkungan', 'Bogor', CompanyVerificationStatus::Rejected],
            ['PT Lintas Niaga Nusantara', 'Perdagangan', 'Medan', CompanyVerificationStatus::Pending],
            ['PT Cakrawala Edukasi Digital', 'Pendidikan', 'Malang', CompanyVerificationStatus::Verified],
            ['PT Inovasi Ritel Mandiri', 'Ritel', 'Denpasar', CompanyVerificationStatus::Verified],
        ];

        $companies = [];
        foreach ($companyData as $index => [$name, $industry, $location, $verificationStatus]) {
            $email = match ($index) {
                0 => 'demo.recruiter.verified@ployeehub.test',
                1 => 'demo.recruiter.pending@ployeehub.test',
                default => sprintf('recruiter.company.%02d@ployeehub.test', $index + 1),
            };

            $recruiter = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => 'Recruiter '.$name,
                    'password' => $demoPassword,
                    'phone' => sprintf('0812%08d', $index + 10),
                    'role' => UserRole::Recruiter,
                    'is_active' => true,
                ],
            );
            if ($recruiter->role !== UserRole::Recruiter) {
                $recruiter->role = UserRole::Recruiter;
                $recruiter->save();
            }
            app(UserRoleSynchronizer::class)->sync($recruiter, UserRole::Recruiter);

            $slug = Str::slug($name);
            $companies[] = Company::firstOrCreate(
                ['slug' => $slug],
                [
                    'user_id' => $recruiter->id,
                    'name' => $name,
                    'description' => $name.' membangun layanan yang bermanfaat bagi masyarakat Indonesia.',
                    'industry' => $industry,
                    'location' => $location,
                    'address' => $location.', Indonesia',
                    'website' => 'https://'.Str::slug($name).'.example.test',
                    'employee_range' => ['11-50', '51-200', '201-500'][$index % 3],
                    'founded_year' => 2010 + ($index % 12),
                    'verification_status' => $verificationStatus,
                    'verified_at' => $verificationStatus === CompanyVerificationStatus::Verified ? now()->subDays($index + 1) : null,
                    'nib_number' => sprintf('NIB-%08d', $index + 1000),
                    'npwp_number' => sprintf('NPWP-%08d', $index + 2000),
                    'nib_path' => null,
                ],
            );
        }

        $categoriesData = [
            ['Teknologi Informasi', 'devices', 'Peluang kerja di bidang perangkat lunak, data, dan infrastruktur digital.'],
            ['Desain & Kreatif', 'palette', 'Pekerjaan untuk para perancang, kreator, dan komunikator visual.'],
            ['Pemasaran', 'campaign', 'Peran pemasaran digital, merek, komunikasi, dan pertumbuhan.'],
            ['Keuangan & Perbankan', 'account_balance', 'Karier pada layanan keuangan, perbankan, dan akuntansi.'],
            ['Administrasi & HR', 'groups', 'Pekerjaan operasional kantor dan pengelolaan sumber daya manusia.'],
            ['Logistik & Rantai Pasok', 'local_shipping', 'Peluang di bidang distribusi, pergudangan, dan rantai pasok.'],
            ['Layanan Kesehatan', 'medical_services', 'Pekerjaan klinis dan operasional layanan kesehatan.'],
            ['Makanan & Minuman', 'restaurant', 'Karier pada produksi makanan, restoran, dan layanan kuliner.'],
        ];

        $categories = [];
        foreach ($categoriesData as [$name, $icon, $description]) {
            $categories[] = JobCategory::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'icon' => $icon, 'description' => $description],
            );
        }

        $seekers = [];
        foreach ([
            ['Nadia Pratama', 'demo.seeker.01@ployeehub.test', 'UI/UX Designer', 'Figma, UI Design, Research'],
            ['Rizky Mahendra', 'demo.seeker.02@ployeehub.test', 'Backend Developer', 'PHP, Laravel, PostgreSQL'],
            ['Intan Permata', 'demo.seeker.03@ployeehub.test', 'Digital Marketing Specialist', 'SEO, Content, Analytics'],
        ] as [$name, $email, $headline, $skills]) {
            $seeker = User::firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => $demoPassword, 'phone' => '08130000000'.(count($seekers) + 1), 'role' => UserRole::Seeker, 'is_active' => true],
            );
            app(UserRoleSynchronizer::class)->sync($seeker, UserRole::Seeker);
            ApplicantProfile::firstOrCreate(
                ['user_id' => $seeker->id],
                [
                    'headline' => $headline,
                    'bio' => 'Profesional yang antusias untuk mengembangkan karier dan menghasilkan karya berdampak.',
                    'location' => ['Jakarta', 'Bandung', 'Surabaya'][count($seekers)],
                    'skills' => $skills,
                    'education' => 'S1',
                    'experience' => 'Pengalaman proyek profesional dan kolaborasi lintas tim.',
                    'portfolio_url' => null,
                ],
            );
            $seekers[] = $seeker;
        }

        $jobData = [
            ['Backend Developer', 'Jakarta', WorkSystem::Hybrid, EmploymentType::FullTime, 12_000_000, 20_000_000],
            ['Product Analyst', 'Bandung', WorkSystem::Wfo, EmploymentType::FullTime, 9_000_000, 15_000_000],
            ['UI/UX Designer', 'Yogyakarta', WorkSystem::Wfh, EmploymentType::Contract, 8_000_000, 14_000_000],
            ['Customer Success Associate', 'Surabaya', WorkSystem::Hybrid, EmploymentType::FullTime, 7_000_000, 11_000_000],
            ['Digital Marketing Specialist', 'Jakarta', WorkSystem::Wfo, EmploymentType::FullTime, 8_000_000, 14_000_000],
            ['Finance Operations Officer', 'Semarang', WorkSystem::Wfo, EmploymentType::FullTime, 7_500_000, 12_000_000],
            ['People and Culture Associate', 'Jakarta', WorkSystem::Hybrid, EmploymentType::FullTime, 8_000_000, 13_000_000],
            ['Supply Chain Planner', 'Medan', WorkSystem::Wfo, EmploymentType::Contract, 9_000_000, 15_000_000],
            ['Data Engineer', 'Jakarta', WorkSystem::Wfh, EmploymentType::FullTime, 15_000_000, 25_000_000],
            ['Mobile Application Developer', 'Denpasar', WorkSystem::Hybrid, EmploymentType::FullTime, 12_000_000, 21_000_000],
            ['Graphic Designer', 'Bandung', WorkSystem::Hybrid, EmploymentType::Internship, 4_000_000, 6_000_000],
            ['QA Engineer', 'Jakarta', WorkSystem::Wfo, EmploymentType::FullTime, 10_000_000, 17_000_000],
            ['Content Strategist', 'Yogyakarta', WorkSystem::Wfh, EmploymentType::Freelance, 6_000_000, 10_000_000],
            ['Accountant', 'Surabaya', WorkSystem::Wfo, EmploymentType::FullTime, 8_000_000, 14_000_000],
            ['Recruitment Specialist', 'Semarang', WorkSystem::Hybrid, EmploymentType::FullTime, 8_000_000, 13_000_000],
            ['Warehouse Supervisor', 'Medan', WorkSystem::Wfo, EmploymentType::Contract, 7_000_000, 12_000_000],
            ['Nutrition Program Coordinator', 'Bogor', WorkSystem::Wfo, EmploymentType::FullTime, 9_000_000, 15_000_000],
            ['Restaurant Operations Lead', 'Denpasar', WorkSystem::Wfo, EmploymentType::FullTime, 8_000_000, 14_000_000],
            ['Frontend Developer', 'Jakarta', WorkSystem::Hybrid, EmploymentType::FullTime, 11_000_000, 19_000_000],
            ['Business Development Associate', 'Bandung', WorkSystem::Hybrid, EmploymentType::PartTime, 6_000_000, 10_000_000],
        ];

        $companyUse = array_fill(0, count($companies), 0);
        $activeListings = [];
        foreach ($jobData as $index => [$title, $location, $workSystem, $employmentType, $salaryMin, $salaryMax]) {
            $companyIndex = intdiv($index, 2);
            $company = $companies[$companyIndex];
            $companyUse[$companyIndex]++;
            $isVerified = $company->verification_status === CompanyVerificationStatus::Verified;

            if ($isVerified && $companyUse[$companyIndex] === 1) {
                $status = JobListingStatus::Active;
            } elseif ($index % 4 === 0) {
                $status = JobListingStatus::Closed;
            } else {
                $status = JobListingStatus::Draft;
            }

            $slug = Str::slug($title.'-'.$company->slug);
            $listing = JobListing::firstOrCreate(
                ['slug' => $slug],
                [
                    'company_id' => $company->id,
                    'job_category_id' => $categories[$index % count($categories)]->id,
                    'title' => $title,
                    'location' => $location,
                    'work_system' => $workSystem,
                    'employment_type' => $employmentType,
                    'quota' => ($index % 4) + 1,
                    'salary_min' => $salaryMin,
                    'salary_max' => $salaryMax,
                    'show_salary' => $index % 5 !== 4,
                    'description' => 'Bergabunglah bersama '.$company->name.' untuk mengembangkan layanan yang bermanfaat bagi pelanggan.',
                    'responsibilities' => 'Berkolaborasi dengan tim dan menyelesaikan pekerjaan sesuai prioritas.',
                    'qualifications' => 'Memiliki komunikasi yang baik dan pengalaman relevan.',
                    'benefits' => 'Kompensasi kompetitif, dukungan pengembangan, dan lingkungan kerja kolaboratif.',
                    'deadline' => $status === JobListingStatus::Closed ? now()->subDays(2)->toDateString() : now()->addDays(30 + $index)->toDateString(),
                    'status' => $status,
                    'is_featured' => $index % 5 === 0,
                    'published_at' => $status === JobListingStatus::Active ? now()->subDays($index + 1) : null,
                ],
            );

            if ($listing->status === JobListingStatus::Active) {
                $activeListings[] = $listing;
            }

        }

        $statuses = [
            ApplicationStatus::Pending,
            ApplicationStatus::Reviewed,
            ApplicationStatus::Interview,
            ApplicationStatus::Accepted,
            ApplicationStatus::Rejected,
        ];
        $historySequences = [
            ApplicationStatus::Pending->value => [ApplicationStatus::Pending],
            ApplicationStatus::Reviewed->value => [ApplicationStatus::Pending, ApplicationStatus::Reviewed],
            ApplicationStatus::Interview->value => [ApplicationStatus::Pending, ApplicationStatus::Reviewed, ApplicationStatus::Interview],
            ApplicationStatus::Accepted->value => [ApplicationStatus::Pending, ApplicationStatus::Reviewed, ApplicationStatus::Interview, ApplicationStatus::Accepted],
            ApplicationStatus::Rejected->value => [ApplicationStatus::Pending, ApplicationStatus::Reviewed, ApplicationStatus::Rejected],
        ];
        $demoPdf = $this->demoPdf();
        $fileStorage = app(FileStorageService::class);

        foreach (range(0, 14) as $index) {
            $listing = $activeListings[intdiv($index, count($seekers))];
            $seeker = $seekers[$index % count($seekers)];
            $status = $statuses[$index % count($statuses)];
            $appliedAt = now()->subDays(($index % 10) + 3)->startOfHour();
            $cvPath = sprintf('private/demo/cv-%02d.pdf', $index + 1);
            if (! $fileStorage->privateExists($cvPath)) {
                $fileStorage->putPrivate($cvPath, $demoPdf);
            }

            $application = Application::firstOrCreate(
                ['job_listing_id' => $listing->id, 'user_id' => $seeker->id],
                [
                    'cv_path' => $cvPath,
                    'document_path' => null,
                    'portfolio_url' => null,
                    'cover_letter' => 'Saya tertarik bergabung dan siap berkontribusi bersama tim.',
                    'contact_email' => $seeker->email,
                    'contact_phone' => $seeker->phone,
                    'status' => $status,
                    'created_at' => $appliedAt,
                    'updated_at' => $appliedAt,
                ],
            );
            if (
                str_starts_with($application->cv_path, 'private/demo/')
                && ! $fileStorage->privateExists($application->cv_path)
            ) {
                $application->cv_path = $cvPath;
                $application->save();
            }

            foreach ($historySequences[$status->value] as $step => $historyStatus) {
                $changedAt = $application->created_at->copy()->addDays($step);
                ApplicationStatusHistory::firstOrCreate(
                    [
                        'application_id' => $application->id,
                        'status' => $historyStatus,
                        'created_at' => $changedAt,
                    ],
                    [
                        'changed_by' => $step === 0 ? null : Company::query()->whereKey($listing->company_id)->value('user_id'),
                    ],
                );
            }
        }
    }

    private function seedAccessControl(): void
    {
        $permissions = collect([
            'kelola pengguna',
            'kelola kategori',
            'kelola lowongan',
            'kelola lamaran',
            'verifikasi perusahaan',
        ])->mapWithKeys(fn (string $name) => [$name => Permission::findOrCreate($name, 'web')]);

        $admin = Role::findOrCreate('admin', 'web');
        $admin->syncPermissions($permissions->values());

        $recruiter = Role::findOrCreate('recruiter', 'web');
        $recruiter->syncPermissions([
            $permissions['kelola lowongan'],
            $permissions['kelola lamaran'],
        ]);

        Role::findOrCreate('job_seeker', 'web')->syncPermissions([]);
    }

    private function demoPdf(): string
    {
        $stream = 'BT /F1 18 Tf 50 740 Td (CV Demo PloyeeHub) Tj ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".count($offsets)."\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf
            .'trailer << /Size '.count($offsets)." /Root 1 0 R >>\n"
            ."startxref\n{$xrefOffset}\n%%EOF\n";
    }
}
