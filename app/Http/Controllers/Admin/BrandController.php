<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandRequest;
use App\Models\Brand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $brands = Brand::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('slug', 'like', '%'.$search.'%');
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.brands.index', [
            'brands' => $brands,
            'search' => $search,
        ]);
    }

    public function store(BrandRequest $request): RedirectResponse
    {
        $name = $request->string('name')->trim()->toString();
        $slug = $request->string('slug')->trim()->toString() ?: Str::slug($name);

        Brand::query()->create(['name' => $name, 'slug' => $slug]);

        return redirect()->route('admin.brands.index')->with('status', "Merek {$name} berhasil ditambahkan.");
    }

    public function update(BrandRequest $request, Brand $brand): RedirectResponse
    {
        $name = $request->string('name')->trim()->toString();
        $slug = $request->string('slug')->trim()->toString() ?: Str::slug($name);

        $brand->update(['name' => $name, 'slug' => $slug]);

        return redirect()->route('admin.brands.index')->with('status', "Merek {$name} berhasil diperbarui.");
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        $brandName = $brand->name;
        $brand->delete();

        return redirect()->route('admin.brands.index')->with('status', "Merek {$brandName} berhasil dihapus.");
    }

    public function restore(int $id): RedirectResponse
    {
        $brand = Brand::withTrashed()->findOrFail($id);
        $brand->restore();

        return redirect()->route('admin.brands.index')->with('status', "Merek {$brand->name} berhasil dipulihkan.");
    }
}
