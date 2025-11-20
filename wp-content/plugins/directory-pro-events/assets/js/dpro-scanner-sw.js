(function($){
"use strict";
// QR Scanner module - per-event scanner UI
window.DPRO_QR = (function(){
    var scanning = false;
    var stream = null;
    var detector = null;
    var raf = null;
    var lastResult = null;
    var successCount = 0;
    var audioCtx = null;

    function initAudio(){
        try {
            audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        } catch(e){ audioCtx = null; }
    }
    function beep(success){
        if (!audioCtx) return;
        var o = audioCtx.createOscillator();
        var g = audioCtx.createGain();
        o.type = success ? 'sine' : 'square';
        o.frequency.value = success ? 880 : 220;
        o.connect(g);
        g.connect(audioCtx.destination);
        o.start(0);
        g.gain.setValueAtTime(0.0001, audioCtx.currentTime);
        g.gain.exponentialRampToValueAtTime(0.3, audioCtx.currentTime + 0.01);
        g.gain.exponentialRampToValueAtTime(0.0001, audioCtx.currentTime + 0.15);
        o.stop(audioCtx.currentTime + 0.16);
    }

    function vibrate(){
        if (navigator.vibrate) navigator.vibrate(200);
    }

    function createUI(container, eventId){
        var html = '<div class="dpro-qr-scanner card" style="max-width:720px;margin:0 auto;padding:12px;border-radius:8px;">';
        html += '<div id="dpro-qr-video-wrap" style="position:relative;background:#000;height:360px;display:flex;align-items:center;justify-content:center;"><video id="dpro-qr-video" autoplay muted playsinline style="width:100%;height:100%;object-fit:cover;border-radius:6px;"></video>';
        html += '<div id="dpro-qr-overlay" style="position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);width:60%;height:40%;border:3px dashed rgba(255,255,255,0.7);border-radius:8px;box-shadow:0 0 30px rgba(0,123,255,0.2);pointer-events:none;"></div></div>';
        html += '<div style="display:flex;gap:8px;margin-top:8px;"><button id="dpro-qr-start" class="button">Start Scan</button><button id="dpro-qr-stop" class="button">Stop</button><input id="dpro-qr-manual" placeholder="Paste code or scan result" style="flex:1;padding:6px;"></div>';
        html += '<div id="dpro-qr-status" style="margin-top:8px;min-height:28px;"></div>';
        html += '<div id="dpro-qr-count" style="margin-top:6px;color:#666;font-size:13px;"></div>';
        html += '</div>';
        container.innerHTML = html;

        // element refs
        var video = container.querySelector('#dpro-qr-video');
        var status = container.querySelector('#dpro-qr-status');
        var count = container.querySelector('#dpro-qr-count');
        var btnStart = container.querySelector('#dpro-qr-start');
        var btnStop = container.querySelector('#dpro-qr-stop');
        var manual = container.querySelector('#dpro-qr-manual');

        btnStart.addEventListener('click', function(){ startScan(video, status, count, eventId); });
        btnStop.addEventListener('click', function(){ stopScan(); });
        manual.addEventListener('keydown', function(e){ if(e.key==='Enter'){ submitToken(manual.value.trim(), eventId, status, count); manual.value=''; } });

        // tap behavior: start on mobile
        btnStart.style.background='#0073aa'; btnStart.style.color='#fff';
        btnStop.style.background='#f1f1f1';

    }

    function submitToken(token, eventId, statusEl, countEl){
        if (!token) { statusEl.innerHTML = '<span style="color:#c33;">Enter code first</span>'; return; }
        statusEl.innerHTML = 'Checking...';
        fetch(DPRO_EVENTS.rest_url + '/events/' + eventId + '/checkin', { method:'POST', headers:{ 'X-WP-Nonce': DPRO_EVENTS.nonce, 'Content-Type':'application/json' , 'dpro_checkin_key': (window.DPRO_CHECKIN_KEY||'') }, body: JSON.stringify({ token: token }) }).then(function(r){ return r.json(); }).then(function(j){
            if ( j && j.success && j.data ) {
                successCount++; countEl.innerText = successCount + ' successful scans (session)';
                statusEl.innerHTML = '<span style="color:green;">Checked in: ' + (j.data.email||j.data.ok) + '</span>';
                beep(true); vibrate();
            } else {
                var msg = (j && j.data && j.data.message) ? j.data.message : (j && j.message ? j.message : 'Invalid token');
                statusEl.innerHTML = '<span style="color:#c33;">' + msg + '</span>';
                beep(false);
            }
        }).catch(function(e){ statusEl.innerHTML = '<span style="color:#c33;">Network error</span>'; beep(false); });
    }

    async function startScan(videoEl, statusEl, countEl, eventId){
        if (scanning) return;
        initAudio();
        statusEl.innerHTML = 'Starting camera...';
        // prefer environment-facing camera
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: "environment" } } , audio:false });
            videoEl.srcObject = stream;
            await videoEl.play();
        } catch(e){
            statusEl.innerHTML = '<span style="color:#c33;">Camera access denied or unavailable. Use manual entry.</span>';
            return;
        }
        scanning = true;
        // use BarcodeDetector API if available
        if ('BarcodeDetector' in window) {
            try {
                detector = new BarcodeDetector({formats: ['qr_code']});
            } catch(e){ detector = null; }
        }
        tick();
        statusEl.innerHTML = 'Scanning...';
        function tick(){
            if (!scanning) return;
            if (detector) {
                detector.detect(videoEl).then(function(results){
                    if (results && results.length) {
                        var code = results[0].rawValue;
                        if (code && code !== lastResult) {
                            lastResult = code;
                            submitToken(code, eventId, statusEl, countEl);
                        }
                    }
                }).catch(function(err){ /* ignore */ });
            } else {
                // fallback: draw frame to canvas and attempt decode via jsQR library if bundled (not included) - manual fallback advised
            }
            raf = requestAnimationFrame(tick);
        }
    }

    function stopScan(){
        scanning = false;
        if (raf) cancelAnimationFrame(raf);
        if (stream) {
            var tracks = stream.getTracks();
            tracks.forEach(function(t){ t.stop(); });
            stream = null;
        }
    }

    return {
        initForEvent: function(containerSelector, eventId){
            var container = (typeof containerSelector === 'string')? document.querySelector(containerSelector): containerSelector;
            if (!container) return;
            createUI(container, eventId);
        },
        start: startScan,
        stop: stopScan
    };
})();
})(jQuery);