@if (! $company->isVerified())
    <section class="relative overflow-hidden rounded-xl border {{ $company->isRejected() ? 'border-rose-200 bg-rose-50' : 'border-amber-200 bg-secondary-fixed' }} p-4 shadow-sm sm:p-5">
        <div class="absolute bottom-0 left-0 top-0 w-1.5 {{ $company->isRejected() ? 'bg-rose-600' : 'bg-secondary-container' }}"></div>
        <div class="flex flex-col items-start justify-between gap-4 pl-2 md:flex-row md:items-center">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $company->isRejected() ? 'bg-rose-100 text-rose-700' : 'bg-secondary-container/20 text-secondary' }}">
                    <span class="material-symbols-outlined text-[22px]">
                        {{ $company->isRejected() ? 'gpp_bad' : 'verified_user' }}
                    </span>
                </span>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-bold {{ $company->isRejected() ? 'text-rose-900' : 'text-on-secondary-fixed' }}">
                            Status Perusahaan: {{ $company->verification_status->label() }}
                        </h2>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase {{ $company->isRejected() ? 'bg-rose-200 text-rose-900' : 'bg-secondary-container text-brand-ink' }}">
                            {{ $company->isRejected() ? 'Perlu Perbaikan' : 'Dalam Tinjauan Admin' }}
                        </span>
                    </div>
                    <p class="mt-1 text-sm {{ $company->isRejected() ? 'text-rose-800' : 'text-on-secondary-fixed-variant' }}">
                        @if ($company->isRejected())
                            Verifikasi perusahaan Anda ditolak{{ $company->verification_note ? ': '.$company->verification_note : '.' }} Perbarui profil &amp; dokumen legalitas untuk mengajukan ulang verifikasi. Lowongan hanya dapat dipublikasikan setelah disetujui admin.
                        @else
                            Perusahaan Anda sedang menunggu verifikasi admin PloyeeHub. Anda dapat membuat dan menyimpan lowongan sebagai <strong>Draft</strong>, namun publikasi (<strong>Aktif</strong>) hanya tersedia setelah perusahaan terverifikasi.
                        @endif
                    </p>
                </div>
            </div>
            <a
                href="{{ route('recruiter.company.edit') }}"
                class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-xl px-4 text-sm font-bold shadow-sm transition {{ $company->isRejected() ? 'bg-rose-600 text-white hover:bg-rose-700' : 'bg-secondary-container text-brand-ink hover:bg-orange-500' }}"
            >
                <span class="material-symbols-outlined text-[18px]">upload_file</span>
                Lengkapi Profil &amp; Dokumen
            </a>
        </div>
    </section>
@endif
