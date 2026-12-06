import Lenis from 'lenis';
import Swiper from 'swiper';
import { Navigation, Pagination, Autoplay, A11y } from 'swiper/modules';
import { io } from 'socket.io-client';
import 'swiper/css';
import 'swiper/css/navigation';
import 'swiper/css/pagination';

document.addEventListener('DOMContentLoaded', () => {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // 1. Smooth Scroll (Lenis)
    if (!prefersReducedMotion) {
        const lenis = new Lenis({
            duration: 1.05,
            easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
            smoothWheel: true,
        });
        window.LaundryKuLenis = lenis;

        const raf = (time) => {
            lenis.raf(time);
            requestAnimationFrame(raf);
        };
        requestAnimationFrame(raf);

        document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
            anchor.addEventListener('click', (e) => {
                const targetId = anchor.getAttribute('href');
                if (targetId && targetId.length > 1) {
                    const targetEl = document.querySelector(targetId);
                    if (targetEl) {
                        e.preventDefault();
                        lenis.scrollTo(targetEl, { offset: -86 });
                    }
                }
            });
        });
    }

    // 2. Smooth Navbar & Bottom Dock Scroll Reaction + Progress Hairline
    const navbar = document.querySelector('.neu-navbar');
    const progressBar = document.querySelector('.neu-scroll-progress');
    const bottomNav = document.querySelector('[data-bottom-nav]');
    let lastScrollY = window.scrollY || 0;

    const onScroll = () => {
        const scrollTop = window.scrollY || document.documentElement.scrollTop || 0;
        if (navbar) {
            navbar.classList.toggle('is-scrolled', scrollTop > 22);
        }
        if (progressBar) {
            const maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
            const pct = Math.min(100, Math.max(0, (scrollTop / maxScroll) * 100));
            progressBar.style.width = `${pct.toFixed(1)}%`;
        }
        if (bottomNav && !prefersReducedMotion) {
            const nearTop = scrollTop < 48;
            const nearBottom = (window.innerHeight + scrollTop) >= (document.documentElement.scrollHeight - 40);
            if (nearTop || nearBottom) {
                bottomNav.classList.remove('is-compact');
            } else if (scrollTop > lastScrollY + 4 && scrollTop > 60) {
                bottomNav.classList.add('is-compact');
            } else if (scrollTop < lastScrollY - 4) {
                bottomNav.classList.remove('is-compact');
            }
        }
        lastScrollY = scrollTop;
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    // Tactile tap animation on bottom dock items
    document.querySelectorAll('[data-bottom-nav-tap]').forEach((item) => {
        const press = () => item.classList.add('is-tapped');
        const release = () => item.classList.remove('is-tapped');
        item.addEventListener('pointerdown', press, { passive: true });
        ['pointerup', 'pointercancel', 'pointerleave'].forEach((evt) => {
            item.addEventListener(evt, release, { passive: true });
        });
    });

    // 3. Smooth Section Entrance Reveal (subtle lift without hiding above-the-fold)
    const revealEls = document.querySelectorAll('[data-reveal]');
    if ('IntersectionObserver' in window && !prefersReducedMotion) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });
        revealEls.forEach((el) => observer.observe(el));
    } else {
        revealEls.forEach((el) => el.classList.add('is-visible'));
    }

    // 4. Swiper.js Carousels (Promo & Reviews)
    document.querySelectorAll('.js-promo-swiper').forEach((el) => {
        new Swiper(el, {
            modules: [Navigation, Pagination, Autoplay, A11y],
            slidesPerView: 1.08,
            spaceBetween: 18,
            grabCursor: true,
            autoplay: prefersReducedMotion ? false : { delay: 5200, disableOnInteraction: true },
            pagination: {
                el: el.querySelector('.swiper-pagination'),
                clickable: true,
            },
            navigation: {
                nextEl: el.closest('[data-swiper-shell]')?.querySelector('.neu-swiper-next'),
                prevEl: el.closest('[data-swiper-shell]')?.querySelector('.neu-swiper-prev'),
            },
            breakpoints: {
                768: { slidesPerView: 2, spaceBetween: 20 },
                1080: { slidesPerView: 3, spaceBetween: 24 },
            },
        });
    });

    document.querySelectorAll('.js-review-swiper').forEach((el) => {
        new Swiper(el, {
            modules: [Navigation, Pagination, A11y],
            slidesPerView: 1.05,
            spaceBetween: 18,
            grabCursor: true,
            pagination: {
                el: el.querySelector('.swiper-pagination'),
                clickable: true,
            },
            breakpoints: {
                768: { slidesPerView: 2, spaceBetween: 20 },
                1080: { slidesPerView: 3, spaceBetween: 22 },
            },
        });
    });

    // 5. Real Socket.IO Client
    const socketRoot = document.querySelector('[data-socket-url]');
    const socketUrl = socketRoot?.dataset.socketUrl;
    if (socketUrl) {
        try {
            const socket = io(socketUrl, {
                transports: ['websocket', 'polling'],
                reconnectionAttempts: 5,
                timeout: 4000,
            });
            window.LaundryKuSocket = socket;

            const setLiveIndicator = (online) => {
                document.querySelectorAll('[data-socket-indicator]').forEach((badge) => {
                    badge.classList.toggle('is-online', online);
                    const text = badge.querySelector('[data-socket-label]');
                    if (text) text.textContent = online ? 'Live' : 'Offline';
                });
            };

            socket.on('connect', () => {
                setLiveIndicator(true);
                const ticket = socketRoot.dataset.socketTicket;
                const outletId = socketRoot.dataset.socketOutlet;
                const outletToken = socketRoot.dataset.socketOutletToken;
                const userId = socketRoot.dataset.socketUser;
                const userToken = socketRoot.dataset.socketUserToken;
                if (ticket) socket.emit('join:ticket', ticket);
                if (outletId && outletToken) socket.emit('join:outlet', { outletId, token: outletToken });
                if (userId && userToken) socket.emit('join:user', { userId, token: userToken });
            });

            socket.on('disconnect', () => setLiveIndicator(false));
            socket.on('connect_error', () => setLiveIndicator(false));

            const showLiveToast = (title, detail) => {
                let container = document.getElementById('neu-live-toast-host');
                if (!container) {
                    container = document.createElement('div');
                    container.id = 'neu-live-toast-host';
                    container.className = 'neu-live-toast-host';
                    document.body.appendChild(container);
                }
                const toast = document.createElement('div');
                toast.className = 'neu-live-toast';

                const headingEl = document.createElement('strong');
                headingEl.textContent = String(title || '');
                const detailEl = document.createElement('div');
                detailEl.style.fontSize = '0.82rem';
                detailEl.style.color = 'var(--ink-secondary)';
                detailEl.style.marginTop = '2px';
                detailEl.textContent = String(detail || '');

                toast.appendChild(headingEl);
                toast.appendChild(detailEl);
                container.appendChild(toast);
                setTimeout(() => toast.remove(), 5500);
            };

            socket.on('order:updated', (data) => {
                showLiveToast(`Update Tiket ${data.ticket_code || ''}`, `Tahap terbaru: ${data.status_label || data.status}`);
                document.dispatchEvent(new CustomEvent('laundryku:socket-order', { detail: data }));
            });

            socket.on('order:weighed', (data) => {
                showLiveToast(`Timbangan Final ${data.ticket_code || ''}`, `Berat ${data.final_qty} · Tagihan Rp${Number(data.total_amount || 0).toLocaleString('id-ID')}`);
                document.dispatchEvent(new CustomEvent('laundryku:socket-order', { detail: data }));
            });

            socket.on('order:created', (data) => {
                showLiveToast(`Pesanan Masuk ${data.ticket_code || ''}`, `Nominal Rp${Number(data.total_amount || 0).toLocaleString('id-ID')}`);
                document.dispatchEvent(new CustomEvent('laundryku:socket-order', { detail: data }));
            });

            socket.on('payment:updated', (data) => {
                showLiveToast(`Pembayaran ${data.ticket_code || ''}`, `Status bayar: ${data.payment_label || 'Lunas'}`);
                document.dispatchEvent(new CustomEvent('laundryku:socket-payment', { detail: data }));
            });

            socket.on('chat:message', (data) => {
                showLiveToast(`Pesan Chat Baru (${data.sender_name || 'LaundryKu'})`, data.preview || 'Pesan baru masuk.');
                document.dispatchEvent(new CustomEvent('laundryku:socket-chat', { detail: data }));
            });
        } catch {
            // Silent fallback if Socket.IO unreachable
        }
    }

    // 4. Hero Typewriter Animation (zero-jump minHeight lock + smooth loop)
    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('[data-typewriter]').forEach((target) => {
        const fullText = (target.dataset.typewriter || target.textContent || '').trim();
        if (!fullText || reducedMotion) return;

        const heading = target.closest('[data-typewriter-heading]') || target.parentElement;
        const lockHeight = () => {
            if (!heading) return;
            const prevText = target.textContent;
            heading.style.minHeight = '';
            target.textContent = fullText;
            const h = heading.getBoundingClientRect().height;
            if (h > 0) heading.style.minHeight = `${Math.ceil(h)}px`;
            target.textContent = prevText;
        };

        lockHeight();
        let resizeTimer;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(lockHeight, 160);
        });

        let index = 0;
        let deleting = false;
        const prefixKeep = 7; // Keep "Cucian " while cycling smoothly after pause

        target.textContent = '';
        const tick = () => {
            if (!deleting) {
                index = Math.min(index + 1, fullText.length);
                target.textContent = fullText.slice(0, index);
                if (index >= fullText.length) {
                    deleting = true;
                    setTimeout(tick, 2600);
                    return;
                }
                const ch = fullText.charAt(index - 1);
                setTimeout(tick, ch === ',' ? 210 : 54);
            } else {
                index = Math.max(index - 1, prefixKeep);
                target.textContent = fullText.slice(0, index);
                if (index <= prefixKeep) {
                    deleting = false;
                    setTimeout(tick, 340);
                    return;
                }
                setTimeout(tick, 24);
            }
        };

        setTimeout(tick, 220);
    });
});
