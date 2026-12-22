<div id="inappBrowserOverlay" style="display:none; position:fixed; inset:0; z-index:9999999; background:rgba(15,23,42,0.92); backdrop-filter:blur(6px); -webkit-backdrop-filter:blur(6px); padding:20px; align-items:center; justify-content:center; font-family:'LINESeedSansTH', -apple-system, BlinkMacSystemFont, sans-serif;">
    <div style="background:#ffffff; border-radius:18px; max-width:420px; width:100%; padding:26px 22px; box-shadow:0 20px 50px rgba(0,0,0,0.4); text-align:center; color:#1e293b;">
        <div style="width:64px; height:64px; margin:0 auto 14px; border-radius:50%; background:#fef3c7; color:#d97706; display:flex; align-items:center; justify-content:center; font-size:30px;">
            <i class="fas fa-external-link-alt"></i>
        </div>
        <h4 style="font-weight:700; font-size:1.2rem; margin:0 0 8px; color:#0f172a;">
            กรุณาเปิดในเบราว์เซอร์ของเครื่อง
        </h4>
        <p id="inappBrowserDesc" style="font-size:0.93rem; color:#475569; line-height:1.55; margin:0 0 16px;">
            ระบบตรวจพบว่าคุณเปิดลิงก์ผ่านแอป <strong id="inappAppName" style="color:#0f172a;">In-App Browser</strong> ซึ่งอาจทำให้หน้าจอหลุดหรือส่งข้อสอบไม่สำเร็จ แนะนำให้เปิดผ่าน <strong>Safari</strong> หรือ <strong>Google Chrome</strong> ครับ
        </p>

        <div id="inappIosSteps" style="display:none; background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:12px 14px; margin-bottom:16px; text-align:left; font-size:0.86rem; color:#334155; line-height:1.6;">
            <div style="font-weight:700; color:#0f172a; margin-bottom:4px;">วิธีเปิดใน Safari / Chrome:</div>
            <div>1. แตะปุ่ม <strong>แชร์ / จุดสามจุด (...) / ไอคอนเข็มทิศ</strong> มุมล่างหรือมุมบนขวา</div>
            <div>2. เลือก <strong>"เปิดใน Safari"</strong> หรือ <strong>"เปิดในเบราว์เซอร์"</strong></div>
            <div>หรือกดปุ่ม <strong>"คัดลอกลิงก์"</strong> ด้านล่างแล้วนำไปวางใน Safari / Chrome</div>
        </div>

        <button type="button" id="btnOpenExternalBrowser" style="display:none; width:100%; padding:12px 16px; border:none; border-radius:12px; background:linear-gradient(135deg,#007bff,#0056b3); color:#ffffff; font-weight:700; font-size:1rem; cursor:pointer; margin-bottom:10px; box-shadow:0 4px 12px rgba(0,123,255,0.3);">
            <i class="fas fa-compass mr-1"></i> เปิดใน Safari / Chrome ทันที
        </button>

        <button type="button" id="btnCopyExamUrl" style="width:100%; padding:11px 16px; border:1px solid #cbd5e1; border-radius:12px; background:#f8fafc; color:#0f172a; font-weight:600; font-size:0.95rem; cursor:pointer; margin-bottom:12px;">
            <i class="far fa-copy mr-1"></i> คัดลอกลิงก์หน้านี้
        </button>

        <div id="inappCopyFeedback" style="display:none; font-size:0.85rem; color:#16a34a; font-weight:600; margin-bottom:10px;">
            <i class="fas fa-check-circle mr-1"></i> คัดลอกลิงก์แล้ว! นำไปวางใน Safari หรือ Chrome ได้เลย
        </div>

        <button type="button" id="btnDismissInappGuard" style="background:none; border:none; color:#94a3b8; font-size:0.82rem; text-decoration:underline; cursor:pointer; padding:4px 8px;">
            ใช้งานต่อในแอปนี้
        </button>
    </div>
</div>

