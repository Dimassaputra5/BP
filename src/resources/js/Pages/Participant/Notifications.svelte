<script>
    import { page, router } from '@inertiajs/svelte';
    import AppLayout from '../../Layouts/AppLayout.svelte';
    import Pagination from '../../Components/Pagination.svelte';
    import { formatDateTime } from '../../utils/format';

    let { notifications } = $props();
    const tr = $derived($page.props.translations ?? {});
    let markingId = $state(null);

    function markRead(id) {
        if (markingId === id) return;
        router.post(`/notifications/${id}/read`, {}, {
            preserveScroll: true,
            onStart: () => (markingId = id),
            onFinish: () => (markingId = null),
        });
    }
</script>

<AppLayout title={tr.notifications ?? 'Notifikasi'}>
    <div class="mb-6">
        <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-slate-100">{tr.notifications ?? 'Notifikasi'}</h1>
        <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">{tr.notifications_subtitle ?? 'Pembaruan status pendaftaran, pembayaran, makalah, dan sertifikat Anda.'}</p>
    </div>

    <div class="space-y-3">
        {#if notifications.data && notifications.data.length > 0}
            {#each notifications.data as notif}
                <article class="rounded-2xl border p-4 sm:p-5 flex flex-wrap sm:flex-nowrap justify-between items-start gap-4 transition-colors {notif.is_read
                    ? 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-700/90'
                    : 'bg-indigo-50/50 dark:bg-slate-800/80 border-indigo-200 dark:border-slate-700'}">
                    <div class="min-w-0">
                        <p class="text-xs text-slate-600 dark:text-slate-400 uppercase font-medium tabular-nums flex items-center gap-2">
                            {#if !notif.is_read}
                                <span class="inline-block h-2 w-2 rounded-full scms-accent-bg" aria-hidden="true"></span>
                                <span class="sr-only">Belum dibaca</span>
                            {/if}
                            <span>{notif.type}</span>
                            <span aria-hidden="true">&bull;</span>
                            <span>{formatDateTime(notif.created_at)}</span>
                        </p>
                        <h2 class="font-bold text-slate-900 dark:text-slate-100 mt-1">{notif.title}</h2>
                        <p class="text-sm text-slate-700 dark:text-slate-300 mt-0.5 leading-relaxed">{notif.message}</p>
                    </div>
                    {#if !notif.is_read}
                        <button
                            type="button"
                            onclick={() => markRead(notif.id)}
                            disabled={markingId === notif.id}
                            class="scms-btn-primary shrink-0 px-3.5 py-2 text-xs"
                        >
                            {markingId === notif.id ? (tr.processing ?? 'Memproses...') : (tr.mark_as_read ?? 'Tandai Dibaca')}
                        </button>
                    {/if}
                </article>
            {/each}
        {:else}
            <div class="scms-card p-10 text-center text-slate-600 dark:text-slate-400 text-sm">{tr.no_notifications ?? 'Belum ada notifikasi.'}</div>
        {/if}
    </div>

    <Pagination links={notifications.links} />
</AppLayout>
