{{--
    Helper polling chat ringan: cek pesan baru tiap 15 detik, tampilkan pil
    "pesan baru", reload hanya atas klik user. Draft textarea (id="message")
    disimpan ke sessionStorage sebelum reload dan dipulihkan sekali pakai.
    Bila appendUrl diisi, klik pil mengambil feed pesan baru dan menambahkannya
    ke canvas tanpa reload.
    Dipakai: owner/messages/show, tenant/messages/index.
    Pemakaian: <div x-data="chatPoll('URL', latestId, 'kunci-draft', 'URL-feed')" x-init="start()">
--}}
@push('scripts')
<script>
window.chatPoll = function (pollUrl, latestId, draftKey, appendUrl = null, enabled = true) {
    return {
        latestId: latestId,
        fresh: 0,
        timer: null,
        loading: false,
        enabled: enabled,
        pollUrl: pollUrl,
        draftKey: draftKey,
        appendUrl: appendUrl,
        start() {
            if (!this.enabled) {
                return;
            }
            const ta = document.getElementById('message');
            if (ta) {
                const saved = sessionStorage.getItem(this.draftKey);
                if (saved) {
                    sessionStorage.removeItem(this.draftKey);
                    // Pulihkan setelah x-model selesai inisialisasi agar nilai
                    // draft tidak tertimpa state awal Alpine.
                    queueMicrotask(() => {
                        ta.value = saved;
                        ta.dispatchEvent(new Event('input', { bubbles: true }));
                    });
                }
            }
            this.timer = setInterval(() => this.poll(), 15000);
        },
        pollError: '',
        async poll() {
            try {
                const url = new URL(this.pollUrl, window.location.origin);
                url.searchParams.set('since', this.latestId);

                const res = await fetch(url.toString(), {
                    headers: { 'Accept': 'application/json' },
                });
                if (!res.ok) {
                    if (res.status === 403 || res.status === 404) {
                        this.pollError = res.status === 403 ? 'Akses chat tidak valid untuk kos ini.' : 'Kos tidak ditemukan.';
                        if (this.timer) { clearInterval(this.timer); this.timer = null; }
                    }
                    return;
                }
                const json = await res.json();
                const n = (json && json.data && json.data.new_count) ? json.data.new_count : 0;
                if (n > 0) {
                    this.fresh = n;
                }
            } catch (e) {
            }
        },
        async showNew() {
            if (this.loading) return;
            if (!this.appendUrl) {
                this.reload();
                return;
            }

            this.loading = true;
            try {
                const url = new URL(this.appendUrl, window.location.origin);
                url.searchParams.set('since', this.latestId);

                const res = await fetch(url.toString(), {
                    headers: { 'Accept': 'application/json' },
                });
                if (!res.ok) {
                    this.reload();
                    return;
                }

                const json = await res.json();
                const data = (json && json.data) ? json.data : {};
                const canvas = document.querySelector('[data-chat-canvas]');

                if (canvas && data.html) {
                    canvas.insertAdjacentHTML('beforeend', data.html);
                }
                if (data.latest_id) {
                    this.latestId = data.latest_id;
                }

                this.fresh = 0;
                if (canvas) {
                    canvas.scrollTop = canvas.scrollHeight;
                }
            } catch (e) {
                this.reload();
            } finally {
                this.loading = false;
            }
        },
        reload() {
            const ta = document.getElementById('message');
            if (ta) {
                sessionStorage.setItem(this.draftKey, ta.value);
            }
            window.location.reload();
        },
    };
};
</script>
@endpush
