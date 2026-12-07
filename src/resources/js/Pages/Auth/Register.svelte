<script>
    import { Link, page, useForm } from '@inertiajs/svelte';
    import AppLayout from '../../Layouts/AppLayout.svelte';

    const tr = $derived($page.props.translations ?? {});
    const form = useForm({
        name: '',
        nim_nip: '',
        phone: '',
        institution: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    function submit(e) {
        e.preventDefault();
        $form.post('/register');
    }
</script>

<AppLayout title={tr.register ?? 'Daftar'}>
    <div class="max-w-lg mx-auto scms-card p-6 sm:p-8 mt-4">
        <h1 class="text-2xl font-bold text-slate-900 mb-1.5">{tr.register ?? 'Daftar'}</h1>
        <p class="text-sm text-slate-600 mb-6">{tr.register_subtitle ?? 'Buat akun peserta untuk mendaftar seminar, workshop, webinar, atau konferensi.'}</p>

        <form onsubmit={submit} class="space-y-4">
            <div>
                <label class="scms-label" for="name">{tr.full_name ?? 'Nama Lengkap'}</label>
                <input id="name" type="text" autocomplete="name" bind:value={$form.name} required class="scms-input" />
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="scms-label" for="nim_nip">{tr.nim_nip ?? 'NIM / NIP'}</label>
                    <input id="nim_nip" type="text" bind:value={$form.nim_nip} required class="scms-input tabular-nums" />
                </div>
                <div>
                    <label class="scms-label" for="phone">{tr.phone ?? 'Nomor Telepon'}</label>
                    <input id="phone" type="tel" autocomplete="tel" bind:value={$form.phone} required class="scms-input tabular-nums" />
                </div>
            </div>
            <div>
                <label class="scms-label" for="institution">{tr.institution ?? 'Institusi / Fakultas / Prodi'}</label>
                <input id="institution" type="text" autocomplete="organization" bind:value={$form.institution} required class="scms-input" />
            </div>
            <div>
                <label class="scms-label" for="email">{tr.email ?? 'Email'}</label>
                <input id="email" type="email" autocomplete="email" bind:value={$form.email} required class="scms-input" />
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="scms-label" for="password">{tr.password ?? 'Password'}</label>
                    <input id="password" type="password" autocomplete="new-password" bind:value={$form.password} required minlength="8" class="scms-input" />
                </div>
                <div>
                    <label class="scms-label" for="password_confirmation">Konfirmasi Password</label>
                    <input id="password_confirmation" type="password" autocomplete="new-password" bind:value={$form.password_confirmation} required minlength="8" class="scms-input" />
                </div>
            </div>
            <button type="submit" disabled={$form.processing} class="scms-btn-primary w-full py-2.5">
                {$form.processing ? 'Mendaftar...' : (tr.register ?? 'Daftar')}
            </button>
        </form>

        <p class="mt-5 text-center text-sm text-slate-600">
            {tr.have_account ?? 'Sudah punya akun?'} <Link href="/login" class="text-indigo-700 font-semibold hover:underline">{tr.login ?? 'Masuk'}</Link>
        </p>
    </div>
</AppLayout>
