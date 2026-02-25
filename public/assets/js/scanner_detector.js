// Detect keyboard HID barcode scanners by timing keystrokes.
(function(){
    const maxCharInterval = 50; // ms average between chars for scanner
    const maxTotalDuration = 1500; // ms total scan duration
    let buffer = '';
    let times = [];

    function resetBuffer(){ buffer = ''; times = []; }

    function isPrintableKey(k){
        return k.length === 1;
    }

    function processScan(code){
        if (!code) return;
        // prefer inventory barcode input if present
        const invInput = document.getElementById('inv-barcode');
        const posInput = document.querySelector('input[name="barcode"]');

        if (invInput) {
            invInput.value = code;
            invInput.focus();
            // hide camera btn if present
            const camBtn = document.getElementById('inventory-scan-btn');
            if (camBtn) camBtn.style.display = 'none';
            showScannerBadge(invInput);
        } else if (posInput) {
            posInput.value = code;
            posInput.focus();
            // submit POS form if it has hidden add field
            const posForm = document.querySelector('form.pos-form');
            if (posForm) {
                // tiny delay so focus/DOM settle
                setTimeout(()=>posForm.submit(), 100);
            }
            // hide camera button on pos as well
            const posCam = document.getElementById('camera-scan-btn');
            if (posCam) posCam.style.display = 'none';
            showScannerBadge(posInput);
        } else {
            // fallback: put into active element
            const active = document.activeElement;
            if (active && (active.tagName === 'INPUT' || active.tagName === 'TEXTAREA')) {
                active.value = code;
                active.focus();
            }
        }
    }

    function showScannerBadge(el){
        if (!el) return;
        let badge = el.parentNode.querySelector('.scanner-badge');
        if (!badge) {
            badge = document.createElement('span');
            badge.className = 'scanner-badge';
            badge.style.cssText = 'display:inline-block;margin-left:8px;padding:4px 6px;background:#2bff9e;color:#004d2d;border-radius:4px;font-size:12px;';
            badge.textContent = 'Scanner detected';
            el.parentNode.appendChild(badge);
        }
    }

    document.addEventListener('keydown', function(e){
        // ignore modifier keys
        if (e.ctrlKey || e.altKey || e.metaKey) return;

        const k = e.key;
        const now = Date.now();

        if (isPrintableKey(k)){
            buffer += k;
            times.push(now);
            // if first char, schedule a reset in case user types slowly
            if (times.length === 1){
                setTimeout(()=>{
                    // if no Enter seen, reset
                    resetBuffer();
                }, maxTotalDuration);
            }
        } else if (k === 'Enter'){
            if (buffer.length === 0) return; // nothing
            const duration = times.length >=2 ? (times[times.length-1] - times[0]) : 0;
            const avg = times.length >=2 ? duration / (times.length - 1) : duration;
            const likelyScanner = (buffer.length >= 3) && (avg > 0 && avg <= maxCharInterval) && (duration <= maxTotalDuration);
            if (likelyScanner) {
                // treat buffer as barcode
                processScan(buffer);
            }
            resetBuffer();
        } else {
            // other keys - ignore/reset
        }
    }, true);

})();
