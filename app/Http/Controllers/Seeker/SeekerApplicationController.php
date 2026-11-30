<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\JobListing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class SeekerApplicationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = $user->applications()->with(['jobListing.company', 'jobListing.category', 'statusHistories']);

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->get('q')) {
            $query->whereHas('jobListing', function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhereHas('company', fn($q2) => $q2->where('name', 'like', "%{$search}%"));
            });
        }

        $sort = $request->get('sort', 'newest');
        if ($sort === 'newest') {
            $query->latest();
        } else {
            $query->oldest();
        }

        $applications = $query->paginate(10)->withQueryString();

        $stats = [
            'total'    => $user->applications()->count(),
            'pending'  => $user->applications()->where('status', 'pending')->count(),
            'reviewed' => $user->applications()->whereIn('status', ['reviewed', 'interview'])->count(),
            'accepted' => $user->applications()->where('status', 'accepted')->count(),
            'rejected' => $user->applications()->where('status', 'rejected')->count(),
        ];

        return view('seeker.applications.index', compact('applications', 'stats'));
    }

    public function show(Application $application)
    {
        Gate::authorize('view', $application);
        $application->load(['jobListing.company', 'jobListing.category', 'statusHistories']);
        return view('seeker.applications.show', compact('application'));
    }

    public function create(Request $request, JobListing $jobListing)
    {
        // Check already applied
        if ($request->user()->applications()->where('job_listing_id', $jobListing->id)->exists()) {
            return redirect()->route('seeker.jobs.show', $jobListing)
                ->with('error', 'Anda sudah melamar pada lowongan ini.');
        }

        $profile = $request->user()->applicantProfile;
        return view('seeker.applications.create', compact('jobListing', 'profile'));
    }

    public function store(Request $request, JobListing $jobListing)
    {
        // Prevent duplicate
        if ($request->user()->applications()->where('job_listing_id', $jobListing->id)->exists()) {
            return redirect()->route('seeker.jobs.show', $jobListing)
                ->with('error', 'Anda sudah melamar pada lowongan ini.');
        }

        $profileCvPath = $request->user()->applicantProfile?->cv_path;
        $hasProfileCv = $profileCvPath && Storage::disk('public')->exists($profileCvPath);

        $validated = $request->validate([
            'cover_letter'  => 'required|string|max:5000',
            'contact_email' => 'required|email|max:255',
            'contact_phone' => ['required', 'string', 'regex:/^[0-9]+$/', 'min:10', 'max:13'],
            'cv_file'       => [$hasProfileCv ? 'nullable' : 'required', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'document_file' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'portfolio_url' => 'nullable|url|max:500',
        ], [
            'contact_phone.regex' => 'Nomor telepon hanya boleh berisi angka.',
            'contact_phone.min' => 'Nomor telepon harus terdiri dari minimal 10 digit.',
            'contact_phone.max' => 'Nomor telepon maksimal 13 digit.',
        ]);

        $cvPath = null;
        $documentPath = null;

        if ($request->hasFile('cv_file')) {
            $cvPath = $request->file('cv_file')->store('applications/cv', 'local');
            if ($cvPath === false) {
                throw new RuntimeException('Unable to store the uploaded CV.');
            }
        } elseif ($hasProfileCv) {
            $stream = Storage::disk('public')->readStream($profileCvPath);
            if ($stream === false) {
                throw new RuntimeException('Unable to read the applicant profile CV.');
            }

            $cvPath = 'applications/cv/'.Str::uuid().'.'.pathinfo($profileCvPath, PATHINFO_EXTENSION);
            try {
                if (! Storage::disk('local')->put($cvPath, $stream)) {
                    throw new \RuntimeException('Unable to store the applicant profile CV.');
                }
            } finally {
                fclose($stream);
            }
        }

        if ($request->hasFile('document_file')) {
            $documentPath = $request->file('document_file')->store('applications/documents', 'local');
            if ($documentPath === false) {
                throw new RuntimeException('Unable to store the uploaded supporting document.');
            }
        }

        $application = $request->user()->applications()->create([
            'job_listing_id' => $jobListing->id,
            'cover_letter'   => $validated['cover_letter'],
            'contact_email'  => $validated['contact_email'],
            'contact_phone'  => $validated['contact_phone'],
            'cv_path'        => $cvPath,
            'document_path'  => $documentPath,
            'portfolio_url'  => array_key_exists('portfolio_url', $validated)
                ? $validated['portfolio_url']
                : $request->user()->applicantProfile?->portfolio_url,
            'status'         => 'pending',
        ]);

        // Create initial status history
        $application->statusHistories()->create([
            'status' => 'pending',
        ]);

        return redirect()->route('seeker.applications.index')
            ->with('success', 'Lamaran berhasil dikirim! Kami akan menghubungi Anda segera.');
    }
}
