<script>
    import { Link, page, router } from '@inertiajs/svelte';
    import { Bell, DownloadSimple, GearSix, List, Moon, SignOut, Sun, X } from 'phosphor-svelte';

    let { title = '', children } = $props();
    let mobileOpen = $state(false);
    let mobileTrigger = $state(null);
    let isDark = $state(
        typeof document !== 'undefined' ? document.documentElement.classList.contains('dark') : false
    );

    const user = $derived($page.props.auth?.user ?? null);
    const locale = $derived($page.props.locale ?? 'id');
    const tr = $derived($page.props.translations ?? {});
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

    function closeMobile(restoreFocus = false) {
        mobileOpen = false;
        if (restoreFocus && mobileTrigger) {
            mobileTrigger.focus();
        }
    }

    function handleWindowKeydown(e) {
        if (mobileOpen && e.key === 'Escape') {
            closeMobile(true);
        }
    }

    function toggleTheme() {
        isDark = !isDark;
        if (typeof document !== 'undefined') {
            document.documentElement.classList.toggle('dark', isDark);
            localStorage.setItem('scms_theme', isDark ? 'dark' : 'light');
        }
    }
</script>

<svelte:window onkeydown={handleWindowKeydown} />

<svelte:head>
    <title>{title ? `${title} | ${t('app_name')}` : t('app_name')}</title>
</svelte:head>

