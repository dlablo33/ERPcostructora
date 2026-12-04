// service-worker.js - Versión optimizada para iOS
// Las páginas (HTML) nunca se guardan en caché: siempre se piden al servidor,
// así los cambios desplegados se ven sin borrar caché y no quedan datos de usuarios guardados.
// Solo se guardan los iconos y el manifest.
const CACHE_NAME = 'erp-dashboard-v4';
const urlsToCache = [
    '/manifest.json',
    '/images/icons/icon-192x192.png',
    '/images/icons/icon-512x512.png'
];

// Instalación
self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(cache => {
                console.log('✅ Cache abierto');
                return cache.addAll(urlsToCache);
            })
            .then(() => self.skipWaiting())
    );
});

// Activación
self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(cacheNames => {
            return Promise.all(
                cacheNames.map(cacheName => {
                    if (cacheName !== CACHE_NAME) {
                        return caches.delete(cacheName);
                    }
                })
            );
        })
        .then(() => self.clients.claim())
    );
});

// Interceptar peticiones: solo iconos y manifest salen de caché; todo lo demás va directo a la red
self.addEventListener('fetch', event => {
    const request = event.request;
    if (request.method !== 'GET') return;
    const url = new URL(request.url);
    const isStaticAsset = url.origin === self.location.origin
        && (url.pathname === '/manifest.json' || url.pathname.startsWith('/images/icons/'));
    if (!isStaticAsset) return;

    event.respondWith(
        caches.match(request).then(cached => cached || fetch(request).then(response => {
            if (response && response.status === 200 && response.type === 'basic') {
                const copy = response.clone();
                caches.open(CACHE_NAME).then(cache => cache.put(request, copy));
            }
            return response;
        }))
    );
});

// ===== NOTIFICACIONES PUSH PARA iOS =====
self.addEventListener('push', function(event) {
    try {
        let data = {};
        
        try {
            data = event.data.json();
        } catch (e) {
            data = {
                title: '🔔 Nueva notificación',
                body: event.data ? event.data.text() : 'Tienes una nueva notificación'
            };
        }
        
        console.log('📩 Push recibido en iOS:', data);
        
        const title = data.notification?.title || data.title || '🔔 Nueva notificación';
        const body = data.notification?.message || data.body || data.message || 'Tienes una nueva notificación';
        const icon = data.notification?.icon || '/images/icons/icon-192x192.png';
        const url = data.notification?.url || data.url || '/home';
        const tag = data.notification?.tag || 'notification-' + Date.now();

        const options = {
            body: body,
            icon: icon,
            badge: '/images/icons/icon-72x72.png',
            vibrate: [200, 100, 200],
            data: {
                url: url,
                date: Date.now()
            },
            actions: [
                {
                    action: 'open',
                    title: 'Abrir'
                },
                {
                    action: 'close',
                    title: 'Cerrar'
                }
            ],
            tag: tag,
            renotify: true,
            requireInteraction: true,
            silent: false,
            // 👇 IMPORTANTE PARA iOS - Mostrar en Centro de Notificaciones
            priority: 'high',
            urgency: 'high'
        };

        event.waitUntil(
            self.registration.showNotification(title, options)
                .then(() => {
                    console.log('✅ Notificación mostrada en iOS');
                    // Enviar mensaje a la app para actualizar la UI
                    self.clients.matchAll().then(clients => {
                        clients.forEach(client => {
                            client.postMessage({
                                type: 'NOTIFICATION_RECEIVED',
                                data: data
                            });
                        });
                    });
                })
                .catch(err => console.error('❌ Error mostrando notificación:', err))
        );
        
    } catch (e) {
        console.error('❌ Error en push:', e);
    }
});

// Manejar clic en notificación
self.addEventListener('notificationclick', function(event) {
    console.log('📱 Notificación clickeada en iOS');
    event.notification.close();
    
    const urlToOpen = event.notification.data?.url || '/home';
    
    if (event.action === 'open' || event.action === '') {
        event.waitUntil(
            clients.matchAll({
                type: 'window',
                includeUncontrolled: true
            }).then(function(clientList) {
                // Intentar enfocar una ventana existente
                for (var i = 0; i < clientList.length; i++) {
                    var client = clientList[i];
                    if (client.url === urlToOpen && 'focus' in client) {
                        return client.focus();
                    }
                }
                // Abrir nueva ventana
                if (clients.openWindow) {
                    return clients.openWindow(urlToOpen);
                }
            })
        );
    }
});

// 👇 NUEVO: Recibir mensajes de la app
self.addEventListener('message', function(event) {
    console.log('📩 Mensaje recibido en Service Worker:', event.data);
    if (event.data && event.data.type === 'TEST_NOTIFICATION') {
        // Mostrar notificación de prueba
        self.registration.showNotification('🔔 Notificación de prueba', {
            body: '¡Esta notificación debería aparecer en el Centro de Notificaciones!',
            icon: '/images/icons/icon-192x192.png',
            badge: '/images/icons/icon-72x72.png',
            vibrate: [200, 100, 200],
            requireInteraction: true,
            priority: 'high',
            urgency: 'high'
        });
    }
});