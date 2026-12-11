<script>
    import { page, router } from '@inertiajs/svelte';
    import { PencilSimple, Trash } from 'phosphor-svelte';
    import AppLayout from '../../../Layouts/AppLayout.svelte';
    import ConfirmModal from '../../../Components/ConfirmModal.svelte';
    import Pagination from '../../../Components/Pagination.svelte';

    let { speakers } = $props();
    const formErrors = $derived($page.props.errors ?? {});
    let editingId = $state(null);
    let deleteTarget = $state(null);
    let name = $state('');
    let institution = $state('');
    let position = $state('');
    let short_bio = $state('');
    let photoFile = $state(null);
    let photoInput;
    let processing = $state(false);

    function startEdit(speaker) {
        editingId = speaker.id;
        name = speaker.name;
        institution = speaker.institution;
        position = speaker.position;
        short_bio = speaker.short_bio ?? '';
        photoFile = null;
        if (photoInput) photoInput.value = '';
    }

    function resetForm() {
        editingId = null;
        name = '';
        institution = '';
        position = '';
        short_bio = '';
        photoFile = null;
        if (photoInput) photoInput.value = '';
    }

    function submit(e) {
        e.preventDefault();
        if (processing) return;

        const formData = new FormData();
        formData.append('name', name);
        formData.append('institution', institution);
        formData.append('position', position);
        formData.append('short_bio', short_bio);
        if (photoFile) formData.append('photo', photoFile);

        const options = {
            forceFormData: true,
            preserveScroll: true,
            onStart: () => (processing = true),
            onFinish: () => (processing = false),
            onSuccess: () => resetForm(),
        };

        if (editingId) {
            formData.append('_method', 'PUT');
            router.post(`/admin/speakers/${editingId}`, formData, options);
        } else {
            router.post('/admin/speakers', formData, options);
        }
    }

    function confirmDelete() {
        if (!deleteTarget) return;
        router.delete(`/admin/speakers/${deleteTarget.id}`, {
            preserveScroll: true,
            onFinish: () => (deleteTarget = null),
        });
    }
</script>

