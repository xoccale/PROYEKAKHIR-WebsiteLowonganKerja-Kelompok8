<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\ActivityLog;
use App\Models\JobCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class AdminCategoryController extends Controller
{
    public function index(): View
    {
        $categories = JobCategory::withCount('jobListings')->latest()->paginate(15)->withQueryString();

        return view('admin.categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('admin.categories.create');
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $category = JobCategory::create($request->validated());

        ActivityLog::record(
            'create_category',
            "Membuat kategori baru: {$category->name}",
            $category,
        );

        return redirect()->route('admin.categories.index')
            ->with('status', "Kategori {$category->name} berhasil dibuat.");
    }

    public function edit(JobCategory $category): View
    {
        return view('admin.categories.edit', compact('category'));
    }

    public function update(UpdateCategoryRequest $request, JobCategory $category): RedirectResponse
    {
        $category->update($request->validated());

        ActivityLog::record(
            'update_category',
            "Memperbarui kategori: {$category->name}",
            $category,
        );

        return redirect()->route('admin.categories.index')
            ->with('status', "Kategori {$category->name} berhasil diperbarui.");
    }

    public function destroy(JobCategory $category): RedirectResponse
    {
        if ($category->jobListings()->exists()) {
            return back()->with('error', "Kategori {$category->name} tidak dapat dihapus karena masih memiliki lowongan.");
        }

        $name = $category->name;
        $categoryId = $category->id;
        $category->delete();

        ActivityLog::record(
            'delete_category',
            "Menghapus kategori: {$name} (#{$categoryId})",
        );

        return redirect()->route('admin.categories.index')
            ->with('status', "Kategori {$name} berhasil dihapus.");
    }
}
