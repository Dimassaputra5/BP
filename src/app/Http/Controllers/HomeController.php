<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Certificate;
use App\Models\Event;
use App\Models\Speaker;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class HomeController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $query = Event::query()
            ->with(['category', 'schedules.speaker'])
            ->withCount(['registrations' => fn ($q) => $q->where('registration_status', '!=', 'rejected')])
            ->whereIn('status', ['published', 'ongoing', 'completed']);

        if ($search = $request->string('q')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('theme', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->integer('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($speakerId = $request->integer('speaker_id')) {
            $query->whereHas('schedules', fn ($q) => $q->where('speaker_id', $speakerId));
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('start_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('start_date', '<=', $dateTo);
        }

        $events = $query->orderByDesc('start_date')->paginate(6)->withQueryString();
        if (! auth()->user()?->isAdmin()) {
            $events->getCollection()->each->makeHidden(['meeting_url']);
        }
        $categories = Category::orderBy('name_id')->get();
        $speakers = Speaker::orderBy('name')->get();

        return Inertia::render('Public/Home', [
            'events' => $events,
            'categories' => $categories,
            'speakers' => $speakers,
            'filters' => $request->only(['q', 'category_id', 'speaker_id', 'date_from', 'date_to']),
        ]);
    }

    public function show(Event $event): InertiaResponse
    {
        abort_unless(
            in_array($event->status, ['published', 'ongoing', 'completed'], true) || auth()->user()?->isAdmin(),
            404
        );

        $event->load([
            'category',
            'creator:id,name',
            'schedules.speaker',
            'committees',
            'reviews.user:id,name',
        ])->loadCount([
            'registrations' => fn ($q) => $q->where('registration_status', '!=', 'rejected'),
        ])->loadAvg('reviews', 'rating');

        $event->setAttribute('average_rating', round((float) $event->reviews_avg_rating, 1));

        $userRegistration = null;
        if (auth()->check()) {
            $userRegistration = $event->registrations()
                ->with(['payment', 'paper', 'certificate'])
                ->where('user_id', auth()->id())
                ->first();
        }

        if (! auth()->user()?->isAdmin() && $userRegistration?->registration_status !== 'approved') {
            $event->makeHidden(['meeting_url']);
        }

        return Inertia::render('Public/EventDetail', [
            'event' => $event,
            'userRegistration' => $userRegistration,
        ]);
    }

    public function verifyCertificate(string $token): InertiaResponse
    {
        $certificate = Certificate::with([
            'registration.user:id,name,nim_nip,institution',
            'registration.event:id,category_id,title,slug,start_date,location',
            'registration.event.category',
        ])
            ->where('verification_token', $token)
            ->first();

        return Inertia::render('Public/VerifyCertificate', [
            'certificate' => $certificate,
            'token' => $token,
        ]);
    }
}