<AppLayout title="Kelola Narasumber | Admin">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="scms-card p-6">
            <h1 class="text-lg font-bold text-slate-900 dark:text-slate-100 mb-4">{editingId ? 'Edit Narasumber' : 'Tambah Narasumber'}</h1>
            <form onsubmit={submit} class="space-y-3.5">
                <div>
                    <label class="scms-label text-xs" for="name">Nama Lengkap &amp; Gelar</label>
                    <input id="name" type="text" bind:value={name} required aria-invalid={Boolean(formErrors.name)} aria-describedby={formErrors.name ? 'speaker-name-error' : undefined} class="scms-input" />
                    {#if formErrors.name}<p id="speaker-name-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{formErrors.name}</p>{/if}
                </div>
                <div>
                    <label class="scms-label text-xs" for="institution">Institusi</label>
                    <input id="institution" type="text" bind:value={institution} required class="scms-input" />
                </div>
                <div>
                    <label class="scms-label text-xs" for="position">Jabatan</label>
                    <input id="position" type="text" bind:value={position} required class="scms-input" />
                </div>
                <div>
                    <label class="scms-label text-xs" for="short_bio">Profil Singkat</label>
                    <textarea id="short_bio" bind:value={short_bio} rows="3" class="scms-input"></textarea>
                </div>
                <div>
                    <label class="scms-label text-xs" for="photo">
                        Foto (opsional) <span class="font-normal text-slate-600 dark:text-slate-400">(JPG, PNG, WEBP, maks. 2 MB)</span>
                    </label>
                    <input
                        id="photo"
                        type="file"
                        accept="image/*"
                        bind:this={photoInput}
                        onchange={(e) => (photoFile = e.currentTarget.files?.[0] ?? null)}
                        class="block w-full text-xs text-slate-700 dark:text-slate-300 bg-white dark:bg-slate-900 border border-slate-300 rounded-lg p-1.5 cursor-pointer file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-[var(--scms-accent)] file:text-white hover:file:bg-[var(--scms-accent-hover)] file:cursor-pointer"
                    />
                </div>
                <div class="flex gap-2 pt-1">
                    <button type="submit" disabled={processing} class="scms-btn-primary flex-1 py-2">
                        {processing ? 'Menyimpan...' : (editingId ? 'Update Narasumber' : 'Simpan Narasumber')}
                    </button>
                    {#if editingId}
                        <button type="button" onclick={resetForm} class="scms-btn-secondary py-2 px-3">Batal</button>
                    {/if}
                </div>
            </form>
        </div>

        <div class="lg:col-span-2 scms-card p-6">
            <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100 mb-4">Daftar Narasumber</h2>
            <div class="space-y-3">
                {#if speakers.data && speakers.data.length > 0}
                    {#each speakers.data as speaker (speaker.id)}
                        <article class="p-4 rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50 dark:bg-slate-800/70 flex items-start justify-between gap-4">
                            <div class="flex gap-3.5 min-w-0">
                                {#if speaker.photo_url}
                                    <img src="/storage/{speaker.photo_url}" alt={speaker.name} width="48" height="48" loading="lazy" class="w-12 h-12 rounded-full object-cover shrink-0 border border-slate-200 dark:border-slate-700" />
                                {:else}
                                    <div class="w-12 h-12 rounded-full scms-accent-active flex items-center justify-center font-bold shrink-0 border border-[var(--scms-accent-border)]" aria-hidden="true">
                                        {speaker.name.slice(0, 1).toUpperCase()}
                                    </div>
                                {/if}
                                <div class="min-w-0">
                                    <h3 class="font-bold text-slate-900 dark:text-slate-100 text-sm">{speaker.name}</h3>
                                    <p class="text-xs font-medium text-[var(--scms-accent-text,#4338ca)] dark:text-[var(--scms-accent-text-dark,#a5b4fc)] mt-0.5">{speaker.position}, {speaker.institution}</p>
                                    {#if speaker.short_bio}
                                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-1.5 leading-relaxed">{speaker.short_bio}</p>
                                    {/if}
                                </div>
                            </div>
                            <div class="inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
                                <button
                                    type="button"
                                    onclick={() => startEdit(speaker)}
                                    title="Edit"
                                    aria-label="Edit {speaker.name}"
                                    class="inline-flex items-center justify-center min-h-[36px] min-w-[36px] p-2 rounded-lg text-amber-800 dark:text-amber-300 hover:bg-amber-50 dark:hover:bg-amber-950/40 transition-colors cursor-pointer"
                                >
                                    <PencilSimple size={16} weight="bold" aria-hidden="true" />
                                </button>
                                <button
                                    type="button"
                                    onclick={() => (deleteTarget = speaker)}
                                    title="Hapus"
                                    aria-label="Hapus {speaker.name}"
                                    class="inline-flex items-center justify-center min-h-[36px] min-w-[36px] p-2 rounded-lg text-rose-700 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors cursor-pointer"
                                >
                                    <Trash size={16} weight="bold" aria-hidden="true" />
                                </button>
                            </div>
                        </article>
                    {/each}
                {:else}
                    <p class="text-sm text-slate-600 dark:text-slate-400 text-center py-8">Belum ada data narasumber.</p>
                {/if}
            </div>
            <Pagination links={speakers.links} />
        </div>
    </div>

    <ConfirmModal
        open={Boolean(deleteTarget)}
        title="Hapus Narasumber"
        message={deleteTarget ? `Hapus narasumber "${deleteTarget.name}"?` : ''}
        confirmLabel="Hapus"
        onConfirm={confirmDelete}
        onCancel={() => (deleteTarget = null)}
    />
</AppLayout>
