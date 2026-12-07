<script>
    import { Link, page, router } from '@inertiajs/svelte';

    let { title = '', children } = $props();
    let mobileOpen = $state(false);

    const user = $derived($page.props.auth?.user ?? null);
    const locale = $derived($page.props.locale ?? 'id');
    const tr = $derived($page.props.translations ?? {});
    const appBrand = $derived($page.props.appSettings?.app_name ?? tr.app_name ?? 'SCMS FST');
    const flash = $derived($page.props.flash ?? {});
    const errors = $derived($page.props.errors ?? {});
    const currentPath = $derived($page.props.currentPath ?? '');
    const isAdminRoute = $derived(currentPath.startsWith('admin'));
    const errorList = $derived(Object.values(errors).filter(Boolean));

    function t(key) {
        return tr[key] ?? key;
    }

    function logout() {
        mobileOpen = false;
        router.post('/logout');
    }

    function closeMobile() {
        mobileOpen = false;
    }

    function toggleTheme() {
        if (typeof window === 'undefined') return;
        const isDark = document.documentElement.classList.contains('dark');
        const next = isDark ? 'light' : 'dark';
        localStorage.setItem('scms_theme', next);
        document.documentElement.classList.toggle('dark', next === 'dark');
    }
</script>

<svelte:head>
    <title>{title ? `${title} — ${appBrand}` : appBrand}</title>
</svelte:head>

