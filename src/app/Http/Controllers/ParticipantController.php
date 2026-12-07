<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Event;
use App\Models\EventReview;
use App\Models\Notification;
use App\Models\Paper;
use App\Models\Payment;
use App\Models\Registration;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ParticipantController extends Controller
{
    public function __construct(
        private readonly QrCodeService $qrCodeService,
    ) {}

    public function dashboard(): InertiaResponse
    {
        $user = auth()->user();

        $registrations = Registration::with(['event.category', 'payment', 'paper', 'certificate'])
            ->where('user_id', $user->id)
            ->latest('registered_at')
            ->paginate(10);

        $registrations->getCollection()->each(function (Registration $reg) use ($user) {
            if ($reg->event && ! $user->isAdmin() && $reg->registration_status !== 'approved') {
                $reg->event->makeHidden(['meeting_url']);
            }
        });

        $unreadCount = Notification::where('user_id', $user->id)->where('is_read', false)->count();

        return Inertia::render('Participant/Dashboard', compact('registrations', 'unreadCount'));
    }

    public function registerEvent(Event $event): RedirectResponse
    {
        $user = auth()->user();

        if (! in_array($event->status, ['published', 'ongoing'], true)) {
            return back()->with('error', __('Pendaftaran kegiatan ini sudah ditutup.'));
        }

        $result = DB::transaction(function () use ($event, $user) {
            $lockedEvent = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            $exists = Registration::where('event_id', $lockedEvent->id)
                ->where('user_id', $user->id)
                ->exists();

            if ($exists) {
                return ['error' => 'Anda sudah terdaftar pada kegiatan ini.'];
            }

            $activeCount = $lockedEvent->registrations()
                ->where('registration_status', '!=', 'rejected')
                ->count();

            if ($activeCount >= $lockedEvent->quota) {
                return ['error' => 'Kuota peserta kegiatan ini sudah penuh.'];
            }

            $registration = Registration::create([
                'event_id' => $lockedEvent->id,
                'user_id' => $user->id,
                'registration_code' => 'REG-'.strtoupper(Str::random(8)),
                'registration_status' => 'pending',
                'attendance_status' => 'registered',
                'registered_at' => now(),
            ]);

            Payment::create([
                'registration_id' => $registration->id,
                'amount' => $lockedEvent->registration_fee,
                'payment_status' => $lockedEvent->isPaid() ? 'unpaid' : 'verified',
                'notes' => $lockedEvent->isPaid() ? null : 'Kegiatan Gratis / Free Event',
            ]);

            Notification::create([
                'user_id' => $user->id,
                'event_id' => $lockedEvent->id,
                'title' => 'Pendaftaran Berhasil Dikirim',
                'message' => "Pendaftaran Anda untuk \"{$lockedEvent->title}\" (Kode: {$registration->registration_code}) sedang menunggu verifikasi panitia.",
                'type' => 'registration',
            ]);

            return ['registration' => $registration];
        }, 3);

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        return redirect()->route('participant.dashboard')
            ->with('success', __('Pendaftaran berhasil! Silakan pantau status verifikasi di dashboard Anda.'));
    }

    public function uploadPayment(Request $request, Registration $registration): RedirectResponse
    {
        abort_unless($registration->user_id === auth()->id(), 403);

        $registration->loadMissing(['event', 'payment']);

        if (! $registration->event->isPaid()) {
            return back()->with('error', __('Kegiatan ini gratis dan tidak memerlukan bukti pembayaran.'));
        }

        if ($registration->payment?->payment_status === 'verified') {
            return back()->with('error', __('Pembayaran Anda sudah diverifikasi dan tidak dapat diubah lagi.'));
        }

        $validated = $request->validate([
            'proof_file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $oldPath = $registration->payment?->proof_file_url;
        $path = $request->file('proof_file')->store('payments', 'local');

        $registration->payment()->updateOrCreate(
            ['registration_id' => $registration->id],
            [
                'amount' => $registration->event->registration_fee,
                'proof_file_url' => $path,
                'payment_status' => 'pending_verification',
                'notes' => $validated['notes'] ?? null,
            ]
        );

        if ($oldPath && $oldPath !== $path) {
            Storage::disk('local')->delete($oldPath);
        }

        Notification::create([
            'user_id' => auth()->id(),
            'event_id' => $registration->event_id,
            'title' => 'Bukti Pembayaran Diterima',
            'message' => "Bukti pembayaran untuk \"{$registration->event->title}\" berhasil diunggah dan menunggu verifikasi admin.",
            'type' => 'payment',
        ]);

        return back()->with('success', __('Bukti pembayaran berhasil diunggah.'));
    }

    public function downloadPaymentProof(Payment $payment): StreamedResponse
    {
        $payment->load('registration');
        abort_unless(
            auth()->user()->isAdmin() || $payment->registration->user_id === auth()->id(),
            403
        );
        abort_unless($payment->proof_file_url && Storage::disk('local')->exists($payment->proof_file_url), 404);

        return Storage::disk('local')->response($payment->proof_file_url);
    }

    public function uploadPaper(Request $request, Registration $registration): RedirectResponse
    {
        abort_unless($registration->user_id === auth()->id(), 403);

        if (! $registration->event->isConference()) {
            return back()->with('error', __('Upload makalah hanya berlaku untuk kegiatan bertipe Konferensi.'));
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'abstract' => ['required', 'string', 'max:3000'],
            'paper_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $oldPath = $registration->paper?->file_url;
        $file = $request->file('paper_file');
        $path = $file->store('papers', 'local');

        Paper::updateOrCreate(
            ['registration_id' => $registration->id],
            [
                'title' => $validated['title'],
                'abstract' => $validated['abstract'],
                'file_url' => $path,
                'file_size' => $file->getSize(),
                'review_status' => 'submitted',
                'submitted_at' => now(),
            ]
        );

        if ($oldPath && $oldPath !== $path) {
            Storage::disk('local')->delete($oldPath);
        }

        Notification::create([
            'user_id' => auth()->id(),
            'event_id' => $registration->event_id,
            'title' => 'Makalah Ilmiah Berhasil Diunggah',
            'message' => "Makalah berjudul \"{$validated['title']}\" berhasil dikirim untuk konferensi \"{$registration->event->title}\".",
            'type' => 'paper',
        ]);

        return back()->with('success', __('Makalah ilmiah (PDF) berhasil diunggah.'));
    }

    public function downloadPaper(Paper $paper): StreamedResponse
    {
        $paper->load('registration');
        abort_unless(
            auth()->user()->isAdmin() || $paper->registration->user_id === auth()->id(),
            403
        );
        abort_unless($paper->file_url && Storage::disk('local')->exists($paper->file_url), 404);

        return Storage::disk('local')->download($paper->file_url, Str::slug($paper->title).'.pdf');
    }

    public function showETicket(Registration $registration): InertiaResponse
    {
        abort_unless($registration->user_id === auth()->id() || auth()->user()->isAdmin(), 403);
        abort_unless($registration->registration_status === 'approved', 403, 'E-Ticket hanya tersedia untuk pendaftaran yang sudah diterima.');

        $registration->load(['event.category', 'user']);
        $qrDataUri = $this->qrCodeService->generateDataUri($registration->registration_code, 160);

        return Inertia::render('Participant/ETicket', compact('registration', 'qrDataUri'));
    }

    public function downloadCertificate(Certificate $certificate): Response
    {
        $certificate->load(['registration.user', 'registration.event.category']);
        abort_unless(
            $certificate->registration->user_id === auth()->id() || auth()->user()->isAdmin(),
            403
        );

        $verifyUrl = route('certificates.verify', $certificate->verification_token);
        $qrDataUri = $this->qrCodeService->generateDataUri($verifyUrl, 150);

        $pdf = Pdf::loadView('pdf.certificate', [
            'certificate' => $certificate,
            'registration' => $certificate->registration,
            'event' => $certificate->registration->event,
            'user' => $certificate->registration->user,
            'qrDataUri' => $qrDataUri,
            'verifyUrl' => $verifyUrl,
        ])->setPaper('a4', 'landscape');

        $filename = 'Sertifikat-'.Str::slug($certificate->registration->user->name).'-'.$certificate->id.'.pdf';

        return $pdf->download($filename);
    }

    public function submitReview(Request $request, Event $event): RedirectResponse
    {
        $user = auth()->user();

        $isApproved = Registration::where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->where('registration_status', 'approved')
            ->exists();

        if (! $isApproved) {
            return back()->with('error', __('Hanya peserta terdaftar yang diterima yang dapat memberikan rating & komentar.'));
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'max:1000'],
        ]);

        EventReview::updateOrCreate(
            ['event_id' => $event->id, 'user_id' => $user->id],
            $validated
        );

        return back()->with('success', __('Terima kasih! Rating dan ulasan Anda telah disimpan.'));
    }

    public function notifications(): InertiaResponse
    {
        $notifications = Notification::with('event')
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate(15);

        return Inertia::render('Participant/Notifications', compact('notifications'));
    }

    public function markNotificationRead(Notification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === auth()->id(), 403);
        $notification->update(['is_read' => true]);

        return back();
    }

    public function profile(): InertiaResponse
    {
        return Inertia::render('Participant/Profile', ['user' => auth()->user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim_nip' => ['required', 'string', 'max:50'],
            'phone' => ['required', 'string', 'max:30'],
            'institution' => ['required', 'string', 'max:255'],
        ]);

        $user->update($validated);

        return back()->with('success', __('Profil peserta berhasil diperbarui.'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        auth()->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', __('Kata sandi berhasil diperbarui.'));
    }
}
