<?php

namespace App\Http\Middleware;

use App\Http\Controllers\SettingsController;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    private static array $localeCache = [];

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $locale = app()->getLocale();
        if (! isset(self::$localeCache[$locale])) {
            $langFile = lang_path("{$locale}.json");
            self::$localeCache[$locale] = file_exists($langFile)
                ? json_decode(file_get_contents($langFile), true) ?? []
                : [];
        }
        $translations = self::$localeCache[$locale];

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user()?->only([
                    'id', 'name', 'email', 'role', 'nim_nip', 'phone', 'institution', 'locale',
                ]),
            ],
            'locale' => $locale,
            'translations' => $translations,
            'appSettings' => fn () => collect(SettingsController::readAppSettings())
                ->only(['app_name', 'institution_name'])
                ->all(),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'updateStatus' => fn () => $request->session()->get('updateStatus'),
            ],
            'currentPath' => $request->path(),
        ];
    }
}
