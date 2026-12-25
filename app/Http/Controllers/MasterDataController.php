<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\MasterDataItem;
use App\Services\MasterDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    public function index(Request $request): View
    {
        $categories = MasterDataService::categoryMeta();
        $requestedTab = (string) $request->query('category', '');
        $activeTab = array_key_exists($requestedTab, $categories) ? $requestedTab : 'lokasi';

        $itemsByCategory = MasterDataItem::query()
            ->ordered()
            ->get()
            ->groupBy('category');

        return view('master-data.index', [
            'categories' => $categories,
            'itemsByCategory' => $itemsByCategory,
            'activeTab' => $activeTab,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', Rule::in(MasterDataItem::CATEGORIES)],
            'name' => ['required', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:99999'],
        ]);

        $category = $validated['category'];
        $name = trim($validated['name']);

        if ($name === '') {
            return redirect()
                ->route('master-data.index', ['category' => $category])
                ->withInput()
                ->withErrors(['name' => 'Nama itemnya jangan dikosongin ya.']);
        }

        $categoryLabel = MasterDataService::categoryMeta()[$category]['label'] ?? $category;

        $existing = MasterDataItem::query()
            ->category($category)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->first();

        if ($existing) {
            if (! $existing->is_active) {
                $existing->update([
                    'name' => $name,
                    'is_active' => true,
                    'sort_order' => $validated['sort_order'] ?? $existing->sort_order,
                ]);

                MasterDataService::clearCache($category);

                ActivityLog::record(
                    $request->user(),
                    "Mengaktifkan kembali master data {$categoryLabel}: {$existing->name}"
                );

                return redirect()
                    ->route('master-data.index', ['category' => $category])
                    ->with('success', "Sip, item '{$existing->name}' udah diaktifin lagi ya!");
            }

            return redirect()
                ->route('master-data.index', ['category' => $category])
                ->withInput()
                ->withErrors(['name' => "Item '{$existing->name}' udah ada di {$categoryLabel}, coba nama lain ya."]);
        }

        $nextOrder = $validated['sort_order']
            ?? ((int) MasterDataItem::query()->category($category)->max('sort_order') + 1);

        $item = MasterDataItem::create([
            'category' => $category,
            'name' => $name,
            'sort_order' => (int) $nextOrder,
            'is_active' => true,
        ]);

        MasterDataService::clearCache($category);

        ActivityLog::record(
            $request->user(),
            "Menambahkan master data {$categoryLabel}: {$item->name}"
        );

        return redirect()
            ->route('master-data.index', ['category' => $category])
            ->with('success', "Sip, '{$item->name}' udah ditambahin ke {$categoryLabel}!");
    }

    public function update(Request $request, MasterDataItem $item): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $name = trim($validated['name']);
        if ($name === '') {
            return redirect()
                ->route('master-data.index', ['category' => $item->category])
                ->withInput()
                ->withErrors(['name' => 'Nama itemnya jangan dikosongin ya.']);
        }

        $categoryLabel = MasterDataService::categoryMeta()[$item->category]['label'] ?? $item->category;

        $duplicate = MasterDataItem::query()
            ->category($item->category)
            ->where('id', '!=', $item->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($duplicate) {
            return redirect()
                ->route('master-data.index', ['category' => $item->category])
                ->withInput()
                ->withErrors(['name' => "Nama '{$name}' udah dipake item lain di {$categoryLabel} nih."]);
        }

        $isActive = $request->has('is_active')
            ? $request->boolean('is_active')
            : $item->is_active;

        $sortOrder = array_key_exists('sort_order', $validated) && $validated['sort_order'] !== null
            ? (int) $validated['sort_order']
            : $item->sort_order;

        $oldName = $item->name;
        $oldActive = (bool) $item->is_active;

        $item->update([
            'name' => $name,
            'sort_order' => $sortOrder,
            'is_active' => $isActive,
        ]);

        MasterDataService::clearCache($item->category);

        $statusNote = $oldActive !== $isActive
            ? ($isActive ? ' (diaktifkan)' : ' (dinonaktifkan)')
            : '';
        $renameNote = $oldName !== $item->name ? " (dari '{$oldName}')" : '';

        ActivityLog::record(
            $request->user(),
            "Memperbarui master data {$categoryLabel}: {$item->name}{$renameNote}{$statusNote}"
        );

        return redirect()
            ->route('master-data.index', ['category' => $item->category])
            ->with('success', "Sip, data '{$item->name}' udah ke-update!");
    }

    public function destroy(Request $request, MasterDataItem $item): RedirectResponse
    {
        $category = $item->category;
        $name = $item->name;
        $categoryLabel = MasterDataService::categoryMeta()[$category]['label'] ?? $category;

        $item->delete();

        MasterDataService::clearCache($category);

        ActivityLog::record(
            $request->user(),
            "Menghapus master data {$categoryLabel}: {$name}"
        );

        return redirect()
            ->route('master-data.index', ['category' => $category])
            ->with('success', "Oke, item '{$name}' udah dihapus ya.");
    }
}
