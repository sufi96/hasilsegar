document.addEventListener('alpine:init', () => {
    window.Alpine.data('crateScanner', (autoSubmit) => ({
        on: false,
        problem: '',
        reader: null,
        async toggle() {
            this.problem = '';
            if (this.on) return this.stop();
            try {
                const { default: QrScanner } = await import('qr-scanner');
                this.on = true;
                await this.$nextTick();
                this.reader = new QrScanner(this.$refs.video, (result) => this.found(result.data), {
                    preferredCamera: 'environment',
                    // Read the whole picture, so a label held very close still works.
                    calculateScanRegion: (video) => {
                        const scale = Math.min(1, 800 / Math.max(video.videoWidth, video.videoHeight, 1));
                        return { x: 0, y: 0, width: video.videoWidth, height: video.videoHeight, downScaledWidth: Math.round(video.videoWidth * scale), downScaledHeight: Math.round(video.videoHeight * scale) };
                    },
                });
                await this.reader.start();
            } catch {
                this.stop();
                this.problem = 'The camera could not start. Allow camera access, or type the code from the label.';
            }
        },
        async found(text) {
            if (!this.on) return;
            this.stop();
            await this.$wire.set('code', text.split('/').pop());
            if (autoSubmit) await this.$wire.call(...autoSubmit);
        },
        stop() {
            this.reader?.destroy();
            this.reader = null;
            this.on = false;
        },
        destroy() {
            this.stop();
        },
    }));
});

if ('serviceWorker' in navigator && window.isSecureContext) {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
}
