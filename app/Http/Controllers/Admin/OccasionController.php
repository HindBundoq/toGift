<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Occasion;
use App\Services\HomeOccasions;
use App\Support\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// Admins manage public occasions; the six personal types are fixed for the MVP.
class OccasionController extends Controller
{
    public function index(Request $request, HomeOccasions $homeOccasions): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:visible,hidden'],
            'attention' => ['nullable', 'in:upcoming,no_gifts'],
            'sort' => ['nullable', 'in:upcoming,name'],
        ]);
        $public = Occasion::public()->withCount(['products' => fn ($query) => $query->available()])->orderBy('name')->get();
        $occasions = $public->filter(function ($occasion) use ($filters) {
            $search = $filters['q'] ?? '';
            $status = $filters['status'] ?? 'visible';
            $attention = $filters['attention'] ?? '';

            return ($search === '' || Str::contains(Str::lower($occasion->name.' '.__($occasion->name)), Str::lower($search)))
                && ($status === '' || $occasion->is_active === ($status === 'visible'))
                && ($attention !== 'upcoming' || $occasion->nextDate()?->betweenIncluded(today(), today()->addDays(30)))
                && ($attention !== 'no_gifts' || ($occasion->is_active && $occasion->products_count === 0 && $occasion->nextDate()?->betweenIncluded(today(), today()->addDays(30))));
        });
        if (($filters['sort'] ?? 'upcoming') === 'upcoming') {
            $occasions = $occasions->sortBy(fn ($occasion) => $occasion->nextDate()?->format('Y-m-d') ?? '9999-12-31');
        }

        return view('pages.admin.occasions.index', [
            'occasions' => $occasions,
            'promotion' => $homeOccasions->promotion(),
            'total' => $public->where('is_active', true)->count(),
            'nextOccasion' => $public->where('is_active', true)->filter(fn ($o) => $o->nextDate())->sortBy(fn ($o) => $o->nextDate()->timestamp)->first(),
            'no_gifts' => $public->where('is_active', true)->where('products_count', 0)->filter(fn ($occasion) => $occasion->nextDate()?->betweenIncluded(today(), today()->addDays(30)))->count(),
            'visible' => $public->where('is_active', true)->count(),
            'upcoming' => $public->where('is_active', true)->filter(fn ($occasion) => $occasion->nextDate()?->betweenIncluded(today(), today()->addDays(30)))->count(),
        ]);
    }

    public function create(): View
    {
        return view('pages.admin.occasions.form', ['occasion' => new Occasion(['is_active' => true, 'is_recurring' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->save($request, new Occasion);

        return redirect()->route('admin.occasions.index')->with('success', __('admin_occasions.added'));
    }

    public function edit(Occasion $occasion): View
    {
        abort_if($occasion->is_personal, 403, 'Personal occasion types are fixed.');

        return view('pages.admin.occasions.form', ['occasion' => $occasion]);
    }

    public function update(Request $request, Occasion $occasion): RedirectResponse
    {
        abort_if($occasion->is_personal, 403, 'Personal occasion types are fixed.');

        $this->save($request, $occasion);

        return redirect()->route('admin.occasions.index')->with('success', __('admin_occasions.saved'));
    }

    public function visibility(Request $request, Occasion $occasion): RedirectResponse
    {
        abort_if($occasion->is_personal, 403);
        $request->validate(['is_active' => ['required', 'boolean']]);
        $occasion->update(['is_active' => $request->boolean('is_active')]);

        return back()->with('success', __('admin_occasions.saved'));
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'occasion';
        $slug = $base;
        $suffix = 2;
        while (Occasion::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }
        return $slug;
    }

    private function save(Request $request, Occasion $occasion): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('occasions')->ignore($occasion->id)],
            'date' => ['required', 'date'],
            'is_recurring' => ['required', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $occasion->fill([
            'name' => $data['name'],
            'slug' => $occasion->exists ? $occasion->slug : $this->uniqueSlug($data['name']),
            'date' => $data['date'],
            'is_personal' => false,
            'is_recurring' => $request->boolean('is_recurring'),
            'is_active' => $occasion->exists ? $occasion->is_active : true,
        ]);
        $occasion->image_path = ImageStore::replace($request->file('image'), $occasion->image_path, 'occasions');
        $occasion->save();
    }
}
