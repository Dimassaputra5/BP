<script>
    import { Link, page, router } from '@inertiajs/svelte';
    import AppLayout from '../../../Layouts/AppLayout.svelte';
    import { toDateTimeLocal } from '../../../utils/format';

    let { event = null, categories = [] } = $props();
    const formErrors = $derived($page.props.errors ?? {});
    const isEdit = $derived(Boolean(event?.id));

    let title = $state(event?.title ?? '');
    let category_id = $state(String(event?.category_id ?? categories[0]?.id ?? ''));
    let event_type = $state(event?.event_type ?? 'seminar');
    let status = $state(event?.status ?? 'published');
    let theme = $state(event?.theme ?? '');
    let description = $state(event?.description ?? '');
    let start_date = $state(toDateTimeLocal(event?.start_date));
    let end_date = $state(toDateTimeLocal(event?.end_date));
    let location = $state(event?.location ?? '');
    let meeting_url = $state(event?.meeting_url ?? '');
    let is_online = $state(Boolean(event?.is_online));
    let registration_fee = $state(event?.registration_fee ?? 0);
    let quota = $state(event?.quota ?? 100);
    let bannerFile = $state(null);
    let processing = $state(false);

    function submit(e) {
        e.preventDefault();
        if (processing) return;
        const formData = new FormData();
        formData.append('title', title);
        formData.append('category_id', category_id);
        formData.append('event_type', event_type);
        formData.append('status', status);
        formData.append('theme', theme);
        formData.append('description', description);
        formData.append('start_date', start_date);
        formData.append('end_date', end_date);
        formData.append('location', location);
        formData.append('meeting_url', meeting_url ?? '');
        formData.append('is_online', is_online ? '1' : '0');
        formData.append('registration_fee', String(registration_fee));
        formData.append('quota', String(quota));
        if (bannerFile) formData.append('banner', bannerFile);

        const options = {
            forceFormData: true,
            onStart: () => (processing = true),
            onFinish: () => (processing = false),
        };

        if (isEdit) {
            formData.append('_method', 'PUT');
            router.post(`/admin/events/${event.id}`, formData, options);
        } else {
            router.post('/admin/events', formData, options);
        }
    }
</script>

<AppLayout title="{isEdit ? 'Edit' : 'Buat'} Kegiatan | Admin">
    <div class="max-w-3xl mx-auto">
        <div class="mb-4">
            <Link href="/admin/events" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 dark:text-slate-400 hover:text-[var(--scms-accent-text,#4338ca)] dark:text-[var(--scms-accent-text-dark,#a5b4fc)] transition-colors">
                <span aria-hidden="true">&larr;</span> Kembali ke Kelola Kegiatan
            </Link>
        </div>

        <div class="scms-card p-6 sm:p-8">
            <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100 mb-6">{isEdit ? 'Edit Kegiatan' : 'Buat Kegiatan Baru'}</h1>

            <form onsubmit={submit} class="space-y-4">
                <div>
                    <label class="scms-label" for="title">Judul Kegiatan</label>
                    <input id="title" type="text" bind:value={title} required aria-invalid={Boolean(formErrors.title)} aria-describedby={formErrors.title ? 'title-error' : undefined} class="scms-input" />
                    {#if formErrors.title}<p id="title-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{formErrors.title}</p>{/if}
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="scms-label" for="category_id">Kategori</label>
                        <select id="category_id" bind:value={category_id} required class="scms-input">
                            {#each categories as category}
                                <option value={String(category.id)}>{category.name_id}</option>
                            {/each}
                        </select>
                    </div>
                    <div>
                        <label class="scms-label" for="event_type">Tipe Kegiatan</label>
                        <select id="event_type" bind:value={event_type} required class="scms-input">
                            {#each ['seminar', 'workshop', 'webinar', 'conference'] as type}
                                <option value={type}>{type[0].toUpperCase() + type.slice(1)}</option>
                            {/each}
                        </select>
                    </div>
                    <div>
                        <label class="scms-label" for="status">Status</label>
                        <select id="status" bind:value={status} required class="scms-input">
                            {#each ['draft', 'published', 'ongoing', 'completed', 'cancelled'] as st}
                                <option value={st}>{st[0].toUpperCase() + st.slice(1)}</option>
                            {/each}
                        </select>
                    </div>
                </div>

                <div>
                    <label class="scms-label" for="theme">Tema Kegiatan</label>
                    <input id="theme" type="text" bind:value={theme} class="scms-input" />
                </div>

                <div>
                    <label class="scms-label" for="description">Deskripsi</label>
                    <textarea id="description" bind:value={description} rows="4" required class="scms-input"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="scms-label" for="start_date">Tanggal &amp; Waktu Mulai</label>
                        <input id="start_date" type="datetime-local" bind:value={start_date} required class="scms-input tabular-nums" />
                    </div>
                    <div>
                        <label class="scms-label" for="end_date">Tanggal &amp; Waktu Selesai</label>
                        <input id="end_date" type="datetime-local" bind:value={end_date} required class="scms-input tabular-nums" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="scms-label" for="location">Lokasi / Ruangan</label>
                        <input id="location" type="text" bind:value={location} required class="scms-input" />
                    </div>
                    <div>
                        <label class="scms-label" for="meeting_url">Link Meeting Online (opsional)</label>
                        <input id="meeting_url" type="url" bind:value={meeting_url} aria-invalid={Boolean(formErrors.meeting_url)} aria-describedby={formErrors.meeting_url ? 'meeting_url-error' : undefined} class="scms-input" />
                        {#if formErrors.meeting_url}<p id="meeting_url-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{formErrors.meeting_url}</p>{/if}
                    </div>
                </div>

                <label class="inline-flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-300 cursor-pointer select-none">
                    <input type="checkbox" bind:checked={is_online} class="h-4 w-4 rounded border-slate-300 text-[var(--scms-accent-text,#4338ca)] dark:text-[var(--scms-accent-text-dark,#a5b4fc)]" />
                    <span>Kegiatan dilaksanakan secara Online</span>
                </label>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="scms-label" for="registration_fee">Biaya Pendaftaran (Rp, 0 jika gratis)</label>
                        <input id="registration_fee" type="number" min="0" step="1000" bind:value={registration_fee} required class="scms-input tabular-nums" />
                    </div>
                    <div>
                        <label class="scms-label" for="quota">Kuota Peserta</label>
                        <input id="quota" type="number" min="1" bind:value={quota} required class="scms-input tabular-nums" />
                    </div>
                </div>

                <div>
                    <label class="scms-label" for="banner">
                        Banner Kegiatan (opsional) <span class="text-xs font-normal text-slate-600 dark:text-slate-400">(JPG, PNG, WEBP, maks. 5 MB)</span>
                    </label>
                    <input
                        id="banner"
                        type="file"
                        accept="image/*"
                        onchange={(e) => (bannerFile = e.currentTarget.files?.[0] ?? null)}
                        class="block w-full text-xs text-slate-700 dark:text-slate-300 bg-white dark:bg-slate-900 border border-slate-300 rounded-lg p-1.5 cursor-pointer file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-[var(--scms-accent)] file:text-white hover:file:bg-[var(--scms-accent-hover)] file:cursor-pointer"
                    />
                </div>

                <div class="flex flex-wrap gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <button type="submit" disabled={processing} class="scms-btn-primary px-5">
                        {processing ? 'Menyimpan...' : 'Simpan Kegiatan'}
                    </button>
                    <Link href="/admin/events" class="scms-btn-secondary px-5">Batal</Link>
                </div>
            </form>
        </div>
    </div>
</AppLayout>
