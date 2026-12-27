// 安装到主屏幕需要一个 service worker。页面和书籍都走网络，不缓存登录态和阅读进度。
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));
self.addEventListener('fetch', () => {});
