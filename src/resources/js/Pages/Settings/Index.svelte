<script>
    import { page, router, useForm } from '@inertiajs/svelte';
    import AppLayout from '../../Layouts/AppLayout.svelte';

    let { appSettings, appVersion = '1.3.0', isDesktop = false } = $props();

    const user = $derived($page.props.auth?.user ?? null);
    const locale = $derived($page.props.locale ?? 'id');
    const tr = $derived($page.props.translations ?? {});
    const updateStatus = $derived($page.props.flash?.updateStatus ?? null);

    let theme = $state(
        typeof window !== 'undefined' ? (localStorage.getItem('scms_theme') || 'system') : 'system'
    );
    let accent = $state(
        typeof window !== 'undefined' ? (localStorage.getItem('scms_accent') || 'indigo') : 'indigo'
    );
    let uiStyle = $state(
        typeof window !== 'undefined' ? (localStorage.getItem('scms_ui_style') || 'default') : 'default'
    );
    let checkingUpdate = $state(false);

    const appForm = useForm({
        app_name: appSettings?.app_name ?? 'SCMS Fakultas Sains & Teknologi',
        institution_name: appSettings?.institution_name ?? 'Fakultas Sains & Teknologi',
        contact_email: appSettings?.contact_email ?? 'admin@fst.ac.id',
        auto_check_updates: Boolean(appSettings?.auto_check_updates ?? true),
    });

    function setTheme(next) {
        theme = next;
        if (typeof window !== 'undefined') {
            localStorage.setItem('scms_theme', next);
            const dark =
                next === 'dark' ||
                (next === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', dark);
        }
    }

    function setAccent(next) {
        accent = next;
        if (typeof window !== 'undefined') {
            localStorage.setItem('scms_accent', next);
            document.documentElement.dataset.accent = next;
        }
    }

    function setUiStyle(next) {
        uiStyle = next;
        if (typeof window !== 'undefined') {
            localStorage.setItem('scms_ui_style', next);
            if (next === 'brutalism') {
                document.documentElement.dataset.uiStyle = 'brutalism';
            } else {
                delete document.documentElement.dataset.uiStyle;
            }
        }
    }

    function checkUpdate() {
        if (checkingUpdate) return;
        router.post(
            '/settings/check-update',
            {},
            {
                preserveScroll: true,
                onStart: () => (checkingUpdate = true),
                onFinish: () => (checkingUpdate = false),
            }
        );
    }

    function saveAppSettings(e) {
        e.preventDefault();
        $appForm.put('/settings/app', { preserveScroll: true });
    }
</script>

<AppLayout title={tr.settings ?? 'Pengaturan'}>
    <div class="max-w-4xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-slate-100">{tr.settings ?? 'Pengaturan'}</h1>
            <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">
                {tr.settings_subtitle ?? 'Kelola preferensi tampilan, bahasa, pembaruan aplikasi, dan konfigurasi sistem.'}
            </p>
        </div>

        <!-- 1. Preferensi & Tema -->
        <section class="scms-card p-6 space-y-5" aria-labelledby="pref-heading">
            <h2 id="pref-heading" class="text-lg font-bold text-slate-900 dark:text-slate-100">
                {tr.preferences_and_theme ?? 'Preferensi & Tema'}
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <p class="scms-label mb-2">{tr.theme ?? 'Tema Tampilan'}</p>
                    <div class="grid grid-cols-3 gap-2" role="group" aria-label={tr.theme ?? 'Tema Tampilan'}>
                        {#each [
                            { id: 'light', label: tr.theme_light ?? 'Terang' },
                            { id: 'dark', label: tr.theme_dark ?? 'Gelap' },
                            { id: 'system', label: tr.theme_system ?? 'Sistem' },
                        ] as opt (opt.id)}
                            <button
                                type="button"
                                onclick={() => setTheme(opt.id)}
                                aria-pressed={theme === opt.id}
                                class="px-3 py-2 rounded-lg border text-xs font-semibold transition-colors cursor-pointer {theme === opt.id
                                    ? 'scms-accent-bg border-transparent'
                                    : 'bg-white dark:bg-slate-800/60 text-slate-700 dark:text-slate-200 border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'}"
                            >
                                {opt.label}
                            </button>
                        {/each}
                    </div>
                </div>

                <div>
                    <p class="scms-label mb-2">{tr.language ?? 'Bahasa Antarmuka'}</p>
                    <div class="grid grid-cols-2 gap-2" role="group" aria-label={tr.language ?? 'Bahasa Antarmuka'}>
                        <a
                            href="/locale/id"
                            aria-current={locale === 'id' ? 'true' : undefined}
                            class="text-center px-3 py-2 rounded-lg border text-xs font-semibold transition-colors {locale === 'id'
                                ? 'scms-accent-bg border-transparent'
                                : 'bg-white dark:bg-slate-800/60 text-slate-700 dark:text-slate-200 border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'}"
                        >
                            Indonesia (ID)
                        </a>
                        <a
                            href="/locale/en"
                            aria-current={locale === 'en' ? 'true' : undefined}
                            class="text-center px-3 py-2 rounded-lg border text-xs font-semibold transition-colors {locale === 'en'
                                ? 'scms-accent-bg border-transparent'
                                : 'bg-white dark:bg-slate-800/60 text-slate-700 dark:text-slate-200 border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'}"
                        >
                            English (EN)
                        </a>
                    </div>
                </div>
            </div>

            <div>
                <p class="scms-label mb-2">{tr.accent_color ?? 'Warna Aksen Utama'}</p>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2" role="group" aria-label={tr.accent_color ?? 'Warna Aksen Utama'}>
                    {#each [
                        { id: 'indigo', label: 'Indigo', dot: 'bg-indigo-700' },
                        { id: 'emerald', label: 'Emerald', dot: 'bg-emerald-700' },
                        { id: 'amber', label: 'Amber', dot: 'bg-amber-700' },
                        { id: 'slate', label: 'Slate', dot: 'bg-slate-700' },
                    ] as preset (preset.id)}
                        <button
                            type="button"
                            onclick={() => setAccent(preset.id)}
                            aria-pressed={accent === preset.id}
                            class="inline-flex items-center justify-center gap-2 px-3 py-2 rounded-lg border text-xs font-semibold transition-colors cursor-pointer {accent === preset.id
                                ? 'bg-slate-900 text-white border-slate-900 dark:bg-slate-100 dark:text-slate-900 dark:border-slate-100'
                                : 'bg-white dark:bg-slate-800/60 text-slate-700 dark:text-slate-200 border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'}"
                        >
                            <span class="inline-block h-3 w-3 rounded-full {preset.dot}" aria-hidden="true"></span>
                            {preset.label}
                        </button>
                    {/each}
                </div>
            </div>

            <div>
                <p class="scms-label mb-1">{tr.ui_style ?? 'Gaya Desain UI'}</p>
                <p class="text-xs text-slate-600 dark:text-slate-400 mb-2.5">
                    {tr.ui_style_hint ?? 'Pilih tampilan standar akademik atau gaya Neo-Brutalism dengan garis tegas dan bayangan solid.'}
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5" role="group" aria-label={tr.ui_style ?? 'Gaya Desain UI'}>
                    {#each [
                        { id: 'default', label: tr.ui_style_default ?? 'Akademik (Default)', sample: 'rounded-md border border-slate-400 bg-white dark:bg-slate-700' },
                        { id: 'brutalism', label: tr.ui_style_brutalism ?? 'Neo-Brutalism', sample: 'rounded-[3px] border-2 border-[#171717] bg-[#D7FF3F] shadow-[2px_2px_0_#171717]' },
                    ] as styleOpt (styleOpt.id)}
                        <button
                            type="button"
                            onclick={() => setUiStyle(styleOpt.id)}
                            aria-pressed={uiStyle === styleOpt.id}
                            class="inline-flex items-center justify-center gap-2.5 min-h-[44px] sm:min-h-[38px] px-3.5 py-2 rounded-lg border text-xs font-semibold transition-colors cursor-pointer {uiStyle === styleOpt.id
                                ? 'scms-accent-bg border-transparent'
                                : 'bg-white dark:bg-slate-800/60 text-slate-700 dark:text-slate-200 border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'}"
                        >
                            <span class="inline-block h-3.5 w-3.5 shrink-0 {styleOpt.sample}" aria-hidden="true"></span>
                            {styleOpt.label}
                        </button>
                    {/each}
                </div>
            </div>
        </section>

        <!-- 2. Pembaruan Aplikasi -->
        <section class="scms-card p-6 space-y-4" aria-labelledby="update-heading">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 id="update-heading" class="text-lg font-bold text-slate-900 dark:text-slate-100">
                        {tr.app_updates ?? 'Pembaruan Aplikasi'}
                    </h2>
                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5 tabular-nums">
                        {tr.current_version ?? 'Versi saat ini'}: <span class="font-mono font-semibold text-slate-800 dark:text-slate-200">v{appVersion}</span>
                        {#if isDesktop}
                            <span class="ml-2 px-2 py-0.5 rounded scms-accent-active font-semibold">Desktop</span>
                        {/if}
                    </p>
                </div>
                <button
                    type="button"
                    onclick={checkUpdate}
                    disabled={checkingUpdate}
                    class="scms-btn-primary py-2 px-4"
                >
                    {checkingUpdate ? (tr.checking_updates ?? 'Memeriksa...') : (tr.check_updates_now ?? 'Cek Pembaruan Sekarang')}
                </button>
            </div>

            {#if updateStatus}
                {#if updateStatus.status === 'up_to_date'}
                    <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-xs text-emerald-900 dark:text-emerald-200">
                        {tr.app_up_to_date ?? 'Aplikasi sudah menggunakan versi terbaru'} (<span class="font-mono font-semibold">v{updateStatus.latest_version}</span>).
                    </div>
                {:else if updateStatus.status === 'update_available'}
                    <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-xs text-amber-950 dark:text-amber-200 space-y-2">
                        <p class="font-bold">
                            {tr.update_available ?? 'Versi baru tersedia'}: <span class="font-mono">v{updateStatus.latest_version}</span>
                        </p>
                        <div class="flex flex-wrap gap-2">
                            {#if updateStatus.download_url}
                                <a
                                    href={updateStatus.download_url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="px-3 py-1.5 rounded-lg bg-amber-700 text-white font-semibold hover:bg-amber-800"
                                >
                                    {tr.download_installer ?? 'Unduh Installer (.exe)'}
                                </a>
                            {/if}
                            <a
                                href={updateStatus.release_url}
                                target="_blank"
                                rel="noopener noreferrer"
                                class="px-3 py-1.5 rounded-lg border border-amber-400 dark:border-amber-700 text-amber-900 dark:text-amber-200 font-semibold hover:bg-amber-100 dark:hover:bg-amber-900/40"
                            >
                                {tr.view_release_notes ?? 'Lihat Catatan Rilis'}
                            </a>
                        </div>
                    </div>
                {:else}
                    <div class="p-3.5 rounded-xl bg-slate-100 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-xs text-slate-700 dark:text-slate-300">
                        {updateStatus.message}
                    </div>
                {/if}
            {/if}
        </section>

        <!-- 3. Pengaturan Aplikasi (Admin Only) -->
        {#if user?.role === 'admin'}
            <section class="scms-card p-6 space-y-4" aria-labelledby="admin-settings-heading">
                <h2 id="admin-settings-heading" class="text-lg font-bold text-slate-900 dark:text-slate-100">
                    {tr.app_settings ?? 'Pengaturan Aplikasi'}
                </h2>
                <form onsubmit={saveAppSettings} class="space-y-4">
                    <div>
                        <label class="scms-label" for="app_name">{tr.app_name_label ?? 'Nama Aplikasi'}</label>
                        <input
                            id="app_name"
                            type="text"
                            bind:value={$appForm.app_name}
                            required
                            aria-invalid={$appForm.errors.app_name ? 'true' : undefined}
                            aria-describedby={$appForm.errors.app_name ? 'app_name-error' : undefined}
                            class="scms-input"
                        />
                        {#if $appForm.errors.app_name}
                            <p id="app_name-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$appForm.errors.app_name}</p>
                        {/if}
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="scms-label" for="institution_name">{tr.institution_name_label ?? 'Nama Fakultas / Institusi'}</label>
                            <input
                                id="institution_name"
                                type="text"
                                bind:value={$appForm.institution_name}
                                required
                                aria-invalid={$appForm.errors.institution_name ? 'true' : undefined}
                                aria-describedby={$appForm.errors.institution_name ? 'institution_name-error' : undefined}
                                class="scms-input"
                            />
                            {#if $appForm.errors.institution_name}
                                <p id="institution_name-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$appForm.errors.institution_name}</p>
                            {/if}
                        </div>
                        <div>
                            <label class="scms-label" for="contact_email">{tr.contact_email_label ?? 'Email Kontak Panitia'}</label>
                            <input
                                id="contact_email"
                                type="email"
                                bind:value={$appForm.contact_email}
                                required
                                aria-invalid={$appForm.errors.contact_email ? 'true' : undefined}
                                aria-describedby={$appForm.errors.contact_email ? 'contact_email-error' : undefined}
                                class="scms-input"
                            />
                            {#if $appForm.errors.contact_email}
                                <p id="contact_email-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$appForm.errors.contact_email}</p>
                            {/if}
                        </div>
                    </div>
                    <label class="inline-flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-300 cursor-pointer select-none">
                        <input type="checkbox" bind:checked={$appForm.auto_check_updates} class="h-4 w-4 rounded border-slate-300 dark:border-slate-600" />
                        <span>{tr.auto_check_updates_label ?? 'Periksa pembaruan otomatis saat aplikasi desktop dibuka'}</span>
                    </label>
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="submit" disabled={$appForm.processing} class="scms-btn-primary py-2.5 px-5">
                            {$appForm.processing ? (tr.saving ?? 'Menyimpan...') : (tr.save_changes ?? 'Simpan Perubahan')}
                        </button>
                        <a
                            href="/settings/backup-db"
                            class="scms-btn-secondary py-2.5 px-4 text-sm font-semibold"
                        >
                            {tr.backup_sqlite ?? 'Unduh Backup Database (.sqlite)'}
                        </a>
                    </div>
                </form>
            </section>
        {/if}
    </div>
</AppLayout>
