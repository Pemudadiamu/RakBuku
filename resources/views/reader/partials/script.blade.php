<script>
    window.reader = function(initialOffset, totalLength, chunkSize) {
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        const csrf = csrfMeta ? csrfMeta.content : '';
        const bookId = {!! json_encode($book?->externalId ?? null) !!};
        const localId = {!! json_encode($localId ?? null) !!};
        const title = {!! json_encode($title ?? '') !!};
        const cover = {!! json_encode($book?->coverUrl ?? null) !!};
        const progressUrl = '{{ url('/reading-progress') }}';
        const bookmarkUrl = '{{ url('/bookmarks') }}';
        const readerHash = '{{ md5($readerUrl) }}';
        const readerUrl = '{{ $readerUrl }}';

        return {
            offset: Number(initialOffset) || 0,
            totalLength: Number(totalLength) || 0,
            chunkSize: Number(chunkSize) || 24000,
            fontSize: parseInt(localStorage.getItem('reader-font-size') || '18', 10),
            dark: localStorage.getItem('reader-dark') === '1',

            init() {
                this.$watch('dark', v => localStorage.setItem('reader-dark', v ? '1' : '0'));
                this.$watch('fontSize', v => localStorage.setItem('reader-font-size', v.toString()));
            },

            smaller() {
                this.fontSize = Math.max(14, this.fontSize - 2);
            },

            bigger() {
                this.fontSize = Math.min(26, this.fontSize + 2);
            },

            restoreProgress() {
                const saved = localStorage.getItem('reader-last-' + readerHash);
                if (saved && +saved > 0 && Math.abs(+saved - this.offset) >= this.chunkSize) {
                    window.location = readerUrl + '?offset=' + saved;
                }
            },

            saveProgress() {
                this.syncHistory(this.offset);
                this.flash('Posisi membaca berhasil disimpan!');
            },

            bookmark() {
                this.syncHistory(this.offset);
                fetch(bookmarkUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        source: localId ? 'local' : 'gutendex',
                        external_id: localId ? null : bookId,
                        local_book_id: localId,
                        location: String(this.offset),
                        note: 'Halaman ' + Math.round(this.offset / this.chunkSize + 1)
                    }),
                })
                .then(res => {
                    if (res.ok) {
                        this.flash('Bookmark berhasil ditambahkan!');
                    } else if (res.status === 401) {
                        this.flash('Silakan masuk terlebih dahulu untuk menyimpan bookmark.');
                    } else {
                        this.flash('Bookmark tersimpan di perangkat ini.');
                    }
                })
                .catch(() => this.flash('Bookmark tersimpan di perangkat ini.'));
            },

            syncHistory(progress) {
                localStorage.setItem('reader-last-' + readerHash, String(progress));
                fetch(progressUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        source: localId ? 'local' : 'gutendex',
                        external_id: localId ? null : bookId,
                        local_book_id: localId,
                        progress: progress,
                        title: title,
                        cover: cover
                    }),
                }).catch(() => {});
            },

            flash(msg) {
                const existing = document.querySelector('.reader-toast');
                if (existing) existing.remove();

                const el = document.createElement('div');
                el.setAttribute('role', 'status');
                el.className = 'reader-toast fixed bottom-6 left-1/2 -translate-x-1/2 rounded-full bg-surface border border-ink/15 px-5 py-2.5 text-xs sm:text-sm font-bold text-ink shadow-xl z-50 flex items-center gap-2 animate-bounce';
                el.innerHTML = '<span class="w-2 h-2 rounded-full bg-sage shrink-0"></span><span>' + msg + '</span>';
                document.body.appendChild(el);
                setTimeout(() => el.remove(), 2500);
            },
        };
    };

    if (window.Alpine) {
        window.Alpine.data('reader', window.reader);
    } else {
        document.addEventListener('alpine:init', () => {
            window.Alpine.data('reader', window.reader);
        });
    }
</script>