<div class="min-h-screen flex flex-col bg-slate-50 text-slate-800">
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-indigo-700 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg"
    >
        Lewati ke konten utama
    </a>

    <header class="bg-white/95 backdrop-blur-xs border-b border-slate-200/90 sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center gap-4">
                <Link
                    href="/"
                    class="flex items-center gap-2.5 font-bold text-slate-900 text-base sm:text-lg tracking-tight rounded-lg py-1"
                >
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-700 text-white text-xs font-extrabold tracking-wider shadow-[0_1px_2px_rgba(30,27,75,0.2)]">
                        FST
                    </span>
                    <span class="truncate">{appBrand}</span>
                </Link>

                <nav aria-label="Navigasi Utama" class="hidden md:flex items-center gap-1 lg:gap-2 text-sm font-medium">
                    <Link
                        href="/"
                        aria-current={currentPath === '/' ? 'page' : undefined}
                        class="px-3 py-2 rounded-lg transition-colors {currentPath === '/'
                            ? 'bg-indigo-50 text-indigo-700 font-semibold'
                            : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80'}"
                    >
                        {t('home')}
                    </Link>

                    {#if user}
                        <Link
                            href="/dashboard"
                            aria-current={currentPath === 'dashboard' ? 'page' : undefined}
                            class="px-3 py-2 rounded-lg transition-colors {currentPath === 'dashboard'
                                ? 'bg-indigo-50 text-indigo-700 font-semibold'
                                : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80'}"
                        >
                            {t('my_events')}
                        </Link>
                        <Link
                            href="/notifications"
                            aria-current={currentPath === 'notifications' ? 'page' : undefined}
                            class="px-3 py-2 rounded-lg transition-colors {currentPath === 'notifications'
                                ? 'bg-indigo-50 text-indigo-700 font-semibold'
                                : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80'}"
                        >
                            {t('notifications')}
                        </Link>
                        <Link
                            href="/profile"
                            aria-current={currentPath === 'profile' ? 'page' : undefined}
                            class="px-3 py-2 rounded-lg transition-colors {currentPath === 'profile'
                                ? 'bg-indigo-50 text-indigo-700 font-semibold'
                                : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80'}"
                        >
                            {t('profile')}
                        </Link>
                        <Link
                            href="/settings"
                            aria-current={currentPath === 'settings' ? 'page' : undefined}
                            class="px-3 py-2 rounded-lg transition-colors {currentPath === 'settings'
                                ? 'bg-indigo-50 text-indigo-700 font-semibold'
                                : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80'}"
                        >
                            {t('settings')}
                        </Link>

                        {#if user.role === 'admin'}
                            <Link
                                href="/admin/dashboard"
                                aria-current={isAdminRoute ? 'page' : undefined}
                                class="ml-1 px-3 py-1.5 rounded-lg border text-xs font-semibold transition-colors {isAdminRoute
                                    ? 'bg-slate-900 text-white border-slate-900'
                                    : 'bg-indigo-50 text-indigo-800 border-indigo-200 hover:bg-indigo-100'}"
                            >
                                {t('admin_panel')}
                            </Link>
                        {/if}
                    {/if}

                    <div class="ml-2 flex items-center gap-2">
                        <button
                            type="button"
                            onclick={toggleTheme}
                            title={t('toggle_theme')}
                            aria-label={t('toggle_theme')}
                            class="p-1.5 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-700 transition-colors cursor-pointer"
                        >
                            <svg class="w-4 h-4 dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                            </svg>
                            <svg class="w-4 h-4 hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        </button>
                        <div class="flex items-center border border-slate-200 rounded-lg overflow-hidden text-xs font-semibold" role="group" aria-label="Pilih Bahasa">
                        <a
                            href="/locale/id"
                            aria-current={locale === 'id' ? 'true' : undefined}
                            class="px-2.5 py-1.5 transition-colors {locale === 'id' ? 'bg-indigo-700 text-white' : 'bg-white text-slate-600 hover:bg-slate-100'}"
                        >
                            ID
                        </a>
                        <a
                            href="/locale/en"
                            aria-current={locale === 'en' ? 'true' : undefined}
                            class="px-2.5 py-1.5 transition-colors {locale === 'en' ? 'bg-indigo-700 text-white' : 'bg-white text-slate-600 hover:bg-slate-100'}"
                        >
                            EN
                        </a>
                        </div>
                    </div>

                    <div class="ml-2 flex items-center gap-2 pl-2 border-l border-slate-200">
                        {#if !user}
                            <Link href="/login" class="px-3 py-2 rounded-lg text-slate-700 hover:text-indigo-700 hover:bg-slate-100/80 transition-colors">
                                {t('login')}
                            </Link>
                            <Link href="/register" class="px-4 py-2 rounded-lg bg-indigo-700 text-white font-semibold hover:bg-indigo-800 transition-colors shadow-[0_1px_2px_rgba(30,27,75,0.18)]">
                                {t('register')}
                            </Link>
                        {:else}
                            <button
                                type="button"
                                onclick={logout}
                                class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-100 hover:text-slate-900 transition-colors cursor-pointer"
                            >
                                {t('logout')}
                            </button>
                        {/if}
                    </div>
                </nav>

                <button
                    type="button"
                    onclick={() => (mobileOpen = !mobileOpen)}
                    class="md:hidden inline-flex items-center justify-center p-2.5 rounded-lg text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer"
                    aria-label={mobileOpen ? 'Tutup Menu' : 'Buka Menu'}
                    aria-expanded={mobileOpen}
                    aria-controls="mobile-nav-menu"
                >
                    {#if mobileOpen}
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    {:else}
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    {/if}
                </button>
            </div>
        </div>

        {#if mobileOpen}
            <nav id="mobile-nav-menu" aria-label="Navigasi Mobile" class="md:hidden border-t border-slate-200 bg-white px-4 py-4 space-y-1.5 text-sm">
                <Link href="/" onclick={closeMobile} class="block px-3 py-2.5 rounded-lg font-medium {currentPath === '/' ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-50'}">
                    {t('home')}
                </Link>
                {#if user}
                    <Link href="/dashboard" onclick={closeMobile} class="block px-3 py-2.5 rounded-lg font-medium {currentPath === 'dashboard' ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-50'}">
                        {t('my_events')}
                    </Link>
                    <Link href="/notifications" onclick={closeMobile} class="block px-3 py-2.5 rounded-lg font-medium {currentPath === 'notifications' ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-50'}">
                        {t('notifications')}
                    </Link>
                    <Link href="/profile" onclick={closeMobile} class="block px-3 py-2.5 rounded-lg font-medium {currentPath === 'profile' ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-50'}">
                        {t('profile')}
                    </Link>
                    {#if user.role === 'admin'}
                        <Link href="/admin/dashboard" onclick={closeMobile} class="block px-3 py-2.5 rounded-lg font-semibold bg-indigo-50 text-indigo-800">
                            {t('admin_panel')}
                        </Link>
                    {/if}
                    <button type="button" onclick={logout} class="w-full text-left px-3 py-2.5 rounded-lg font-medium text-rose-700 hover:bg-rose-50 cursor-pointer">
                        {t('logout')}
                    </button>
                {:else}
                    <Link href="/login" onclick={closeMobile} class="block px-3 py-2.5 rounded-lg font-medium text-slate-700 hover:bg-slate-50">
                        {t('login')}
                    </Link>
                    <Link href="/register" onclick={closeMobile} class="block px-3 py-2.5 rounded-lg font-semibold bg-indigo-700 text-white text-center">
                        {t('register')}
                    </Link>
                {/if}
                <div class="pt-3 mt-2 border-t border-slate-100 flex gap-2">
                    <a href="/locale/id" class="flex-1 text-center px-3 py-2 rounded-lg border text-xs font-semibold {locale === 'id' ? 'bg-indigo-700 text-white border-indigo-700' : 'border-slate-300 text-slate-700'}">
                        Bahasa Indonesia
                    </a>
                    <a href="/locale/en" class="flex-1 text-center px-3 py-2 rounded-lg border text-xs font-semibold {locale === 'en' ? 'bg-indigo-700 text-white border-indigo-700' : 'border-slate-300 text-slate-700'}">
                        English
                    </a>
                </div>
            </nav>
        {/if}
    </header>

    {#if isAdminRoute}
        <nav aria-label="Navigasi Admin" class="bg-slate-900 text-slate-200 text-sm border-b border-slate-800">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2.5 flex flex-wrap gap-1.5 sm:gap-2 items-center">
                <span class="font-bold text-indigo-300 text-xs uppercase tracking-wider mr-2">Admin FST</span>
                <Link
                    href="/admin/dashboard"
                    aria-current={currentPath === 'admin/dashboard' ? 'page' : undefined}
                    class="px-3 py-1.5 rounded-lg transition-colors {currentPath === 'admin/dashboard' ? 'bg-white/15 text-white font-semibold' : 'text-slate-300 hover:text-white hover:bg-white/10'}"
                >
                    {t('dashboard')}
                </Link>
                <Link
                    href="/admin/events"
                    aria-current={currentPath.startsWith('admin/events') ? 'page' : undefined}
                    class="px-3 py-1.5 rounded-lg transition-colors {currentPath.startsWith('admin/events') ? 'bg-white/15 text-white font-semibold' : 'text-slate-300 hover:text-white hover:bg-white/10'}"
                >
                    {t('events')}
                </Link>
                <Link
                    href="/admin/categories"
                    aria-current={currentPath.startsWith('admin/categories') ? 'page' : undefined}
                    class="px-3 py-1.5 rounded-lg transition-colors {currentPath.startsWith('admin/categories') ? 'bg-white/15 text-white font-semibold' : 'text-slate-300 hover:text-white hover:bg-white/10'}"
                >
                    {t('categories')}
                </Link>
                <Link
                    href="/admin/speakers"
                    aria-current={currentPath.startsWith('admin/speakers') ? 'page' : undefined}
                    class="px-3 py-1.5 rounded-lg transition-colors {currentPath.startsWith('admin/speakers') ? 'bg-white/15 text-white font-semibold' : 'text-slate-300 hover:text-white hover:bg-white/10'}"
                >
                    {t('speakers')}
                </Link>
                <Link
                    href="/admin/participants"
                    aria-current={currentPath.startsWith('admin/participants') ? 'page' : undefined}
                    class="px-3 py-1.5 rounded-lg transition-colors {currentPath.startsWith('admin/participants') ? 'bg-white/15 text-white font-semibold' : 'text-slate-300 hover:text-white hover:bg-white/10'}"
                >
                    {t('participants') === 'participants' ? 'Peserta' : t('participants')}
                </Link>
                <Link
                    href="/admin/registrations"
                    aria-current={currentPath.startsWith('admin/registrations') ? 'page' : undefined}
                    class="px-3 py-1.5 rounded-lg transition-colors {currentPath.startsWith('admin/registrations') ? 'bg-white/15 text-white font-semibold' : 'text-slate-300 hover:text-white hover:bg-white/10'}"
                >
                    {t('registrations_and_verify')}
                </Link>
                <a
                    href="/admin/export/participants"
                    class="ml-auto inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 text-white hover:bg-emerald-500 text-xs font-semibold transition-colors"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3" />
                    </svg>
                    {t('export_excel')}
                </a>
            </div>
        </nav>
    {/if}

    <main id="main-content" tabindex="-1" class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 focus:outline-none">
        {#if flash.success}
            <div role="status" class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-emerald-900 text-sm flex items-start gap-2.5">
                <svg class="w-5 h-5 text-emerald-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{flash.success}</span>
            </div>
        {/if}

        {#if flash.error}
            <div role="alert" class="mb-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-rose-900 text-sm flex items-start gap-2.5">
                <svg class="w-5 h-5 text-rose-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{flash.error}</span>
            </div>
        {/if}

        {#if errorList.length > 0}
            <div role="alert" class="mb-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3.5 text-rose-900 text-sm">
                <p class="font-semibold mb-1">Periksa kembali input Anda:</p>
                <ul class="list-disc list-inside space-y-0.5 text-rose-800">
                    {#each errorList as err}
                        <li>{err}</li>
                    {/each}
                </ul>
            </div>
        {/if}

        {@render children()}
    </main>

    <footer class="bg-white border-t border-slate-200/90 py-6 text-center text-xs text-slate-600">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            &copy; {new Date().getFullYear()} Fakultas Sains dan Teknologi — Seminar and Conference Management System
        </div>
    </footer>
</div>
