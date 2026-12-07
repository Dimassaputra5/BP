<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Event;
use App\Models\EventCommittee;
use App\Models\EventSchedule;
use App\Models\Speaker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class EventController extends Controller
{
    public function index(): InertiaResponse
    {
        $events = Event::with('category')
            ->withCount('registrations')
            ->latest('start_date')
            ->paginate(10);

        return Inertia::render('Admin/Events/Index', compact('events'));
    }

    public function create(): InertiaResponse
    {
        $categories = Category::orderBy('name_id')->get();

        return Inertia::render('Admin/Events/Form', ['event' => null, 'categories' => $categories]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateEvent($request);

        $bannerUrl = $request->hasFile('banner')
            ? $request->file('banner')->store('banners', 'public')
            : null;

        $event = Event::create([
            ...$validated,
            'created_by' => auth()->id(),
            'slug' => Str::slug($validated['title']).'-'.Str::lower(Str::random(5)),
            'is_online' => $request->boolean('is_online'),
            'banner_url' => $bannerUrl,
        ]);

        return redirect()->route('admin.events.manage', $event)
            ->with('success', __('Kegiatan berhasil dibuat. Silakan atur jadwal rundown & panitia.'));
    }

    public function edit(Event $event): InertiaResponse
    {
        $categories = Category::orderBy('name_id')->get();

        return Inertia::render('Admin/Events/Form', compact('event', 'categories'));
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $validated = $this->validateEvent($request);
        $oldBanner = $event->banner_url;

        if ($request->hasFile('banner')) {
            $event->banner_url = $request->file('banner')->store('banners', 'public');
        }

        $event->fill([
            ...$validated,
            'is_online' => $request->boolean('is_online'),
        ])->save();

        if ($oldBanner && $oldBanner !== $event->banner_url) {
            Storage::disk('public')->delete($oldBanner);
        }

        return redirect()->route('admin.events.index')
            ->with('success', __('Data kegiatan berhasil diperbarui.'));
    }

    public function destroy(Event $event): RedirectResponse
    {
        $event->loadMissing(['registrations.payment', 'registrations.paper']);
        $bannerUrl = $event->banner_url;
        $localFiles = [];

        foreach ($event->registrations as $registration) {
            if ($registration->payment?->proof_file_url) {
                $localFiles[] = $registration->payment->proof_file_url;
            }
            if ($registration->paper?->file_url) {
                $localFiles[] = $registration->paper->file_url;
            }
        }

        $event->delete();

        if ($bannerUrl) {
            Storage::disk('public')->delete($bannerUrl);
        }
        if ($localFiles !== []) {
            Storage::disk('local')->delete($localFiles);
        }

        return redirect()->route('admin.events.index')
            ->with('success', __('Kegiatan berhasil dihapus.'));
    }

    public function manage(Event $event): InertiaResponse
    {
        $event->load(['schedules.speaker', 'committees', 'category']);
        $speakers = Speaker::orderBy('name')->get();

        return Inertia::render('Admin/Events/Manage', compact('event', 'speakers'));
    }

    public function storeSchedule(Request $request, Event $event): RedirectResponse
    {
        $validated = $request->validate([
            'speaker_id' => ['nullable', 'exists:speakers,id'],
            'session_title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'start_time' => ['required', 'date'],
            'end_time' => ['required', 'date', 'after:start_time'],
            'moderator_name' => ['nullable', 'string', 'max:255'],
            'room_or_link' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:1'],
        ]);

        $event->schedules()->create([
            ...$validated,
            'sort_order' => $validated['sort_order'] ?? ($event->schedules()->count() + 1),
        ]);

        return back()->with('success', __('Sesi jadwal/rundown berhasil ditambahkan.'));
    }

    public function destroySchedule(EventSchedule $schedule): RedirectResponse
    {
        $schedule->delete();

        return back()->with('success', __('Sesi jadwal berhasil dihapus.'));
    }

    public function storeCommittee(Request $request, Event $event): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'committee_role' => ['required', 'in:chair,moderator,committee'],
            'institution' => ['nullable', 'string', 'max:255'],
        ]);

        $event->committees()->create($validated);

        return back()->with('success', __('Data panitia/moderator berhasil ditambahkan.'));
    }

    public function destroyCommittee(EventCommittee $committee): RedirectResponse
    {
        $committee->delete();

        return back()->with('success', __('Data panitia/moderator berhasil dihapus.'));
    }

    private function validateEvent(Request $request): array
    {
        return $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'theme' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'event_type' => ['required', 'in:seminar,workshop,webinar,conference'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'location' => ['required', 'string', 'max:255'],
            'meeting_url' => ['nullable', 'url', 'max:255'],
            'registration_fee' => ['required', 'numeric', 'min:0'],
            'quota' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'in:draft,published,ongoing,completed,cancelled'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
    }
}
