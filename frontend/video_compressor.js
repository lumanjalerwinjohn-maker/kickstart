/**
 * Kickstart - Client-side Video Proof Compressor
 * Compresses large training videos (max 720p, ~900kbps) in the browser before upload.
 * Falls back safely to the original file if compression isn't supported or doesn't shrink the file.
 */
(function (global) {
    function pickRecorderMime() {
        if (typeof MediaRecorder === 'undefined' || typeof MediaRecorder.isTypeSupported !== 'function') {
            return '';
        }
        const candidates = [
            'video/mp4;codecs=avc1.42E01E,mp4a.40.2',
            'video/mp4',
            'video/webm;codecs=vp9,opus',
            'video/webm;codecs=vp8,opus',
            'video/webm'
        ];
        for (const mime of candidates) {
            try {
                if (MediaRecorder.isTypeSupported(mime)) return mime;
            } catch (e) {}
        }
        return '';
    }

    function extForMime(mime) {
        return mime.indexOf('mp4') !== -1 ? '.mp4' : '.webm';
    }

    global.kickstartCompressVideo = function (file, onProgress) {
        return new Promise((resolve) => {
            if (!file || !(file instanceof File)) {
                return resolve({ file: file, compressed: false });
            }
            // Skip if already small (<= 2 MB)
            if (file.size <= 2 * 1024 * 1024) {
                return resolve({ file: file, compressed: false });
            }

            const mime = pickRecorderMime();
            const canvas = document.createElement('canvas');
            if (!mime || typeof canvas.captureStream !== 'function') {
                return resolve({ file: file, compressed: false });
            }

            const video = document.createElement('video');
            video.playsInline = true;
            video.preload = 'auto';
            video.crossOrigin = 'anonymous';
            // Keep unmuted for AudioContext capture if possible, otherwise mute
            video.muted = true;

            const objectUrl = URL.createObjectURL(file);
            let finished = false;
            let rafId = null;
            let recorder = null;
            let audioCtx = null;

            function cleanup() {
                if (rafId) cancelAnimationFrame(rafId);
                try { video.pause(); } catch (e) {}
                try { URL.revokeObjectURL(objectUrl); } catch (e) {}
                if (audioCtx && typeof audioCtx.close === 'function') {
                    try { audioCtx.close(); } catch (e) {}
                }
            }

            function finishOriginal() {
                if (finished) return;
                finished = true;
                cleanup();
                resolve({ file: file, compressed: false });
            }

            video.onerror = finishOriginal;

            video.onloadedmetadata = function () {
                const srcW = video.videoWidth || 640;
                const srcH = video.videoHeight || 360;
                const duration = video.duration || 0;

                if (!srcW || !srcH || !isFinite(duration) || duration <= 0 || duration > 120) {
                    return finishOriginal();
                }

                const maxDim = 720;
                const scale = Math.min(1, maxDim / Math.max(srcW, srcH));
                // Ensure even dimensions for video encoders
                const outW = Math.max(2, Math.floor((srcW * scale) / 2) * 2);
                const outH = Math.max(2, Math.floor((srcH * scale) / 2) * 2);

                canvas.width = outW;
                canvas.height = outH;
                const ctx = canvas.getContext('2d');
                if (!ctx) return finishOriginal();

                const stream = canvas.captureStream(24);

                // Try preserving audio track via MediaElementAudioSourceNode
                try {
                    const AudioCtx = global.AudioContext || global.webkitAudioContext;
                    if (AudioCtx) {
                        audioCtx = new AudioCtx();
                        const srcNode = audioCtx.createMediaElementSource(video);
                        const dest = audioCtx.createMediaStreamDestination();
                        srcNode.connect(dest);
                        const audioTracks = dest.stream.getAudioTracks();
                        if (audioTracks.length > 0) {
                            stream.addTrack(audioTracks[0]);
                            video.muted = false;
                        }
                    }
                } catch (e) {
                    video.muted = true;
                }

                const chunks = [];
                try {
                    recorder = new MediaRecorder(stream, {
                        mimeType: mime,
                        videoBitsPerSecond: 900000
                    });
                } catch (e) {
                    return finishOriginal();
                }

                recorder.ondataavailable = function (ev) {
                    if (ev.data && ev.data.size > 0) {
                        chunks.push(ev.data);
                    }
                };

                recorder.onerror = finishOriginal;

                recorder.onstop = function () {
                    if (finished) return;
                    finished = true;
                    cleanup();
                    const baseType = mime.split(';')[0];
                    const blob = new Blob(chunks, { type: baseType });
                    if (blob.size > 0 && blob.size < file.size) {
                        const baseName = (file.name || 'proof').replace(/\.[^.]+$/, '');
                        const compressedFile = new File([blob], baseName + extForMime(baseType), {
                            type: baseType,
                            lastModified: Date.now()
                        });
                        resolve({
                            file: compressedFile,
                            compressed: true,
                            originalSize: file.size,
                            compressedSize: compressedFile.size
                        });
                    } else {
                        resolve({ file: file, compressed: false });
                    }
                };

                function drawFrame() {
                    if (finished || video.paused || video.ended) return;
                    ctx.drawImage(video, 0, 0, outW, outH);
                    if (typeof onProgress === 'function' && duration > 0) {
                        const pct = Math.min(99, Math.max(1, Math.round((video.currentTime / duration) * 100)));
                        onProgress(pct);
                    }
                    rafId = requestAnimationFrame(drawFrame);
                }

                video.onended = function () {
                    if (typeof onProgress === 'function') onProgress(100);
                    if (recorder && recorder.state !== 'inactive') {
                        try { recorder.stop(); } catch (e) { finishOriginal(); }
                    }
                };

                try {
                    recorder.start(250);
                    const playPromise = video.play();
                    if (playPromise && typeof playPromise.then === 'function') {
                        playPromise.then(drawFrame).catch(finishOriginal);
                    } else {
                        drawFrame();
                    }
                } catch (e) {
                    finishOriginal();
                }
            };

            video.src = objectUrl;
        });
    };
})(window);
