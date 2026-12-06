<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Event;
use App\Models\Paper;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Speaker;
use App\Models\User;
use App\Services\ExcelExportService;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function index(): InertiaResponse
    {
        $stats = [
            'events_count' => Event::count(),
            'participants_count' => User::where('role', 'participant')->count(),
            'speakers_count' => Speaker::count(),
            'registrations_count' => Registration::count(),
            'pending_registrations' => Registration::where('registration_status', 'pending')->count(),
            'pending_payments' => Payment::where('payment_status', 'pending_verification')->count(),
            'papers_count' => Paper::count(),
            'certificates_count' => Certificate::count(),
        ];

        $eventReports = Event::with('category')
            ->withCount([
                'registrations',
                'registrations as approved_count' => fn ($q) => $q->where('registration_status', 'approved'),
                'registrations as attended_count' => fn ($q) => $q->where('attendance_status', 'attended'),
            ])
            ->orderByDesc('start_date')
            ->paginate(10);

        return Inertia::render('Admin/Dashboard', compact('stats', 'eventReports'));
    }

    public function exportAllParticipants(ExcelExportService $excelExportService): StreamedResponse
    {
        $registrations = Registration::with([
            'event:id,title,slug',
            'user:id,name,nim_nip,email,phone,institution',
            'payment:id,registration_id,payment_status',
            'certificate:id,registration_id,certificate_number',
        ])
            ->latest('registered_at')
            ->lazy(500);

        return $excelExportService->exportParticipants($registrations);
    }

    public function exportEventParticipants(Event $event, ExcelExportService $excelExportService): StreamedResponse
    {
        $registrations = $event->registrations()
            ->with([
                'event:id,title,slug',
                'user:id,name,nim_nip,email,phone,institution',
                'payment:id,registration_id,payment_status',
                'certificate:id,registration_id,certificate_number',
            ])
            ->latest('registered_at')
            ->lazy(500);

        return $excelExportService->exportParticipants($registrations, $event);
    }
}
