// POS camera barcode scanning helper
(function(){
    const cameraBtn = document.getElementById('camera-scan-btn');
    const modal = document.getElementById('camera-modal');
    const closeBtn = document.getElementById('camera-close-btn');
    const viewport = document.getElementById('camera-viewport');
    const barcodeInput = document.querySelector('input[name="barcode"]');
    const posForm = document.querySelector('form.pos-form');
    let quaggaLoaded = false;
    let scanning = false;

    function loadQuagga(cb){
        if (window.Quagga) { quaggaLoaded = true; return cb(); }
        const s = document.createElement('script');
        s.src = 'https://cdnjs.cloudflare.com/ajax/libs/quagga/0.12.1/quagga.min.js';
        s.onload = function(){ quaggaLoaded = true; cb(); };
        s.onerror = function(){ alert('Failed to load scanner library.'); };
        document.head.appendChild(s);
    }

    function startScanner(){
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            alert('Camera not available in this browser.');
            modal.style.display = 'none';
            return;
        }

        // Quick test: request camera access first (with timeout) so we can provide a clear error message
        const testStream = navigator.mediaDevices.getUserMedia({ video: true });
        const timeout = new Promise((_, reject) => setTimeout(() => reject(new Error('Timeout starting video source')), 8000));

        Promise.race([testStream, timeout])
            .then(stream => {
                // stop the temporary stream immediately - Quagga will open its own stream
                try { stream.getTracks().forEach(t => t.stop()); } catch (e) { /* ignore */ }
                if (!quaggaLoaded) {
                    loadQuagga(initQuagga);
                } else {
                    initQuagga();
                }
            })
            .catch(err => {
                console.error('Camera start failed:', err);
                modal.style.display = 'none';
                if (err && err.name === 'NotAllowedError') {
                    alert('Camera permission denied. Please allow camera access and try again.');
                } else if (err && err.message && err.message.toLowerCase().includes('timeout')) {
                    alert('Could not start camera: Timeout starting video source. Ensure no other app is using the camera and try again.');
                } else {
                    alert('Could not start camera: ' + (err.message || err));
                }
            });
    }

    function initQuagga(){
        if (scanning) return;
        if (!window.Quagga) { alert('Scanner library missing.'); return; }

        Quagga.init({
            inputStream: {
                type: "LiveStream",
                constraints: { facingMode: "environment" },
                target: viewport
            },
            locator: { patchSize: "medium", halfSample: true },
            numOfWorkers: navigator.hardwareConcurrency ? Math.max(1, navigator.hardwareConcurrency-1) : 2,
            decoder: {
                readers: [
                    "code_128_reader",
                    "ean_reader",
                    "ean_8_reader",
                    "upc_reader",
                    "upc_e_reader",
                    "code_39_reader",
                    "codabar_reader"
                ]
            },
            
            locate: true
        }, function(err){
            if (err) {
                console.error('Quagga init error:', err);
                // Provide helpful guidance
                let msg = 'Could not start camera: ' + (err.message || err);
                msg += '\n\nTips: ensure the site is served over HTTPS (or use localhost), allow camera permission, and close other apps using the camera.';
                alert(msg);
                modal.style.display = 'none';
                return;
            }
            Quagga.start();
            scanning = true;
        });

        Quagga.onDetected(onDetected);
    }

    function stopScanner(){
        if (!scanning) return;
        try { Quagga.offDetected(onDetected); Quagga.stop(); } catch(e) { console.warn(e); }
        scanning = false;
    }

    function onDetected(result){
        const code = result && result.codeResult && result.codeResult.code;
        if (code) {
            stopScanner();
            modal.style.display = 'none';
            if (barcodeInput) {
                barcodeInput.value = code;
                // submit form to add product
                if (posForm) posForm.submit();
            }
        }
    }

    cameraBtn && cameraBtn.addEventListener('click', function(){
        modal.style.display = 'flex';
        startScanner();
    });

    closeBtn && closeBtn.addEventListener('click', function(){
        stopScanner();
        modal.style.display = 'none';
    });

    // close on ESC
    document.addEventListener('keydown', function(e){
        if (e.key === 'Escape'){
            if (modal.style.display === 'flex'){
                stopScanner(); modal.style.display = 'none';
            }
        }
    });
})();
