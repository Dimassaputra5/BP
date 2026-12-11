<script>
    import { Link, page, router } from '@inertiajs/svelte';
    import AppLayout from '../../Layouts/AppLayout.svelte';
    import Pagination from '../../Components/Pagination.svelte';
    import { formatCurrency, formatDateTime } from '../../utils/format';

    let { events, categories = [], speakers = [], filters = {} } = $props();

    const tr = $derived($page.props.translations ?? {});
    let q = $state(filters.q ?? '');
    let category_id = $state(filters.category_id ?? '');
    let speaker_id = $state(filters.speaker_id ?? '');
    let date_from = $state(filters.date_from ?? '');

    function applyFilter(e) {
        e.preventDefault();
        router.get('/', { q, category_id, speaker_id, date_from }, { preserveState: true, replace: true });
    }

    function resetFilter() {
        q = '';
        category_id = '';
        speaker_id = '';
        date_from = '';
        router.get('/');
    }
</script>

<AppLayout>
    <section class="scms-hero relative overflow-hidden rounded-2xl bg-slate-900 dark:bg-slate-900 text-white px-6 py-8 sm:px-10 sm:py-11 mb-7 border border-slate-800 shadow-[0_6px_24px_-8px_rgba(15,23,42,0.28)]">
        <div class="relative max-w-3xl">
            <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-white mb-3">
                {tr.hero_title ?? 'Platform Seminar & Konferensi Akademik'}
            </h1>
            {#if tr.hero_subtitle}
                <p class="text-indigo-100/95 text-sm sm:text-base leading-relaxed max-w-2xl">
                    {tr.hero_subtitle}
                </p>
            {/if}
        </div>
    </section>

    <form
        onsubmit={applyFilter}
        aria-label="Filter Kegiatan"
        class="scms-card p-4 sm:p-5 mb-7 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end"
    >
        <div class="sm:col-span-2">
            <label for="filter-q" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Pencarian</label>
            <input
                id="filter-q"
                type="text"
                bind:value={q}
                placeholder={tr.search_placeholder ?? 'Cari judul atau tema kegiatan...'}
                class="scms-input"
            />
        </div>

        <div>
            <label for="filter-category" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kategori</label>
            <select id="filter-category" bind:value={category_id} class="scms-input">
                <option value="">{tr.all_categories ?? 'Semua Kategori'}</option>
                {#each categories as category}
                    <option value={String(category.id)}>{category.localized_name}</option>
                {/each}
            </select>
        </div>

        <div>
            <label for="filter-speaker" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Narasumber</label>
            <select id="filter-speaker" bind:value={speaker_id} class="scms-input">
                <option value="">{tr.all_speakers ?? 'Semua Narasumber'}</option>
                {#each speakers as speaker}
                    <option value={String(speaker.id)}>{speaker.name}</option>
                {/each}
            </select>
        </div>

        <div>
            <label for="filter-date" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Mulai Tanggal</label>
            <input id="filter-date" type="date" bind:value={date_from} class="scms-input tabular-nums" />
        </div>

        <div class="flex gap-2">
            <button type="submit" class="scms-btn-primary flex-1 py-2">
                {tr.filter ?? 'Filter'}
            </button>
            <button type="button" onclick={resetFilter} class="scms-btn-secondary px-3 py-2">
                {tr.reset ?? 'Reset'}
            </button>
        </div>
    </form>

    {#if !events.data || events.data.length === 0}
        <div class="scms-card p-12 text-center">
            <p class="text-base font-semibold text-slate-800 dark:text-slate-200 mb-1">{tr.no_events ?? 'Belum ada kegiatan yang sesuai.'}</p>
            <p class="text-sm text-slate-600 dark:text-slate-400 mb-4">Coba ubah kata kunci atau reset filter pencarian Anda.</p>
            <button type="button" onclick={resetFilter} class="scms-btn-secondary text-xs py-2">
                {tr.reset ?? 'Reset Filter'}
            </button>
        </div>
    {:else}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {#each events.data as event, idx}
                <article class="scms-card overflow-hidden hover:shadow-[0_10px_24px_-10px_rgba(15,23,42,0.14)] hover:border-slate-300/90 dark:hover:border-slate-700 transition-all flex flex-col">
                    <div class="h-44 bg-slate-100 dark:bg-slate-800 relative overflow-hidden">
                        {#if event.banner_url}
                            <img
                                src="/storage/{event.banner_url}"
                                alt={event.title}
                                width="640"
                                height="360"
                                loading={idx < 2 ? 'eager' : 'lazy'}
                                fetchpriority={idx === 0 ? 'high' : undefined}
                                class="w-full h-full object-cover"
                            />
                        {:else}
                            <div class="w-full h-full flex items-center justify-center bg-slate-100 dark:bg-slate-800 scms-accent-link font-bold uppercase text-xs tracking-widest">
                                {event.event_type}
                            </div>
                        {/if}
                        <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-xs font-semibold bg-white/95 dark:bg-slate-900/95 scms-accent-link border border-slate-200/80 dark:border-slate-700 shadow-xs">
                            {event.category?.localized_name}
                        </span>
                        <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-xs font-semibold tabular-nums shadow-xs {Number(event.registration_fee) > 0 ? 'bg-amber-800 text-white' : 'bg-emerald-700 text-white'}">
                            {formatCurrency(event.registration_fee, tr.free ?? 'Gratis')}
                        </span>
                    </div>

                    <div class="p-5 flex-1 flex flex-col">
                        <h2 class="font-bold text-lg text-slate-900 dark:text-slate-100 line-clamp-2 leading-snug mb-1.5">
                            <Link href="/events/{event.slug}" class="hover:underline">
                                {event.title}
                            </Link>
                        </h2>
                        {#if event.theme}
                            <p class="text-xs scms-accent-link font-medium mb-2 line-clamp-1">{event.theme}</p>
                        {/if}
                        <p class="text-sm text-slate-600 dark:text-slate-400 line-clamp-2 mb-4 leading-relaxed">{event.description}</p>

                        <dl class="mt-auto space-y-1.5 text-xs text-slate-600 dark:text-slate-400 border-t border-slate-100 dark:border-slate-800 pt-3.5 tabular-nums">
                            <div class="flex gap-1.5">
                                <dt class="font-semibold text-slate-700 dark:text-slate-300 shrink-0">Tanggal:</dt>
                                <dd>{formatDateTime(event.start_date)} WIB</dd>
                            </div>
                            <div class="flex gap-1.5">
                                <dt class="font-semibold text-slate-700 dark:text-slate-300 shrink-0">Lokasi:</dt>
                                <dd class="truncate">{event.location}</dd>
                            </div>
                            <div class="flex gap-1.5">
                                <dt class="font-semibold text-slate-700 dark:text-slate-300 shrink-0">Peserta:</dt>
                                <dd>{event.registrations_count ?? 0} / {event.quota}</dd>
                            </div>
                        </dl>

                        <Link href="/events/{event.slug}" class="scms-btn-primary mt-4 w-full py-2 text-sm">
                            {tr.view_detail ?? 'Lihat Detail'}
                        </Link>
                    </div>
                </article>
            {/each}
        </div>

        <Pagination links={events.links} />
    {/if}
</AppLayout>
