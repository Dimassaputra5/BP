<script>
    import { Link, page, router, useForm } from '@inertiajs/svelte';
    import AppLayout from '../../Layouts/AppLayout.svelte';
    import { formatCurrency, formatDateTime, formatTime } from '../../utils/format';

    let { event, userRegistration = null } = $props();

    const user = $derived($page.props.auth?.user ?? null);
    const tr = $derived($page.props.translations ?? {});

    let registering = $state(false);

    const reviewForm = useForm({
        rating: 5,
        comment: '',
    });

    function registerEvent() {
        if (registering) return;
        router.post(
            `/events/${event.id}/register`,
            {},
            {
                onStart: () => (registering = true),
                onFinish: () => (registering = false),
            }
        );
    }

    function submitReview(e) {
        e.preventDefault();
        $reviewForm.post(`/events/${event.id}/reviews`, {
            preserveScroll: true,
            onSuccess: () => $reviewForm.reset('comment'),
        });
    }
</script>

<AppLayout title={event.title}>
    <div class="mb-4">
        <Link href="/" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 dark:text-slate-400 hover:underline transition-colors">
            <span aria-hidden="true">&larr;</span> Kembali ke Daftar Kegiatan
        </Link>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 space-y-6">
            <article class="scms-card overflow-hidden">
                {#if event.banner_url}
                    <img
                        src="/storage/{event.banner_url}"
                        alt={event.title}
                        width="1200"
                        height="540"
                        fetchpriority="high"
                        class="w-full h-64 sm:h-72 object-cover"
                    />
                {/if}
                <div class="p-6 sm:p-7">
                    <div class="flex flex-wrap gap-2 mb-3.5">
                        <span class="px-3 py-1 rounded-full text-xs font-semibold scms-accent-active border border-[var(--scms-accent-border)]">
                            {event.category?.localized_name}
                        </span>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 uppercase">
                            {event.event_type}
                        </span>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 uppercase">
                            {event.status}
                        </span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-slate-100 mb-2">{event.title}</h1>
                    {#if event.theme}
                        <p class="scms-accent-link font-semibold text-sm mb-4">Tema: {event.theme}</p>
                    {/if}
                    <div class="text-slate-700 dark:text-slate-300 text-sm sm:text-[15px] leading-relaxed whitespace-pre-line max-w-[70ch]">
                        {event.description}
                    </div>
                </div>
            </article>

            <section class="scms-card p-6 sm:p-7" aria-labelledby="rundown-heading">
                <h2 id="rundown-heading" class="text-xl font-bold text-slate-900 dark:text-slate-100 mb-4">{tr.rundown ?? 'Jadwal & Rundown Kegiatan'}</h2>
                {#if event.schedules && event.schedules.length > 0}
                    <ol class="space-y-3">
                        {#each event.schedules as schedule}
                            <li class="p-4 rounded-xl bg-slate-50/80 dark:bg-slate-800/60 border border-slate-200/90 dark:border-slate-700">
                                <p class="text-xs font-semibold scms-accent-link tabular-nums mb-1">
                                    {formatDateTime(schedule.start_time)} - {formatTime(schedule.end_time)} WIB
                                    {#if schedule.room_or_link}
                                        <span class="text-slate-400 dark:text-slate-500 mx-1.5">|</span>
                                        <span class="text-slate-700 dark:text-slate-300">{schedule.room_or_link}</span>
                                    {/if}
                                </p>
                                <h3 class="font-bold text-slate-900 dark:text-slate-100 text-base">{schedule.session_title}</h3>
                                {#if schedule.description}
                                    <p class="text-sm text-slate-600 dark:text-slate-400 mt-1 leading-relaxed">{schedule.description}</p>
                                {/if}
                                {#if schedule.speaker || schedule.moderator_name}
                                    <div class="mt-2.5 pt-2.5 border-t border-slate-200/70 dark:border-slate-700 flex flex-wrap gap-x-5 gap-y-1 text-xs text-slate-600 dark:text-slate-400">
                                        {#if schedule.speaker}
                                            <span><strong class="text-slate-800 dark:text-slate-200">Narasumber:</strong> {schedule.speaker.name} ({schedule.speaker.position}, {schedule.speaker.institution})</span>
                                        {/if}
                                        {#if schedule.moderator_name}
                                            <span><strong class="text-slate-800 dark:text-slate-200">Moderator:</strong> {schedule.moderator_name}</span>
                                        {/if}
                                    </div>
                                {/if}
                            </li>
                        {/each}
                    </ol>
                {:else}
                    <p class="text-sm text-slate-600 dark:text-slate-400">Jadwal rundown belum ditambahkan.</p>
                {/if}
            </section>

            <section class="scms-card p-6 sm:p-7" aria-labelledby="committee-heading">
                <h2 id="committee-heading" class="text-xl font-bold text-slate-900 dark:text-slate-100 mb-4">{tr.committee_list ?? 'Panitia & Moderator'}</h2>
                {#if event.committees && event.committees.length > 0}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        {#each event.committees as member}
                            <div class="p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/60 text-sm">
                                <p class="font-semibold text-slate-900 dark:text-slate-100">{member.name}</p>
                                <p class="text-xs text-slate-600 dark:text-slate-400 uppercase mt-0.5">
                                    {member.committee_role}{member.institution ? `, ${member.institution}` : ''}
                                </p>
                            </div>
                        {/each}
                    </div>
                {:else}
                    <p class="text-sm text-slate-600 dark:text-slate-400">Data panitia &amp; moderator belum dicantumkan.</p>
                {/if}
            </section>

            <section class="scms-card p-6 sm:p-7" aria-labelledby="reviews-heading">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <h2 id="reviews-heading" class="text-xl font-bold text-slate-900 dark:text-slate-100">{tr.reviews ?? 'Rating & Komentar Peserta'}</h2>
                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 text-xs font-bold text-amber-900 dark:text-amber-300 tabular-nums">
                        <span aria-hidden="true">★</span> {event.average_rating ?? 0} / 5 ({event.reviews?.length ?? 0})
                    </span>
                </div>

                {#if user && userRegistration?.registration_status === 'approved'}
                    <form onsubmit={submitReview} class="mb-6 p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-3">
                        <div class="flex flex-wrap items-center gap-3">
                            <label class="text-sm font-semibold text-slate-800 dark:text-slate-200" for="rating">Rating:</label>
                            <select id="rating" bind:value={$reviewForm.rating} class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-1.5 text-sm text-slate-900 dark:text-slate-100">
                                {#each [5, 4, 3, 2, 1] as star}
                                    <option value={star}>{star} Bintang</option>
                                {/each}
                            </select>
                        </div>
                        <div>
                            <label for="review-comment" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Komentar / Kesan Anda</label>
                            <textarea
                                id="review-comment"
                                bind:value={$reviewForm.comment}
                                rows="2"
                                required
                                aria-invalid={$reviewForm.errors.comment ? 'true' : undefined}
                                aria-describedby={$reviewForm.errors.comment ? 'comment-error' : undefined}
                                placeholder="Tulis komentar atau kesan Anda..."
                                class="scms-input"
                            ></textarea>
                            {#if $reviewForm.errors.comment}
                                <p id="comment-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$reviewForm.errors.comment}</p>
                            {/if}
                        </div>
                        <button type="submit" disabled={$reviewForm.processing} class="scms-btn-primary py-2">
                            {$reviewForm.processing ? 'Mengirim...' : (tr.submit_review ?? 'Kirim Ulasan')}
                        </button>
                    </form>
                {/if}

                <div class="space-y-3">
                    {#if event.reviews && event.reviews.length > 0}
                        {#each event.reviews as review}
                            <div class="p-4 rounded-xl border border-slate-200/80 dark:border-slate-700 bg-white dark:bg-slate-800/40">
                                <div class="flex justify-between items-center text-xs mb-1.5">
                                    <span class="font-semibold text-slate-900 dark:text-slate-100">{review.user?.name}</span>
                                    <span class="text-amber-700 dark:text-amber-400 font-bold" aria-label="Rating {review.rating} dari 5">
                                        {'★'.repeat(review.rating)}
                                    </span>
                                </div>
                                <p class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed">{review.comment}</p>
                            </div>
                        {/each}
                    {:else}
                        <p class="text-sm text-slate-600 dark:text-slate-400">Belum ada ulasan peserta.</p>
                    {/if}
                </div>
            </section>
        </div>

        <aside aria-label="Informasi dan Pendaftaran Kegiatan">
            <div class="scms-card p-6 sticky top-20 space-y-5">
                <h2 class="font-bold text-lg text-slate-900 dark:text-slate-100 border-b border-slate-100 dark:border-slate-800 pb-3">Informasi Kegiatan</h2>
                <dl class="space-y-3 text-sm tabular-nums">
                    <div>
                        <dt class="text-slate-600 dark:text-slate-400 text-xs font-medium">Mulai</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 mt-0.5">{formatDateTime(event.start_date)} WIB</dd>
                    </div>
                    <div>
                        <dt class="text-slate-600 dark:text-slate-400 text-xs font-medium">Selesai</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 mt-0.5">{formatDateTime(event.end_date)} WIB</dd>
                    </div>
                    <div>
                        <dt class="text-slate-600 dark:text-slate-400 text-xs font-medium">Lokasi</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 mt-0.5">{event.location}</dd>
                    </div>
                    {#if event.is_online && event.meeting_url && userRegistration?.registration_status === 'approved'}
                        <div>
                            <dt class="text-slate-600 dark:text-slate-400 text-xs font-medium">Link Online</dt>
                            <dd class="mt-0.5">
                                <a href={event.meeting_url} target="_blank" rel="noopener noreferrer" class="scms-accent-link font-medium underline break-all">
                                    {event.meeting_url}
                                </a>
                            </dd>
                        </div>
                    {/if}
                    <div class="pt-2 border-t border-slate-100 dark:border-slate-800">
                        <dt class="text-slate-600 dark:text-slate-400 text-xs font-medium">Biaya Pendaftaran</dt>
                        <dd class="font-extrabold text-xl mt-0.5 {Number(event.registration_fee) > 0 ? 'text-amber-800 dark:text-amber-400' : 'text-emerald-700 dark:text-emerald-400'}">
                            {formatCurrency(event.registration_fee, tr.free ?? 'Gratis')}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-600 dark:text-slate-400 text-xs font-medium">Kuota</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 mt-0.5">{event.registrations_count ?? 0} / {event.quota} peserta</dd>
                    </div>
                </dl>

                {#if user}
                    {#if userRegistration}
                        <div class="p-4 rounded-xl scms-accent-active border border-[var(--scms-accent-border)] text-xs space-y-1.5">
                            <p class="font-bold text-sm">
                                {tr.already_registered ?? 'Sudah Terdaftar'}
                            </p>
                            <p class="font-mono">{userRegistration.registration_code}</p>
                            <p>Status: <strong class="uppercase">{userRegistration.registration_status}</strong></p>
                            <Link href="/dashboard" class="inline-flex items-center gap-1 mt-1 font-semibold underline">
                                Kelola di Dashboard Saya <span aria-hidden="true">&rarr;</span>
                            </Link>
                        </div>
                    {:else if ['published', 'ongoing'].includes(event.status)}
                        <button type="button" onclick={registerEvent} disabled={registering} class="scms-btn-primary w-full py-2.5">
                            {registering ? (tr.processing ?? 'Memproses...') : (tr.register_now ?? 'Daftar Sekarang')}
                        </button>
                    {:else}
                        <div class="w-full py-2.5 px-3 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-center text-sm font-semibold">
                            Pendaftaran Ditutup
                        </div>
                    {/if}
                {:else if ['published', 'ongoing'].includes(event.status)}
                    <Link href="/login" class="scms-btn-primary w-full py-2.5">
                        {tr.login ?? 'Masuk'} untuk Mendaftar
                    </Link>
                {:else}
                    <div class="w-full py-2.5 px-3 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-center text-sm font-semibold">
                        Pendaftaran Ditutup
                    </div>
                {/if}
            </div>
        </aside>
    </div>
</AppLayout>
