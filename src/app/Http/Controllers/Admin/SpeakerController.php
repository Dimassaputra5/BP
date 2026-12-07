<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Speaker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class SpeakerController extends Controller
{
    public function index(): InertiaResponse
    {
        $speakers = Speaker::withCount('schedules')->orderBy('name')->paginate(10);

        return Inertia::render('Admin/Speakers/Index', compact('speakers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'institution' => ['required', 'string', 'max:255'],
            'position' => ['required', 'string', 'max:255'],
            'short_bio' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $photoUrl = $request->hasFile('photo')
            ? $request->file('photo')->store('speakers', 'public')
            : null;

        Speaker::create([
            'name' => $validated['name'],
            'institution' => $validated['institution'],
            'position' => $validated['position'],
            'short_bio' => $validated['short_bio'] ?? null,
            'photo_url' => $photoUrl,
        ]);

        return back()->with('success', __('Data narasumber berhasil ditambahkan.'));
    }

    public function update(Request $request, Speaker $speaker): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'institution' => ['required', 'string', 'max:255'],
            'position' => ['required', 'string', 'max:255'],
            'short_bio' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $oldPhoto = $speaker->photo_url;

        if ($request->hasFile('photo')) {
            $speaker->photo_url = $request->file('photo')->store('speakers', 'public');
        }

        $speaker->fill([
            'name' => $validated['name'],
            'institution' => $validated['institution'],
            'position' => $validated['position'],
            'short_bio' => $validated['short_bio'] ?? null,
        ])->save();

        if ($oldPhoto && $oldPhoto !== $speaker->photo_url) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return back()->with('success', __('Data narasumber berhasil diperbarui.'));
    }

    public function destroy(Speaker $speaker): RedirectResponse
    {
        $photoUrl = $speaker->photo_url;
        $speaker->delete();

        if ($photoUrl) {
            Storage::disk('public')->delete($photoUrl);
        }

        return back()->with('success', __('Data narasumber berhasil dihapus.'));
    }
}
