<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Event;
use App\Models\Notification;
use App\Models\Paper;
use App\Models\Payment;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class RegistrationController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $query = Registration::with(['user', 'event', 'payment', 'paper', 'certificate']);

        if ($eventId = $request->integer('event_id')) {
            $query->where('event_id', $eventId);
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('registration_status', $status);
        }

        if ($search = $request->string('q')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('registration_code', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nim_nip', 'like', "%{$search}%"));
            });
        }

        $registrations = $query->latest('registered_at')->paginate(12)->withQueryString();
        $events = Event::orderBy('title')->get(['id', 'title']);

        return Inertia::render('Admin/Registrations/Index', [
            'registrations' => $registrations,
            'events' => $events,
            'filters' => $request->only(['q', 'event_id', 'status']),
        ]);
    }

    public function updateStatus(Request $request, Registration $registration): RedirectResponse
    {
        $validated = $request->validate([
            'registration_status' => ['required', 'in:pending,approved,rejected'],
            'attendance_status' => ['required', 'in:registered,attended,absent'],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $registration->update([
            'registration_status' => $validated['registration_status'],
            'attendance_status' => $validated['attendance_status'],
            'rejection_reason' => array_key_exists('rejection_reason', $validated)
                ? $validated['rejection_reason']
                : $registration->rejection_reason,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        Notification::create([
            'user_id' => $registration->user_id,
            'event_id' => $registration->event_id,
            'title' => 'Status Pendaftaran Diperbarui',
            'message' => "Status pendaftaran Anda pada \"{$registration->event->title}\" kini: ".strtoupper($validated['registration_status']).'.',
            'type' => 'registration',
        ]);

        return back()->with('success', __('Status pendaftaran dan kehadiran berhasil diperbarui.'));
    }

    public function verifyPayment(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'payment_status' => ['required', 'in:verified,rejected'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($payment, $validated) {
            $payment->update([
                'payment_status' => $validated['payment_status'],
                'notes' => $validated['notes'] ?? $payment->notes,
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);

            if ($validated['payment_status'] === 'verified') {
                $payment->registration->update([
                    'registration_status' => 'approved',
                    'verified_by' => auth()->id(),
                    'verified_at' => now(),
                ]);
            }

            Notification::create([
                'user_id' => $payment->registration->user_id,
                'event_id' => $payment->registration->event_id,
                'title' => 'Verifikasi Pembayaran',
                'message' => "Status pembayaran untuk \"{$payment->registration->event->title}\": ".strtoupper($validated['payment_status']).'.',
                'type' => 'payment',
            ]);
        });

        return back()->with('success', __('Status pembayaran berhasil diverifikasi.'));
    }

    public function reviewPaper(Request $request, Paper $paper): RedirectResponse
    {
        $validated = $request->validate([
            'review_status' => ['required', 'in:submitted,under_review,accepted,revision,rejected'],
            'reviewer_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $paper->update($validated);

        Notification::create([
            'user_id' => $paper->registration->user_id,
            'event_id' => $paper->registration->event_id,
            'title' => 'Hasil Review Makalah',
            'message' => "Makalah \"{$paper->title}\" kini berstatus: ".strtoupper($validated['review_status']).'.',
            'type' => 'paper',
        ]);

        return back()->with('success', __('Status review makalah berhasil diperbarui.'));
    }

    public function issueCertificate(Registration $registration): RedirectResponse
    {
        if ($registration->registration_status !== 'approved') {
            return back()->with('error', __('Sertifikat hanya dapat diterbitkan untuk pendaftaran berstatus diterima (approved).'));
        }

        $certificate = DB::transaction(function () use ($registration) {
            $registration->update(['attendance_status' => 'attended']);

            $cert = Certificate::firstOrCreate(
                ['registration_id' => $registration->id],
                [
                    'certificate_number' => sprintf('FST/CERT/%s/%04d', now()->format('Y'), $registration->id),
                    'verification_token' => hash('sha256', Str::uuid()->toString().'-'.$registration->id),
                    'issued_at' => now(),
                    'issued_by' => auth()->id(),
                ]
            );

            if ($cert->wasRecentlyCreated) {
                Notification::create([
                    'user_id' => $registration->user_id,
                    'event_id' => $registration->event_id,
                    'title' => 'Sertifikat Digital Telah Terbit',
                    'message' => "Sertifikat No. {$cert->certificate_number} untuk \"{$registration->event->title}\" kini dapat diunduh.",
                    'type' => 'certificate',
                ]);
            }

            return $cert;
        });

        return back()->with('success', "Sertifikat {$certificate->certificate_number} berhasil diterbitkan.");
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'registration_code' => ['required', 'string', 'max:50'],
        ]);

        $code = strtoupper(trim($validated['registration_code']));
        $registration = Registration::with('user')
            ->where('registration_code', $code)
            ->first();

        if (! $registration) {
            return back()->with('error', __('Kode registrasi tidak ditemukan.'));
        }

        if ($registration->registration_status !== 'approved') {
            return back()->with('error', __('Pendaftaran belum disetujui (approved), tidak dapat check-in.'));
        }

        $registration->update(['attendance_status' => 'attended']);

        return back()->with('success', __('Check-in berhasil untuk :name (:code).', [
            'name' => $registration->user?->name ?? '-',
            'code' => $registration->registration_code,
        ]));
    }
}
