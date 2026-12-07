<script>
    window.reader = function(initialOffset, totalLength, chunkSize) {
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        const csrf = csrfMeta ? csrfMeta.content : '';
        const source = {!! json_encode($readerSource ?? ($localId ? 'local' : 'gutendex')) !!};
        const bookId = {!! json_encode($book?->externalId ?? null) !!};
        const localId = {!! json_encode($localId ?? null) !!};
        const title = {!! json_encode($title ?? '') !!};
        const author = {!! json_encode($book?->authorsLabel() ?? 'Koleksi RakBuku') !!};
        const cover = {!! json_encode($book?->coverUrl ?? null) !!};
        const progressUrl = '{{ url('/reading-progress') }}';
        const bookmarkUrl = '{{ url('/bookmarks') }}';
        const translateUrl = '{{ route('reader.translate') }}';
        const readerHash = '{{ md5($readerUrl) }}';
        const readerUrl = '{{ $readerUrl }}';

        return {
            offset: Number(initialOffset) || 0,
            totalLength: Number(totalLength) || 0,
            chunkSize: Number(chunkSize) || 24000,
            fontSize: parseInt(localStorage.getItem('reader-font-size') || '18', 10),
            paper: localStorage.getItem('reader-paper') || 'cream',
            fontFamily: localStorage.getItem('reader-font-family') || 'serif',

            selectionText: '',
            translating: false,
            translationResult: '',
            translationError: '',

            init() {
                this.$watch('fontSize', v => localStorage.setItem('reader-font-size', v.toString()));
                this.$watch('paper', v => localStorage.setItem('reader-paper', v));
                this.$watch('fontFamily', v => localStorage.setItem('reader-font-family', v));
                localStorage.setItem('reader-last-' + readerHash, String(this.offset));
            },

            smaller() {
                this.fontSize = Math.max(14, this.fontSize - 2);
            },

            bigger() {
                this.fontSize = Math.min(26, this.fontSize + 2);
            },

            togglePaper() {
                this.paper = this.paper === 'white' ? 'cream' : 'white';
            },

            toggleFontFamily() {
                this.fontFamily = this.fontFamily === 'serif' ? 'sans' : 'serif';
            },

            restoreProgress() {
                const params = new URLSearchParams(window.location.search);
                if (params.has('offset') || params.has('page')) {
                    return;
                }

                const saved = localStorage.getItem('reader-last-' + readerHash);
                if (saved && +saved > 0) {
                    window.location.replace(readerUrl + '?offset=' + saved);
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
                        source: source,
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
                        source: source,
                        external_id: localId ? null : bookId,
                        local_book_id: localId,
                        progress: progress,
                        title: title,
                        cover: cover
                    }),
                }).catch(() => {});
            },

            handleSelection() {
                const raw = (window.getSelection ? window.getSelection().toString() : '').trim().replace(/\s+/g, ' ');
                if (raw.length >= 2) {
                    const clipped = raw.slice(0, 380);
                    if (clipped !== this.selectionText) {
                        this.selectionText = clipped;
                        this.translationResult = '';
                        this.translationError = '';
                    }
                }
            },

            clearSelection() {
                this.selectionText = '';
                this.translationResult = '';
                this.translationError = '';
                if (window.getSelection) {
                    window.getSelection().removeAllRanges();
                }
            },

            async translateSelection() {
                if (!this.selectionText || this.translating) return;
                this.translating = true;
                this.translationError = '';
                this.translationResult = '';

                try {
                    const res = await fetch(translateUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ text: this.selectionText }),
                    });
                    const data = await res.json();
                    if (res.ok && data.translation) {
                        this.translationResult = data.translation;
                    } else {
                        this.translationError = data.error || 'Terjemahan belum tersedia saat ini.';
                    }
                } catch (e) {
                    this.translationError = 'Gagal menghubungi layanan terjemahan.';
                } finally {
                    this.translating = false;
                }
            },

            downloadQuoteCard() {
                if (!this.selectionText) return;
                const canvas = document.createElement('canvas');
                canvas.width = 1080;
                canvas.height = 1080;
                const ctx = canvas.getContext('2d');

                // Warm pastel canvas background matching SKILL.md tokens
                ctx.fillStyle = '#F6EBDD';
                ctx.fillRect(0, 0, 1080, 1080);

                // Inner surface card
                ctx.fillStyle = '#FFF8EF';
                ctx.strokeStyle = '#A793D6';
                ctx.lineWidth = 6;
                ctx.beginPath();
                ctx.roundRect(72, 72, 936, 936, 40);
                ctx.fill();
                ctx.stroke();

                // Accent header bar
                ctx.fillStyle = '#5B4696';
                ctx.font = 'bold 28px Nunito, sans-serif';
                ctx.fillText('KUTIPAN BUKU  •  RAKBUKU', 136, 165);

                // Quote text wrapped cleanly
                ctx.fillStyle = '#33293A';
                ctx.font = 'italic 40px Lora, Georgia, serif';
                const quote = '“' + this.selectionText + '”';
                const words = quote.split(' ');
                let line = '';
                let y = 285;
                const maxWidth = 808;
                const lineHeight = 60;

                for (let i = 0; i < words.length; i++) {
                    const testLine = line + words[i] + ' ';
                    if (ctx.measureText(testLine).width > maxWidth && i > 0) {
                        ctx.fillText(line.trim(), 136, y);
                        line = words[i] + ' ';
                        y += lineHeight;
                        if (y > 760) {
                            line = line.trim() + '...';
                            break;
                        }
                    } else {
                        line = testLine;
                    }
                }
                if (line.trim()) {
                    ctx.fillText(line.trim(), 136, y);
                }

                // Divider
                ctx.strokeStyle = 'rgba(51, 41, 58, 0.15)';
                ctx.lineWidth = 2;
                ctx.beginPath();
                ctx.moveTo(136, 845);
                ctx.lineTo(944, 845);
                ctx.stroke();

                // Book title & author attribution
                ctx.fillStyle = '#33293A';
                ctx.font = 'bold 30px Nunito, sans-serif';
                ctx.fillText(title.slice(0, 48), 136, 900);

                ctx.fillStyle = '#5E5266';
                ctx.font = '24px Nunito, sans-serif';
                ctx.fillText(author.slice(0, 56), 136, 942);

                const link = document.createElement('a');
                link.download = 'kutipan-rakbuku.png';
                link.href = canvas.toDataURL('image/png');
                link.click();

                this.flash('Kartu kutipan berhasil diunduh!');
            },

            flash(msg) {
                const existing = document.querySelector('.reader-toast');
                if (existing) existing.remove();

                const el = document.createElement('div');
                el.setAttribute('role', 'status');
                el.className = 'reader-toast fixed bottom-6 left-1/2 -translate-x-1/2 rounded-full bg-surface border border-ink/15 px-5 py-2.5 text-xs sm:text-sm font-bold text-ink shadow-xl z-50 flex items-center gap-2';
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
