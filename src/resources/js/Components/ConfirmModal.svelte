<script>
    let {
        open = false,
        title = 'Konfirmasi',
        message = '',
        confirmLabel = 'Hapus',
        cancelLabel = 'Batal',
        danger = true,
        onConfirm = () => {},
        onCancel = () => {},
    } = $props();

    function handleKeydown(e) {
        if (open && e.key === 'Escape') {
            e.preventDefault();
            onCancel();
        }
    }
</script>

<svelte:window onkeydown={handleKeydown} />

{#if open}
    <div
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
        role="presentation"
        onclick={(e) => {
            if (e.target === e.currentTarget) onCancel();
        }}
    >
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="confirm-modal-title"
            aria-describedby={message ? 'confirm-modal-desc' : undefined}
            class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 p-6 shadow-xl space-y-4"
        >
            <h2 id="confirm-modal-title" class="text-lg font-bold text-slate-900 dark:text-slate-100">
                {title}
            </h2>

            {#if message}
                <p id="confirm-modal-desc" class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    {message}
                </p>
            {/if}

            <div class="flex flex-wrap justify-end gap-2.5 pt-2">
                <button
                    type="button"
                    onclick={onCancel}
                    class="scms-btn-secondary min-h-[36px] py-2 px-4 text-xs font-semibold"
                >
                    {cancelLabel}
                </button>
                <button
                    type="button"
                    onclick={onConfirm}
                    class="min-h-[36px] py-2 px-4 rounded-lg text-xs font-semibold transition-colors cursor-pointer {danger
                        ? 'bg-rose-700 hover:bg-rose-800 text-white'
                        : 'scms-btn-primary'}"
                >
                    {confirmLabel}
                </button>
            </div>
        </div>
    </div>
{/if}
