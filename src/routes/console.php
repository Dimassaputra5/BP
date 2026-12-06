<?php

use App\Models\Event;
use App\Models\Notification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('scms:send-reminders', function () {
    $upcomingEvents = Event::query()
        ->where('status', 'published')
        ->whereBetween('start_date', [now(), now()->addDay()])
        ->with(['registrations' => fn ($q) => $q->where('registration_status', 'approved')])
        ->get();

    $count = 0;
    foreach ($upcomingEvents as $event) {
        foreach ($event->registrations as $registration) {
            $exists = Notification::where('user_id', $registration->user_id)
                ->where('event_id', $event->id)
                ->where('type', 'reminder')
                ->exists();

            if (! $exists) {
                Notification::create([
                    'user_id' => $registration->user_id,
                    'event_id' => $event->id,
                    'title' => 'Pengingat Jadwal Kegiatan / Event Reminder',
                    'message' => "Kegiatan \"{$event->title}\" akan dimulai pada ".$event->start_date->format('d M Y H:i').'.',
                    'type' => 'reminder',
                ]);
                $count++;
            }
        }
    }

    $this->info("Sent {$count} event reminders.");
})->purpose('Kirim notifikasi pengingat jadwal kegiatan H-1 ke peserta terdaftar');

Schedule::command('scms:send-reminders')->hourly();
