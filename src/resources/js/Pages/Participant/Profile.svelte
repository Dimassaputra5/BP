<script>
    import { page, useForm } from '@inertiajs/svelte';
    import AppLayout from '../../Layouts/AppLayout.svelte';

    let { user } = $props();
    const tr = $derived($page.props.translations ?? {});

    const form = useForm({
        name: user?.name ?? '',
        nim_nip: user?.nim_nip ?? '',
        phone: user?.phone ?? '',
        institution: user?.institution ?? '',
    });

    function submit(e) {
        e.preventDefault();
        $form.put('/profile', { preserveScroll: true });
    }
</script>

<AppLayout title={tr.profile ?? 'Profil'}>
    <div class="max-w-xl mx-auto scms-card p-6 sm:p-8">
        <h1 class="text-2xl font-bold text-slate-900 mb-1">{tr.profile ?? 'Profil'} Peserta</h1>
        <p class="text-sm text-slate-600 mb-6">Data ini digunakan pada kartu e-ticket dan sertifikat digital Anda.</p>

        <form onsubmit={submit} class="space-y-4">
            <div>
                <label class="scms-label" for="name">Nama Lengkap</label>
                <input id="name" type="text" autocomplete="name" bind:value={$form.name} required class="scms-input" />
            </div>
            <div>
                <label class="scms-label" for="email">Email</label>
                <input id="email" type="email" value={user?.email ?? ''} disabled class="scms-input" />
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="scms-label" for="nim_nip">NIM / NIP</label>
                    <input id="nim_nip" type="text" bind:value={$form.nim_nip} required class="scms-input tabular-nums" />
                </div>
                <div>
                    <label class="scms-label" for="phone">Nomor Telepon</label>
                    <input id="phone" type="tel" autocomplete="tel" bind:value={$form.phone} required class="scms-input tabular-nums" />
                </div>
            </div>
            <div>
                <label class="scms-label" for="institution">Institusi</label>
                <input id="institution" type="text" autocomplete="organization" bind:value={$form.institution} required class="scms-input" />
            </div>
            <div class="pt-2">
                <button type="submit" disabled={$form.processing} class="scms-btn-primary px-5">
                    {$form.processing ? 'Menyimpan...' : 'Simpan Perubahan'}
                </button>
            </div>
        </form>
    </div>
</AppLayout>
