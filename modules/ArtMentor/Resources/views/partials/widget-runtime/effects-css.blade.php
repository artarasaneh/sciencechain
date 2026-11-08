{{-- ═══ CSS ویجت‌های «جلوه‌های تعاملی» آرت‌منتور (۲۰۲۶-۱۱-۰۷) ═══
     scroll-sequence (.pb-seq) · gallery-3d (.pb-g3d + .pb-lb) · stacked-cards (.pb-deck) · dot-globe (.pb-globe)
     مصرف‌کننده‌ها: partials/_runtime_head.blade.php (سایت) و index.blade.php (کانواس ویرایشگر) — یک CSS برای
     هر دو، تا پیش‌نمایش کانواس و سایت یکی باشند (قانون ۴.۲).
     ⚠️ روی والدهای زنجیره‌ی preserve-3d (حلقه/کارت‌ها) هرگز overflow:hidden نگذارید؛ عمق صاف می‌شود. --}}
<style>
/* ── سکانس اسکرول ── */
.pb-seq{position:relative;height:var(--pb-seq-h,500vh)}
.pb-seq__sticky{position:sticky;top:0;height:100vh;height:100svh;width:100%;overflow:hidden;isolation:isolate}
.pb-seq__canvas{position:absolute;inset:0;width:100%;height:100%;display:block;z-index:-3}
.pb-seq__grain{position:absolute;inset:-50%;z-index:-1;pointer-events:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.9' numOctaves='2' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");animation:pb-seq-grain 1.2s steps(6) infinite}
.pb-seq--canvas .pb-seq__grain{z-index:1}
@keyframes pb-seq-grain{0%{transform:translate(0,0)}20%{transform:translate(-3%,2%)}40%{transform:translate(2%,-3%)}60%{transform:translate(-2%,-1%)}80%{transform:translate(3%,3%)}100%{transform:translate(0,0)}}
.pb-seq__hint{position:absolute;z-index:2;bottom:max(28px,env(safe-area-inset-bottom));left:50%;transform:translateX(-50%);display:flex;flex-direction:column;align-items:center;gap:10px;filter:drop-shadow(0 1px 2px rgba(0,0,0,.35)) drop-shadow(0 2px 10px rgba(0,0,0,.25));transition:opacity .6s cubic-bezier(.16,1,.3,1)}
.pb-seq__hint.is-hidden{opacity:0}
.pb-seq__mouse{position:relative;width:22px;height:34px;border:1.5px solid currentColor;border-radius:12px}
.pb-seq__mouse>span{position:absolute;top:7px;left:50%;width:2px;height:6px;margin-left:-1px;border-radius:2px;background:currentColor;animation:pb-seq-wheel 1.8s cubic-bezier(.65,0,.35,1) infinite}
@keyframes pb-seq-wheel{0%{transform:translateY(0);opacity:0}20%{opacity:1}70%{transform:translateY(10px);opacity:0}100%{transform:translateY(10px);opacity:0}}
.pb-seq__hint-label{font-size:12px;line-height:1.6}
.pb-seq__loader{position:fixed;inset:0;z-index:100000;display:grid;place-items:center;transition:opacity .9s cubic-bezier(.65,0,.35,1),visibility 0s linear .9s}
.pb-seq__loader.is-done{opacity:0;visibility:hidden}
.pb-seq__loader-inner{display:flex;flex-direction:column;align-items:center;gap:18px;width:min(240px,60vw)}
.pb-seq__count{font-weight:200;font-size:clamp(44px,6vw,64px);line-height:1;font-variant-numeric:tabular-nums}
.pb-seq__count small{font-size:.4em;margin-inline-start:4px;opacity:.6}
.pb-seq__bar{position:relative;width:100%;height:1px;overflow:hidden}
.pb-seq__bar::before{content:"";position:absolute;inset:0;background:currentColor;opacity:.18}
.pb-seq__bar>span{position:absolute;inset:0;background:currentColor;transform:scaleX(0);transform-origin:right center;transition:transform .25s linear}
.pb-seq__label{font-size:13px;font-weight:300;opacity:.55;line-height:1.6}
body.pb-seq-loading{overflow:hidden}
@media (max-width:767px){.pb-seq{height:var(--pb-seq-hm,420vh)}.pb-seq__hint{bottom:max(64px,calc(env(safe-area-inset-bottom) + 40px))}}

/* ── گالری سه‌بعدی ── */
.pb-g3d{position:relative}
.pb-g3d__title{position:relative;z-index:3;margin:0;padding:0 clamp(20px,5vw,72px);font-weight:800;line-height:1.3}
.pb-g3d button{display:block;padding:0;border:0;background:none;color:inherit;font:inherit;cursor:zoom-in;-webkit-tap-highlight-color:transparent}
.pb-g3d img{display:block;-webkit-user-drag:none;user-select:none;background:#1b0d06}
.pb-g3d__sticky{position:sticky;top:0;height:100vh;height:100svh;overflow:hidden;display:flex;flex-direction:column}
.pb-g3d--ring .pb-g3d__stage{--w:clamp(var(--pb-g3d-min,200px),var(--pb-g3d-vw,22vw),var(--pb-g3d-max,330px));--r:calc(var(--w)*1.78);position:relative;flex:1;display:grid;place-items:center;perspective:1900px;perspective-origin:50% 40%;cursor:grab;touch-action:pan-y}
.pb-g3d--ring .pb-g3d__stage.is-dragging{cursor:grabbing}
.pb-g3d__ring{position:relative;width:var(--w);aspect-ratio:1;transform-style:preserve-3d;transform:translateZ(calc(var(--r)*-1)) rotateX(-6deg) rotateY(var(--angle,0deg));will-change:transform}
.pb-g3d__ring .pb-g3d__item{--f:1;position:absolute;inset:0;transform:rotateY(calc(var(--i)*var(--step))) translateZ(var(--r));backface-visibility:hidden;-webkit-backface-visibility:hidden}
.pb-g3d__frame{display:block;width:100%;height:100%;overflow:hidden;border-radius:var(--pb-g3d-r,18px)}
.pb-g3d__ring .pb-g3d__frame{filter:brightness(calc(.35 + var(--f)*.65));box-shadow:0 0 0 1px rgba(255,255,255,calc(var(--f)*.14)),0 30px 60px -30px rgba(0,0,0,.9)}
.pb-g3d--reflect .pb-g3d__ring .pb-g3d__frame{-webkit-box-reflect:below 14px linear-gradient(transparent 72%,rgba(0,0,0,.22))}
.pb-g3d__img{width:100%;height:100%;object-fit:cover;pointer-events:none}
.pb-g3d--compact{overflow-x:clip}
.pb-g3d--tunnel .pb-g3d__space{position:absolute;inset:0;perspective:900px;perspective-origin:50% 52%}
.pb-g3d--tunnel .pb-g3d__item{--w:clamp(240px,30vw,480px);--b:1;position:absolute;left:50%;top:52%;width:var(--w);aspect-ratio:1;margin:calc(var(--w)/-2) 0 0 calc(var(--w)/-2);will-change:transform,opacity}
.pb-g3d--tunnel .pb-g3d__frame{box-shadow:0 0 0 1px rgba(255,255,255,.08),0 50px 90px -30px rgba(0,0,0,.95);filter:brightness(var(--b))}
.pb-g3d--tunnel .pb-g3d__img{transition:scale .8s cubic-bezier(.16,1,.3,1)}
.pb-g3d--tunnel .pb-g3d__item:hover .pb-g3d__img{scale:1.05}
@media (max-width:767px){.pb-g3d--ring .pb-g3d__stage{--w:46vw;perspective:1000px}.pb-g3d--tunnel .pb-g3d__item{--w:64vw}}

/* نمایشگر تمام‌صفحه (یک نمونه برای کل صفحه — runtime می‌سازد) */
.pb-lb{position:fixed;inset:0;z-index:100001;visibility:hidden;transition:visibility 0s linear .5s;--pb-lb-accent:#ff6a00}
.pb-lb.is-open{visibility:visible;transition:none}
.pb-lb__backdrop{position:absolute;inset:0;background:rgba(8,4,1,.92);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px);opacity:0;transition:opacity .5s cubic-bezier(.16,1,.3,1)}
.pb-lb.is-open .pb-lb__backdrop{opacity:1}
.pb-lb__figure{position:absolute;inset:clamp(64px,9vh,96px) clamp(16px,7vw,110px);margin:0;display:grid;place-items:center;pointer-events:none}
.pb-lb__img{max-width:100%;max-height:100%;border-radius:14px;box-shadow:0 50px 120px -30px rgba(0,0,0,.95);transform-origin:0 0;pointer-events:auto;user-select:none}
.pb-lb__btn{position:absolute;z-index:2;display:grid;place-items:center;width:44px;height:44px;border-radius:50%;border:1px solid rgba(255,255,255,.18);background:rgba(255,255,255,.06);color:#fff;cursor:pointer;opacity:0;transition:opacity .4s cubic-bezier(.16,1,.3,1) .1s,background .3s}
.pb-lb.is-open .pb-lb__btn{opacity:1}
.pb-lb__close{top:18px;left:18px}
.pb-lb__prev{top:50%;right:clamp(10px,2vw,32px);margin-top:-22px}
.pb-lb__next{top:50%;left:clamp(10px,2vw,32px);margin-top:-22px}
.pb-lb__btn:hover{background:var(--pb-lb-accent);border-color:var(--pb-lb-accent)}
.pb-lb__dots{position:absolute;bottom:max(22px,env(safe-area-inset-bottom));left:50%;transform:translateX(-50%);display:flex;gap:6px;opacity:0;transition:opacity .4s .15s}
.pb-lb.is-open .pb-lb__dots{opacity:1}
.pb-lb__dots span{width:18px;height:3px;border-radius:3px;background:rgba(255,255,255,.22);transition:background .3s,width .3s}
.pb-lb__dots span.is-active{width:30px;background:var(--pb-lb-accent)}
body.pb-lb-locked{overflow:hidden}
@media (max-width:767px){.pb-lb__figure{inset:72px 12px 64px}.pb-lb__prev,.pb-lb__next{top:auto;bottom:max(14px,env(safe-area-inset-bottom));margin-top:0}.pb-lb__dots{bottom:max(34px,calc(env(safe-area-inset-bottom) + 20px))}.pb-lb__dots span{width:10px}.pb-lb__dots span.is-active{width:18px}}

/* ── کارت‌های پشته‌ای ── */
.pb-deck{position:relative;height:var(--pb-deck-len,420vh)}
.pb-deck--canvas{height:auto}
.pb-deck__sticky{position:sticky;top:0;height:100vh;height:100svh;display:flex;flex-direction:column;overflow:hidden;isolation:isolate;padding-bottom:clamp(24px,5vh,56px)}
.pb-deck__glow{position:absolute;z-index:-1;inset:auto -20% -30% -20%;height:90%;background:radial-gradient(45% 50% at 50% 60%,var(--pb-deck-glow),transparent 70%);pointer-events:none}
.pb-deck__head{position:relative;z-index:5;display:flex;align-items:flex-end;justify-content:space-between;gap:24px;padding:0 clamp(20px,5vw,72px);margin-bottom:clamp(20px,4vh,44px)}
.pb-deck__heading{margin:0;font-weight:800;line-height:1.3}
.pb-deck__steps{display:flex;gap:8px;margin:0;padding:0;list-style:none}
.pb-deck__step{position:relative;display:block;width:44px;height:24px;padding:0;border:0;background:transparent;cursor:pointer}
.pb-deck__step span{position:absolute;inset:50% 0 auto 0;height:3px;margin-top:-1.5px;border-radius:3px;background:rgba(255,255,255,.16);overflow:hidden}
.pb-deck__step span::after{content:"";position:absolute;inset:0;background:var(--pb-deck-accent);transform:scaleX(var(--fill,0));transform-origin:right center}
.pb-deck__step:hover span{background:rgba(255,255,255,.3)}
.pb-deck__stack{position:relative;flex:1;min-height:0;perspective:1700px;perspective-origin:50% 0%;-webkit-mask-image:linear-gradient(to bottom,transparent 0,#000 72px);mask-image:linear-gradient(to bottom,transparent 0,#000 72px)}
.pb-deck__card{position:absolute;inset:0;margin:auto;width:min(var(--pb-deck-w),calc(100% - clamp(20px,5vw,72px)*2));height:min(var(--pb-deck-h),calc(100% - 50px));transform-style:preserve-3d;will-change:transform,opacity;pointer-events:none}
.pb-deck--canvas .pb-deck__card{width:min(var(--pb-deck-w),100%);height:100%;pointer-events:auto}
.pb-deck__card.is-front{pointer-events:auto}
.pb-deck__inner{position:relative;height:100%;display:grid;grid-template-columns:minmax(0,1.12fr) minmax(0,.88fr);align-items:center;gap:clamp(24px,4vw,64px);padding:clamp(28px,3.6vw,60px);border-radius:var(--pb-deck-r);background:radial-gradient(70% 90% at 0% 100%,var(--pb-deck-glow),transparent 60%),linear-gradient(160deg,rgba(255,255,255,.08),rgba(255,255,255,.015) 42%),var(--pb-deck-card);border:1px solid rgba(255,255,255,.1);box-shadow:inset 0 1px 0 rgba(255,255,255,.1),0 60px 120px -50px rgba(0,0,0,.95),0 0 0 1px rgba(0,0,0,.4);transform-style:preserve-3d}
.pb-deck__inner::before{content:"";position:absolute;inset:0 12% auto 12%;height:1px;background:linear-gradient(90deg,transparent,rgba(255,190,140,.7),transparent)}
.pb-deck__copy{transform:translateZ(30px)}
.pb-deck__title{margin:0 0 clamp(16px,2.4vh,26px);font-size:clamp(20px,1.6vw,24px);font-weight:800;line-height:1.4;color:var(--pb-deck-tc);text-wrap:balance}
.pb-deck__list{margin:0;padding:0;list-style:none}
.pb-deck__list li{position:relative;padding:clamp(9px,1.4vh,14px) 24px clamp(9px,1.4vh,14px) 0;border-top:1px solid rgba(255,255,255,.08);font-size:clamp(15px,1vw,16px);font-weight:300;line-height:1.85;color:var(--pb-deck-xc);opacity:.35;transform:translate3d(0,8px,0);transition:opacity .6s cubic-bezier(.16,1,.3,1),transform .7s cubic-bezier(.16,1,.3,1)}
.pb-deck__list li:last-child{border-bottom:1px solid rgba(255,255,255,.08)}
.pb-deck__list li::before{content:"";position:absolute;right:2px;top:calc(clamp(9px,1.4vh,14px) + .92em - 3px);width:6px;height:6px;background:var(--pb-deck-accent);transform:rotate(45deg)}
.pb-deck__card.is-front .pb-deck__list li{opacity:1;transform:none}
.pb-deck__card.is-front .pb-deck__list li:nth-child(2){transition-delay:.07s}
.pb-deck__card.is-front .pb-deck__list li:nth-child(3){transition-delay:.14s}
.pb-deck__card.is-front .pb-deck__list li:nth-child(4){transition-delay:.21s}
.pb-deck__sweep{position:absolute;inset:0;border-radius:var(--pb-deck-r);overflow:hidden;pointer-events:none;transform:translateZ(1px)}
.pb-deck__sweep::before{content:"";position:absolute;top:-20%;bottom:-20%;width:38%;left:-50%;background:linear-gradient(100deg,transparent,rgba(255,170,110,.10) 40%,rgba(255,220,190,.16) 50%,rgba(255,170,110,.10) 60%,transparent);transform:skewX(-12deg);opacity:0}
.pb-deck__card.is-front .pb-deck__sweep::before{animation:pb-deck-sweep 1.6s cubic-bezier(.16,1,.3,1) .1s 1 both}
@keyframes pb-deck-sweep{0%{left:-50%;opacity:0}15%{opacity:1}100%{left:120%;opacity:0}}
.pb-deck__visual{position:relative;height:100%;display:grid;place-items:center;transform-style:preserve-3d;transform:translateZ(60px)}
@media (max-width:1023px){.pb-deck__sticky{padding-bottom:calc(18px + env(safe-area-inset-bottom))}.pb-deck__head{margin-bottom:16px}.pb-deck__card{height:calc(100% - 26px)}.pb-deck__inner{grid-template-columns:1fr;grid-template-rows:auto auto;align-content:center;align-items:start;gap:6px;padding:22px 22px 18px;border-radius:24px}.pb-deck__sweep{border-radius:24px}.pb-deck__visual{grid-row:1;height:clamp(150px,26vh,240px)}.pb-deck__copy{grid-row:2}}
@media (max-width:559px){.pb-deck__heading{white-space:nowrap}.pb-deck__steps{gap:6px}.pb-deck__step{width:24px}.pb-deck__title{margin-bottom:10px;line-height:1.45}.pb-deck__list li{line-height:1.75;padding:7px 18px 7px 0}.pb-deck__list li::before{top:calc(7px + .875em - 3px);right:0;width:5px;height:5px}}
@media (max-width:559px) and (max-height:700px){.pb-deck__visual{height:112px}.pb-deck__list li{line-height:1.7;padding:5px 16px 5px 0}.pb-deck__list li::before{top:calc(5px + .85em - 3px)}}

/* ── کره‌ی نقطه‌ای ── */
.pb-globe{position:relative;display:flex}
.pb-globe__canvas{display:block;width:min(100%,var(--pb-globe-size,500px));aspect-ratio:1;touch-action:pan-y}
.pb-globe--drag .pb-globe__canvas{cursor:grab}.pb-globe--drag .pb-globe__canvas:active{cursor:grabbing}
@media (max-width:1023px){.pb-globe__canvas{width:min(80vw,var(--pb-globe-size-m,380px))}}

/* ── بازگشت به بالا ── */
.pb-btt{position:relative;width:100%}
.pb-btt__line{position:absolute;top:50%;right:0;left:0;height:1px;overflow:hidden}
.pb-btt__line::after{content:"";position:absolute;top:0;width:30%;height:100%;background:linear-gradient(90deg,transparent,var(--sweep),transparent);animation:pb-btt-sweep 6s linear infinite}
@keyframes pb-btt-sweep{from{left:-30%}to{left:100%}}
.pb-btt__btn{position:absolute;z-index:2;top:0;display:grid;place-items:center;padding:0;border:0;border-radius:50%;background:var(--bg);cursor:pointer;transition:background .3s cubic-bezier(.16,1,.3,1)}
.pb-btt__btn:hover{background:var(--bgh)}
.pb-btt__arrow{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;transition:transform .4s cubic-bezier(.16,1,.3,1)}
.pb-btt__btn:hover .pb-btt__arrow{transform:translateY(-3px)}
.pb-btt__ring{position:absolute;inset:0;width:100%;height:100%;transform:rotate(-90deg)}
.pb-btt__ring circle{fill:none;stroke-width:2}
.pb-btt__fill{stroke-linecap:round;stroke-dasharray:138.2;stroke-dashoffset:calc(138.2 * (1 - var(--p,0)))}

/* ── نوشته‌ها: فیلتر/جستجو (استایل پایه؛ ظاهر دلخواه با CSS سفارشی) ── */
.pb-posts-tools{display:flex;flex-wrap:wrap;align-items:center;gap:12px;margin-bottom:24px}
.pb-posts-search{display:flex;align-items:center;gap:8px}
.pb-posts-search svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round}
.pb-posts-search input{border:0;background:transparent;color:inherit;font:inherit;outline:none;min-width:0}
.pb-posts-cats{position:relative;display:flex;gap:4px;overflow-x:auto;scrollbar-width:none}
.pb-posts-cat{position:relative;z-index:1;border:0;background:none;color:inherit;font:inherit;cursor:pointer;white-space:nowrap;padding:6px 14px}
.pb-posts-cats-ind{position:absolute;top:0;bottom:0;left:0;width:0;transition:left .45s cubic-bezier(.16,1,.3,1),width .45s cubic-bezier(.16,1,.3,1)}
.pb-post[hidden]{display:none!important}

/* ── منوی ناوبری ‹ «کشوی کناری» (موبایل) ── */
body.pb-nm-locked{overflow:hidden}
.pb-nm-drawer{position:fixed;inset:0;z-index:100002;visibility:hidden;transition:visibility 0s linear .6s;font-family:inherit;direction:rtl}
.pb-nm-drawer.is-open{visibility:visible;transition:none}
.pb-nm-drawer__backdrop{position:absolute;inset:0;background:rgba(8,4,1,.55);-webkit-backdrop-filter:blur(6px);backdrop-filter:blur(6px);opacity:0;transition:opacity .5s cubic-bezier(.16,1,.3,1)}
.pb-nm-drawer.is-open .pb-nm-drawer__backdrop{opacity:1}
.pb-nm-drawer__panel{position:absolute;top:0;bottom:0;right:0;width:min(380px,86vw);display:flex;flex-direction:column;padding:20px 24px calc(24px + env(safe-area-inset-bottom));background:radial-gradient(120% 60% at 100% 0%,color-mix(in srgb,var(--pb-dr-accent) 16%,transparent),transparent 60%),var(--pb-dr-bg);border-left:1px solid rgba(255,255,255,.09);box-shadow:-30px 0 80px -20px rgba(0,0,0,.6);transform:translateX(100%);transition:transform .6s cubic-bezier(.16,1,.3,1);overflow-y:auto;overscroll-behavior:contain;outline:none}
.pb-nm-drawer--left .pb-nm-drawer__panel{right:auto;left:0;border-left:0;border-right:1px solid rgba(255,255,255,.09);transform:translateX(-100%)}
.pb-nm-drawer.is-open .pb-nm-drawer__panel{transform:translateX(0)}
.pb-nm-drawer__head{display:flex;align-items:center;justify-content:space-between;gap:16px;min-height:48px}
.pb-nm-drawer__brand{display:inline-flex;align-items:center;gap:12px;text-decoration:none}
.pb-nm-drawer__mark{display:block;width:34px;height:34px}
.pb-nm-drawer__word{display:block;width:auto;height:13px}
.pb-nm-drawer__close{display:inline-grid;place-items:center;width:44px;height:44px;padding:0;border:1px solid rgba(255,255,255,.09);border-radius:50%;background:rgba(255,255,255,.04);color:#fff;cursor:pointer;transition:background .3s,transform .45s cubic-bezier(.16,1,.3,1)}
.pb-nm-drawer__close:hover{background:rgba(255,255,255,.1);transform:rotate(90deg)}
.pb-nm-drawer__list{margin:40px 0 32px;padding:0;list-style:none;flex:1}
.pb-nm-drawer__list li{opacity:0;transform:translateX(24px);transition:opacity .5s cubic-bezier(.16,1,.3,1),transform .6s cubic-bezier(.16,1,.3,1)}
.pb-nm-drawer.is-open .pb-nm-drawer__list li{opacity:1;transform:none}
.pb-nm-drawer.is-open .pb-nm-drawer__list > li:nth-child(1){transition-delay:.08s}.pb-nm-drawer.is-open .pb-nm-drawer__list > li:nth-child(2){transition-delay:.12s}.pb-nm-drawer.is-open .pb-nm-drawer__list > li:nth-child(3){transition-delay:.16s}.pb-nm-drawer.is-open .pb-nm-drawer__list > li:nth-child(4){transition-delay:.2s}.pb-nm-drawer.is-open .pb-nm-drawer__list > li:nth-child(5){transition-delay:.24s}.pb-nm-drawer.is-open .pb-nm-drawer__list > li:nth-child(6){transition-delay:.28s}.pb-nm-drawer.is-open .pb-nm-drawer__list > li:nth-child(n+7){transition-delay:.32s}
.pb-nm-drawer__link{display:flex;align-items:center;height:56px;border-bottom:1px solid rgba(255,255,255,.09);font-size:20px;font-weight:600;line-height:1;color:var(--pb-dr-link);text-decoration:none;white-space:nowrap;transition:color .3s}
.pb-nm-drawer__link::before{content:"";width:0;height:2px;margin-left:0;border-radius:2px;background:var(--pb-dr-accent);transition:width .4s cubic-bezier(.16,1,.3,1),margin .4s cubic-bezier(.16,1,.3,1)}
.pb-nm-drawer__link:hover,.pb-nm-drawer__link.is-active{color:#fff}
.pb-nm-drawer__link:hover::before,.pb-nm-drawer__link.is-active::before{width:16px;margin-left:12px}
.pb-nm-drawer__sub{list-style:none;margin:0;padding:0 16px 0 0}
.pb-nm-drawer__sub .pb-nm-drawer__link{height:46px;font-size:16px;font-weight:500}
.pb-nm-drawer__cta{display:inline-flex;align-items:center;justify-content:center;gap:10px;width:100%;height:52px;border-radius:999px;background:var(--pb-dr-accent);color:#fff;font-size:15px;font-weight:600;text-decoration:none;transition:filter .3s}
.pb-nm-drawer__cta:hover{filter:brightness(1.08)}
@media (prefers-reduced-motion:reduce){.pb-nm-drawer__panel,.pb-nm-drawer__list li{transition-duration:.01s!important;transition-delay:0s!important}}

/* ── نوار پیشرفت مطالعه ── */
.pb-rp{position:fixed;top:0;right:0;left:0;pointer-events:none}
.pb-rp>span{display:block;height:100%;transform:scaleX(0);transform-origin:right center}

/* ── جلوه‌های حرکتی کانتینر ── */
[data-pb-scrollbg]{transition:background-color .45s cubic-bezier(.16,1,.3,1),backdrop-filter .45s cubic-bezier(.16,1,.3,1),-webkit-backdrop-filter .45s}
[data-pb-scrollbg].pb-scrolled{background-color:var(--pb-sbg)!important;-webkit-backdrop-filter:blur(var(--pb-sblur));backdrop-filter:blur(var(--pb-sblur))}
.pb-glare{position:absolute;inset:0;border-radius:inherit;overflow:hidden;pointer-events:none;z-index:3}
.pb-glare::before{content:"";position:absolute;inset:0;background:radial-gradient(500px circle at var(--gx,50%) var(--gy,0%),var(--pb-glare),transparent 45%);opacity:var(--go,0);transition:opacity .5s cubic-bezier(.16,1,.3,1)}
.pb-prog{position:absolute;top:0;bottom:0;pointer-events:none}
.pb-prog>span{position:absolute;inset:0;transform:scaleY(0);transform-origin:top center}

@media (prefers-reduced-motion:reduce){.pb-seq__grain,.pb-seq__mouse>span{animation:none}.pb-g3d--tunnel .pb-g3d__img{transition:none}.pb-deck__card.is-front .pb-deck__sweep::before{animation:none}.pb-deck__list li{transition-duration:.01s!important;transition-delay:0s!important}}
</style>