<script>
(function() {
    var ua = navigator.userAgent || '';
    var isLine = /\bLine\//i.test(ua);
    var isGoogleApp = /\bGSA\//i.test(ua);
    var isFacebook = /FBAN|FBAV|FB_IAB|Messenger/i.test(ua);
    var isInstagram = /Instagram/i.test(ua);
    var isTikTok = /BytedanceWebview|musical_ly|TikTok/i.test(ua);
    var isAndroidWebView = /Android/i.test(ua) && /\bwv\b/i.test(ua);

    var isInApp = isLine || isGoogleApp || isFacebook || isInstagram || isTikTok || isAndroidWebView;
    if (!isInApp) {
        return;
    }

    try {
        if (sessionStorage.getItem('inapp_guard_dismissed') === '1') {
            return;
        }
    } catch (e) {}

    var isAndroid = /Android/i.test(ua);
    var isIOS = /iPhone|iPad|iPod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

    function getCleanUrl() {
        try {
            var u = new URL(window.location.href);
            u.searchParams.delete('openExternalBrowser');
            return u.toString();
        } catch (e) {
            return window.location.href;
        }
    }

    function getLineExternalUrl() {
        try {
            var u = new URL(window.location.href);
            u.searchParams.set('openExternalBrowser', '1');
            return u.toString();
        } catch (e) {
            return window.location.href + (window.location.href.indexOf('?') === -1 ? '?openExternalBrowser=1' : '&openExternalBrowser=1');
        }
    }

    // Auto-attempt LINE's official openExternalBrowser redirect once
    if (isLine) {
        try {
            var currentUrlObj = new URL(window.location.href);
            if (currentUrlObj.searchParams.get('openExternalBrowser') !== '1') {
                window.location.replace(getLineExternalUrl());
                return;
            }
        } catch (e) {}
    }

    var appName = 'In-App Browser';
    if (isLine) appName = 'LINE';
    else if (isGoogleApp) appName = 'Google App';
    else if (isFacebook) appName = 'Facebook / Messenger';
    else if (isInstagram) appName = 'Instagram';
    else if (isTikTok) appName = 'TikTok';
    else if (isAndroidWebView) appName = 'เบราว์เซอร์ภายในแอป';

    var overlay = document.getElementById('inappBrowserOverlay');
    var appNameEl = document.getElementById('inappAppName');
    var btnOpen = document.getElementById('btnOpenExternalBrowser');
    var btnCopy = document.getElementById('btnCopyExamUrl');
    var btnDismiss = document.getElementById('btnDismissInappGuard');
    var iosSteps = document.getElementById('inappIosSteps');
    var copyFeedback = document.getElementById('inappCopyFeedback');

    if (!overlay) return;

    if (appNameEl) {
        appNameEl.textContent = appName;
    }

    if (isLine || isAndroid) {
        btnOpen.style.display = 'block';
        btnOpen.addEventListener('click', function() {
            if (isLine) {
                window.location.href = getLineExternalUrl();
            } else if (isAndroid) {
                var clean = getCleanUrl();
                var stripped = clean.replace(/^https?:\/\//i, '');
                var scheme = /^https:/i.test(clean) ? 'https' : 'http';
                window.location.href = 'intent://' + stripped + '#Intent;scheme=' + scheme + ';package=com.android.chrome;end';
            }
        });
    }

    if (isIOS && !isLine) {
        iosSteps.style.display = 'block';
    } else if (isLine) {
        // Show steps as fallback in case LINE version ignores openExternalBrowser=1
        iosSteps.style.display = 'block';
    }

    btnCopy.addEventListener('click', function() {
        var urlToCopy = getCleanUrl();
        function showCopied() {
            copyFeedback.style.display = 'block';
            btnCopy.innerHTML = '<i class="fas fa-check mr-1"></i> คัดลอกลิงก์แล้ว';
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(urlToCopy).then(showCopied).catch(function() {
                fallbackCopy(urlToCopy, showCopied);
            });
        } else {
            fallbackCopy(urlToCopy, showCopied);
        }
    });

    function fallbackCopy(text, cb) {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.focus();
        ta.select();
        try {
            document.execCommand('copy');
            cb();
        } catch (e) {}
        document.body.removeChild(ta);
    }

    btnDismiss.addEventListener('click', function() {
        try {
            sessionStorage.setItem('inapp_guard_dismissed', '1');
        } catch (e) {}
        overlay.style.display = 'none';
    });

    overlay.style.display = 'flex';
})();
</script>
