(function(){
    const btn = document.getElementById('inventory-scan-btn');
    const modal = document.getElementById('inventory-camera-modal');
    const closeBtn = document.getElementById('inventory-camera-close');
    const viewport = document.getElementById('inventory-viewport');
    const barcodeInput = document.getElementById('inv-barcode');
    let scanning = false;

    function loadQuagga(cb){
        if (window.Quagga) return cb();
        const s = document.createElement('script');
        s.src = 'https://cdnjs.cloudflare.com/ajax/libs/quagga/0.12.1/quagga.min.js';
        s.onload = cb;
        s.onerror = function(){ alert('Failed to load scanner library.'); };
        document.head.appendChild(s);
    }

    function start(){
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            alert('Camera not available in this browser.');
            modal.style.display = 'none';
            return;
        }

        const test = navigator.mediaDevices.getUserMedia({video:true});
        const timeout = new Promise((_,reject)=> setTimeout(()=>reject(new Error('Timeout starting video source')),8000));
        Promise.race([test, timeout])
            .then(stream=>{ try{ stream.getTracks().forEach(t=>t.stop()); }catch(e){}; loadQuagga(init); })
            .catch(err=>{ console.error(err); modal.style.display='none'; if (err.name==='NotAllowedError') alert('Camera permission denied.'); else alert('Could not start camera: '+(err.message||err)); });
    }

    function init(){
        if (scanning) return;
        if (!window.Quagga){ alert('Scanner library missing.'); return; }

        Quagga.init({
            inputStream: { type: 'LiveStream', constraints: { facingMode: 'environment' }, target: viewport },
            decoder: { readers: ['code_128_reader','ean_reader','ean_8_reader','upc_reader','code_39_reader'] },
            locate: true
        }, function(err){
            if (err){ console.error(err); alert('Could not start camera: '+(err.message||err)); modal.style.display='none'; return; }
            Quagga.start(); scanning = true;
        });

        Quagga.onDetected(onDetected);
    }

    function stop(){
        if (!scanning) return;
        try{ Quagga.offDetected(onDetected); Quagga.stop(); }catch(e){}
        scanning = false;
    }

    function onDetected(result){
        const code = result && result.codeResult && result.codeResult.code;
        if (code){
            stop();
            modal.style.display = 'none';
            if (barcodeInput){ barcodeInput.value = code; barcodeInput.focus(); }
        }
    }

    btn && btn.addEventListener('click', function(){ modal.style.display = 'flex'; start(); });
    closeBtn && closeBtn.addEventListener('click', function(){ stop(); modal.style.display='none'; });
    document.addEventListener('keydown', function(e){ if (e.key === 'Escape' && modal.style.display === 'flex'){ stop(); modal.style.display='none'; } });
})();
