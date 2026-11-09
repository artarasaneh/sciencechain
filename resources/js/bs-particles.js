// ذرات پس‌زمینه‌ی قالب بوت‌استرپ («پاورقی ‹ ابزارک‌ها ‹ ذرات») — فقط وقتی فعال باشد از layouts/app.blade.php بارگذاری می‌شود.
import { tsParticles } from 'tsparticles-engine';
import { loadFull } from 'tsparticles';

/**
 * روی المانی با id مشخص، ذرات را با تنظیمات پنل اجرا می‌کند (قبلی را نابود می‌کند).
 * @param {HTMLElement} el
 * @param {{color?:string,shape?:string,sizeMin?:number,sizeMax?:number,density?:number,speed?:number,opacity?:number}} cfg
 */
let loaded = false;
window.bsParticlesInit = async function (el, cfg) {
    if (!el || !el.id) return;
    if (!loaded) { await loadFull(tsParticles); loaded = true; }
    const old = tsParticles.domItem(tsParticles.dom().findIndex(c => c.id === el.id));
    if (old) old.destroy();
    await tsParticles.load(el.id, {
        fullScreen: { enable: false },
        detectRetina: true,
        particles: {
            number: { value: Math.max(1, cfg.density || 80) },
            color: { value: cfg.color || '#ffffff' },
            shape: { type: cfg.shape || 'circle' },
            size: { value: { min: Math.max(1, cfg.sizeMin || 2), max: Math.max(1, cfg.sizeMax || 5) } },
            opacity: { value: cfg.opacity == null ? 1 : cfg.opacity },
            move: { enable: true, speed: cfg.speed || 1, outModes: { default: 'out' } },
            links: { enable: cfg.shape === 'line', color: cfg.color || '#ffffff', opacity: 0.4 },
        },
    });
};
/**
 * ذرات ویجت/کانتینر آرت‌منتور (۲۰۲۶-۱۱-۰۹): همان tsParticles.load قبلی با همان تنظیمات — فقط به‌جای CDN از همین باندل
 * self-hosted (_runtime_scripts.blade.php ‹ pbLoadParticles).
 * @param {string} id
 * @param {object} options
 */
window.pbParticlesLoad = async function (id, options) {
    if (!loaded) { await loadFull(tsParticles); loaded = true; }
    return tsParticles.load(id, options);
};
window.dispatchEvent(new Event('bsParticlesReady'));
