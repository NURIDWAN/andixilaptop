<x-mcp::app title="Unggah gambar artikel">
    <style>
        :root { color-scheme: light dark; }
        body { font: 14px system-ui, sans-serif; margin: 0; padding: 16px; color: var(--color-text-primary, #1f2937); }
        .card { border: 1px solid var(--color-border-primary, #d1d5db); border-radius: 12px; padding: 16px; }
        label { display: block; font-weight: 600; margin-bottom: 8px; }
        input, button { font: inherit; }
        input { width: 100%; margin-bottom: 12px; }
        button { border: 0; border-radius: 8px; padding: 9px 14px; cursor: pointer; background: #2563eb; color: white; }
        button:disabled { opacity: .6; cursor: wait; }
        .hint, #status { margin-top: 10px; line-height: 1.4; }
        .hint { opacity: .75; }
        #status.error { color: #dc2626; }
        #status.success { color: #15803d; }
    </style>
    <div class="card">
        <label for="image">Gambar featured artikel</label>
        <input id="image" type="file" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp">
        <button id="send" type="button">Pilih dan unggah gambar</button>
        <div class="hint">Format: JPG, JPEG, PNG, atau WebP. Maksimal 5 MB.</div>
        <div id="status" role="status" aria-live="polite"></div>
    </div>
    <x-slot:head>
        <script type="module">
            createMcpApp(async (app) => {
                const input = document.getElementById('image');
                const button = document.getElementById('send');
                const status = document.getElementById('status');
                const setStatus = (message, type = '') => {
                    status.textContent = message;
                    status.className = type;
                };

                button.addEventListener('click', async () => {
                    const file = input.files?.[0];
                    if (!file) return setStatus('Pilih gambar terlebih dahulu.', 'error');
                    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                        return setStatus('Format harus JPG, JPEG, PNG, atau WebP.', 'error');
                    }
                    if (file.size > 5 * 1024 * 1024) {
                        return setStatus('Ukuran gambar maksimal 5 MB.', 'error');
                    }
                    if (!window.openai?.uploadFile) {
                        return setStatus('Host ini belum mendukung upload file ChatGPT.', 'error');
                    }

                    button.disabled = true;
                    setStatus('Mengunggah gambar ke ChatGPT…');
                    try {
                        const uploaded = await window.openai.uploadFile(file);
                        const initialInput = window.openai?.toolInput ?? {};
                        const result = await app.callServerTool({
                            name: 'upload_article_image',
                            arguments: {
                                ...(initialInput.id ? { id: initialInput.id } : {}),
                                ...(initialInput.slug ? { slug: initialInput.slug } : {}),
                                file: {
                                    file_id: uploaded.fileId,
                                    file_name: file.name,
                                    mime_type: file.type,
                                    download_url: (await window.openai.getFileDownloadUrl({ fileId: uploaded.fileId })).downloadUrl,
                                },
                                confirmed: false,
                            },
                        });
                        setStatus(result.content?.[0]?.text ?? 'Gambar siap ditinjau.', result.isError ? 'error' : 'success');
                    } catch (error) {
                        setStatus(error instanceof Error ? error.message : 'Upload gagal.', 'error');
                    } finally {
                        button.disabled = false;
                    }
                });
            });
        </script>
    </x-slot:head>
</x-mcp::app>
