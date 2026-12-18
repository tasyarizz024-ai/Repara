<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandRequest;
use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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

    public function export(Request $request): JsonResponse|Response
    {
        $validated = $request->validate([
            'format' => ['sometimes', 'in:csv,json'],
        ]);
        $brands = Brand::query()
            ->select(['id', 'name', 'slug', 'created_at'])
            ->orderBy('id')
            ->get();

        if (($validated['format'] ?? 'csv') === 'json') {
            return response()->json(['data' => $brands])
                ->header('Content-Disposition', 'attachment; filename="brands.json"');
        }

        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, ['id', 'name', 'slug', 'created_at']);
        foreach ($brands as $brand) {
            fputcsv($stream, [
                $brand->id,
                $this->csvSafe((string) $brand->name),
                $this->csvSafe((string) $brand->slug),
                $brand->created_at,
            ]);
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="brands.csv"',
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

    private function csvSafe(string $value): string
    {
        return preg_match('/^[\t\r ]*[=+\-@]/', $value) === 1 ? "'".$value : $value;
    }
}
