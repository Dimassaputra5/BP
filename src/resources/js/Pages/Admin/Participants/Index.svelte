<script>
    import { page, router, useForm } from '@inertiajs/svelte';
    import { PencilSimple, Trash } from 'phosphor-svelte';
    import AppLayout from '../../../Layouts/AppLayout.svelte';
    import ConfirmModal from '../../../Components/ConfirmModal.svelte';
    import Pagination from '../../../Components/Pagination.svelte';

    let { participants, filters = {} } = $props();
    const tr = $derived($page.props.translations ?? {});
    let editingId = $state(null);
    let deleteTarget = $state(null);
    let q = $state(filters.q ?? '');

    const form = useForm({
        name: '',
        email: '',
        password: '',
        nim_nip: '',
        phone: '',
        institution: '',
    });

    function applyFilter(e) {
        e.preventDefault();
        router.get('/admin/participants', { q }, { preserveState: true, replace: true });
    }

    function startEdit(p) {
        editingId = p.id;
        $form.name = p.name;
        $form.email = p.email;
        $form.password = '';
        $form.nim_nip = p.nim_nip ?? '';
        $form.phone = p.phone ?? '';
        $form.institution = p.institution ?? '';
    }

    function cancelEdit() {
        editingId = null;
        $form.reset();
    }

    function submit(e) {
        e.preventDefault();
        if (editingId) {
            $form.put(`/admin/participants/${editingId}`, {
                preserveScroll: true,
                onSuccess: () => cancelEdit(),
            });
        } else {
            $form.post('/admin/participants', {
                preserveScroll: true,
                onSuccess: () => $form.reset(),
            });
        }
    }

    function confirmDelete() {
        if (!deleteTarget) return;
        router.delete(`/admin/participants/${deleteTarget.id}`, {
            preserveScroll: true,
            onFinish: () => (deleteTarget = null),
        });
    }
</script>

