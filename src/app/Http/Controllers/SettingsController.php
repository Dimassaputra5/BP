<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SettingsController extends Controller
{
    public static function readAppSettings(): array
    {
        $defaults = [
            'app_name' => 'SCMS Fakultas Sains & Teknologi',
            'institution_name' => 'Fakultas Sains & Teknologi',
            'contact_email' => 'admin@fst.ac.id',
            'auto_check_updates' => true,
        ];

        $path = storage_path('app/app_settings.json');
        if (! is_file($path)) {
            return $defaults;
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? array_merge($defaults, $decoded) : $defaults;
    }

    public function index(): InertiaResponse
    {
        return Inertia::render('Settings/Index', [
            'appSettings' => self::readAppSettings(),
            'appVersion' => (string) env('SCMS_APP_VERSION', '1.3.0'),
            'isDesktop' => (bool) env('SCMS_DESKTOP_MODE', false),
        ]);
    }

    public function updateApp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:120'],
            'institution_name' => ['required', 'string', 'max:120'],
            'contact_email' => ['required', 'email', 'max:120'],
            'auto_check_updates' => ['required', 'boolean'],
        ]);

        $path = storage_path('app/app_settings.json');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        file_put_contents($path, json_encode($validated, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return back()->with('success', __('Pengaturan aplikasi berhasil disimpan.'));
    }

    public function checkUpdate(): RedirectResponse
    {
        $current = ltrim((string) env('SCMS_APP_VERSION', '1.3.0'), 'v');

        try {
            $response = Http::timeout(5)
                ->withHeaders([
                    'User-Agent' => 'SCMS-FST',
                    'Accept' => 'application/vnd.github+json',
                ])
                ->get('https://api.github.com/repos/Dimassaputra5/BP/releases/latest');

            if (! $response->successful()) {
                return back()->with('updateStatus', [
                    'status' => 'offline',
                    'message' => __('Tidak dapat terhubung ke server pembaruan GitHub saat ini.'),
                ]);
            }

            $data = $response->json();
            $latestTag = (string) ($data['tag_name'] ?? '');
            $latest = ltrim($latestTag, 'v');

            if ($latest !== '' && version_compare($latest, $current, '>')) {
                $downloadUrl = collect($data['assets'] ?? [])
                    ->firstWhere('name', 'SCMS-FST-Windows-Setup.exe')['browser_download_url'] ?? null;

                return back()->with('updateStatus', [
                    'status' => 'update_available',
                    'latest_version' => $latest,
                    'release_url' => $data['html_url'] ?? 'https://github.com/Dimassaputra5/BP/releases/latest',
                    'download_url' => $downloadUrl,
                ]);
            }

            return back()->with('updateStatus', [
                'status' => 'up_to_date',
                'latest_version' => $latest ?: $current,
            ]);
        } catch (\Throwable) {
            return back()->with('updateStatus', [
                'status' => 'offline',
                'message' => __('Tidak dapat memeriksa pembaruan saat offline.'),
            ]);
        }
    }

    public function backupDb(): BinaryFileResponse|RedirectResponse
    {
        if (config('database.default') !== 'sqlite') {
            return back()->with('error', __('Backup langsung hanya tersedia untuk database SQLite.'));
        }

        $dbPath = (string) config('database.connections.sqlite.database');
        if ($dbPath === '' || $dbPath === ':memory:' || ! is_file($dbPath)) {
            return back()->with('error', __('File database SQLite tidak ditemukan.'));
        }

        return response()->download($dbPath, 'scms-backup-'.now()->format('Ymd-His').'.sqlite');
    }
}
