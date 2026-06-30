<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/store-management/css/style.css">
<link rel="manifest" href="/store-management/manifest.json">
<meta name="theme-color" content="#1a237e">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="BMS">
<script>
if('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker
            .register('/store-management/service-worker.js')
            .then(reg => {
                console.log('✅ Service Worker registered:', reg.scope);
            })
            .catch(err => {
                console.log('❌ Service Worker failed:', err);
            });
    });
}
</script>