<AppLayout title="{tr.manage_participants ?? 'Kelola Peserta'} | Admin">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="scms-card p-6">
            <h1 class="text-lg font-bold text-slate-900 dark:text-slate-100 mb-4">
                {editingId ? (tr.edit_participant ?? 'Edit Peserta') : (tr.add_participant ?? 'Tambah Peserta')}
            </h1>
            <form onsubmit={submit} class="space-y-3.5">
                <div>
                    <label class="scms-label text-xs" for="p_name">{tr.full_name ?? 'Nama Lengkap'}</label>
                    <input id="p_name" type="text" bind:value={$form.name} required aria-invalid={Boolean($form.errors.name)} aria-describedby={$form.errors.name ? 'p_name-error' : undefined} class="scms-input" />
                    {#if $form.errors.name}<p id="p_name-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$form.errors.name}</p>{/if}
                </div>
                <div>
                    <label class="scms-label text-xs" for="p_email">{tr.email ?? 'Email'}</label>
                    <input id="p_email" type="email" bind:value={$form.email} required aria-invalid={Boolean($form.errors.email)} aria-describedby={$form.errors.email ? 'p_email-error' : undefined} class="scms-input" />
                    {#if $form.errors.email}<p id="p_email-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$form.errors.email}</p>{/if}
                </div>
                <div>
                    <label class="scms-label text-xs" for="p_password">
                        {tr.password ?? 'Kata Sandi'}
                        {#if editingId}
                            <span class="font-normal text-slate-500 dark:text-slate-400">({tr.leave_blank_password ?? 'kosongkan jika tidak diubah'})</span>
                        {/if}
                    </label>
                    <input id="p_password" type="password" bind:value={$form.password} required={!editingId} minlength="8" aria-invalid={Boolean($form.errors.password)} aria-describedby={$form.errors.password ? 'p_password-error' : undefined} class="scms-input" />
                    {#if $form.errors.password}<p id="p_password-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$form.errors.password}</p>{/if}
                </div>
                <div>
                    <label class="scms-label text-xs" for="p_nim_nip">{tr.nim_nip ?? 'NIM / NIP'}</label>
                    <input id="p_nim_nip" type="text" bind:value={$form.nim_nip} required class="scms-input" />
                </div>
                <div>
                    <label class="scms-label text-xs" for="p_phone">{tr.phone ?? 'No. Telepon'}</label>
                    <input id="p_phone" type="text" bind:value={$form.phone} required class="scms-input" />
                </div>
                <div>
                    <label class="scms-label text-xs" for="p_institution">{tr.institution ?? 'Institusi'}</label>
                    <input id="p_institution" type="text" bind:value={$form.institution} required class="scms-input" />
                </div>
                <div class="flex gap-2 pt-1">
                    <button type="submit" disabled={$form.processing} class="scms-btn-primary flex-1 py-2">
                        {$form.processing ? (tr.saving ?? 'Menyimpan...') : (editingId ? (tr.update ?? 'Perbarui') : (tr.save ?? 'Simpan'))}
                    </button>
                    {#if editingId}
                        <button type="button" onclick={cancelEdit} class="scms-btn-secondary py-2 px-3">{tr.cancel ?? 'Batal'}</button>
                    {/if}
                </div>
            </form>
        </div>

        <div class="lg:col-span-2 scms-card overflow-hidden">
            <div class="px-5 sm:px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">{tr.participants_list ?? 'Daftar Peserta'}</h2>
                <form onsubmit={applyFilter} class="flex gap-2">
                    <label class="sr-only" for="search_participant">{tr.search ?? 'Cari'}</label>
                    <input id="search_participant" type="text" bind:value={q} placeholder={tr.search_participant_placeholder ?? 'Cari nama, email, NIM...'} class="scms-input w-56" />
                    <button type="submit" class="scms-btn-primary px-4 py-2">{tr.filter ?? 'Filter'}</button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="scms-table">
                    <thead>
                        <tr>
                            <th>{tr.full_name ?? 'Nama'}</th>
                            <th>{tr.nim_nip ?? 'NIM / NIP'}</th>
                            <th>{tr.institution ?? 'Institusi'}</th>
                            <th>{tr.registrations ?? 'Pendaftaran'}</th>
                            <th class="text-right">{tr.actions ?? 'Aksi'}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#if participants.data && participants.data.length > 0}
                            {#each participants.data as participant (participant.id)}
                                <tr>
                                    <td>
                                        <p class="font-semibold text-slate-900 dark:text-slate-100">{participant.name}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{participant.email}</p>
                                    </td>
                                    <td class="font-mono text-xs text-slate-700 dark:text-slate-300">{participant.nim_nip ?? '-'}</td>
                                    <td class="text-slate-700 dark:text-slate-300">{participant.institution ?? '-'}</td>
                                    <td class="tabular-nums text-slate-700 dark:text-slate-300">{participant.registrations_count}</td>
                                    <td class="text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <button
                                                type="button"
                                                onclick={() => startEdit(participant)}
                                                title={tr.edit ?? 'Edit'}
                                                aria-label="{tr.edit ?? 'Edit'} {participant.name}"
                                                class="inline-flex items-center justify-center min-h-[36px] min-w-[36px] p-2 rounded-lg text-amber-800 dark:text-amber-300 hover:bg-amber-50 dark:hover:bg-amber-950/40 transition-colors cursor-pointer"
                                            >
                                                <PencilSimple size={16} weight="bold" aria-hidden="true" />
                                            </button>
                                            <button
                                                type="button"
                                                onclick={() => (deleteTarget = participant)}
                                                title={tr.delete ?? 'Hapus'}
                                                aria-label="{tr.delete ?? 'Hapus'} {participant.name}"
                                                class="inline-flex items-center justify-center min-h-[36px] min-w-[36px] p-2 rounded-lg text-rose-700 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors cursor-pointer"
                                            >
                                                <Trash size={16} weight="bold" aria-hidden="true" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            {/each}
                        {:else}
                            <tr>
                                <td colspan="5" class="py-10 text-center text-slate-600 dark:text-slate-400 text-sm">{tr.no_participants ?? 'Belum ada data peserta.'}</td>
                            </tr>
                        {/if}
                    </tbody>
                </table>
            </div>
            <div class="px-5 pb-5">
                <Pagination links={participants.links} />
            </div>
        </div>
    </div>

    <ConfirmModal
        open={Boolean(deleteTarget)}
        title={tr.delete ?? 'Hapus Peserta'}
        message={deleteTarget ? `${tr.confirm_delete_participant ?? 'Hapus data peserta ini?'} (${deleteTarget.name})` : ''}
        confirmLabel={tr.delete ?? 'Hapus'}
        cancelLabel={tr.cancel ?? 'Batal'}
        onConfirm={confirmDelete}
        onCancel={() => (deleteTarget = null)}
    />
</AppLayout>
