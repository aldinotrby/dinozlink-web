{{-- Sinyal perangkat untuk anti-fraud: di-hash di browser, server hanya
     menyimpan hash HMAC-nya. Membantu mengenali perangkat yang sama
     walau cookie dihapus dan IP berganti. --}}
<input type="hidden" name="device_fingerprint" class="device-fingerprint" value="">
@once
    @push('scripts')
        <script>
            (function () {
                function canvasSignal() {
                    try {
                        var canvas = document.createElement('canvas');
                        canvas.width = 220;
                        canvas.height = 40;
                        var ctx = canvas.getContext('2d');
                        ctx.textBaseline = 'top';
                        ctx.font = '15px Arial';
                        ctx.fillStyle = '#0e8fa8';
                        ctx.fillRect(4, 4, 90, 24);
                        ctx.fillStyle = '#0b2a3f';
                        ctx.fillText('DinozLink anti-fraud', 8, 10);
                        ctx.strokeStyle = 'rgba(31,182,224,.7)';
                        ctx.beginPath();
                        ctx.arc(180, 20, 14, 0, Math.PI * 2);
                        ctx.stroke();
                        return canvas.toDataURL();
                    } catch (e) {
                        return '';
                    }
                }

                function webglSignal() {
                    try {
                        var canvas = document.createElement('canvas');
                        var gl = canvas.getContext('webgl') || canvas.getContext('experimental-webgl');
                        if (!gl) return '';
                        var ext = gl.getExtension('WEBGL_debug_renderer_info');
                        var renderer = ext ? gl.getParameter(ext.UNMASKED_RENDERER_WEBGL) : '';
                        var vendor = ext ? gl.getParameter(ext.UNMASKED_VENDOR_WEBGL) : '';
                        return vendor + '|' + renderer;
                    } catch (e) {
                        return '';
                    }
                }

                function fallbackHash(text) {
                    var h1 = 0xdeadbeef;
                    var h2 = 0x41c6ce57;
                    for (var i = 0; i < text.length; i++) {
                        var ch = text.charCodeAt(i);
                        h1 = Math.imul(h1 ^ ch, 2654435761);
                        h2 = Math.imul(h2 ^ ch, 1597334677);
                    }
                    h1 = Math.imul(h1 ^ (h1 >>> 16), 2246822507) ^ Math.imul(h2 ^ (h2 >>> 13), 3266489909);
                    h2 = Math.imul(h2 ^ (h2 >>> 16), 2246822507) ^ Math.imul(h1 ^ (h1 >>> 13), 3266489909);
                    return (h2 >>> 0).toString(16).padStart(8, '0') + (h1 >>> 0).toString(16).padStart(8, '0');
                }

                var parts = [
                    navigator.userAgent || '',
                    navigator.language || '',
                    (navigator.languages || []).join(','),
                    navigator.platform || '',
                    String(navigator.hardwareConcurrency || ''),
                    String(navigator.maxTouchPoints || ''),
                    screen.width + 'x' + screen.height + 'x' + screen.colorDepth,
                    String(new Date().getTimezoneOffset()),
                    (Intl.DateTimeFormat().resolvedOptions().timeZone || ''),
                    canvasSignal(),
                    webglSignal()
                ];
                var material = parts.join('|');

                function fill(value) {
                    document.querySelectorAll('.device-fingerprint').forEach(function (input) {
                        input.value = value;
                    });
                }

                if (window.crypto && crypto.subtle && crypto.subtle.digest) {
                    crypto.subtle.digest('SHA-256', new TextEncoder().encode(material)).then(function (buffer) {
                        fill(Array.from(new Uint8Array(buffer)).map(function (b) {
                            return b.toString(16).padStart(2, '0');
                        }).join(''));
                    }).catch(function () {
                        fill(fallbackHash(material));
                    });
                } else {
                    fill(fallbackHash(material));
                }
            })();
        </script>
    @endpush
@endonce
