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
        <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100 mb-1.5">{tr.register ?? 'Daftar'}</h1>
        <p class="text-sm text-slate-600 dark:text-slate-400 mb-6">Buat akun peserta untuk mendaftar seminar, workshop, webinar, atau konferensi.</p>

        <form onsubmit={submit} class="space-y-4">
            <div>
                <label class="scms-label" for="name">Nama Lengkap</label>
                <input id="name" type="text" autocomplete="name" bind:value={$form.name} required aria-invalid={$form.errors.name ? 'true' : undefined} aria-describedby={$form.errors.name ? 'name-error' : undefined} class="scms-input" />
                {#if $form.errors.name}
                    <p id="name-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$form.errors.name}</p>
                {/if}
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="scms-label" for="nim_nip">NIM / NIP</label>
                    <input id="nim_nip" type="text" bind:value={$form.nim_nip} required aria-invalid={$form.errors.nim_nip ? 'true' : undefined} aria-describedby={$form.errors.nim_nip ? 'nim_nip-error' : undefined} class="scms-input tabular-nums" />
                    {#if $form.errors.nim_nip}
                        <p id="nim_nip-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$form.errors.nim_nip}</p>
                    {/if}
                </div>
                <div>
                    <label class="scms-label" for="phone">Nomor Telepon</label>
                    <input id="phone" type="tel" autocomplete="tel" bind:value={$form.phone} required aria-invalid={$form.errors.phone ? 'true' : undefined} aria-describedby={$form.errors.phone ? 'phone-error' : undefined} class="scms-input tabular-nums" />
                    {#if $form.errors.phone}
                        <p id="phone-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$form.errors.phone}</p>
                    {/if}
                </div>
            </div>
            <div>
                <label class="scms-label" for="institution">Institusi / Fakultas / Prodi</label>
                <input id="institution" type="text" autocomplete="organization" bind:value={$form.institution} required aria-invalid={$form.errors.institution ? 'true' : undefined} aria-describedby={$form.errors.institution ? 'institution-error' : undefined} class="scms-input" />
                {#if $form.errors.institution}
                    <p id="institution-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$form.errors.institution}</p>
                {/if}
            </div>
            <div>
                <label class="scms-label" for="email">Email</label>
                <input id="email" type="email" autocomplete="email" bind:value={$form.email} required aria-invalid={$form.errors.email ? 'true' : undefined} aria-describedby={$form.errors.email ? 'email-error' : undefined} class="scms-input" />
                {#if $form.errors.email}
                    <p id="email-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$form.errors.email}</p>
                {/if}
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="scms-label" for="password">Password</label>
                    <input id="password" type="password" autocomplete="new-password" bind:value={$form.password} required minlength="8" aria-invalid={$form.errors.password ? 'true' : undefined} aria-describedby={$form.errors.password ? 'password-error' : undefined} class="scms-input" />
                    {#if $form.errors.password}
                        <p id="password-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$form.errors.password}</p>
                    {/if}
                </div>
                <div>
                    <label class="scms-label" for="password_confirmation">Konfirmasi Password</label>
                    <input id="password_confirmation" type="password" autocomplete="new-password" bind:value={$form.password_confirmation} required minlength="8" aria-invalid={$form.errors.password_confirmation ? 'true' : undefined} aria-describedby={$form.errors.password_confirmation ? 'password_confirmation-error' : undefined} class="scms-input" />
                    {#if $form.errors.password_confirmation}
                        <p id="password_confirmation-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$form.errors.password_confirmation}</p>
                    {/if}
                </div>
            </div>
            <button type="submit" disabled={$form.processing} class="scms-btn-primary w-full py-2.5">
                {$form.processing ? 'Mendaftar...' : (tr.register ?? 'Daftar')}
            </button>
        </form>

        <p class="mt-5 text-center text-sm text-slate-600 dark:text-slate-400">
            Sudah punya akun? <Link href="/login" class="scms-accent-link font-semibold hover:underline">{tr.login ?? 'Masuk'}</Link>
        </p>
    </div>
</AppLayout>