<div class="min-h-screen flex flex-col bg-slate-50 text-slate-800 dark:bg-slate-950 dark:text-slate-100">
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg scms-accent-bg focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:shadow-lg"
    >
        Lewati ke konten utama
    </a>

    <header class="bg-white/95 dark:bg-slate-900/95 backdrop-blur-xs border-b border-slate-200/90 dark:border-slate-800 sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center gap-4">
                <Link
                    href="/"
                    class="flex items-center gap-2.5 font-bold text-slate-900 dark:text-slate-100 text-base sm:text-lg tracking-tight rounded-lg py-1"
                >
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl scms-accent-bg text-xs font-extrabold tracking-wider shadow-[0_1px_2px_rgba(30,27,75,0.2)]">
                        FST
                    </span>
                    <span class="truncate">{t('app_name')}</span>
                </Link>

                <nav aria-label="Navigasi Utama" class="hidden lg:flex items-center gap-1 lg:gap-1.5 text-sm font-medium">
                    <Link
                        href="/"
                        aria-current={currentPath === '/' ? 'page' : undefined}
                        class="px-2.5 lg:px-3 py-2 rounded-lg transition-colors {currentPath === '/'
                            ? 'scms-accent-active font-semibold'
                            : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100/80 dark:hover:bg-slate-800'}"
                    >
                        {t('home')}
                    </Link>

                    {#if user}
                        <Link
                            href="/dashboard"
                            aria-current={currentPath === 'dashboard' ? 'page' : undefined}
                            class="px-2.5 lg:px-3 py-2 rounded-lg transition-colors {currentPath === 'dashboard'
                                ? 'scms-accent-active font-semibold'
                                : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100/80 dark:hover:bg-slate-800'}"
                        >
                            {t('my_events')}
                        </Link>
                        <Link
                            href="/notifications"
                            aria-label={t('notifications')}
                            title={t('notifications')}
                            aria-current={currentPath === 'notifications' ? 'page' : undefined}
                            class="min-h-[36px] min-w-[36px] inline-flex items-center justify-center p-2 rounded-lg transition-colors {currentPath === 'notifications'
                                ? 'scms-accent-active font-semibold'
                                : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100/80 dark:hover:bg-slate-800'}"
                        >
                            <Bell size={18} weight="bold" aria-hidden="true" />
                        </Link>
                        <Link
                            href="/profile"
                            aria-current={currentPath === 'profile' ? 'page' : undefined}
                            class="px-2.5 lg:px-3 py-2 rounded-lg transition-colors {currentPath === 'profile'
                                ? 'scms-accent-active font-semibold'
                                : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100/80 dark:hover:bg-slate-800'}"
                        >
                            {t('profile')}
                        </Link>

                        {#if user.role === 'admin'}
                            <Link
                                href="/admin/dashboard"
                                aria-current={isAdminRoute ? 'page' : undefined}
                                class="ml-1 px-2.5 lg:px-3 py-1.5 rounded-lg border text-xs font-semibold transition-colors {isAdminRoute
                                    ? 'bg-slate-900 text-white border-slate-900 dark:bg-slate-100 dark:text-slate-900 dark:border-slate-100'
                                    : 'scms-accent-active border-[var(--scms-accent-border)] hover:opacity-90'}"
                            >
                                {t('admin_panel')}
                            </Link>
                        {/if}
                    {/if}

                    <Link
                        href="/settings"
                        aria-label={t('settings') ?? 'Pengaturan'}
                        title={t('settings') ?? 'Pengaturan'}
                        aria-current={currentPath === 'settings' ? 'page' : undefined}
                        class="ml-1 min-h-[36px] min-w-[36px] inline-flex items-center justify-center p-2 rounded-lg border transition-colors {currentPath === 'settings'
                            ? 'scms-accent-active border-transparent'
                            : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white'}"
                    >
                        <GearSix size={18} weight="bold" aria-hidden="true" />
                    </Link>

                    <button
                        type="button"
                        onclick={toggleTheme}
                        title={isDark ? 'Aktifkan Mode Terang' : 'Aktifkan Mode Gelap'}
                        aria-label={isDark ? 'Aktifkan Mode Terang' : 'Aktifkan Mode Gelap'}
                        class="min-h-[36px] min-w-[36px] inline-flex items-center justify-center p-2 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                    >
                        {#if isDark}
                            <Sun size={18} weight="bold" aria-hidden="true" />
                        {:else}
                            <Moon size={18} weight="bold" aria-hidden="true" />
                        {/if}
                    </button>

                    <div class="ml-1 flex items-center border border-slate-200 dark:border-slate-700 rounded-lg overflow-hidden text-xs font-semibold" role="group" aria-label="Pilih Bahasa">
                        <a
                            href="/locale/id"
                            hreflang="id"
                            aria-current={locale === 'id' ? 'page' : undefined}
                            class="px-2.5 py-1.5 transition-colors {locale === 'id' ? 'scms-accent-bg' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'}"
                        >
                            ID
                        </a>
                        <a
                            href="/locale/en"
                            hreflang="en"
                            aria-current={locale === 'en' ? 'page' : undefined}
                            class="px-2.5 py-1.5 transition-colors {locale === 'en' ? 'scms-accent-bg' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'}"
                        >
                            EN
                        </a>
                    </div>

                    <div class="ml-2 flex items-center gap-2 pl-2 border-l border-slate-200 dark:border-slate-700">
                        {#if !user}
                            <Link href="/login" class="px-3 py-2 rounded-lg text-slate-700 dark:text-slate-200 hover:bg-slate-100/80 dark:hover:bg-slate-800 transition-colors">
                                {t('login')}
                            </Link>
                            <Link href="/register" class="px-4 py-2 rounded-lg scms-accent-bg font-semibold transition-colors shadow-[0_1px_2px_rgba(30,27,75,0.18)]">
                                {t('register')}
                            </Link>
                        {:else}
                            <button
                                type="button"
                                onclick={logout}
                                title={t('logout')}
                                aria-label={t('logout')}
                                class="min-h-[36px] min-w-[36px] inline-flex items-center justify-center p-2 rounded-lg border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-rose-50 dark:hover:bg-rose-950/40 hover:text-rose-700 dark:hover:text-rose-400 hover:border-rose-300 dark:hover:border-rose-800 transition-colors cursor-pointer"
                            >
                                <SignOut size={18} weight="bold" aria-hidden="true" />
                            </button>
                        {/if}
                    </div>
                </nav>

                <button
                    bind:this={mobileTrigger}
                    type="button"
                    onclick={() => (mobileOpen = !mobileOpen)}
                    class="lg:hidden inline-flex items-center justify-center min-h-[44px] min-w-[44px] p-2.5 rounded-lg text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                    aria-label={mobileOpen ? 'Tutup Menu' : 'Buka Menu'}
                    aria-expanded={mobileOpen}
                    aria-controls="mobile-nav-menu"
                >
                    {#if mobileOpen}
                        <X size={20} weight="bold" aria-hidden="true" />
                    {:else}
                        <List size={20} weight="bold" aria-hidden="true" />
                    {/if}
                </button>
            </div>
        </div>

        {#if mobileOpen}
            <nav id="mobile-nav-menu" aria-label="Navigasi Mobile" class="lg:hidden border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-4 space-y-1.5 text-sm">
                <Link href="/" onclick={closeMobile} class="block px-3 py-2.5 rounded-lg font-medium {currentPath === '/' ? 'scms-accent-active font-semibold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800'}">
                    {t('home')}
                </Link>
                {#if user}
                    <Link href="/dashboard" onclick={closeMobile} class="block px-3 py-2.5 rounded-lg font-medium {currentPath === 'dashboard' ? 'scms-accent-active font-semibold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800'}">
                        {t('my_events')}
                    </Link>
                    <Link href="/notifications" onclick={closeMobile} class="block px-3 py-2.5 rounded-lg font-medium {currentPath === 'notifications' ? 'scms-accent-active font-semibold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800'}">
                        {t('notifications')}
                    </Link>
                    <Link href="/profile" onclick={closeMobile} class="block px-3 py-2.5 rounded-lg font-medium {currentPath === 'profile' ? 'scms-accent-active font-semibold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800'}">
                        {t('profile')}
                    </Link>
                    {#if user.role === 'admin'}
                        <Link href="/admin/dashboard" onclick={closeMobile} class="block px-3 py-2.5 rounded-lg font-semibold scms-accent-active">
                            {t('admin_panel')}
                        </Link>
                    {/if}
                {/if}
                <Link href="/settings" onclick={closeMobile} class="block px-3 py-2.5 rounded-lg font-medium {currentPath === 'settings' ? 'scms-accent-active font-semibold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800'}">
                    {t('settings') ?? 'Pengaturan'}
                </Link>
                {#if user}
                    <button type="button" onclick={logout} class="w-full text-left px-3 py-2.5 rounded-lg font-medium text-rose-700 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 cursor-pointer">
                        {t('logout')}
                    </button>
                {:else}
                    <Link href="/login" onclick={closeMobile} class="block px-3 py-2.5 rounded-lg font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">
                        {t('login')}
                    </Link>
                    <Link href="/register" onclick={closeMobile} class="block px-3 py-2.5 rounded-lg font-semibold scms-accent-bg text-center">
                        {t('register')}
                    </Link>
                {/if}
                <div class="pt-3 mt-2 border-t border-slate-100 dark:border-slate-800 flex flex-wrap gap-2">
                    <a href="/locale/id" hreflang="id" aria-current={locale === 'id' ? 'page' : undefined} class="flex-1 inline-flex items-center justify-center min-h-[44px] px-3 py-2 rounded-lg border text-xs font-semibold {locale === 'id' ? 'scms-accent-bg border-transparent' : 'border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200'}">
                        Bahasa Indonesia
                    </a>
                    <a href="/locale/en" hreflang="en" aria-current={locale === 'en' ? 'page' : undefined} class="flex-1 inline-flex items-center justify-center min-h-[44px] px-3 py-2 rounded-lg border text-xs font-semibold {locale === 'en' ? 'scms-accent-bg border-transparent' : 'border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200'}">
                        English
                    </a>
                    <button
                        type="button"
                        onclick={toggleTheme}
                        aria-label={isDark ? 'Aktifkan Mode Terang' : 'Aktifkan Mode Gelap'}
                        class="min-h-[44px] px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                    >
                        {isDark ? 'Mode Terang' : 'Mode Gelap'}
                    </button>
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
                    {t('participants') ?? 'Peserta'}
                </Link>
                <Link
                    href="/admin/registrations"
                    aria-current={currentPath.startsWith('admin/registrations') ? 'page' : undefined}
                    class="px-3 py-1.5 rounded-lg transition-colors {currentPath.startsWith('admin/registrations') ? 'bg-white/15 text-white font-semibold' : 'text-slate-300 hover:text-white hover:bg-white/10'}"
                >
                    {t('registrations')} &amp; Verifikasi
                </Link>
                <a
                    href="/admin/export/participants"
                    class="ml-auto inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 text-white hover:bg-emerald-500 text-xs font-semibold transition-colors"
                >
                    <DownloadSimple size={15} weight="bold" aria-hidden="true" />
                    {t('export_excel')}
                </a>
            </div>
        </nav>
    {/if}

    <main id="main-content" tabindex="-1" class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 focus:outline-none">
        {#if flash.success}
            <div role="status" class="mb-5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-emerald-900 dark:text-emerald-200 text-sm flex items-start gap-2.5">
                <svg class="w-5 h-5 text-emerald-700 dark:text-emerald-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{flash.success}</span>
            </div>
        {/if}

        {#if flash.error}
            <div role="alert" class="mb-5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 px-4 py-3 text-rose-900 dark:text-rose-200 text-sm flex items-start gap-2.5">
                <svg class="w-5 h-5 text-rose-700 dark:text-rose-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{flash.error}</span>
            </div>
        {/if}

        {#if errorList.length > 0}
            <div role="alert" class="mb-5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 px-4 py-3.5 text-rose-900 dark:text-rose-200 text-sm">
                <p class="font-semibold mb-1">Periksa kembali input Anda:</p>
                <ul class="list-disc list-inside space-y-0.5 text-rose-800 dark:text-rose-300">
                    {#each errorList as err}
                        <li>{err}</li>
                    {/each}
                </ul>
            </div>
        {/if}

        {@render children()}
    </main>

    <footer class="bg-white dark:bg-slate-900 border-t border-slate-200/90 dark:border-slate-800 py-6 text-center text-xs text-slate-600 dark:text-slate-400">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            &copy; {new Date().getFullYear()} Fakultas Sains dan Teknologi | Seminar and Conference Management System
        </div>
    </footer>
</div>
