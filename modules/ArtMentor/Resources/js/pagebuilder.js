import Sortable from 'sortablejs';
import '@mdi/font/css/materialdesignicons.min.css';
import interact from 'interactjs';
import { tsParticles } from 'tsparticles-engine';
import { loadFull } from 'tsparticles';

// Font Awesome 7 Free — solid + regular + brands.
// fontawesome.css: shared glyph table & utility classes
// solid.css / regular.css / brands.css: each adds the @font-face for its weight.
import '@fortawesome/fontawesome-free/css/fontawesome.css';
import '@fortawesome/fontawesome-free/css/solid.css';
import '@fortawesome/fontawesome-free/css/regular.css';
import '@fortawesome/fontawesome-free/css/brands.css';

(async () => { await loadFull(tsParticles); })();

// ── FONT AWESOME ICON PICKER — icon library ───────────────────
// لیست آیکون‌های Font Awesome 6 Free برای Icon Picker
const FA_ICONS = [
    // ── Basic / UI ──────────────────────────────────────────────
    {cls:'fa-solid fa-star',          name:'star',            cat:'basic'},
    {cls:'fa-regular fa-star',        name:'star',            cat:'basic'},
    {cls:'fa-solid fa-heart',         name:'heart',           cat:'basic'},
    {cls:'fa-regular fa-heart',       name:'heart',           cat:'basic'},
    {cls:'fa-solid fa-check',         name:'check',           cat:'basic'},
    {cls:'fa-solid fa-xmark',         name:'xmark',           cat:'basic'},
    {cls:'fa-solid fa-plus',          name:'plus',            cat:'basic'},
    {cls:'fa-solid fa-minus',         name:'minus',           cat:'basic'},
    {cls:'fa-solid fa-circle-check',  name:'circle-check',    cat:'basic'},
    {cls:'fa-solid fa-circle-xmark',  name:'circle-xmark',    cat:'basic'},
    {cls:'fa-solid fa-circle-info',   name:'circle-info',     cat:'basic'},
    {cls:'fa-solid fa-circle-plus',   name:'circle-plus',     cat:'basic'},
    {cls:'fa-solid fa-circle-minus',  name:'circle-minus',    cat:'basic'},
    {cls:'fa-solid fa-circle',        name:'circle',          cat:'basic'},
    {cls:'fa-regular fa-circle',      name:'circle',          cat:'basic'},
    {cls:'fa-solid fa-square',        name:'square',          cat:'basic'},
    {cls:'fa-regular fa-square',      name:'square',          cat:'basic'},
    {cls:'fa-solid fa-square-check',  name:'square-check',    cat:'basic'},
    {cls:'fa-solid fa-ban',           name:'ban',             cat:'basic'},
    {cls:'fa-solid fa-bolt',          name:'bolt',            cat:'basic'},
    {cls:'fa-solid fa-fire',          name:'fire',            cat:'basic'},
    {cls:'fa-solid fa-gem',           name:'gem',             cat:'basic'},
    {cls:'fa-solid fa-crown',         name:'crown',           cat:'basic'},
    {cls:'fa-solid fa-flag',          name:'flag',            cat:'basic'},
    {cls:'fa-solid fa-bookmark',      name:'bookmark',        cat:'basic'},
    {cls:'fa-regular fa-bookmark',    name:'bookmark',        cat:'basic'},
    {cls:'fa-solid fa-tag',           name:'tag',             cat:'basic'},
    {cls:'fa-solid fa-tags',          name:'tags',            cat:'basic'},
    {cls:'fa-solid fa-bell',          name:'bell',            cat:'basic'},
    {cls:'fa-regular fa-bell',        name:'bell',            cat:'basic'},
    {cls:'fa-solid fa-thumbs-up',     name:'thumbs-up',       cat:'basic'},
    {cls:'fa-solid fa-thumbs-down',   name:'thumbs-down',     cat:'basic'},
    {cls:'fa-solid fa-hand-pointer',  name:'hand-pointer',    cat:'basic'},
    {cls:'fa-solid fa-eye',           name:'eye',             cat:'basic'},
    {cls:'fa-regular fa-eye',         name:'eye',             cat:'basic'},
    {cls:'fa-solid fa-eye-slash',     name:'eye-slash',       cat:'basic'},
    {cls:'fa-solid fa-lock',          name:'lock',            cat:'basic'},
    {cls:'fa-solid fa-lock-open',     name:'lock-open',       cat:'basic'},
    {cls:'fa-solid fa-key',           name:'key',             cat:'basic'},
    {cls:'fa-solid fa-shield',        name:'shield',          cat:'basic'},
    {cls:'fa-solid fa-shield-halved', name:'shield-halved',   cat:'basic'},
    {cls:'fa-solid fa-magnifying-glass',name:'search',        cat:'basic'},
    {cls:'fa-solid fa-filter',        name:'filter',          cat:'basic'},
    {cls:'fa-solid fa-sliders',       name:'sliders',         cat:'basic'},
    {cls:'fa-solid fa-gear',          name:'gear',            cat:'basic'},
    {cls:'fa-solid fa-gears',         name:'gears',           cat:'basic'},
    {cls:'fa-solid fa-wrench',        name:'wrench',          cat:'basic'},
    {cls:'fa-solid fa-screwdriver',   name:'screwdriver',     cat:'basic'},
    {cls:'fa-solid fa-hammer',        name:'hammer',          cat:'basic'},
    {cls:'fa-solid fa-trash',         name:'trash',           cat:'basic'},
    {cls:'fa-regular fa-trash-can',   name:'trash-can',       cat:'basic'},
    {cls:'fa-solid fa-pen',           name:'pen',             cat:'basic'},
    {cls:'fa-solid fa-pen-to-square', name:'pen-to-square',   cat:'basic'},
    {cls:'fa-solid fa-pencil',        name:'pencil',          cat:'basic'},
    {cls:'fa-solid fa-copy',          name:'copy',            cat:'basic'},
    {cls:'fa-solid fa-paste',         name:'paste',           cat:'basic'},
    {cls:'fa-solid fa-cut',           name:'scissors',        cat:'basic'},
    {cls:'fa-solid fa-share',         name:'share',           cat:'basic'},
    {cls:'fa-solid fa-upload',        name:'upload',          cat:'basic'},
    {cls:'fa-solid fa-download',      name:'download',        cat:'basic'},
    {cls:'fa-solid fa-link',          name:'link',            cat:'basic'},
    {cls:'fa-solid fa-ellipsis',      name:'ellipsis',        cat:'basic'},
    {cls:'fa-solid fa-ellipsis-vertical',name:'ellipsis-vertical',cat:'basic'},
    // ── Arrows / Navigation ────────────────────────────────────
    {cls:'fa-solid fa-arrow-right',   name:'arrow-right',     cat:'arrows'},
    {cls:'fa-solid fa-arrow-left',    name:'arrow-left',      cat:'arrows'},
    {cls:'fa-solid fa-arrow-up',      name:'arrow-up',        cat:'arrows'},
    {cls:'fa-solid fa-arrow-down',    name:'arrow-down',      cat:'arrows'},
    {cls:'fa-solid fa-arrows-left-right',name:'arrows-left-right',cat:'arrows'},
    {cls:'fa-solid fa-arrows-up-down',name:'arrows-up-down',  cat:'arrows'},
    {cls:'fa-solid fa-chevron-right', name:'chevron-right',   cat:'arrows'},
    {cls:'fa-solid fa-chevron-left',  name:'chevron-left',    cat:'arrows'},
    {cls:'fa-solid fa-chevron-up',    name:'chevron-up',      cat:'arrows'},
    {cls:'fa-solid fa-chevron-down',  name:'chevron-down',    cat:'arrows'},
    {cls:'fa-solid fa-angle-right',   name:'angle-right',     cat:'arrows'},
    {cls:'fa-solid fa-angle-left',    name:'angle-left',      cat:'arrows'},
    {cls:'fa-solid fa-angle-up',      name:'angle-up',        cat:'arrows'},
    {cls:'fa-solid fa-angle-down',    name:'angle-down',      cat:'arrows'},
    {cls:'fa-solid fa-angles-right',  name:'angles-right',    cat:'arrows'},
    {cls:'fa-solid fa-angles-left',   name:'angles-left',     cat:'arrows'},
    {cls:'fa-solid fa-rotate-right',  name:'rotate-right',    cat:'arrows'},
    {cls:'fa-solid fa-rotate-left',   name:'rotate-left',     cat:'arrows'},
    {cls:'fa-solid fa-turn-up',       name:'turn-up',         cat:'arrows'},
    {cls:'fa-solid fa-turn-down',     name:'turn-down',       cat:'arrows'},
    {cls:'fa-solid fa-reply',         name:'reply',           cat:'arrows'},
    {cls:'fa-solid fa-forward',       name:'forward',         cat:'arrows'},
    {cls:'fa-solid fa-backward',      name:'backward',        cat:'arrows'},
    {cls:'fa-solid fa-up-right-from-square',name:'external-link',cat:'arrows'},
    {cls:'fa-solid fa-house',         name:'house',           cat:'arrows'},
    {cls:'fa-solid fa-map',           name:'map',             cat:'arrows'},
    {cls:'fa-solid fa-location-dot',  name:'location-dot',    cat:'arrows'},
    {cls:'fa-solid fa-compass',       name:'compass',         cat:'arrows'},
    {cls:'fa-solid fa-route',         name:'route',           cat:'arrows'},
    // ── Communication ─────────────────────────────────────────
    {cls:'fa-solid fa-envelope',      name:'envelope',        cat:'comm'},
    {cls:'fa-regular fa-envelope',    name:'envelope',        cat:'comm'},
    {cls:'fa-solid fa-envelope-open', name:'envelope-open',   cat:'comm'},
    {cls:'fa-solid fa-phone',         name:'phone',           cat:'comm'},
    {cls:'fa-solid fa-phone-flip',    name:'phone-flip',      cat:'comm'},
    {cls:'fa-solid fa-mobile',        name:'mobile',          cat:'comm'},
    {cls:'fa-solid fa-mobile-screen', name:'mobile-screen',   cat:'comm'},
    {cls:'fa-solid fa-message',       name:'message',         cat:'comm'},
    {cls:'fa-regular fa-message',     name:'message',         cat:'comm'},
    {cls:'fa-solid fa-comments',      name:'comments',        cat:'comm'},
    {cls:'fa-regular fa-comments',    name:'comments',        cat:'comm'},
    {cls:'fa-solid fa-comment',       name:'comment',         cat:'comm'},
    {cls:'fa-solid fa-paper-plane',   name:'paper-plane',     cat:'comm'},
    {cls:'fa-regular fa-paper-plane', name:'paper-plane',     cat:'comm'},
    {cls:'fa-solid fa-at',            name:'at',              cat:'comm'},
    {cls:'fa-solid fa-hashtag',       name:'hashtag',         cat:'comm'},
    {cls:'fa-solid fa-share-nodes',   name:'share-nodes',     cat:'comm'},
    {cls:'fa-solid fa-rss',           name:'rss',             cat:'comm'},
    {cls:'fa-solid fa-satellite-dish',name:'satellite-dish',  cat:'comm'},
    // ── Media ─────────────────────────────────────────────────
    {cls:'fa-solid fa-play',          name:'play',            cat:'media'},
    {cls:'fa-solid fa-pause',         name:'pause',           cat:'media'},
    {cls:'fa-solid fa-stop',          name:'stop',            cat:'media'},
    {cls:'fa-solid fa-forward-step',  name:'forward-step',    cat:'media'},
    {cls:'fa-solid fa-backward-step', name:'backward-step',   cat:'media'},
    {cls:'fa-solid fa-volume-high',   name:'volume-high',     cat:'media'},
    {cls:'fa-solid fa-volume-low',    name:'volume-low',      cat:'media'},
    {cls:'fa-solid fa-volume-xmark',  name:'volume-xmark',    cat:'media'},
    {cls:'fa-solid fa-music',         name:'music',           cat:'media'},
    {cls:'fa-solid fa-headphones',    name:'headphones',      cat:'media'},
    {cls:'fa-solid fa-microphone',    name:'microphone',      cat:'media'},
    {cls:'fa-solid fa-video',         name:'video',           cat:'media'},
    {cls:'fa-solid fa-camera',        name:'camera',          cat:'media'},
    {cls:'fa-regular fa-image',       name:'image',           cat:'media'},
    {cls:'fa-solid fa-images',        name:'images',          cat:'media'},
    {cls:'fa-solid fa-film',          name:'film',            cat:'media'},
    {cls:'fa-solid fa-photo-film',    name:'photo-film',      cat:'media'},
    {cls:'fa-solid fa-podcast',       name:'podcast',         cat:'media'},
    {cls:'fa-solid fa-radio',         name:'radio',           cat:'media'},
    {cls:'fa-solid fa-tv',            name:'tv',              cat:'media'},
    // ── Commerce / Business ─────────────────────────────────────
    {cls:'fa-solid fa-cart-shopping', name:'cart-shopping',   cat:'commerce'},
    {cls:'fa-solid fa-cart-plus',     name:'cart-plus',       cat:'commerce'},
    {cls:'fa-solid fa-bag-shopping',  name:'bag-shopping',    cat:'commerce'},
    {cls:'fa-solid fa-store',         name:'store',           cat:'commerce'},
    {cls:'fa-solid fa-shop',          name:'shop',            cat:'commerce'},
    {cls:'fa-solid fa-credit-card',   name:'credit-card',     cat:'commerce'},
    {cls:'fa-solid fa-money-bill',    name:'money-bill',      cat:'commerce'},
    {cls:'fa-solid fa-dollar-sign',   name:'dollar-sign',     cat:'commerce'},
    {cls:'fa-solid fa-percent',       name:'percent',         cat:'commerce'},
    {cls:'fa-solid fa-receipt',       name:'receipt',         cat:'commerce'},
    {cls:'fa-solid fa-ticket',        name:'ticket',          cat:'commerce'},
    {cls:'fa-solid fa-gift',          name:'gift',            cat:'commerce'},
    {cls:'fa-solid fa-box',           name:'box',             cat:'commerce'},
    {cls:'fa-solid fa-boxes-stacked', name:'boxes',           cat:'commerce'},
    {cls:'fa-solid fa-truck',         name:'truck',           cat:'commerce'},
    {cls:'fa-solid fa-truck-fast',    name:'truck-fast',      cat:'commerce'},
    {cls:'fa-solid fa-warehouse',     name:'warehouse',       cat:'commerce'},
    {cls:'fa-solid fa-chart-line',    name:'chart-line',      cat:'commerce'},
    {cls:'fa-solid fa-chart-bar',     name:'chart-bar',       cat:'commerce'},
    {cls:'fa-solid fa-chart-pie',     name:'chart-pie',       cat:'commerce'},
    {cls:'fa-solid fa-trophy',        name:'trophy',          cat:'commerce'},
    {cls:'fa-solid fa-award',         name:'award',           cat:'commerce'},
    {cls:'fa-solid fa-medal',         name:'medal',           cat:'commerce'},
    {cls:'fa-solid fa-handshake',     name:'handshake',       cat:'commerce'},
    {cls:'fa-solid fa-briefcase',     name:'briefcase',       cat:'commerce'},
    {cls:'fa-solid fa-building',      name:'building',        cat:'commerce'},
    {cls:'fa-solid fa-industry',      name:'industry',        cat:'commerce'},
    // ── People ────────────────────────────────────────────────
    {cls:'fa-solid fa-user',          name:'user',            cat:'people'},
    {cls:'fa-regular fa-user',        name:'user',            cat:'people'},
    {cls:'fa-solid fa-users',         name:'users',           cat:'people'},
    {cls:'fa-solid fa-user-plus',     name:'user-plus',       cat:'people'},
    {cls:'fa-solid fa-user-check',    name:'user-check',      cat:'people'},
    {cls:'fa-solid fa-user-tie',      name:'user-tie',        cat:'people'},
    {cls:'fa-solid fa-user-circle',   name:'user-circle',     cat:'people'},
    {cls:'fa-solid fa-person',        name:'person',          cat:'people'},
    {cls:'fa-solid fa-child',         name:'child',           cat:'people'},
    {cls:'fa-solid fa-baby',          name:'baby',            cat:'people'},
    {cls:'fa-solid fa-address-card',  name:'address-card',    cat:'people'},
    {cls:'fa-solid fa-id-card',       name:'id-card',         cat:'people'},
    {cls:'fa-solid fa-id-badge',      name:'id-badge',        cat:'people'},
    {cls:'fa-solid fa-graduation-cap',name:'graduation-cap',  cat:'people'},
    {cls:'fa-solid fa-stethoscope',   name:'stethoscope',     cat:'people'},
    // ── Files / Documents ─────────────────────────────────────
    {cls:'fa-solid fa-file',          name:'file',            cat:'files'},
    {cls:'fa-regular fa-file',        name:'file',            cat:'files'},
    {cls:'fa-solid fa-file-lines',    name:'file-lines',      cat:'files'},
    {cls:'fa-solid fa-file-pdf',      name:'file-pdf',        cat:'files'},
    {cls:'fa-solid fa-file-image',    name:'file-image',      cat:'files'},
    {cls:'fa-solid fa-file-video',    name:'file-video',      cat:'files'},
    {cls:'fa-solid fa-file-audio',    name:'file-audio',      cat:'files'},
    {cls:'fa-solid fa-file-code',     name:'file-code',       cat:'files'},
    {cls:'fa-solid fa-file-zipper',   name:'file-zipper',     cat:'files'},
    {cls:'fa-solid fa-folder',        name:'folder',          cat:'files'},
    {cls:'fa-regular fa-folder',      name:'folder',          cat:'files'},
    {cls:'fa-solid fa-folder-open',   name:'folder-open',     cat:'files'},
    {cls:'fa-solid fa-paperclip',     name:'paperclip',       cat:'files'},
    {cls:'fa-solid fa-newspaper',     name:'newspaper',       cat:'files'},
    {cls:'fa-solid fa-book',          name:'book',            cat:'files'},
    {cls:'fa-solid fa-book-open',     name:'book-open',       cat:'files'},
    {cls:'fa-solid fa-bookmark',      name:'bookmark',        cat:'files'},
    {cls:'fa-solid fa-clipboard',     name:'clipboard',       cat:'files'},
    {cls:'fa-regular fa-clipboard',   name:'clipboard',       cat:'files'},
    {cls:'fa-solid fa-list',          name:'list',            cat:'files'},
    {cls:'fa-solid fa-list-ul',       name:'list-ul',         cat:'files'},
    {cls:'fa-solid fa-list-check',    name:'list-check',      cat:'files'},
    {cls:'fa-solid fa-table',         name:'table',           cat:'files'},
    // ── Technology ────────────────────────────────────────────
    {cls:'fa-solid fa-laptop',        name:'laptop',          cat:'tech'},
    {cls:'fa-solid fa-desktop',       name:'desktop',         cat:'tech'},
    {cls:'fa-solid fa-tablet',        name:'tablet',          cat:'tech'},
    {cls:'fa-solid fa-keyboard',      name:'keyboard',        cat:'tech'},
    {cls:'fa-solid fa-mouse',         name:'mouse',           cat:'tech'},
    {cls:'fa-solid fa-print',         name:'print',           cat:'tech'},
    {cls:'fa-solid fa-database',      name:'database',        cat:'tech'},
    {cls:'fa-solid fa-server',        name:'server',          cat:'tech'},
    {cls:'fa-solid fa-code',          name:'code',            cat:'tech'},
    {cls:'fa-solid fa-terminal',      name:'terminal',        cat:'tech'},
    {cls:'fa-solid fa-bug',           name:'bug',             cat:'tech'},
    {cls:'fa-solid fa-wifi',          name:'wifi',            cat:'tech'},
    {cls:'fa-solid fa-bluetooth',     name:'bluetooth',       cat:'tech'},
    {cls:'fa-solid fa-battery-full',  name:'battery-full',    cat:'tech'},
    {cls:'fa-solid fa-plug',          name:'plug',            cat:'tech'},
    {cls:'fa-solid fa-power-off',     name:'power-off',       cat:'tech'},
    {cls:'fa-solid fa-cloud',         name:'cloud',           cat:'tech'},
    {cls:'fa-solid fa-cloud-arrow-up',name:'cloud-upload',    cat:'tech'},
    {cls:'fa-solid fa-cloud-arrow-down',name:'cloud-download',cat:'tech'},
    {cls:'fa-solid fa-robot',         name:'robot',           cat:'tech'},
    {cls:'fa-solid fa-microchip',     name:'microchip',       cat:'tech'},
    {cls:'fa-solid fa-satellite',     name:'satellite',       cat:'tech'},
    // ── Nature / Travel ──────────────────────────────────────
    {cls:'fa-solid fa-sun',           name:'sun',             cat:'nature'},
    {cls:'fa-regular fa-sun',         name:'sun',             cat:'nature'},
    {cls:'fa-solid fa-moon',          name:'moon',            cat:'nature'},
    {cls:'fa-solid fa-snowflake',     name:'snowflake',       cat:'nature'},
    {cls:'fa-solid fa-cloud-sun',     name:'cloud-sun',       cat:'nature'},
    {cls:'fa-solid fa-cloud-rain',    name:'cloud-rain',      cat:'nature'},
    {cls:'fa-solid fa-wind',          name:'wind',            cat:'nature'},
    {cls:'fa-solid fa-tree',          name:'tree',            cat:'nature'},
    {cls:'fa-solid fa-leaf',          name:'leaf',            cat:'nature'},
    {cls:'fa-solid fa-seedling',      name:'seedling',        cat:'nature'},
    {cls:'fa-solid fa-spa',           name:'spa',             cat:'nature'},
    {cls:'fa-solid fa-earth-asia',    name:'earth-asia',      cat:'nature'},
    {cls:'fa-solid fa-earth-americas',name:'earth-americas',  cat:'nature'},
    {cls:'fa-solid fa-car',           name:'car',             cat:'nature'},
    {cls:'fa-solid fa-plane',         name:'plane',           cat:'nature'},
    {cls:'fa-solid fa-bicycle',       name:'bicycle',         cat:'nature'},
    {cls:'fa-solid fa-ship',          name:'ship',            cat:'nature'},
    {cls:'fa-solid fa-train',         name:'train',           cat:'nature'},
    // ── Health / Food ─────────────────────────────────────────
    {cls:'fa-solid fa-heart-pulse',   name:'heart-pulse',     cat:'health'},
    {cls:'fa-solid fa-pills',         name:'pills',           cat:'health'},
    {cls:'fa-solid fa-syringe',       name:'syringe',         cat:'health'},
    {cls:'fa-solid fa-hospital',      name:'hospital',        cat:'health'},
    {cls:'fa-solid fa-kit-medical',   name:'kit-medical',     cat:'health'},
    {cls:'fa-solid fa-dumbbell',      name:'dumbbell',        cat:'health'},
    {cls:'fa-solid fa-utensils',      name:'utensils',        cat:'health'},
    {cls:'fa-solid fa-mug-hot',       name:'mug-hot',         cat:'health'},
    {cls:'fa-solid fa-pizza-slice',   name:'pizza-slice',     cat:'health'},
    {cls:'fa-solid fa-burger',        name:'burger',          cat:'health'},
    {cls:'fa-solid fa-apple-whole',   name:'apple',           cat:'health'},
    {cls:'fa-solid fa-glass-water',   name:'glass-water',     cat:'health'},
    // ── Brands ────────────────────────────────────────────────
    {cls:'fa-brands fa-instagram',    name:'instagram',       cat:'brands'},
    {cls:'fa-brands fa-facebook',     name:'facebook',        cat:'brands'},
    {cls:'fa-brands fa-facebook-f',   name:'facebook-f',      cat:'brands'},
    {cls:'fa-brands fa-x-twitter',    name:'x-twitter',       cat:'brands'},
    {cls:'fa-brands fa-twitter',      name:'twitter',         cat:'brands'},
    {cls:'fa-brands fa-telegram',     name:'telegram',        cat:'brands'},
    {cls:'fa-brands fa-whatsapp',     name:'whatsapp',        cat:'brands'},
    {cls:'fa-brands fa-youtube',      name:'youtube',         cat:'brands'},
    {cls:'fa-brands fa-linkedin',     name:'linkedin',        cat:'brands'},
    {cls:'fa-brands fa-linkedin-in',  name:'linkedin-in',     cat:'brands'},
    {cls:'fa-brands fa-github',       name:'github',          cat:'brands'},
    {cls:'fa-brands fa-gitlab',       name:'gitlab',          cat:'brands'},
    {cls:'fa-brands fa-tiktok',       name:'tiktok',          cat:'brands'},
    {cls:'fa-brands fa-pinterest',    name:'pinterest',       cat:'brands'},
    {cls:'fa-brands fa-snapchat',     name:'snapchat',        cat:'brands'},
    {cls:'fa-brands fa-discord',      name:'discord',         cat:'brands'},
    {cls:'fa-brands fa-slack',        name:'slack',           cat:'brands'},
    {cls:'fa-brands fa-wordpress',    name:'wordpress',       cat:'brands'},
    {cls:'fa-brands fa-google',       name:'google',          cat:'brands'},
    {cls:'fa-brands fa-google-play',  name:'google-play',     cat:'brands'},
    {cls:'fa-brands fa-apple',        name:'apple',           cat:'brands'},
    {cls:'fa-brands fa-android',      name:'android',         cat:'brands'},
    {cls:'fa-brands fa-windows',      name:'windows',         cat:'brands'},
    {cls:'fa-brands fa-paypal',       name:'paypal',          cat:'brands'},
    {cls:'fa-brands fa-stripe',       name:'stripe',          cat:'brands'},
    {cls:'fa-brands fa-cc-visa',      name:'cc-visa',         cat:'brands'},
    {cls:'fa-brands fa-cc-mastercard',name:'cc-mastercard',   cat:'brands'},
    {cls:'fa-brands fa-spotify',      name:'spotify',         cat:'brands'},
    {cls:'fa-brands fa-amazon',       name:'amazon',          cat:'brands'},
    {cls:'fa-brands fa-dropbox',      name:'dropbox',         cat:'brands'},
    {cls:'fa-brands fa-sketch',       name:'sketch',          cat:'brands'},
    {cls:'fa-brands fa-figma',        name:'figma',           cat:'brands'},
    {cls:'fa-brands fa-npm',          name:'npm',             cat:'brands'},
];

// ── SHAPE DIVIDER PATHS (Part B — file 03) ────────────────────
const SHAPE_DIVIDERS = {
    none: null,
    wave: 'M0,50 C150,100 350,0 500,50 C650,100 850,0 1000,50 L1000,100 L0,100 Z',
    curve: 'M0,100 C250,0 750,0 1000,100 Z',
    drops: 'M0,100 L0,60 Q25,30 50,60 Q75,30 100,60 Q125,30 150,60 Q175,30 200,60 Q225,30 250,60 Q275,30 300,60 Q325,30 350,60 Q375,30 400,60 Q425,30 450,60 Q475,30 500,60 Q525,30 550,60 Q575,30 600,60 Q625,30 650,60 Q675,30 700,60 Q725,30 750,60 Q775,30 800,60 Q825,30 850,60 Q875,30 900,60 Q925,30 950,60 Q975,30 1000,60 L1000,100 Z',
    triangles: 'M0,100 L50,0 L100,100 L150,0 L200,100 L250,0 L300,100 L350,0 L400,100 L450,0 L500,100 L550,0 L600,100 L650,0 L700,100 L750,0 L800,100 L850,0 L900,100 L950,0 L1000,100 Z',
    clouds: 'M0,100 L0,70 Q50,30 100,70 Q150,30 200,70 Q250,30 300,70 Q350,30 400,70 Q450,30 500,70 Q550,30 600,70 Q650,30 700,70 Q750,30 800,70 Q850,30 900,70 Q950,30 1000,70 L1000,100 Z',
    mountains: 'M0,100 L0,80 L100,20 L200,65 L300,10 L400,55 L500,25 L600,70 L700,15 L800,50 L900,30 L1000,60 L1000,100 Z',
    split: 'M0,0 L1000,100 L0,100 Z',
    tilt: 'M0,100 L1000,0 L1000,100 Z',
    arrow: 'M0,0 L500,100 L1000,0 Z',
    pyramids: 'M0,100 L125,0 L250,100 L375,0 L500,100 L625,0 L750,100 L875,0 L1000,100 Z',
    'waves-pattern': 'M0,70 C200,100 400,40 600,70 C800,100 900,50 1000,70 L1000,100 L0,100 Z',
    zigzag: 'M0,100 L0,50 L50,80 L100,50 L150,80 L200,50 L250,80 L300,50 L350,80 L400,50 L450,80 L500,50 L550,80 L600,50 L650,80 L700,50 L750,80 L800,50 L850,80 L900,50 L950,80 L1000,50 L1000,100 Z',
    arc: 'M0,0 Q500,80 1000,0 L1000,100 L0,100 Z',
    book: 'M0,50 Q250,100 500,50 Q750,0 1000,50 L1000,100 L0,100 Z',
    asymmetrical: 'M0,30 C300,90 600,10 1000,70 L1000,100 L0,100 Z',
    dome: 'M0,100 L0,80 L250,80 Q500,-40 750,80 L1000,80 L1000,100 Z'
};

const SHAPE_DIVIDER_NAMES = {
    none: 'هیچکدام',
    wave: 'موج',
    curve: 'منحنی',
    drops: 'قطره',
    triangles: 'مثلثی',
    clouds: 'ابری',
    mountains: 'کوهستانی',
    split: 'شکاف',
    tilt: 'کج',
    arrow: 'پیکان',
    pyramids: 'هرمی',
    'waves-pattern': 'موج‌الگو',
    zigzag: 'زیگزاگ',
    arc: 'کمانی',
    book: 'کتابی',
    asymmetrical: 'نامتقارن',
    dome: 'گنبدی'
};

function pageBuilder(initialConfig, saveUrl, publishUrl, csrfToken, siteLogoUrl) {
    return {
        config: initialConfig || { version: '1.0', containers: [] },
        csrf: csrfToken,
        // Real site logo (Setting::get('site_logo')) for the site-logo
        // widget's auto-sync default — see renderWidgetHTML()/site-logo.
        siteLogoUrl: siteLogoUrl || '',
        selected: null,
        selectedPath: null,
        history: [],
        historyIndex: -1,
        isDirty: false,
        isSaving: false,
        isPublishing: false,
        saveStatus: 'idle',   // 'idle' | 'saving' | 'saved' | 'publishing' | 'published'
        _saveStatusTimer: null,
        saveTimer: null,
        toast: { show: false, message: '', type: 'success' },
        activeTab: 'layout',
        activeBreakpoint: 'desktop',
        // Phase 5.1: single named source for the editor canvas's preview
        // width per device — mirrored (by value/convention, not literally
        // shared) by PB_BREAKPOINT_TABLET/PB_BREAKPOINT_MOBILE in
        // resources/views/builder/render.blade.php, which needs the same
        // numbers for its @media query boundaries.
        CANVAS_BREAKPOINTS: { tablet: 1024, mobile: 767 },
        stateTab: { background: 'normal', border: 'normal', shadow: 'normal', transform: 'normal', overlay: 'normal' },
        widgetPickerFor: null,
        activeSidebarSections: {
            container: true, items: true,
            background: true, overlay: false, border: false, shadow: false, divider: false, kit: false,
            layoutAdvanced: true, motion: false, particles: false, transform: false, responsive: false, customAttrs: false, custom: false,
            headingTypography: true, headingTextShadow: false
        },
        // ── LISTS FOR SETTINGS DROPDOWNS ─────────────────────────
        postCategories: [],   // [{id, name, slug}] — بارگذاری در init

        // ── MEDIA PICKER ─────────────────────────────────────────
        mediaPicker: {
            open:    false,
            tab:     'library',   // 'library' | 'upload'
            files:   [],
            loading: false,
            search:  '',
            fileType: 'image',    // 'image' | 'video' | 'all'
            _widget: null,        // المان هدف
            _field:  'src',       // فیلد هدف (src | avatar | gallery)
            _callback: null,      // حالت callback — اگر set باشه widget/field نادیده گرفته می‌شه
            _uploadProgress: 0,
        },

        // ── ICON PICKER ──────────────────────────────────────────────
        iconPicker: {
            open:     false,
            callback: null,   // تابعی که با کلاس آیکون انتخابی صدا می‌شود
            search:   '',
            category: 'all',
        },

        dividerTab: 'top',
        // Phase 7.2a: which single Transform row (rotate/skew/scale/offset)
        // is expanded — UI-only, never persisted, mirrors the pencil-click
        // "one at a time" pattern (opening a new row's pencil closes any
        // other already-open row, since this is a single value not a set).
        transformRowOpen: null,
        conditionalRulesError: '',
        contextMenu: { show: false, x: 0, y: 0, containerId: null },
        widgetContextMenu: { show: false, x: 0, y: 0, widgetId: null },
        colorPicker: {
            show: false, x: 0, y: 0,
            h: 0, s: 100, v: 100, a: 1,
            format: 'hex',
            hexInput: '#000000',
            _setter: null,
            _originalValue: null,
            swatches: [],
            dragging: false,
            _gradientRect: null,
        },
        _clipboard: null,
        _styleClipboard: null,

        // ── SINGLE-INSTANCE STRUCTURE CHOOSER (Phase 1) ──────────
        // `chooser` backs the NEW global overlay (toolbar "+" entry point):
        // a single reactive field rendered once, so at most one instance of
        // IT can ever be open. `activeStructurePickerId` backs the EXISTING
        // per-node inline picker (still used by addContainer()/addGrid()'s
        // pre-existing callers and ctxReopenStructure()) — that mechanism
        // renders one potential picker per empty/undismissed node, so a
        // coordinator is what makes only one of those visible at a time
        // (BUILDER-AUDIT.md defect 1.1). The two mechanisms are also
        // mutually exclusive of EACH OTHER: opening either one clears the
        // other's active slot (openContainerChooser() clears
        // activeStructurePickerId; addContainer()/addGrid()/
        // ctxReopenStructure() clear chooser.open) so at most one structure
        // chooser — old or new — is ever visible across the whole canvas.
        chooser: { open: false, insertion: null, direction: 'row' },
        // ── EMPTY-CANVAS DROP ZONE STATE ──────────────────────────
        // Drives the inline (no overlay) creation flow rendered entirely
        // inside .pb-empty-canvas — see dropZoneNext()/dropZoneBack()/
        // dropZoneReset() below. 'initial' | 'layout-type' | 'flex-presets'
        // | 'grid-presets'.
        dropZoneStep: 'initial',
        dropZoneDirection: 'row',
        beforeCanvas: { show: false, targetId: null, step: 'initial', direction: 'row' },
        gridChooser: { open: false, insertion: null },
        activeStructurePickerId: null,
        _panelDragInitialized: false,
        pbUploadProgress: 0,
        pbUploadTarget: null,

        // ── INIT ──────────────────────────────────────────────
        init() {
            // Clipboard is session-only — intentionally not restored from localStorage.
            // User must explicitly Copy in this session before Paste is enabled.
            this._clipboard = null;
            this._dedupeIds(this.config.containers);
            this._normalizeContainerDefaults(this.config.containers);
            this.$nextTick(() => {
                this.initSortable();
                window.pbAddChild = (id) => this.addChildContainer(id);
                window.pbDuplicate = (id) => this.duplicateContainer(id);
                window.pbDelete = (id) => this.deleteContainer(id);
                let _mutationDebounce;
                const observer = new MutationObserver(() => {
                    if (this._isDragging) return;
                    clearTimeout(_mutationDebounce);
                    _mutationDebounce = setTimeout(() => { this.refreshSortable(); this.refreshResize(); }, 100);
                });
                const pbCanvas = document.getElementById('pb-canvas');
                if (pbCanvas) observer.observe(pbCanvas, { childList: true, subtree: true });
                this.initResize();
                this.initElementPanelDrag();
                this.saveHistory();
                this.initEntranceAnimations();
                this.initScrollParallax();
                this.initMouseTrack();
                this.initParticles();
            });
            // بارگذاری دسته‌بندی‌های مطالب برای dropdown تنظیمات المان‌های posts
            this.fetchPostCategories();

            document.addEventListener('keydown', (e) => {
                if ((e.ctrlKey || e.metaKey) && e.key === 'z') { e.preventDefault(); this.undo(); }
                if ((e.ctrlKey || e.metaKey) && e.key === 'y') { e.preventDefault(); this.redo(); }
                if ((e.ctrlKey || e.metaKey) && e.key === 's') { e.preventDefault(); this.save(); }

                // Container clipboard shortcuts (Phase 3.2/3.3/3.8), mirroring
                // the context menu's Ctrl+D/C/V/Shift+V hints. Guarded by
                // isTypingContext() — Ctrl+C/V in particular must keep working
                // as normal text copy/paste inside any input/textarea/color
                // field in the sidebar, not get hijacked into a container
                // clipboard operation.
                if (!this.isTypingContext() && this.selected && (e.ctrlKey || e.metaKey)) {
                    const key = e.key.toLowerCase();
                    if (!e.shiftKey && key === 'd') { e.preventDefault(); this.duplicateContainer(this.selected.id); }
                    else if (!e.shiftKey && key === 'c') { e.preventDefault(); this.copyToClipboard(this.selected.id); }
                    else if (!e.shiftKey && key === 'v') { e.preventDefault(); this.pasteFromClipboard(this.selected.id); }
                    else if (e.shiftKey && key === 'c') { e.preventDefault(); this.contextMenu.containerId = this.selected.id; this.ctxCopyStyle(); }
                    else if (e.shiftKey && key === 'v') { e.preventDefault(); this.contextMenu.containerId = this.selected.id; this.ctxPasteStyle(); }
                }
            });
            let _motionDebounce;
            this.$watch('config', () => {
                // Mark unsaved whenever any part of config changes (covers
                // both container/widget prop edits via x-model in the
                // settings panel, AND structural changes like add/delete/
                // reorder — all of which mutate config.containers in-place).
                this.isDirty = true;
                clearTimeout(_motionDebounce);
                _motionDebounce = setTimeout(() => {
                    this.$nextTick(() => {
                        this.initEntranceAnimations();
                        this.initParticles();
                    });
                }, 300);
            });
            // خودکار سوئیچ پنل: وقتی المان انتخاب می‌شه → تب ویرایش، وقتی دی‌سلکت می‌شه → تب المان‌ها
            this.$watch('selected', (val, oldVal) => {
                if (!val && typeof window.pbSwitchTab === 'function') {
                    window.pbSwitchTab('elements');
                }
                // مدیریت چرخه حیات TinyMCE
                // اگر همان richtext widget است (فقط content تغییر کرده — تایپ کاربر)
                // نباید destroy/reinit شود — فقط وقتی widget واقعاً عوض شده
                const sameWidget = val && oldVal && val.id === oldVal.id;
                if (!sameWidget) {
                    if (oldVal && oldVal.widget === 'richtext') {
                        this._pbDestroyTinyMCE(oldVal);
                    }
                    if (val && val.widget === 'richtext') {
                        // کمی صبر می‌کنیم تا Alpine درخت DOM را بروزرسانی کند (x-if)
                        setTimeout(() => this._pbInitTinyMCE(), 80);
                    }
                }
            });
            // BUG-01: @click.outside on the context menu never fired because
            // .pb-container-wrapper/.pb-widget-wrapper call @click.stop,
            // which stops the click from bubbling to document before
            // Alpine's outside-click listener (bubble-phase, no .capture)
            // ever sees it. A capture-phase listener runs before any .stop
            // further down the tree, so it isn't affected.
            document.addEventListener('click', (e) => {
                if (e.button !== 0) return;
                const isInside = (sel) => {
                    const els = document.querySelectorAll(sel);
                    for (const el of els) { if (el.contains(e.target)) return true; }
                    return false;
                };
                if (this.contextMenu.show && !isInside('.pb-context-menu'))
                    this.contextMenu.show = false;
                if (this.widgetContextMenu.show && !isInside('.pb-context-menu'))
                    this.widgetContextMenu.show = false;
                if (this.colorPicker.show && !isInside('.pb-color-picker') && !e.target.closest('.pb-color-preview'))
                    this.colorPicker.show = false;
            }, true);
        },

        // ── SORTABLE ──────────────────────────────────────────
        initSortable() {
            if (typeof Sortable === 'undefined') return;
            document.querySelectorAll('.pb-children-area, #pb-canvas').forEach(el => {
                if (el._sortable) { el._sortable.destroy(); el._sortable = null; }
            });

            window.__pbSortableInstances = [];
            const setup = (el) => {
                el._sortable = new Sortable(el, {
                    group: 'pb-containers',
                    handle: '.pb-drag-handle',
                    filter: '.pb-resize-handle, .pb-element-item',
                    preventOnFilter: true,
                    animation: 150,
                    ghostClass: 'pb-ghost',
                    chosenClass: 'pb-chosen',
                    dragClass: 'pb-dragging',
                    // ⚠️ The previous two attempts (direction function,
                    // swapThreshold/invertSwap tuning) did NOT fix it per
                    // live user testing — both were tuning parameters of
                    // native HTML5 drag-and-drop, which was still the actual
                    // engine running underneath. Native DnD is a well-known
                    // source of exactly these symptoms (dragover/dragenter/
                    // dragleave firing repeatedly as the pointer crosses
                    // CHILD elements of a drop zone, not just the zone
                    // itself — especially with nested/grouped drop targets
                    // like this project's shared 'pb-containers' group
                    // spanning the root canvas and every nested children-
                    // area) — the browser's own DnD state machine, not
                    // anything tunable via SortableJS options. forceFallback
                    // makes SortableJS handle the whole drag with its own
                    // mouse/pointer event logic instead of native DnD —
                    // fallbackOnBody was already set (pre-existing) but had
                    // no effect without this, since fallback mode never
                    // actually engaged while native DnD was available.
                    forceFallback: true,
                    fallbackOnBody: true,
                    swapThreshold: 0.5,
                    invertSwap: true,
                    invertedSwapThreshold: 0.5,
                    // Without this, SortableJS auto-detects row vs. column
                    // from the FIRST TWO existing children's bounding boxes
                    // — a heuristic that gets it wrong for a flex-wrap:nowrap
                    // row with 0 gap (both defaults changed earlier this
                    // session), and once direction is wrong, its swap-zone
                    // math is wrong on every subsequent move: dragging item 1
                    // toward item 3 either never registers a valid mid-list
                    // swap zone (so it snaps to whichever end it last found
                    // valid — "always ends up last") or gets read as
                    // "hovering over item 3 itself" rather than "between 2
                    // and 3", which SortableJS's shared 'pb-containers' group
                    // then treats as a request to nest inside item 3's own
                    // children-area instead of reordering next to it. Reading
                    // the real computed flex-direction removes the guesswork.
                    direction: (evt, target) => {
                        const list = (target && target.parentElement) || evt.to;
                        if (!list) return 'horizontal';
                        const dir = getComputedStyle(list).flexDirection;
                        return (dir === 'row' || dir === 'row-reverse') ? 'horizontal' : 'vertical';
                    },
                    // DIAGNOSTIC — temporary, remove once reordering is
                    // confirmed fixed. Two prior fix attempts (direction
                    // function; swapThreshold/invertSwap; forceFallback)
                    // could not be verified in this sandbox (no real mouse
                    // available) and per live user testing did not actually
                    // fix "always ends up last / nests into the wrong
                    // container". Logging exactly what SortableJS computes
                    // on each move, in the user's own real browser, replaces
                    // guessing with real data.
                    onMove: (evt) => {
                        console.log('[pb-sortable] onMove', {
                            dragged: evt.dragged?.dataset?.containerId,
                            related: evt.related?.dataset?.containerId,
                            willInsertAfter: evt.willInsertAfter,
                            from: evt.from?.dataset?.parentId || (evt.from?.id === 'pb-canvas' ? 'ROOT_CANVAS' : evt.from?.className),
                            to: evt.to?.dataset?.parentId || (evt.to?.id === 'pb-canvas' ? 'ROOT_CANVAS' : evt.to?.className),
                            toFlexDirection: evt.to ? getComputedStyle(evt.to).flexDirection : null
                        });
                        if (evt.dragged && evt.to && evt.dragged.contains(evt.to)) {
                            return false;
                        }
                    },
                    onStart: () => {
                        this._isDragging = true;
                        document.body.classList.add('pb-drag-active');
                    },
                    onEnd: (evt) => {
                        this._isDragging = false;
                        document.body.classList.remove('pb-drag-active');
                        console.log('[pb-sortable] onEnd', {
                            dragged: evt.item?.dataset?.containerId,
                            oldIndex: evt.oldIndex,
                            newIndex: evt.newIndex,
                            fromEqualsTo: evt.from === evt.to,
                            to: evt.to?.dataset?.parentId || (evt.to?.id === 'pb-canvas' ? 'ROOT_CANVAS' : evt.to?.className)
                        });
                        this.syncOrderFromDOM();
                        this.saveHistory();
                        this.isDirty = true;
                        this.refreshSortable();
                        // SortableJS normally clears ghostClass/chosenClass/
                        // dragClass itself, but the native-DnD/SortableJS
                        // disable-toggle handoff (initElementPanelDrag) can
                        // leave one stuck in edge cases — cheap extra safety net.
                        this.clearDragArtifacts();
                    }
                });
                window.__pbSortableInstances.push(el._sortable);
            };

            setup(document.getElementById('pb-canvas'));
            document.querySelectorAll('.pb-children-area').forEach(setup);
        },

        refreshSortable() {
            this.$nextTick(() => this.initSortable());
        },

        syncOrderFromDOM() {
            const readList = (el) => {
                const items = [];
                const collectNodes = (parent) => {
                    for (const child of parent.children) {
                        if (child.dataset && child.dataset.containerId) {
                            items.push(child);
                        } else if (child.style && child.style.display === 'contents') {
                            collectNodes(child);
                        } else if (child.classList && child.classList.contains('pb-root-fragment')) {
                            collectNodes(child);
                        }
                    }
                };
                collectNodes(el);
                return items.map(node => {
                    const id = node.dataset.containerId;
                    const found = this.findContainer(id);
                    if (found) {
                        const childArea = node.querySelector('.pb-children-area');
                        if (childArea && childArea.querySelector(':scope > template')) {
                            found.children = readList(childArea);
                        }
                    }
                    return found;
                }).filter(Boolean);
            };
            this.config.containers = readList(document.getElementById('pb-canvas'));
        },

        // ── RESIZE ────────────────────────────────────────────
        initResize() {
            if (typeof interact === 'undefined') return;
            interact('.pb-resize-handle').unset();

            interact('.pb-resize-handle').draggable({
                listeners: {
                    start: (event) => {
                        const h = event.target;
                        h.classList.add('active');
                        h._leftEl = document.querySelector(`[data-container-id="${h.dataset.leftId}"]`);
                        h._rightEl = document.querySelector(`[data-container-id="${h.dataset.rightId}"]`);
                        if (!h._leftEl || !h._rightEl) return;
                        h._parentWidth = (h.closest('.pb-children-area') || h.parentElement).offsetWidth;
                        h._leftStartW = h._leftEl.offsetWidth;
                        h._rightStartW = h._rightEl.offsetWidth;
                        h._totalStartW = h._leftStartW + h._rightStartW;
                    },
                    move: (event) => {
                        const h = event.target;
                        if (!h._leftEl || !h._rightEl) return;
                        const dx = event.dx;
                        const parentWidth = h._parentWidth;
                        let newLeftPx = h._leftEl.offsetWidth + dx;
                        let newRightPx = h._rightEl.offsetWidth - dx;
                        const minPx = parentWidth * 0.10;
                        if (newLeftPx < minPx) { newLeftPx = minPx; newRightPx = h._totalStartW - minPx; }
                        if (newRightPx < minPx) { newRightPx = minPx; newLeftPx = h._totalStartW - minPx; }
                        const leftPct = Math.round((newLeftPx / parentWidth) * 100);
                        const rightPct = 100 - leftPct;
                        // Set both width and flex-basis for live visual feedback:
                        // flexGrow-flagged children (Phase 1 preset children) are
                        // sized via flex-basis, which wins over width on a flex
                        // item — setting only width would silently no-op the drag
                        // for those. Non-flexGrow children ignore the flex-basis
                        // set here since they don't use it once Alpine re-renders.
                        h._leftEl.style.width = leftPct + '%';
                        h._leftEl.style.flexBasis = leftPct + '%';
                        h._rightEl.style.width = rightPct + '%';
                        h._rightEl.style.flexBasis = rightPct + '%';
                        h._pendingLeft = leftPct;
                        h._pendingRight = rightPct;
                    },
                    end: (event) => {
                        const h = event.target;
                        h.classList.remove('active');
                        if (h._pendingLeft == null) return;
                        const leftC = this.findContainer(h.dataset.leftId);
                        const rightC = this.findContainer(h.dataset.rightId);
                        if (leftC) leftC.layout.width = { value: h._pendingLeft, unit: '%' };
                        if (rightC) rightC.layout.width = { value: h._pendingRight, unit: '%' };
                        this.saveHistory();
                        this.isDirty = true;
                        h._pendingLeft = null; h._pendingRight = null;
                    }
                },
                lockAxis: 'x'
            });
        },

        refreshResize() {
            this.$nextTick(() => this.initResize());
        },

        // ── CONTAINER CRUD ────────────────────────────────────
        addContainer(parentId = null) {
            // Cross-system mutual exclusion (BUILDER-AUDIT.md 1.1): this old
            // per-node picker and the new global chooser are two different
            // "structure choosers" over the same canvas — opening one must
            // close the other, not just instances of itself.
            this.chooser.open = false;
            const newContainer = this.defaultContainer();
            if (parentId) {
                const parent = this.findContainer(parentId);
                if (parent) {
                    parent.children.push(newContainer);
                }
            } else {
                this.config.containers.push(newContainer);
            }
            // Claims the single-instance picker slot — this new, empty node
            // is now the only one whose picker is visible, closing whatever
            // else was open (BUILDER-AUDIT.md defect 1.1).
            this.activeStructurePickerId = newContainer.id;
            this.saveHistory();
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newContainer.id));
        },

        addChildContainer(parentId) {
            this.addContainer(parentId);
        },

        addGrid(parentId = null) {
            this.chooser.open = false;
            const newGrid = this.defaultGrid();
            if (parentId) {
                const parent = this.findContainer(parentId);
                if (parent) parent.children.push(newGrid);
            } else {
                this.config.containers.push(newGrid);
            }
            this.activeStructurePickerId = newGrid.id;
            this.saveHistory();
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newGrid.id));
        },

        // ── SINGLE-INSTANCE STRUCTURE CHOOSER — new creation flow ──
        // Elementor-style two-step flow (BUILDER-AUDIT.md 1.1/1.2): opening
        // this does NOT touch config.containers — nothing is created until a
        // preset is actually chosen (chooseStructurePreset()), so dismissing
        // via close/Escape/outside-click (closeContainerChooser()) always
        // leaves zero artifacts in the tree. `chooser` is a single reactive
        // field rendered by one overlay instance, so opening a new one is
        // structurally single-instance — there is no second copy to close.
        openContainerChooser(parentId = null) {
            // Cross-system mutual exclusion — see addContainer()/addGrid().
            this.activeStructurePickerId = null;
            this.gridChooser.open = false;
            this.chooser = { open: true, insertion: parentId ? { kind: 'child', parentId } : { kind: 'root' }, direction: 'row' };
        },

        // Mirrors openContainerChooser() exactly, opening Popup 2B (grid
        // presets) instead of 2A — this was the one missing piece wiring
        // the "شبکه‌ای" element-panel item to the already-built
        // gridChooser/GRID_PRESETS/chooseGridPreset() flow.
        openGridChooser(parentId = null) {
            this.activeStructurePickerId = null;
            this.chooser.open = false;
            this.gridChooser = { open: true, insertion: parentId ? { kind: 'child', parentId } : { kind: 'root' } };
        },

        closeContainerChooser() {
            this.chooser.open = false;
        },

        // Popup 1 (layout type) no longer exists as a shared overlay screen —
        // the empty-canvas flow now lives entirely inline (dropZoneNext()/
        // dropZoneBack()/dropZoneReset() below). `chooser`/`gridChooser`
        // (Popup 2A/2B) are still reachable from the toolbar "+" and the
        // insert-before/after zones, so their back buttons stay wired to
        // these two methods — just as a plain close now, since there's no
        // more shared screen to return to.
        backToLayoutTypeChooser() {
            this.chooser.open = false;
        },

        backToLayoutTypeChooserFromGrid() {
            this.gridChooser.open = false;
        },

        closeGridChooser() {
            this.gridChooser.open = false;
        },

        // Shared backdrop's click handler — dismisses whichever chooser is
        // currently open, zero-artifact (nothing was written to
        // config.containers by either of them yet).
        closeAllChoosers() {
            this.chooser.open = false;
            this.gridChooser.open = false;
        },

        // ── EMPTY-CANVAS DROP ZONE — inline creation flow ──────────
        // Everything renders inside .pb-empty-canvas itself, no overlay/
        // backdrop. dropZoneStep drives which of the three inline states is
        // shown; always inserts at root — the drop zone only ever shows
        // while config.containers is already empty.
        dropZoneNext(type) {
            this.dropZoneStep = type === 'grid' ? 'grid-presets' : 'flex-presets';
        },

        dropZoneBack() {
            this.dropZoneStep = (this.dropZoneStep === 'flex-presets' || this.dropZoneStep === 'grid-presets')
                ? 'layout-type'
                : 'initial';
        },

        dropZoneReset() {
            this.dropZoneStep = 'initial';
            this.dropZoneDirection = 'row';
        },

        openBeforeCanvas(targetId) {
            this.beforeCanvas = { show: true, targetId, step: 'initial', direction: 'row' };
        },
        closeBeforeCanvas() {
            this.beforeCanvas = { show: false, targetId: null, step: 'initial', direction: 'row' };
        },
        beforeCanvasNext(type) {
            this.beforeCanvas.step = type === 'grid' ? 'grid-presets' : 'flex-presets';
        },
        beforeCanvasBack() {
            this.beforeCanvas.step = (
                this.beforeCanvas.step === 'flex-presets' ||
                this.beforeCanvas.step === 'grid-presets'
            ) ? 'layout-type' : 'initial';
        },
        beforeCanvasChooseFlex(presetId) {
            const newContainer = this.buildPresetContainer(presetId);
            newContainer.layout.direction = this.beforeCanvas.direction || 'row';
            const found = this.findContainerParentArrayAndIndex(this.beforeCanvas.targetId);
            if (found) found.arr.splice(found.idx, 0, newContainer);
            else this.config.containers.unshift(newContainer);
            this.saveHistory();
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newContainer.id));
            this.closeBeforeCanvas();
        },
        beforeCanvasChooseGrid(preset) {
            const newGrid = this.defaultGrid();
            newGrid.layout.gridCols = preset.cols;
            newGrid.layout.gridRowsCount = 1;
            if (preset.fractions) newGrid.layout.gridColTemplate = preset.fractions.join(' ');
            newGrid.structurePickerDismissed = true;
            const found = this.findContainerParentArrayAndIndex(this.beforeCanvas.targetId);
            if (found) found.arr.splice(found.idx, 0, newGrid);
            else this.config.containers.unshift(newGrid);
            this.saveHistory();
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newGrid.id));
            this.closeBeforeCanvas();
        },

        // Mirrors chooseStructurePreset() but always inserts at root (see
        // comment above).
        dropZoneChooseFlexPreset(presetId) {
            const newContainer = this.buildPresetContainer(presetId);
            newContainer.layout.direction = this.dropZoneDirection || 'row';
            this.config.containers.push(newContainer);
            this.saveHistory();
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newContainer.id));
            this.dropZoneReset();
        },

        // Mirrors chooseGridPreset() but always inserts at root.
        dropZoneChooseGridPreset(preset) {
            const newGrid = this.defaultGrid();
            newGrid.layout.gridCols = preset.cols;
            newGrid.layout.gridRowsCount = 1;
            if (preset.fractions) newGrid.layout.gridColTemplate = preset.fractions.join(' ');
            newGrid.structurePickerDismissed = true;
            this.config.containers.push(newGrid);
            this.saveHistory();
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newGrid.id));
            this.dropZoneReset();
        },

        // Elementor-style grid presets (column counts + a couple of uneven
        // fraction splits) for Popup 2B. `fractions`, when present, becomes
        // the literal grid-template-columns value instead of the equal-width
        // repeat(cols,1fr) childrenAreaStyle() otherwise emits for a grid
        // container — see chooseGridPreset() and childrenAreaStyle().
        // Curated self-hosted font list for the widget Style-tab "انتخاب فونت"
        // field (heading, and future widgets). Every entry here must have a
        // matching @fontsource import in BOTH resources/js/app.js (builder
        // canvas) AND resources/js/frontend.js (published site) — no Google
        // Fonts CDN, per the project's absolute no-CDN-fonts rule. '' means
        // "unset" — the widget just inherits the theme's default (Vazirmatn).
        FONT_FAMILIES: [
            { value: '', label: 'پیش‌فرض' },
            { value: 'Roboto', label: 'Roboto' },
            { value: 'Open Sans', label: 'Open Sans' },
            { value: 'Lato', label: 'Lato' },
            { value: 'Montserrat', label: 'Montserrat' },
            { value: 'Poppins', label: 'Poppins' },
            { value: 'Inter', label: 'Inter' },
            { value: 'Playfair Display', label: 'Playfair Display' },
        ],

        GRID_PRESETS: [
            { id: 'grid-1', cols: 1, label: '۱ ستون' },
            { id: 'grid-2', cols: 2, label: '۲ ستون' },
            { id: 'grid-3', cols: 3, label: '۳ ستون' },
            { id: 'grid-2u', cols: 2, label: '۱/۳ + ۲/۳', fractions: ['1fr', '2fr'] },
            { id: 'grid-3u', cols: 3, label: '۱/۴ + ۱/۲ + ۱/۴', fractions: ['1fr', '2fr', '1fr'] },
            { id: 'grid-4', cols: 4, label: '۴ ستون' },
        ],

        // Dashed-border cell thumbnail for a grid preset button — same 44x30
        // canvas as presetThumbnailSvg() but strokes rather than fills, so
        // the two picker grids read as visually distinct (solid = flex,
        // dashed = grid) at a glance.
        gridPresetThumbnailSvg(preset) {
            const W = 44, H = 30, pad = 2, gap = 2;
            const weights = (preset.fractions || Array(preset.cols).fill('1fr')).map(f => parseFloat(f) || 1);
            const totalWeight = weights.reduce((a, b) => a + b, 0);
            const usableW = W - pad * 2 - gap * (preset.cols - 1);
            let rects = '', x = pad;
            weights.forEach(w => {
                const cw = usableW * (w / totalWeight);
                rects += `<rect x="${x.toFixed(1)}" y="${pad}" width="${cw.toFixed(1)}" height="${(H - pad * 2).toFixed(1)}" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="2,2" rx="1.5"></rect>`;
                x += cw + gap;
            });
            return `<svg width="${W}" height="${H}" viewBox="0 0 ${W} ${H}" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">${rects}</svg>`;
        },

        // The only place a preset picked from the grid chooser actually
        // mutates config.containers — mirrors chooseStructurePreset() below.
        chooseGridPreset(preset) {
            if (!this.gridChooser.open || !this.gridChooser.insertion) return;
            const newGrid = this.defaultGrid();
            newGrid.layout.gridCols = preset.cols;
            newGrid.layout.gridRowsCount = 1;
            if (preset.fractions) newGrid.layout.gridColTemplate = preset.fractions.join(' ');
            newGrid.structurePickerDismissed = true;
            const ins = this.gridChooser.insertion;
            if (ins.kind === 'child') {
                const parent = this.findContainer(ins.parentId);
                if (parent) parent.children.push(newGrid);
            } else if (ins.kind === 'before') {
                const found = this.findContainerParentArrayAndIndex(ins.targetId);
                if (found) found.arr.splice(found.idx, 0, newGrid);
                else this.config.containers.unshift(newGrid);
            } else if (ins.kind === 'after') {
                const found = this.findContainerParentArrayAndIndex(ins.targetId);
                if (found) found.arr.splice(found.idx + 1, 0, newGrid);
                else this.config.containers.push(newGrid);
            } else {
                this.config.containers.push(newGrid);
            }
            this.gridChooser.open = false;
            this.saveHistory();
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newGrid.id));
        },

        // Elementor container-preset IDs (Phase 1.3) — order matters only in
        // that it's the order presets render in the grid.
        FLEX_PRESETS: ['c100', '50-50', '33-33-33', '25-25-25-25', '20-20-20-20-20', '16-16-16-16-16-16', '50-50-100', 'c100-c50-50', '33-66', '66-33', '25-50-25', '50-50-50-50', '33-33-33-33-33-33', 'c33-33-33-c66-33', 'c33-33-33-c33-66', 'c33-66-c66-33', 'c66-33-c33-66', '25-50-25-25-50-25'],

        // Tokenizes a preset id on '-'; each token is an optional direction
        // marker ('c'=column, 'r'=row — only meaningful for a lone,
        // unsplit token) followed by a percentage-ish integer. Tokens are
        // grouped into rows by accumulating the RAW values until the running
        // sum reaches ~100 — this is what lets one id like "50-50-100" or
        // "33-33-33-33-33-33" describe more than one row stacked
        // vertically, matching Elementor's own multi-row presets. Each row's
        // raw values are then proportionally normalized to sum to exactly
        // 100.00 (last item absorbs the rounding remainder — the same
        // convention already used elsewhere in this file), so e.g. the raw
        // [33, 66] pair becomes the canonical 33.33/66.67 split.
        parsePresetRows(presetId) {
            const tokens = presetId.split('-').map(tok => {
                const m = tok.match(/^([a-z]*)(\d+)$/);
                return { dir: m[1] || null, value: Number(m[2]) };
            });
            const rawRows = [];
            let current = [];
            let sum = 0;
            tokens.forEach(t => {
                current.push(t);
                sum += t.value;
                if (sum >= 99) { rawRows.push(current); current = []; sum = 0; }
            });
            if (current.length) rawRows.push(current);

            return rawRows.map(row => {
                const raw = row.map(t => t.value);
                const rawSum = raw.reduce((a, b) => a + b, 0);
                const normalized = raw.map(v => Math.round((v / rawSum) * 10000) / 100);
                const diff = Math.round((100 - normalized.reduce((a, b) => a + b, 0)) * 100) / 100;
                normalized[normalized.length - 1] = Math.round((normalized[normalized.length - 1] + diff) * 100) / 100;
                const direction = row.length === 1 && row[0].dir === 'c' ? 'column' : 'row';
                return { direction, columns: normalized };
            });
        },

        // Builds the actual node tree for a preset using defaultContainer()
        // for every node (so style/advanced defaults match hand-created
        // containers). Leaf columns get structurePickerDismissed=true
        // (Phase 1.5 — they already have a defined structure from the
        // preset, so they get no picker of their own) and
        // layout.flexGrow=true so containerWrapperStyle() emits
        // flex-basis+flex-grow:1 instead of a bare width (Phase 3.6 —
        // deleting a sibling later lets the rest fill 100% automatically).
        buildPresetContainer(presetId) {
            const rows = this.parsePresetRows(presetId);
            const makeLeaf = (pct) => {
                const leaf = this.defaultContainer();
                leaf.layout.width = { value: pct, unit: '%' };
                leaf.layout.flexGrow = true;
                leaf.structurePickerDismissed = true;
                return leaf;
            };
            const makeRow = (row) => {
                const rowContainer = this.defaultContainer();
                rowContainer.layout.direction = row.direction;
                rowContainer.structurePickerDismissed = true;
                rowContainer.children = [...row.columns].reverse().map(makeLeaf);
                return rowContainer;
            };
            const parent = this.defaultContainer();
            if (rows.length === 1) {
                parent.layout.direction = rows[0].direction;
                parent.children = rows[0].columns.map(makeLeaf);
            } else {
                parent.layout.direction = 'column';
                parent.children = rows.map(makeRow);
            }
            return parent;
        },

        // Small gray-block SVG thumbnail for a preset button (Phase 1.3 —
        // "like Elementor's"): one <rect> per column, one row of rects per
        // parsed row, stacked top-to-bottom when there's more than one row.
        presetThumbnailSvg(presetId) {
            const rows = this.parsePresetRows(presetId);
            const W = 44, H = 30, pad = 2, gap = 2;
            const rowH = (H - pad * 2 - gap * (rows.length - 1)) / rows.length;
            let rects = '';
            rows.forEach((row, ri) => {
                const y = pad + ri * (rowH + gap);
                const usableW = W - pad * 2 - gap * (row.columns.length - 1);
                let x = pad;
                row.columns.forEach((pct) => {
                    const w = usableW * (pct / 100);
                    rects += `<rect x="${x.toFixed(1)}" y="${y.toFixed(1)}" width="${w.toFixed(1)}" height="${rowH.toFixed(1)}" fill="#D5DADE" rx="1.5"></rect>`;
                    x += w + gap;
                });
            });
            return `<svg width="${W}" height="${H}" viewBox="0 0 ${W} ${H}" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">${rects}</svg>`;
        },

        // The only place a preset picked from the NEW chooser actually
        // mutates config.containers — everything before this point (opening
        // the chooser, browsing presets) is non-destructive.
        // ── INSERT BEFORE / AFTER helpers ─────────────────────────────────
        // آرایه parent و index یک container را در هر سطح از درخت پیدا می‌کند
        findContainerParentArrayAndIndex(targetId) {
            const rootIdx = this.config.containers.findIndex(c => c.id === targetId);
            if (rootIdx !== -1) return { arr: this.config.containers, idx: rootIdx };
            const search = (list) => {
                for (const c of list) {
                    const ci = (c.children || []).findIndex(ch => ch.id === targetId);
                    if (ci !== -1) return { arr: c.children, idx: ci };
                    const deep = search(c.children || []);
                    if (deep) return deep;
                }
                return null;
            };
            return search(this.config.containers);
        },

        // باز کردن chooser برای insert قبل از یک container خاص
        openContainerChooserBefore(targetId) {
            this.activeStructurePickerId = null;
            this.chooser = { open: true, insertion: { kind: 'before', targetId }, direction: 'row' };
        },

        // باز کردن chooser برای insert بعد از یک container خاص
        openContainerChooserAfter(targetId) {
            this.activeStructurePickerId = null;
            this.chooser = { open: true, insertion: { kind: 'after', targetId }, direction: 'row' };
        },

        // context menu shortcuts
        ctxInsertBefore() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            if (id) this.openContainerChooserBefore(id);
        },
        ctxInsertAfter() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            if (id) this.openContainerChooserAfter(id);
        },

        chooseStructurePreset(presetId) {
            if (!this.chooser.open || !this.chooser.insertion) return;
            const newContainer = this.buildPresetContainer(presetId);
            // Only override direction for single-row presets.
            // Multi-row presets (children are sub-containers) must keep column direction.
            const isMultiRow = newContainer.children.length > 0 && newContainer.children[0].children && newContainer.children[0].children.length > 0;
            if (!isMultiRow && this.chooser.direction) newContainer.layout.direction = this.chooser.direction;
            if (!newContainer.layout.direction) newContainer.layout.direction = 'row';
            const ins = this.chooser.insertion;
            if (ins.kind === 'child') {
                const parent = this.findContainer(ins.parentId);
                if (parent) parent.children.push(newContainer);
            } else if (ins.kind === 'before') {
                // کانتینر جدید قبل از targetId وارد می‌شود
                const found = this.findContainerParentArrayAndIndex(ins.targetId);
                if (found) found.arr.splice(found.idx, 0, newContainer);
                else this.config.containers.unshift(newContainer);
            } else if (ins.kind === 'after') {
                // کانتینر جدید بعد از targetId وارد می‌شود
                const found = this.findContainerParentArrayAndIndex(ins.targetId);
                if (found) found.arr.splice(found.idx + 1, 0, newContainer);
                else this.config.containers.push(newContainer);
            } else {
                this.config.containers.push(newContainer);
            }
            this.chooser.open = false;
            this.saveHistory();
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newContainer.id));
        },

        duplicateContainer(id) {
            const original = this.findContainer(id);
            if (!original) return;
            const clone = JSON.parse(JSON.stringify(original));
            this._regenerateIds(clone);
            const list = this.findParentList(id);
            const idx = list.findIndex(c => c.id === id);
            list.splice(idx + 1, 0, clone);
            const parent = this.findParentContainerOf(id);
            if (parent && parent.layout.direction === 'row' && parent.layout.containerType !== 'grid') {
                const siblings = list.filter(c => c.type !== 'widget');
                const N = siblings.length;
                siblings.forEach((c, i) => {
                    const base = Math.floor(100 / N * 100) / 100;
                    const remainder = i === N - 1 ? Math.round((100 - base * (N - 1)) * 100) / 100 : base;
                    c.layout.width = { value: i === N - 1 ? remainder : base, unit: '%' };
                    c.layout.flexGrow = true;
                });
            }
            this.saveHistory();
            this.isDirty = true;
            this.$nextTick(() => {
                this.refreshSortable();
                this.refreshResize();
            });
        },

        // Counts every descendant (nested containers + widgets) under node —
        // used only to word the delete confirm; removeFromList() below
        // already removes the whole subtree regardless of this count.
        countDescendants(node) {
            let count = 0;
            if (node.children) {
                node.children.forEach(child => {
                    count++;
                    count += this.countDescendants(child);
                });
            }
            return count;
        },

        findNodeById(id, list) {
            for (const node of list) {
                if (node.id === id) return node;
                if (node.children) {
                    const found = this.findNodeById(id, node.children);
                    if (found) return found;
                }
            }
            return null;
        },

        deleteContainer(id) {
            const targetNode = this.findNodeById(id, this.config.containers);
            const descendants = targetNode ? this.countDescendants(targetNode) : 0;
            const msg = descendants > 0
                ? `این کانتینر دارای ${descendants} آیتم داخلی است. همه حذف شوند؟`
                : 'آیا این کانتینر حذف شود؟';
            if (!confirm(msg)) return;
            this.removeFromList(id, this.config.containers);
            if (this.selected && this.selected.id === id) this.selected = null;
            this.saveHistory();
            this.isDirty = true;
        },

        removeFromList(id, list) {
            const idx = list.findIndex(c => c.id === id);
            if (idx !== -1) { list.splice(idx, 1); return true; }
            for (const c of list) {
                if (c.children && this.removeFromList(id, c.children)) return true;
            }
            return false;
        },

        findParentList(id, list = null) {
            const isTopCall = list === null;
            if (isTopCall) list = this.config.containers;
            if (list.some(c => c.id === id)) return list;
            for (const c of list) {
                if (c.children) {
                    const found = this.findParentList(id, c.children);
                    if (found) return found;
                }
            }
            return isTopCall ? this.config.containers : null;
        },

        // والد مستقیم یک node را برمی‌گرداند (null اگر ریشه، undefined اگر پیدا نشد)
        findParentContainerOf(id) {
            const search = (list, par) => {
                for (const c of list) {
                    if (c.id === id) return par;
                    const r = search(c.children || [], c);
                    if (r !== undefined) return r;
                }
                return undefined;
            };
            return search(this.config.containers, null);
        },

        // انتخاب والد یک ویجت (برای دکمه «انتخاب کانتینر» در overlay)
        selectParentOfWidget(widgetId) {
            const parent = this.findParentContainerOf(widgetId);
            if (parent) this.selectContainer(parent.id);
        },

        // ── CONTEXT MENU ─────────────────────────────────────
        openContextMenu(event, containerId) {
            this.selectContainer(containerId);
            this.widgetContextMenu.show = false; // widget menu را ببند
            const menuW = 240, menuH = 340;
            // Phase 3.9: open 2px away from the exact click point so the
            // cursor never lands exactly on the first item — a menu whose
            // top-left is pinned to the click coordinates puts the pointer
            // directly over item 1, and a second, immediate click (e.g. a
            // fast double-click-ish right-click-then-left-click) can land on
            // that same pixel before the user has visually registered the
            // menu, silently "swallowing" what the user meant as a fresh
            // click on the canvas underneath.
            let x = event.clientX + 2, y = event.clientY + 2;
            if (x + menuW > window.innerWidth) x = event.clientX - menuW;
            if (y + menuH > window.innerHeight) y = event.clientY - menuH;
            if (x < 0) x = 4;
            if (y < 0) y = 4;
            this.contextMenu = { show: true, x, y, containerId };
        },

        // Self-heals legacy/colliding ids in loaded config: two nodes sharing
        // an id break Alpine's :key reconciliation in the x-for loops above,
        // which can leave a stale duplicate DOM node behind for that id.
        _dedupeIds(nodes, seen = new Set()) {
            nodes.forEach(n => {
                if (seen.has(n.id)) this._regenerateIds(n);
                seen.add(n.id);
                if (n.children && n.children.length) this._dedupeIds(n.children, seen);
            });
        },

        _normalizeContainerDefaults(nodes) {
            nodes.forEach(n => {
                if (n.layout && n.layout.align === 'stretch') n.layout.align = null;
                if (n.layout && n.layout.justify === 'flex-start') n.layout.justify = null;
                // wrap===true used to be collapsed to null here because true
                // WAS the (wrong, non-Elementor-parity) default at the time —
                // erasing it was harmless since both rendered identically.
                // Now that the real default is no-wrap (see childrenAreaStyle
                // below), true is a deliberate, meaningful "Wrap" choice the
                // user made via the Wrap/No Wrap toggle — collapsing it to
                // null here would silently flip that choice back to no-wrap
                // every time the editor loads. Must not touch it anymore.
                //
                // background.type / backgroundHover.type USED to be collapsed
                // to null here on every truthy value, not just the 'classic'
                // default — meaning a container with a deliberately-picked
                // gradient/image/video background (or even plain 'classic')
                // got its type silently erased on every single editor reload.
                // The canvas renderer's background check was a strict
                // === 'classic' / === 'color' comparison with no null
                // fallback (unlike the PHP renderer's ?? 'classic'), so once
                // nulled, the color/gradient/image the user picked stopped
                // rendering in the canvas entirely — while still sitting
                // correctly in the saved data the whole time (confirmed live:
                // background-color was 100% intact in the JSON, just never
                // reaching the DOM). Removed entirely rather than narrowed to
                // 'classic' only: generateContainerStyle() and
                // pbContainerStyle() are now both null-safe for this field
                // (bg.type ?? 'classic' / $bg['type'] ?? 'classic'), so there
                // is no longer any reason to mutate this value on load at all.
                if (n.style && n.style.overlay && n.style.overlay.type === 'color') n.style.overlay.type = null;
                if (n.style && n.style.overlayHover && n.style.overlayHover.type === 'color') n.style.overlayHover.type = null;
                if (n.children && n.children.length) this._normalizeContainerDefaults(n.children);
            });
        },

        _regenerateIds(node) {
            if (!this._idCounter) this._idCounter = 0;
            this._idCounter++;
            node.id = 'c_' + Date.now() + '_' + this._idCounter + '_' + Math.random().toString(36).substr(2, 5);
            if (node.children && node.children.length) {
                node.children.forEach(child => this._regenerateIds(child));
            }
        },

        ctxContainerRef() {
            return this.contextMenu.containerId ? this.findContainer(this.contextMenu.containerId) : null;
        },

        ctxEditContainer() {
            this.contextMenu.show = false;
        },

        ctxDuplicateContainer() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            this.duplicateContainer(id);
        },

        ctxAddSiblingContainer() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            const newC = this.defaultContainer();
            const list = this.findParentList(id);
            const idx = list.findIndex(c => c.id === id);
            list.splice(idx + 1, 0, newC);
            this.saveHistory();
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newC.id));
        },

        // ── CLIPBOARD (Phase 3.2/3.3) ──────────────────────────
        // Copy/Paste and Duplicate are two genuinely separate code paths:
        // Duplicate (above, and duplicateContainer()) always clones the
        // right-clicked/selected node itself, in place. Copy/Paste route
        // through this shared clipboard, which is what makes Paste insert
        // whatever was last explicitly copied — possibly a completely
        // different node — rather than re-cloning the paste target.
        CLIPBOARD_KEY: 'artabuilder_clipboard',

        // A minimal shape check — enough to reject empty/corrupt/foreign
        // localStorage content (e.g. another app's data under a colliding
        // key) without needing a full schema validator. Only container/grid
        // nodes are ever copyable (the context menu's @contextmenu handler
        // is only wired to .pb-container-wrapper, never widgets), so
        // requiring a `layout` object is a real, meaningful check, not a
        // rubber stamp.
        isValidClipboardNode(obj) {
            return !!(obj && typeof obj === 'object' && typeof obj.id === 'string' && obj.layout && typeof obj.layout === 'object');
        },

        loadClipboardFromStorage() {
            try {
                const raw = localStorage.getItem(this.CLIPBOARD_KEY);
                if (!raw) return null;
                const parsed = JSON.parse(raw);
                return this.isValidClipboardNode(parsed) ? parsed : null;
            } catch (e) {
                return null;
            }
        },

        // Copy writes to BOTH the reactive in-memory field (so Paste's
        // `:class="{ disabled: !_clipboard }"` binding updates immediately)
        // and localStorage (so the clipboard survives navigation/reload —
        // Alpine's component re-inits from scratch on a full page load,
        // there is no SPA state to carry it across otherwise).
        copyToClipboard(id) {
            const original = this.findContainer(id);
            if (!original) return;
            const clone = JSON.parse(JSON.stringify(original));
            this._clipboard = clone;
            try { localStorage.setItem(this.CLIPBOARD_KEY, JSON.stringify(clone)); } catch (e) { /* storage unavailable/full — in-memory clipboard still works this session */ }
        },

        // Pastes the clipboard element as a new sibling immediately after
        // `targetId` in targetId's OWN parent list — into the right-clicked
        // container's parent at the correct position (Phase 3.2), never
        // inside the target and never overwriting it.
        pasteFromClipboard(targetId) {
            if (!this.isValidClipboardNode(this._clipboard)) return;
            const list = this.findParentList(targetId);
            const idx = list.findIndex(c => c.id === targetId);
            const clone = JSON.parse(JSON.stringify(this._clipboard));
            this._regenerateIds(clone);
            list.splice(idx + 1, 0, clone);
            this.saveHistory();
            this.isDirty = true;
            this.refreshSortable();
            return clone;
        },

        // Style-only transfer (Phase 3.3): background/border/shadow/
        // padding/margin ONLY — never content, layout direction, or
        // children. A value already identical to the target's current one
        // is left untouched, both to honor the plan's explicit "skip"
        // requirement and so a style-paste that changes nothing doesn't
        // create a no-op undo step.
        STYLE_PASTE_KEYS: [['style', 'background'], ['style', 'border'], ['style', 'shadow'], ['advanced', 'padding'], ['advanced', 'margin']],

        pasteStyleToNode(targetId) {
            if (!this.isValidClipboardNode(this._clipboard)) return;
            const target = this.findContainer(targetId);
            if (!target) return;
            const source = this._clipboard;
            let changed = false;
            this.STYLE_PASTE_KEYS.forEach(([group, key]) => {
                if (!source[group] || source[group][key] === undefined) return;
                const sourceVal = JSON.parse(JSON.stringify(source[group][key]));
                if (JSON.stringify(target[group][key]) === JSON.stringify(sourceVal)) return;
                target[group][key] = sourceVal;
                changed = true;
            });
            if (!changed) return;
            this.saveHistory();
            this.isDirty = true;
        },

        ctxCopyContainer() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            this.copyToClipboard(id);
        },

        ctxPasteContainer() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            this.pasteFromClipboard(id);
        },

        ctxPasteStyle() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            if (!this._styleClipboard) return;
            const target = this.findContainer(id);
            if (!target) return;
            target.style = JSON.parse(JSON.stringify(this._styleClipboard));
            this.saveHistory();
            this.isDirty = true;
            this.showToast('استایل چسبانده شد', 'success');
        },

        /** کپی استایل کانتینر انتخاب‌شده به کلیپ‌بورد استایل */
        ctxCopyStyle() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            const container = this.findContainer(id);
            if (!container) return;
            this._styleClipboard = JSON.parse(JSON.stringify(container.style || {}));
            this.showToast('استایل کپی شد', 'success');
        },

        /** بازنشانی استایل کانتینر به حالت پیش‌فرض */
        ctxResetStyle() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            const container = this.findContainer(id);
            if (!container) return;
            const defaultStyle = this.defaultContainer().style;
            container.style = JSON.parse(JSON.stringify(defaultStyle));
            this.saveHistory();
            this.isDirty = true;
            this.showToast('استایل بازنشانی شد', 'success');
        },

        // ── WIDGET CONTEXT MENU ─────────────────────────────────
        /** باز کردن context menu روی یک widget */
        openWidgetContextMenu(event, widgetId) {
            this.selectContainer(widgetId);
            // context menu کانتینر را ببند
            this.contextMenu.show = false;
            const menuW = 240, menuH = 300;
            let x = event.clientX + 2;
            let y = event.clientY + 2;
            if (x + menuW > window.innerWidth)  x = event.clientX - menuW - 2;
            if (y + menuH > window.innerHeight) y = event.clientY - menuH - 2;
            this.widgetContextMenu = { show: true, x, y, widgetId };
        },

        /** ویرایش المان — المان را انتخاب کرده و پنل تنظیمات را باز می‌کند */
        ctxEditWidget() {
            const id = this.widgetContextMenu.widgetId;
            this.widgetContextMenu.show = false;
            this.selectContainer(id);
            if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab();
        },

        ctxDuplicateWidget() {
            const id = this.widgetContextMenu.widgetId;
            this.widgetContextMenu.show = false;
            this.duplicateContainer(id);
        },

        ctxCopyWidget() {
            const id = this.widgetContextMenu.widgetId;
            this.widgetContextMenu.show = false;
            const widget = this.findContainer(id);
            if (!widget) return;
            this._clipboard = JSON.parse(JSON.stringify(widget));
            this.showToast('المان کپی شد', 'success');
        },

        ctxCopyWidgetStyle() {
            const id = this.widgetContextMenu.widgetId;
            this.widgetContextMenu.show = false;
            const widget = this.findContainer(id);
            if (!widget) return;
            this._styleClipboard = JSON.parse(JSON.stringify(widget.style || {}));
            this.showToast('استایل المان کپی شد', 'success');
        },

        ctxPasteWidgetStyle() {
            const id = this.widgetContextMenu.widgetId;
            this.widgetContextMenu.show = false;
            if (!this._styleClipboard) return;
            const widget = this.findContainer(id);
            if (!widget) return;
            widget.style = JSON.parse(JSON.stringify(this._styleClipboard));
            this.saveHistory();
            this.isDirty = true;
            this.showToast('استایل المان چسبانده شد', 'success');
        },

        ctxResetWidgetStyle() {
            const id = this.widgetContextMenu.widgetId;
            this.widgetContextMenu.show = false;
            const widget = this.findContainer(id);
            if (!widget) return;
            widget.style = {};
            this.saveHistory();
            this.isDirty = true;
            this.showToast('استایل المان بازنشانی شد', 'success');
        },

        ctxDeleteWidget() {
            const id = this.widgetContextMenu.widgetId;
            this.widgetContextMenu.show = false;
            this.deleteContainer(id);
        },

        // ── COLOR PICKER ─────────────────────────────────────────

        /** HEX → {r,g,b,a} */
        _hexToRgb(hex) {
            hex = (hex||'#000').replace('#','');
            if (hex.length===3) hex=hex.split('').map(c=>c+c).join('');
            if (hex.length===6) hex+='ff';
            return {
                r:parseInt(hex.substr(0,2),16),
                g:parseInt(hex.substr(2,2),16),
                b:parseInt(hex.substr(4,2),16),
                a:parseInt(hex.substr(6,2),16)/255,
            };
        },

        /** RGB → {h,s,v} */
        _rgbToHsv(r,g,b) {
            r/=255;g/=255;b/=255;
            const max=Math.max(r,g,b),min=Math.min(r,g,b),d=max-min;
            let h=0,s=max===0?0:d/max,v=max;
            if(d!==0){
                if(max===r) h=((g-b)/d+(g<b?6:0))/6;
                else if(max===g) h=((b-r)/d+2)/6;
                else h=((r-g)/d+4)/6;
            }
            return {h:Math.round(h*360),s:Math.round(s*100),v:Math.round(v*100)};
        },

        /** HSV → {r,g,b} */
        _hsvToRgb(h,s,v) {
            h/=360;s/=100;v/=100;
            const i=Math.floor(h*6),f=h*6-i,
                  p=v*(1-s),q=v*(1-f*s),t=v*(1-(1-f)*s);
            let r,g,b;
            switch(i%6){
                case 0:r=v;g=t;b=p;break;case 1:r=q;g=v;b=p;break;
                case 2:r=p;g=v;b=t;break;case 3:r=p;g=q;b=v;break;
                case 4:r=t;g=p;b=v;break;case 5:r=v;g=p;b=q;break;
            }
            return {r:Math.round(r*255),g:Math.round(g*255),b:Math.round(b*255)};
        },

        /** RGB+A → HEX string */
        _toHex(r,g,b,a=1) {
            const h=n=>n.toString(16).padStart(2,'0').toUpperCase();
            return '#'+h(r)+h(g)+h(b)+(a<1?h(Math.round(a*255)):'');
        },

        /** رنگ فعلی به HEX */
        cpCurrentHex() {
            const {r,g,b}=this._hsvToRgb(this.colorPicker.h,this.colorPicker.s,this.colorPicker.v);
            return this._toHex(r,g,b,this.colorPicker.a);
        },

        /** sync hexInput از h/s/v/a */
        cpSyncHex() {
            this.colorPicker.hexInput=this.cpCurrentHex();
        },

        /** parse string ورودی → h/s/v/a */
        cpParseColor(val) {
            if(!val){this.colorPicker.h=0;this.colorPicker.s=0;this.colorPicker.v=0;this.colorPicker.a=1;this.cpSyncHex();return;}
            val=val.trim();
            let r=0,g=0,b=0,a=1;
            if(val.startsWith('#')){
                const c=this._hexToRgb(val);r=c.r;g=c.g;b=c.b;a=c.a;
            } else if(val.startsWith('rgb')){
                const m=val.match(/rgba?\((\d+)[, ]+(\d+)[, ]+(\d+)(?:[, ]+([\d.]+))?\)/);
                if(m){r=+m[1];g=+m[2];b=+m[3];a=m[4]!==undefined?+m[4]:1;}
            }
            const hsv=this._rgbToHsv(r,g,b);
            this.colorPicker.h=hsv.h;this.colorPicker.s=hsv.s;this.colorPicker.v=hsv.v;this.colorPicker.a=a;
            this.cpSyncHex();
        },

        /** باز کردن color picker */
        openColorPicker(event, getter, setter) {
            const raw = getter();
            this.colorPicker._setter = setter;
            this.colorPicker._originalValue = raw;
            this.cpParseColor(raw || '#1967d2');
            const rect = event.currentTarget.getBoundingClientRect();
            let x = rect.right + 10, y = rect.top - 10;
            if (x + 285 > window.innerWidth) x = rect.left - 293;
            if (y + 450 > window.innerHeight) y = window.innerHeight - 458;
            if (y < 8) y = 8;
            this.colorPicker.x = Math.round(x);
            this.colorPicker.y = Math.round(y);
            this.colorPicker.show = true;
        },

        /** اعمال رنگ به model */
        cpCommit() {
            this.cpSyncHex();
            if (this.colorPicker._setter) this.colorPicker._setter(this.colorPicker.hexInput);
        },

        /** شروع drag روی gradient */
        cpGradientDown(e) {
            this.colorPicker.dragging = true;
            this.colorPicker._gradientRect = e.currentTarget.getBoundingClientRect();
            this._cpApplyGradientEvent(e);
        },

        /** حرکت موس (window level) */
        cpGradientMoveWindow(e) {
            if (!this.colorPicker.dragging) return;
            this._cpApplyGradientEvent(e);
        },

        _cpApplyGradientEvent(e) {
            const rect = this.colorPicker._gradientRect;
            if (!rect) return;
            const x = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
            const y = Math.max(0, Math.min(1, (e.clientY - rect.top) / rect.height));
            this.colorPicker.s = Math.round(x * 100);
            this.colorPicker.v = Math.round((1 - y) * 100);
            this.cpCommit();
        },

        cpHueChange(val)   { this.colorPicker.h = +val; this.cpCommit(); },
        cpAlphaChange(val) { this.colorPicker.a = +val / 100; this.cpCommit(); },

        /** تغییر hex از input */
        cpHexInputApply() {
            let val = this.colorPicker.hexInput.trim();
            if (!val.startsWith('#')) val = '#' + val;
            if (/^#[0-9A-Fa-f]{6}([0-9A-Fa-f]{2})?$/.test(val)) {
                this.cpParseColor(val); this.cpCommit();
            }
        },

        cpAddSwatch() {
            const hex = this.cpCurrentHex();
            if (!this.colorPicker.swatches.includes(hex)) {
                this.colorPicker.swatches.unshift(hex);
                if (this.colorPicker.swatches.length > 14) this.colorPicker.swatches.pop();
            }
        },

        cpApplySwatch(hex) { this.cpParseColor(hex); this.cpCommit(); },

        cpReset() {
            if (this.colorPicker._setter) this.colorPicker._setter('');
            this.colorPicker.show = false;
        },

        /** EyeDropper API (مرورگرهای مدرن) */
        async cpEyedropper() {
            if (!window.EyeDropper) { this.showToast('EyeDropper پشتیبانی نمی‌شود', 'error'); return; }
            try {
                const result = await new EyeDropper().open();
                this.cpParseColor(result.sRGBHex); this.cpCommit();
            } catch(e) {}
        },

        ctxReopenStructure() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            const container = this.findContainer(id);
            if (!container) return;
            if (container.children && container.children.length > 0) {
                if (!confirm('تغییر ساختار، محتوای داخل کانتینر را پاک می‌کند. ادامه می‌دهید؟')) return;
            }
            container.children = [];
            container.structurePickerDismissed = false;
            this.activeStructurePickerId = container.id;
            this.chooser.open = false;
            this.saveHistory();
            this.isDirty = true;
        },

        ctxDeleteContainer() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            const container = this.findContainer(id);
            if (!container) return;
            if (container.children && container.children.length > 0) {
                if (!confirm('این کانتینر و تمام محتوای آن حذف خواهد شد. آیا مطمئن هستید؟')) return;
            }
            this.removeFromList(id, this.config.containers);
            if (this.selected && this.selected.id === id) this.selected = null;
            this.saveHistory();
            this.isDirty = true;
        },

        defaultContainer() {
            return {
                id: 'c_' + Date.now() + '_' + Math.random().toString(36).substr(2, 5),
                type: 'container',
                layout: {
                    containerType: 'flex',
                    direction: 'row',
                    justify: 'flex-start',
                    align: null,
                    wrap: null,
                    // Real Elementor containers touch by default — flexbox's
                    // native gap is 0 unless the designer explicitly sets
                    // one; ArtMentor previously defaulted to 20px, which is
                    // why freshly-built rows never matched Elementor's own
                    // "no gap" starting point.
                    gap: { row: 0, col: 0, unit: 'px', linked: true },
                    width: { value: 100, unit: '%' },
                    width_tablet: null,
                    width_mobile: null,
                    minHeight: { value: 0, unit: 'px' },
                    minHeight_tablet: null,
                    minHeight_mobile: null,
                    contentWidth: 'full',
                    boxedMaxWidth: 1140,
                    stretchRows: false,
                    // Elementor-parity fields
                    htmlTag: 'div',
                    heightType: 'default',
                    alignContent: 'normal',
                    alignContent_tablet: null,
                    alignContent_mobile: null,
                    direction_tablet: null,
                    direction_mobile: null,
                    justify_tablet: null,
                    justify_mobile: null,
                    align_tablet: null,
                    align_mobile: null,
                    wrap_tablet: null,
                    wrap_mobile: null,
                    gap_tablet: null,
                    gap_mobile: null
                },
                style: {
                    background: {
                        type: null,
                        // Phase 6.2: transparent/unset by default — a real
                        // container background breaks dark themes (every new
                        // container was opaque white until the designer
                        // explicitly picked a color). generateContainerStyle()
                        // already only emits background-color when this is
                        // truthy, so '' correctly means "inherit, no color".
                        color: '',
                        gradient: {
                            type: 'linear',
                            angle: 135,
                            stops: [{ color: '#667eea', position: 0 }, { color: '#764ba2', position: 100 }]
                        },
                        image: { src: '', position: 'center center', size: 'cover', repeat: 'no-repeat', attachment: 'scroll' },
                        video: { url: '', playOnMobile: false, fallbackImage: '' }
                    },
                    backgroundHover: {
                        type: null,
                        color: '',
                        gradient: {
                            type: 'linear',
                            angle: 135,
                            stops: [{ color: '#667eea', position: 0 }, { color: '#764ba2', position: 100 }]
                        },
                        image: { src: '', position: 'center center', size: 'cover', repeat: 'no-repeat', attachment: 'scroll' },
                        video: { url: '', playOnMobile: false, fallbackImage: '' }
                    },
                    overlay: {
                        enabled: false,
                        type: 'color',
                        color: 'rgba(0,0,0,0.5)',
                        gradient: { type: 'linear', angle: 135, stops: [{ color: '#000000', position: 0 }, { color: '#000000', position: 100 }] },
                        image: { src: '', position: 'center center', size: 'cover', repeat: 'no-repeat', attachment: 'scroll' },
                        opacity: 50
                    },
                    overlayHover: {
                        enabled: false,
                        type: 'color',
                        color: 'rgba(0,0,0,0.5)',
                        gradient: { type: 'linear', angle: 135, stops: [{ color: '#000000', position: 0 }, { color: '#000000', position: 100 }] },
                        image: { src: '', position: 'center center', size: 'cover', repeat: 'no-repeat', attachment: 'scroll' },
                        opacity: 50
                    },
                    border: {
                        type: 'none',
                        width: { top: 1, right: 1, bottom: 1, left: 1, linked: true },
                        color: '#e5e7eb',
                        radius: { tl: '', tr: '', br: '', bl: '', unit: 'px', linked: true }
                    },
                    borderHover: {
                        type: 'none',
                        width: { top: 1, right: 1, bottom: 1, left: 1, linked: true },
                        color: '#e5e7eb',
                        radius: { tl: '', tr: '', br: '', bl: '', unit: 'px', linked: true },
                        transitionDuration: 300
                    },
                    shadow: { enabled: false, x: 0, y: 4, blur: 16, spread: 0, color: 'rgba(0,0,0,0.1)', inset: false },
                    shadowHover: { enabled: false, x: 0, y: 4, blur: 16, spread: 0, color: 'rgba(0,0,0,0.1)', inset: false },
                    shapeDividers: {
                        top:    { type: 'none', color: '#ffffff', width: 100, height: 100, flip: false, front: false },
                        bottom: { type: 'none', color: '#ffffff', width: 100, height: 100, flip: false, front: false }
                    },
                    globalColors: { containerBg: '', linkColor: '', useBgLayer: false }
                },
                advanced: {
                    // Phase 4.1: stored value starts EMPTY (never a real
                    // number) — 40/20/0 now live only as input placeholders
                    // (DIMENSION_PLACEHOLDERS) and CSS never renders a
                    // padding/margin the user didn't actually type
                    // (generateContainerStyle() skips empty sides entirely).
                    margin:        { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true },
                    margin_tablet: null,
                    margin_mobile: null,
                    padding:        { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true },
                    padding_tablet: null,
                    padding_mobile: null,
                    alignSelf: 'auto',
                    order: '',
                    flexSize: '',
                    flexCustom: { grow: 0, shrink: 1, basis: 'auto' },
                    position: 'default',
                    stickyOffset: 0,
                    zIndex: 0,
                    cssId: '',
                    cssClass: '',
                    overflow: 'visible',
                    conditionalDisplay: { enabled: false, rules: [] },
                    motionEffects: {
                        scroll:   { enabled: false, direction: 'vertical', speed: 4, viewportStart: 0, viewportEnd: 100 },
                        mouse:    { enabled: false, effect: 'tilt', speed: 1 },
                        sticky:   'none',
                        entrance: { animation: 'none', duration: 1000, delay: 0 }
                    },
                    blockReveal: { enabled: false, type: 'reveal-left', color: '#1967d2' },
                    particles:   { enabled: false, density: 80, color: '#1967d2', speed: 1, opacity: 1, sizeMin: 2, sizeMax: 5, shape: 'circle' },
                    transform: {
                        rotate: 0, rotateX: 0, rotateY: 0,
                        skewX: 0, skewY: 0,
                        scaleX: 1, scaleY: 1,
                        flipH: false, flipV: false,
                        offsetX: 0, offsetY: 0
                    },
                    transformHover: {
                        rotate: 0, rotateX: 0, rotateY: 0,
                        skewX: 0, skewY: 0,
                        scaleX: 1, scaleY: 1,
                        flipH: false, flipV: false,
                        offsetX: 0, offsetY: 0,
                        transitionDuration: 300
                    },
                    responsive: { hideDesktop: false, hideTablet: false, hideMobile: false },
                    hideDesktop: false,
                    hideTablet: false,
                    hideMobile: false,
                    customAttributes: [],
                    customCss: ''
                },
                children: []
            };
        },

        defaultGrid() {
            const base = this.defaultContainer();
            base.layout.containerType = 'grid';
            base.layout.gridOverviewToggle = true;
            base.layout.gridCols = 3;
            base.layout.gridRowsCount = 2;
            base.layout.gridRowGap = '';
            base.layout.gridColGap = '';
            base.layout.gridAutoFlow = 'row';
            base.layout.gridJustifyItems = 'stretch';
            base.layout.gridAlignItems = 'stretch';
            return base;
        },

        // ── SELECTION ─────────────────────────────────────────
        selectContainer(id) {
            this.selected = this.findContainer(id);
            this.activeTab = 'layout';
            if (this.selected && this.selected.type === 'widget') {
                this.backfillWidgetFields(this.selected);
            }
            // خودکار تب ویرایش را باز کن وقتی المانی انتخاب می‌شه
            if (this.selected && typeof window.pbOpenEditTab === 'function') {
                window.pbOpenEditTab();
            }
        },

        // Style-tab bindings for newer widget fields (heading's Typography/
        // Text Shadow/Blend Mode, added well after `heading` itself existed)
        // read `.value`/`.unit` straight off getResponsiveField(...)'s return
        // — for a widget saved before those fields existed, that return is
        // `undefined`, and `.unit` on `undefined` throws. Alpine swallows the
        // throw (console-only), so the bound :max/:step/:value/@input/@change
        // attributes on the field just never apply — from the user's side the
        // slider/select looks inert ("غیرفعال"), not obviously broken. Backfill
        // on selection so every heading, old or new, always has these keys
        // before its Style tab renders. ??= is a no-op for widgets that
        // already have the field (new ones from defaultWidget()).
        backfillWidgetFields(widget) {
            if (widget.widget !== 'heading') return;
            const c = widget.content;
            if (typeof c.fontSize !== 'object' || c.fontSize === null) {
                c.fontSize = { value: (typeof c.fontSize === 'number' ? c.fontSize : 32), unit: 'px' };
            }
            if (typeof c.lineHeight !== 'object' || c.lineHeight === null) {
                c.lineHeight = { value: (typeof c.lineHeight === 'number' ? c.lineHeight : ''), unit: 'px' };
            }
            if (typeof c.letterSpacing !== 'object' || c.letterSpacing === null) c.letterSpacing = { value: '', unit: 'px' };
            if (typeof c.wordSpacing !== 'object' || c.wordSpacing === null) c.wordSpacing = { value: '', unit: 'px' };
            c.fontFamily ??= '';
            c.textTransform ??= '';
            c.fontStyle ??= '';
            c.textDecoration ??= '';
            c.blendMode ??= '';
            c.textShadow ??= { enabled: false, color: 'rgba(0,0,0,0.3)', blur: 0, offsetX: 0, offsetY: 0 };

            // Border+Shadow (Advanced tab, item 3) reuses the container Style
            // tab's own selected.style.border/.borderHover/.shadow/.shadowHover
            // bindings verbatim — border/shadow existed on widgets before, but
            // borderHover/shadowHover and the width/radius .linked flags didn't,
            // so any heading saved before this backfill would throw the exact
            // same undefined-property error as the Typography fields did.
            const s = widget.style;
            s.border ??= { type:'none', width:{top:0,right:0,bottom:0,left:0,linked:true}, color:'#e5e7eb', radius:{tl:'',tr:'',br:'',bl:'',unit:'px',linked:true} };
            s.border.width.linked ??= true;
            s.border.radius.linked ??= true;
            s.borderHover ??= { type:'none', width:{top:0,right:0,bottom:0,left:0,linked:true}, color:'#e5e7eb', radius:{tl:'',tr:'',br:'',bl:'',unit:'px',linked:true}, transitionDuration:300 };
            s.shadow ??= { enabled:false, x:0, y:4, blur:16, spread:0, color:'rgba(0,0,0,0.1)', inset:false };
            s.shadow.inset ??= false;
            s.shadowHover ??= { enabled:false, x:0, y:4, blur:16, spread:0, color:'rgba(0,0,0,0.1)', inset:false };
        },

        // ── SETTINGS HANDLE (Phase 2.2/2.3) ────────────────────
        // The type name shown inside the handle chip (nested containers
        // only) and used to build its "ویرایش {type}" tooltip/aria-label.
        // `depth` is passed in from the Blade recursion since it isn't part
        // of the node's own data.
        handleLabel(node, depth) {
            if (node.layout && node.layout.gridCols != null) return 'شبکه‌ای';
            return depth === 0 ? 'کانتینر' : 'ستون';
        },

        // Clicking the handle chip both selects the node AND switches the
        // left panel to its settings ("ویرایش") tab — item 3's "selects the
        // element and opens its settings panel". Plain clicks elsewhere on
        // the wrapper only select (existing behavior, unchanged).
        openHandleSettings(id) {
            this.selectContainer(id);
            if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab();
        },

        // Guards the global Ctrl+C/V/D/Shift+V shortcuts (Phase 3.8) from
        // hijacking normal text copy/paste while the user is typing in any
        // sidebar input/textarea/select or a contenteditable field.
        isTypingContext() {
            const el = document.activeElement;
            if (!el) return false;
            const tag = el.tagName;
            return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || el.isContentEditable;
        },

        // Phase 5.1: shrinks + centers the editor canvas to simulate the
        // active device's viewport width. Desktop gets no constraint at all
        // (full width) — only tablet/mobile apply a max-width.
        canvasWrapStyle() {
            if (this.activeBreakpoint === 'tablet') return `max-width:${this.CANVAS_BREAKPOINTS.tablet}px;margin-left:auto;margin-right:auto;`;
            if (this.activeBreakpoint === 'mobile') return `max-width:${this.CANVAS_BREAKPOINTS.mobile}px;margin-left:auto;margin-right:auto;`;
            return '';
        },

        findContainer(id, list = null) {
            const containers = list || this.config.containers;
            for (const c of containers) {
                if (c.id === id) return c;
                if (c.children) {
                    const found = this.findContainer(id, c.children);
                    if (found) return found;
                }
            }
            return null;
        },

        // ── LAYOUT HELPERS ───────────────────────────────────
        childrenAreaStyle(container) {
            let base = '';
            if ((container.style.overlay && container.style.overlay.enabled) || container.style.background.type === 'video' || (container.style.shapeDividers && ((container.style.shapeDividers.top && container.style.shapeDividers.top.type !== 'none') || (container.style.shapeDividers.bottom && container.style.shapeDividers.bottom.type !== 'none')))) {
                base = 'position:relative;z-index:2;';
            }
            const l = container.layout;
            if (l.containerType === 'grid') {
                const cols = l.gridCols || 3;
                const rows = l.gridRowsCount || 2;
                const rg = l.gridRowGap || '0px';
                const cg = l.gridColGap || '0px';
                // Grid-preset uneven splits (Popup 2B, e.g. '1fr 2fr') store
                // their literal template on gridColTemplate; every other grid
                // container (old per-node picker, hand-edited gridCols) keeps
                // the equal-width repeat() it always emitted.
                const colTemplate = l.gridColTemplate || ('repeat(' + cols + ',1fr)');
                let gridCss = 'grid-template-columns:' + colTemplate + ';grid-template-rows:repeat(' + rows + ',1fr);gap:' + rg + ' ' + cg + ';';
                if (l.gridAutoFlow) gridCss += 'grid-auto-flow:' + l.gridAutoFlow + ';';
                if (l.gridJustifyItems) gridCss += 'justify-items:' + l.gridJustifyItems + ';';
                if (l.gridAlignItems) gridCss += 'align-items:' + l.gridAlignItems + ';';
                return base + gridCss;
            }
            // Breakpoint-aware flex layout (Elementor-parity)
            const bp = this.activeBreakpoint;
            const dir = this.resolveResponsive(container, 'layout.direction', bp) || 'row';
            const jus = this.resolveResponsive(container, 'layout.justify', bp) || 'flex-start';
            const ali = this.resolveResponsive(container, 'layout.align', bp) || 'stretch';
            const wrapRaw = this.resolveResponsive(container, 'layout.wrap', bp);
            // Real Elementor's default flex-wrap for a Container is No Wrap
            // (siblings shrink to fit one row instead of overflowing to a
            // new line) — confirmed via Elementor's own documentation.
            // ArtMentor previously defaulted to wrap here, which is why a
            // 4-column 25% row would push its 4th column to a new line the
            // moment any sibling grew past its share instead of everyone
            // shrinking together to stay on one row.
            const wrap = (wrapRaw !== null && wrapRaw !== undefined) ? wrapRaw : false;
            const gapObj = this.resolveResponsive(container, 'layout.gap', bp) || l.gap || { row: 0, col: 0, unit: 'px' };
            const gUnit = (gapObj && gapObj.unit) || 'px';
            base += 'flex-direction:' + dir + ';';
            base += 'justify-content:' + jus + ';';
            base += 'align-items:' + ali + ';';
            base += 'flex-wrap:' + (wrap ? 'wrap' : 'nowrap') + ';';
            base += 'gap:' + (gapObj ? gapObj.row : 0) + gUnit + ' ' + (gapObj ? gapObj.col : 0) + gUnit + ';';
            const ac = this.resolveResponsive(container, 'layout.alignContent', bp) || 'normal';
            if (ac && ac !== 'normal') base += 'align-content:' + ac + ';';
            if (container.layout.stretchRows && container.layout.contentWidth === 'boxed') {
                const maxW = container.layout.boxedMaxWidth || 1140;
                base += 'max-width:' + maxW + 'px;margin-left:auto;margin-right:auto;';
            }
            return base;
        },

        containerWrapperStyle(container, parent, hasTrailingHandle = false, depth = 0) {
            const bp = this.activeBreakpoint;
            const l = container.layout;
            const bpWidth = (bp !== 'desktop' && l['width_' + bp]) ? l['width_' + bp] : l.width;
            const val = (bpWidth && bpWidth.value != null) ? bpWidth.value : 100;
            const unit = (bpWidth && bpWidth.unit) || '%';
            // layout.flexGrow (Phase 1.3/3.6): opt-in, set only on children
            // built by the new preset system (buildPresetContainer()). Every
            // other container keeps the exact same 'width:...' output as
            // before — this only changes the CSS property name (and adds
            // flex-grow/shrink) for nodes that explicitly ask for it, so
            // deleting a sibling later lets flex-grow:1 redistribute the
            // freed space instead of leaving a gap.
            const sizeProp = l.flexGrow ? 'flex-basis' : 'width';
            const extra = l.flexGrow ? 'flex-grow:1;flex-shrink:1;' : '';
            if (l.flexGrow && parent && parent.layout && (parent.layout.direction === 'row' || parent.layout.direction === 'row-reverse') && parent.layout.containerType !== 'grid') {
                const siblings = (parent.children || []).filter(c => c.type !== 'widget');
                const allGrow = siblings.every(c => c.layout && c.layout.flexGrow);
                if (allGrow) {
                    const allEqual = siblings.every(c => {
                        const w = c.layout.width;
                        const firstW = siblings[0].layout.width;
                        return w && firstW && w.value === firstW.value && w.unit === firstW.unit;
                    });
                    if (allEqual) {
                        return 'flex-grow:1;flex-shrink:1;flex-basis:' + (hasTrailingHandle ? 8 : 0) + 'px;min-width:0;';
                    }
                }
            }
            if (parent && parent.layout && parent.layout.direction === 'row' && unit === '%') {
                const cols = (parent.children || []).filter(c => c.type !== 'widget');
                const N = cols.length;
                const handleCount = Math.max(0, N - 1);
                if (handleCount > 0) {
                    const pGap = parent.layout.gap;
                    const gapCol = pGap ? pGap.col : 0;
                    const gapUnit = (pGap && pGap.unit) || 'px';
                    // Resize-handles now render nested inside the wrapper of the
                    // column immediately before them (childWrapperStyle) instead
                    // of as an independent flex sibling, so .pb-children-area only
                    // has (N-1) real gaps between the N column wrappers, not
                    // (2N-2) as when each handle sat between two gaps of its own.
                    const gapPx = gapUnit === 'px' ? (N - 1) * gapCol : 0;
                    const deduction = (handleCount * 8 + gapPx) / N;
                    // A column hosting its own trailing handle needs its wrapper
                    // 8px wider than its visual content width, so the handle can
                    // sit inside without shrinking the column itself — the inner
                    // container fills 100% of the wrapper and the nested handle's
                    // fixed 8px comes out of the inner container via ordinary
                    // flexbox shrink (default flex-shrink:1 on the inner div vs.
                    // flex-shrink:0 on .pb-resize-handle).
                    const compensation = hasTrailingHandle ? 8 : 0;
                    return extra + sizeProp + ':calc(' + val + '% - ' + (deduction - compensation).toFixed(1) + 'px)';
                }
                return extra + sizeProp + ':' + val + '%';
            }
            return sizeProp + ':' + val + unit;
        },

        // ── PER-CHILD WRAPPER (x-for item root in container-node.blade.php) ──
        // SortableJS calls getBoundingClientRect() directly on the DIRECT DOM
        // child of .pb-children-area to compute drag geometry (ghost placement,
        // swap threshold, drop index) — it has no notion of display:contents.
        // A display:contents element always reports an all-zero rect, so any
        // container nested one level or more inside another container (i.e.
        // any real page layout, not just the bare canvas) had broken drag
        // reordering. Widgets never hit this — their wrapper was already a
        // normal block box. This gives every wrapper a genuine box: containers
        // get the same width/flex-basis math containerWrapperStyle always
        // computed, just applied here instead of on the inner
        // .pb-container-wrapper (which now fills 100% of this wrapper — see
        // the depth-gated :style in container-node.blade.php).
        childWrapperStyle(parent, child, idx) {
            if (child.type === 'widget') {
                return 'width:100%;display:block';
            }
            // Must mirror the resize-handle <template x-if> condition in
            // container-node.blade.php EXACTLY (same array index, same
            // "immediate next sibling" check) — this decides whether a
            // handle actually gets nested inside this wrapper, and the
            // width compensation in containerWrapperStyle only makes sense
            // if it agrees with that render condition.
            const next = parent.children[idx + 1];
            const hasTrailingHandle = parent.layout.direction === 'row' && idx < parent.children.length - 1 && !!next && next.type !== 'widget';
            return 'display:flex;align-items:stretch;min-width:0;' + this.containerWrapperStyle(child, parent, hasTrailingHandle, 1);
        },

        gridEmptyCells(container) {
            if (container.layout.containerType !== 'grid') return [];
            const l = container.layout;
            const totalCells = (l.gridCols || 3) * (l.gridRowsCount || 2);
            const filled = container.children.length;
            const empty = Math.max(0, totalCells - filled);
            return Array.from({ length: empty }, (_, i) => i);
        },

        // ── STYLE GENERATION ──────────────────────────────────
        generateContainerStyle(container, breakpoint = 'desktop', state = 'normal', depth = 0) {
            const l = container.layout;
            const s = container.style;
            const adv = container.advanced;
            const bg = state === 'hover' ? (s.backgroundHover || {}) : (s.background || {});

            let styles = {};

            // Layout props (flex/grid) are on .pb-children-area via childrenAreaStyle(), not here
            styles.display = 'block';

            // Width — always 100% here; actual width is on .pb-container-wrapper
            styles.width = '100%';

            // Height type / MinHeight — resolve via breakpoint
            const heightType = l.heightType || 'default';
            if (heightType === 'fit-to-screen') {
                styles.minHeight = '100vh';
            } else {
                const bpMinH = (breakpoint !== 'desktop' && l['minHeight_' + breakpoint]) ? l['minHeight_' + breakpoint] : l.minHeight;
                if (bpMinH && bpMinH.value > 0) {
                    styles.minHeight = bpMinH.value + (bpMinH.unit || 'px');
                }
            }

            // Background — bgType falls back to 'classic' when null/undefined,
            // mirroring pbContainerStyle()'s $bg['type'] ?? 'classic' in PHP.
            // Without this, a container whose background.type had been
            // normalized to null (see _normalizeContainerDefaults()) failed
            // every one of these strict === checks and silently rendered no
            // background at all in the canvas — even though bg.color was
            // still there and the published PHP output rendered it fine
            // (PHP's ?? already tolerated null; this JS check never did).
            const bgType = bg.type ?? 'classic';
            if ((bgType === 'classic' || bgType === 'color') && bg.color) {
                styles.backgroundColor = bg.color;
            } else if (bgType === 'image' && bg.image && bg.image.src) {
                styles.backgroundImage = `url('${bg.image.src}')`;
                styles.backgroundPosition = bg.image.position || 'center center';
                styles.backgroundSize = bg.image.size || 'cover';
                styles.backgroundRepeat = bg.image.repeat || 'no-repeat';
                styles.backgroundAttachment = bg.image.attachment || 'scroll';
            } else if (bgType === 'gradient') {
                const g = bg.gradient || {};
                const stops = (g.stops || []).map(st => `${st.color} ${st.position}%`).join(', ');
                if (g.type === 'linear') {
                    styles.backgroundImage = `linear-gradient(${g.angle || 135}deg, ${stops})`;
                } else {
                    styles.backgroundImage = `radial-gradient(circle, ${stops})`;
                }
            } else if (bgType === 'video') {
                styles.position = 'relative';
                styles.overflow = 'hidden';
            }

            // Global colors — containerBg as fallback when no explicit bg color
            const gc = s.globalColors;
            if (gc && gc.containerBg && (bgType === 'classic' || bgType === 'color') && !bg.color) {
                styles.backgroundColor = gc.containerBg;
            }

            // Border (state-aware)
            const b = state === 'hover' ? (s.borderHover || {}) : (s.border || {});
            if (b && b.type && b.type !== 'none') {
                styles.borderStyle = b.type;
                styles.borderColor = b.color || '#e5e7eb';
                styles.borderTopWidth = b.width.top + 'px';
                styles.borderRightWidth = b.width.right + 'px';
                styles.borderBottomWidth = b.width.bottom + 'px';
                styles.borderLeftWidth = b.width.left + 'px';
            }
            if (b && b.radius) {
                const u = b.radius.unit || 'px', r = b.radius;
                if (r.tl !== '' && r.tl != null) styles.borderTopLeftRadius = r.tl + u;
                if (r.tr !== '' && r.tr != null) styles.borderTopRightRadius = r.tr + u;
                if (r.br !== '' && r.br != null) styles.borderBottomRightRadius = r.br + u;
                if (r.bl !== '' && r.bl != null) styles.borderBottomLeftRadius = r.bl + u;
            }

            // Shadow (state-aware)
            const sh = state === 'hover' ? (s.shadowHover || {}) : (s.shadow || {});
            if (sh && sh.enabled) {
                styles.boxShadow = `${sh.inset ? 'inset ' : ''}${sh.x}px ${sh.y}px ${sh.blur}px ${sh.spread}px ${sh.color}`;
            }

            // Spacing — breakpoint-aware. Phase 4.1: padding/margin sides
            // default to '' (never a real number), so this can't emit a
            // single `margin:`/`padding:` shorthand — one empty side would
            // make the ENTIRE shorthand value invalid CSS (e.g.
            // "10px px px px"), silently dropping even the sides the user
            // DID set. Longhand per-side properties, only for sides that
            // actually have a value, is what makes "empty by default" work
            // correctly rather than by the accident of shorthand parsing.
            const m = this.resolveResponsive(container, 'advanced.margin', breakpoint);
            if (m) {
                if (m.top !== '' && m.top != null) styles.marginTop = m.top + m.unit;
                if (m.right !== '' && m.right != null) styles.marginRight = m.right + m.unit;
                if (m.bottom !== '' && m.bottom != null) styles.marginBottom = m.bottom + m.unit;
                if (m.left !== '' && m.left != null) styles.marginLeft = m.left + m.unit;
            }
            const p = this.resolveResponsive(container, 'advanced.padding', breakpoint);
            if (p) {
                if (p.top !== '' && p.top != null) styles.paddingTop = p.top + p.unit;
                if (p.right !== '' && p.right != null) styles.paddingRight = p.right + p.unit;
                if (p.bottom !== '' && p.bottom != null) styles.paddingBottom = p.bottom + p.unit;
                if (p.left !== '' && p.left != null) styles.paddingLeft = p.left + p.unit;
            }

            // Content width boxed / stretch row — MUST come after the margin
            // block above, not before: styles is a plain object, so setting
            // marginLeft/marginRight here and then again in the margin block
            // just means whichever runs LAST wins the object property. This
            // used to run first, so a container with any real (even zero)
            // advanced.margin-left/-right value silently overwrote just one
            // side of the boxed centering (e.g. marginLeft:'auto' replaced by
            // marginLeft:'0px' while marginRight stayed 'auto') — the box
            // never actually centered, and all the leftover space piled up
            // on whichever side kept 'auto', making the canvas preview look
            // left-anchored with empty space on the right instead of
            // centered. Mirrors the equivalent reorder in pbContainerStyle()
            // (PHP) — same bug, same fix, two separate implementations.
            if (l.contentWidth === 'boxed' && !l.stretchRows) {
                styles.maxWidth = (l.boxedMaxWidth || 1140) + 'px';
                styles.marginLeft = 'auto';
                styles.marginRight = 'auto';
            }

            if (l.stretchRows && depth === 0) {
                styles.maxWidth = 'none';
            }

            // Advanced — align-self, order, flex-size
            if (adv.alignSelf && adv.alignSelf !== 'auto') styles.alignSelf = adv.alignSelf;
            if (adv.order !== 0 && adv.order !== '' && adv.order != null) styles.order = adv.order;
            if (adv.flexSize === 'grow')        styles.flex = '1 1 auto';
            else if (adv.flexSize === 'shrink') styles.flex = '0 1 auto';
            else if (adv.flexSize === 'none')   styles.flex = '0 0 auto';
            else if (adv.flexSize === 'custom' && adv.flexCustom) styles.flex = `${adv.flexCustom.grow} ${adv.flexCustom.shrink} ${adv.flexCustom.basis}`;

            // Position
            if (adv.position !== 'default') {
                styles.position = adv.position;
                if (adv.position === 'sticky') styles.top = (adv.stickyOffset || 0) + 'px';
            }

            // Z-index
            if (adv.zIndex !== 0) styles.zIndex = adv.zIndex;

            // Overflow
            if (adv.overflow === 'hidden') styles.overflow = 'hidden';

            // Transform
            const t = adv.transform;
            if (t) {
                let transforms = [];
                if (t.rotate) transforms.push(`rotate(${t.rotate}deg)`);
                if (t.rotateX) transforms.push(`rotateX(${t.rotateX}deg)`);
                if (t.rotateY) transforms.push(`rotateY(${t.rotateY}deg)`);
                if (t.skewX) transforms.push(`skewX(${t.skewX}deg)`);
                if (t.skewY) transforms.push(`skewY(${t.skewY}deg)`);
                if (t.scaleX !== 1 || t.scaleY !== 1) transforms.push(`scale(${t.scaleX}, ${t.scaleY})`);
                if (t.offsetX || t.offsetY) transforms.push(`translate(${t.offsetX}px, ${t.offsetY}px)`);
                if (t.flipH) transforms.push('scaleX(-1)');
                if (t.flipV) transforms.push('scaleY(-1)');
                if (transforms.length) {
                    styles.transform = transforms.join(' ');
                    if (transforms.some(x => x.startsWith('rotateX') || x.startsWith('rotateY'))) {
                        styles.transformStyle = 'preserve-3d';
                    }
                }
            }

            return Object.entries(styles).map(([k, v]) => {
                const cssKey = k.replace(/([A-Z])/g, m => '-' + m.toLowerCase());
                return cssKey + ':' + v;
            }).join(';');
        },

        // ── RESPONSIVE HELPERS (Part A — file 01) ─────────────
        getResponsiveField(container, path) {
            const parts = path.split('.');
            const fieldName = parts[parts.length - 1];
            let parent = container;
            for (let i = 0; i < parts.length - 1; i++) { parent = parent[parts[i]]; }
            if (this.activeBreakpoint === 'desktop') return parent[fieldName];
            const bpKey = fieldName + '_' + this.activeBreakpoint;
            const bpVal = parent[bpKey];
            return (bpVal !== null && bpVal !== undefined) ? bpVal : parent[fieldName];
        },

        setResponsiveField(container, path, value) {
            const parts = path.split('.');
            const fieldName = parts[parts.length - 1];
            let parent = container;
            for (let i = 0; i < parts.length - 1; i++) { parent = parent[parts[i]]; }
            if (this.activeBreakpoint === 'desktop') {
                parent[fieldName] = value;
            } else {
                parent[fieldName + '_' + this.activeBreakpoint] = value;
            }
        },

        // Order field (Advanced tab): «سفارشی» یعنی مقداری غیر از خالی/۰/آغاز/پایان.
        // 0 هم مثل خالی حساب می‌شه چون از نظر CSS با حالت پیش‌فرض (تنظیم‌نشده)
        // هیچ فرقی نداره — این باعث می‌شه کانتینرهای قدیمی که از قبل تغییر این
        // بخش، مقدار order=0 توی دیتاشون ذخیره شده بود (پیش‌فرض قبلی)، هم درست
        // «هیچ‌کدوم فعال نیست» نشون بدن، نه «سفارشی» اشتباهی.
        isCustomOrder(container) {
            const v = this.getResponsiveField(container, 'advanced.order');
            return v !== '' && v !== null && v !== undefined && v !== 0 && v !== -9999 && v !== 9999;
        },

        // ── RESPONSIVE RESOLVE (Part B — file 04) ─────────────
        resolveResponsive(container, path, breakpoint) {
            const parts = path.split('.');
            const fieldName = parts[parts.length - 1];
            let parent = container;
            for (let i = 0; i < parts.length - 1; i++) { parent = parent[parts[i]]; }
            if (breakpoint === 'desktop') return parent[fieldName];
            const bpVal = parent[fieldName + '_' + breakpoint];
            return (bpVal !== null && bpVal !== undefined) ? bpVal : parent[fieldName];
        },

        // ── SPACING LINKED HELPER (Part A — file 04) ──────────
        updateSpacingField(container, path, side, value) {
            const cur = this.getResponsiveField(container, path);
            const upd = cur.linked
                ? { ...cur, top: value, right: value, bottom: value, left: value }
                : { ...cur, [side]: value };
            this.setResponsiveField(container, path, upd);
        },

        // Phase 4.2 link/unlink toggle icon + tooltip text, shared by every
        // 4-side dimensions control (padding, margin, border-width,
        // border-radius).
        linkTooltip(isLinked) {
            return isLinked ? 'اتصال مقادیر' : 'جدا کردن مقادیر';
        },

        // Phase 4.1: the numbers padding/margin used to be hardcoded WITH
        // (40/20 padding, 0 margin) now live here only, surfaced purely as
        // input placeholders — never written into a container's actual
        // data until the user types something themselves.
        DIMENSION_PLACEHOLDERS: {
            padding: { top: 40, right: 20, bottom: 40, left: 20 },
            margin: { top: 0, right: 0, bottom: 0, left: 0 },
        },
        dimPlaceholder(group, side) {
            const g = this.DIMENSION_PLACEHOLDERS[group];
            return (g && g[side] != null) ? g[side] : 0;
        },
        // نمایش-محور (نه رفتار-محور): مقادیر واقعیِ ذخیره‌شده که برابر با پیش‌فرض
        // تاریخیِ همان نوع/گروه هستند (یعنی هرگز عمداً توسط کاربر تایپ نشده‌اند) را
        // در باکس عدد خالی نشان می‌ده — دقیقاً مثل حالت isCustomOrder برای «ترتیب».
        // این تابع فقط روی binding مقدار نمایشیِ input اثر می‌ذاره، نه روی داده‌ی
        // ذخیره‌شده یا خروجی رندر (که همچنان مستقیماً از getResponsiveField می‌خونه).
        dimDisplayValue(selected, group, side) {
            const path = (selected.type === 'widget' ? 'style.' : 'advanced.') + group;
            const v = this.getResponsiveField(selected, path)[side];
            if (v === '' || v == null) return '';
            // صفر همیشه معادل «تنظیم‌نشده» است (چه padding چه margin) — چون از نظر
            // بصری margin/padding:0 دقیقاً همون چیزیه که وقتی اصلاً ست نشده رندر
            // می‌شه؛ این جدا از چک زیر (پیش‌فرض تاریخیِ غیرصفر مثل ۴۰/۲۰/۸) هست تا
            // هر دو دسته‌ی دیتای قدیمی (چه صفر، چه پیش‌فرض تاریخیِ غیرصفر) پوشش داده بشن
            if (Number(v) === 0) return '';
            const legacy = selected.type === 'widget'
                ? (group === 'padding' ? 8 : 0)
                : this.dimPlaceholder(group, side);
            return (Number(v) === Number(legacy)) ? '' : v;
        },

        // ── CONDITIONAL DISPLAY HELPERS (Part A — file 04) ────
        conditionalRulesText(container) {
            try { return JSON.stringify(container.advanced.conditionalDisplay.rules, null, 2); }
            catch (e) { return '[]'; }
        },

        setConditionalRulesText(container, value) {
            try {
                container.advanced.conditionalDisplay.rules = JSON.parse(value);
                this.conditionalRulesError = '';
            } catch (e) {
                this.conditionalRulesError = 'خطا در تجزیه JSON: ' + e.message;
            }
        },

        // ── RECURSIVE CANVAS RENDERER (Part D — file 01) ──────
        renderWidgetHTML(widget) {
            const c = widget.content || {};
            if (widget.widget === 'heading') {
                // fontSize/lineHeight/letterSpacing/wordSpacing are {value,unit}
                // objects; readSizeField() also accepts a lone number for
                // fontSize (legacy pre-{value,unit} data) so old saved pages
                // keep rendering unchanged.
                const readSizeField = (path, fallbackUnit) => {
                    const raw = this.getResponsiveField(widget, path);
                    if (raw && typeof raw === 'object') {
                        return (raw.value === '' || raw.value == null) ? null : `${raw.value}${raw.unit || fallbackUnit}`;
                    }
                    return (typeof raw === 'number') ? `${raw}${fallbackUnit}` : null;
                };
                const fontSizeCss    = readSizeField('content.fontSize', 'px') || '32px';
                const lineHeightCss  = readSizeField('content.lineHeight', 'px');
                const letterSpacingCss = readSizeField('content.letterSpacing', 'px');
                const wordSpacingCss   = readSizeField('content.wordSpacing', 'px');
                const fontWeight     = c.fontWeight || 700;
                const textTransform  = c.textTransform;
                const fontStyle      = c.fontStyle;
                const textDecoration = c.textDecoration;
                const blendMode      = this.getResponsiveField(widget, 'content.blendMode');
                const color          = this.getResponsiveField(widget, 'content.color');
                const ts = c.textShadow;
                let style = `font-size:${fontSizeCss};font-weight:${fontWeight};text-align:${c.align||'right'};padding:8px`;
                if (color) style += `;color:${color}`;
                if (c.fontFamily) style += `;font-family:'${c.fontFamily}',Vazirmatn,sans-serif`;
                if (textTransform) style += `;text-transform:${textTransform}`;
                if (fontStyle) style += `;font-style:${fontStyle}`;
                if (textDecoration) style += `;text-decoration:${textDecoration}`;
                if (lineHeightCss) style += `;line-height:${lineHeightCss}`;
                if (letterSpacingCss) style += `;letter-spacing:${letterSpacingCss}`;
                if (wordSpacingCss) style += `;word-spacing:${wordSpacingCss}`;
                if (blendMode) style += `;mix-blend-mode:${blendMode}`;
                if (ts && ts.enabled) style += `;text-shadow:${ts.offsetX||0}px ${ts.offsetY||0}px ${ts.blur||0}px ${ts.color||'rgba(0,0,0,0.3)'}`;
                return `<div style="${style}">${c.text || 'عنوان'}</div>`;
            }
            if (widget.widget === 'text') {
                return `<div style="font-size:${c.fontSize||16}px;line-height:${c.lineHeight||1.8};color:${c.color||'#374151'};text-align:${c.align||'right'};padding:8px;white-space:pre-wrap">${c.text || 'متن'}</div>`;
            }
            if (widget.widget === 'html') {
                return `<div style="padding:8px">${c.html || ''}</div>`;
            }
            if (widget.widget === 'richtext') {
                const preview = c.html || '';
                if (preview) {
                    return `<div style="padding:8px;direction:rtl;font-family:Vazirmatn,sans-serif;font-size:14px;line-height:1.8">${preview}</div>`;
                }
                return `<div style="padding:12px;text-align:center;background:#f8fafc;border:2px dashed #e2e8f0;border-radius:6px"><i class="fa-solid fa-pen-to-square" style="font-size:20px;color:#94a3b8;display:block;margin-bottom:6px"></i><span style="font-size:12px;color:#94a3b8">ویرایشگر متن پیشرفته</span></div>`;
            }
            if (widget.widget === 'button') {
                return `<div style="text-align:${c.align||'center'};padding:8px"><span style="display:inline-block;background:${c.bgColor||'#1967d2'};color:${c.textColor||'#fff'};padding:${c.paddingY||12}px ${c.paddingX||24}px;border-radius:${c.borderRadius||8}px;font-size:${c.fontSize||14}px;font-weight:600">${c.text || 'دکمه'}</span></div>`;
            }
            if (widget.widget === 'icon') {
                return `<div style="text-align:${c.align||'center'};padding:12px"><i class="${c.icon||'fa-solid fa-star'}" style="font-size:${c.size||48}px;color:${c.color||'#1967d2'}"></i></div>`;
            }
            if (widget.widget === 'alert') {
                const alertColors = {info:{bg:'#eff6ff',border:'#3b82f6',text:'#1d4ed8',icon:'fa-solid fa-circle-info'}, success:{bg:'#f0fdf4',border:'#22c55e',text:'#15803d',icon:'fa-solid fa-circle-check'}, warning:{bg:'#fffbeb',border:'#f59e0b',text:'#b45309',icon:'fa-solid fa-triangle-exclamation'}, danger:{bg:'#fef2f2',border:'#ef4444',text:'#b91c1c',icon:'fa-solid fa-circle-xmark'}};
                const t = alertColors[c.type||'info'];
                return `<div style="background:${t.bg};border-right:4px solid ${t.border};border-radius:6px;padding:12px 16px;display:flex;gap:10px;align-items:flex-start"><i class="${t.icon}" style="color:${t.border};font-size:16px;margin-top:2px"></i><div><div style="font-weight:700;color:${t.text};font-size:14px">${c.title||'توجه'}</div><div style="color:${t.text};font-size:13px;margin-top:4px;opacity:.85">${c.text||''}</div></div></div>`;
            }
            if (widget.widget === 'star-rating') {
                const stars = Array.from({length:c.maxStars||5},(_,i)=>`<i class="${i < (c.rating||4) ? 'fa-solid' : 'fa-regular'} fa-star" style="color:${i < (c.rating||4) ? (c.color||'#f59e0b') : '#d1d5db'};font-size:${c.size||24}px"></i>`).join('');
                return `<div style="text-align:${c.align||'right'};padding:8px;display:flex;align-items:center;gap:8px;justify-content:${c.align==='left'?'flex-start':c.align==='right'?'flex-end':'center'}">${c.labelPos==='left'&&c.label?`<span style="font-size:13px">${c.label}</span>`:''}${stars}${c.labelPos!=='left'&&c.label?`<span style="font-size:13px">${c.label}</span>`:''}</div>`;
            }
            if (widget.widget === 'counter') {
                return `<div style="text-align:${c.align||'center'};padding:12px"><div style="font-size:${c.fontSize||48}px;font-weight:700;color:${c.color||'#1967d2'}">${c.prefix||''}${c.number||0}${c.suffix||''}</div>${c.title?`<div style="font-size:${c.titleFontSize||16}px;color:${c.titleColor||'#374151'};margin-top:6px">${c.title}</div>`:''}</div>`;
            }
            if (widget.widget === 'audio') {
                return `<div style="padding:8px;background:#f8fafc;border-radius:8px;border:1px dashed #e2e8f0;display:flex;align-items:center;gap:10px"><i class="fa-solid fa-music" style="font-size:24px;color:#1967d2"></i><span style="font-size:12px;color:#6b7280">${c.src ? 'فایل صوتی' : 'آدرس صدا وارد نشده'}</span></div>`;
            }
            if (widget.widget === 'menu-anchor') {
                return `<div style="padding:4px 8px;background:#fef3c7;border-radius:4px;border:1px dashed #f59e0b;font-size:11px;color:#92400e;display:inline-flex;align-items:center;gap:6px"><i class="fa-solid fa-anchor"></i> لنگر: ${c.anchorId||'(تنظیم نشده)'}</div>`;
            }
            if (widget.widget === 'image-box') {
                return `<div style="text-align:${c.align||'center'};padding:8px">${c.src?`<img src="${c.src}" style="max-width:${c.imgWidth||'100%'};border-radius:6px;margin-bottom:10px">`:'<div style="background:#f1f5f9;border:2px dashed #e2e8f0;border-radius:8px;height:80px;display:flex;align-items:center;justify-content:center;margin-bottom:10px"><i class="fa-regular fa-image" style="font-size:24px;color:#94a3b8"></i></div>'}<div style="font-size:${c.titleSize||20}px;font-weight:700;color:${c.titleColor||'#1e293b'}">${c.title||'عنوان'}</div><div style="font-size:${c.textSize||14}px;color:${c.textColor||'#6b7280'};margin-top:6px">${c.text||''}</div></div>`;
            }
            if (widget.widget === 'icon-box') {
                return `<div style="text-align:${c.align||'center'};padding:12px"><div style="margin-bottom:12px"><i class="${c.icon||'fa-solid fa-rocket'}" style="font-size:${c.iconSize||40}px;color:${c.iconColor||'#1967d2'}${c.iconBg?`;background:${c.iconBg};padding:12px;border-radius:${c.iconBgRadius||50}%`:''};"></i></div><div style="font-size:${c.titleSize||20}px;font-weight:700;color:${c.titleColor||'#1e293b'}">${c.title||'عنوان'}</div><div style="font-size:${c.textSize||14}px;color:${c.textColor||'#6b7280'};margin-top:6px">${c.text||''}</div></div>`;
            }
            if (widget.widget === 'icon-list') {
                const items = (c.items||[]).map(it=>`<div style="display:flex;align-items:center;gap:8px;padding:${c.spacing||10}px 0${c.divider?`;border-bottom:1px solid ${c.dividerColor||'#e5e7eb'}`:''}"><i class="${it.icon||'fa-solid fa-check'}" style="color:${it.color||'#1967d2'};font-size:${c.iconSize||16}px;min-width:${c.iconSize||16}px"></i><span style="font-size:${c.textSize||14}px;color:${c.textColor||'#374151'}">${it.text||''}</span></div>`).join('');
                return `<div style="padding:8px">${items}</div>`;
            }
            if (widget.widget === 'progress-bar') {
                const bars = (c.items||[]).map(it=>`<div style="margin-bottom:12px"><div style="display:flex;justify-content:space-between;margin-bottom:5px"><span style="font-size:${c.labelSize||13}px;color:${c.labelColor||'#374151'};font-weight:600">${it.label||''}</span>${c.showPercent?`<span style="font-size:${c.labelSize||13}px;color:${it.color||'#1967d2'};font-weight:600">${it.value||0}%</span>`:''}</div><div style="background:${c.bgColor||'#e5e7eb'};border-radius:${c.borderRadius||6}px;height:${c.height||12}px;overflow:hidden"><div style="width:${it.value||0}%;height:100%;background:${it.color||'#1967d2'};border-radius:${c.borderRadius||6}px"></div></div></div>`).join('');
                return `<div style="padding:8px">${bars}</div>`;
            }
            if (widget.widget === 'testimonial') {
                const stars = c.showRating ? Array.from({length:5},(_,i)=>`<i class="${i<(c.rating||5)?'fa-solid':'fa-regular'} fa-star" style="color:${i<(c.rating||5)?'#f59e0b':'#d1d5db'};font-size:14px"></i>`).join('') : '';
                return `<div style="background:${c.bgColor||'#f8fafc'};border:1px solid ${c.borderColor||'#e2e8f0'};border-radius:10px;padding:20px;text-align:${c.align||'center'}"><div style="font-size:32px;color:#94a3b8;margin-bottom:8px">"</div><p style="color:${c.textColor||'#374151'};font-size:15px;line-height:1.7;margin:0 0 12px">${c.text||''}</p>${stars?`<div style="margin-bottom:10px">${stars}</div>`:''}<div style="font-weight:700;color:${c.nameColor||'#1e293b'};font-size:14px">${c.name||''}</div><div style="color:${c.roleColor||'#6b7280'};font-size:12px;margin-top:3px">${c.role||''}</div></div>`;
            }
            if (widget.widget === 'social-icons') {
                const iconMap = {instagram:'fa-brands fa-instagram',telegram:'fa-brands fa-telegram',whatsapp:'fa-brands fa-whatsapp',twitter:'fa-brands fa-x-twitter',facebook:'fa-brands fa-facebook-f',linkedin:'fa-brands fa-linkedin-in',youtube:'fa-brands fa-youtube',github:'fa-brands fa-github'};
                const icons = (c.items||[]).map(it=>`<a href="${it.url||'#'}" style="display:inline-flex;align-items:center;justify-content:center;width:${c.size||36}px;height:${c.size||36}px;background:${c.style==='filled'?(it.color||'#1967d2'):'transparent'};border:${c.style==='outline'?`2px solid ${it.color||'#1967d2'}`:'none'};border-radius:${c.borderRadius||8}px;color:${c.style==='filled'?'#fff':(it.color||'#1967d2')};text-decoration:none;transition:opacity .2s" title="${it.platform||''}"><i class="${iconMap[it.platform||'instagram']||'fa-brands fa-instagram'}" style="font-size:${Math.round((c.size||36)*.45)}px"></i></a>`).join('');
                return `<div style="text-align:${c.align||'center'};padding:8px;display:flex;gap:${c.spacing||8}px;flex-wrap:wrap;justify-content:${c.align==='left'?'flex-start':c.align==='right'?'flex-end':'center'}">${icons}</div>`;
            }
            if (widget.widget === 'google-map') {
                return `<div style="background:#e5e7eb;border-radius:8px;height:${c.height||200}px;display:flex;align-items:center;justify-content:center;overflow:hidden"><i class="fa-solid fa-map-location-dot" style="font-size:36px;color:#6b7280;margin-left:10px"></i><span style="color:#6b7280;font-size:14px">${c.address||'نقشه گوگل'}</span></div>`;
            }
            if (widget.widget === 'tabs') {
                const items = c.items||[];
                const tabBtns = items.map((it,i)=>`<div style="padding:8px 16px;cursor:pointer;background:${i===(c.activeTab||0)?(c.activeTabBg||'#1967d2'):(c.tabBg||'#f1f5f9')};color:${i===(c.activeTab||0)?(c.activeTabColor||'#fff'):(c.tabColor||'#374151')};border-radius:6px 6px 0 0;font-size:13px;font-weight:${i===(c.activeTab||0)?'700':'500'};white-space:nowrap">${it.label||`تب ${i+1}`}</div>`).join('');
                const activeItem = items[c.activeTab||0];
                return `<div><div style="display:flex;gap:4px;flex-wrap:wrap">${tabBtns}</div><div style="background:${c.contentBg||'#fff'};border:1px solid ${c.activeTabBg||'#1967d2'};border-radius:0 6px 6px 6px;padding:14px;font-size:14px;color:#374151;min-height:60px">${activeItem?activeItem.content:'محتوا'}</div></div>`;
            }
            if (widget.widget === 'accordion') {
                const items = c.items||[];
                return `<div style="border:1px solid ${c.borderColor||'#e5e7eb'};border-radius:${c.borderRadius||8}px;overflow:hidden">${items.map((it,i)=>`<div style="border-bottom:${i<items.length-1?`1px solid ${c.borderColor||'#e5e7eb'}`:'none'}"><div style="background:${c.headerBg||'#f8fafc'};padding:12px 16px;font-size:14px;font-weight:600;color:${c.headerColor||'#1e293b'};display:flex;justify-content:space-between;align-items:center"><span>${it.title||''}</span><i class="${i===0&&(c.openFirst||true)?c.iconOpen||'fa-solid fa-minus':c.iconClosed||'fa-solid fa-plus'}" style="font-size:12px;color:#6b7280"></i></div>${i===0&&c.openFirst!==false?`<div style="background:${c.contentBg||'#fff'};padding:12px 16px;font-size:13px;color:${c.contentColor||'#374151'}">${it.content||''}</div>`:''}</div>`).join('')}</div>`;
            }
            if (widget.widget === 'countdown') {
                return `<div style="display:flex;gap:${c.gap||12}px;justify-content:center;padding:8px;flex-wrap:wrap">${['روز','ساعت','دقیقه','ثانیه'].map((lbl,i)=>`<div style="background:${c.bgColor||'#1967d2'};color:${c.textColor||'#fff'};border-radius:${c.borderRadius||12}px;padding:12px 16px;text-align:center;min-width:70px"><div style="font-size:${c.digitSize||42}px;font-weight:700;line-height:1">00</div><div style="font-size:${c.labelSize||12}px;color:${c.labelColor||'rgba(255,255,255,0.8)'};margin-top:4px">${lbl}</div></div>`).join('')}</div>`;
            }
            if (widget.widget === 'image-gallery') {
                const imgs = c.images||[];
                if (!imgs.length) return `<div style="background:#f8fafc;border:2px dashed #e2e8f0;border-radius:8px;padding:24px;text-align:center;color:#94a3b8"><i class="fa-solid fa-images" style="font-size:32px;margin-bottom:8px;display:block"></i><div style="font-size:12px">تصاویر هنوز اضافه نشده</div></div>`;
                return `<div style="display:grid;grid-template-columns:repeat(${c.columns||3},1fr);gap:${c.gap||12}px">${imgs.map(img=>`<div style="overflow:hidden;border-radius:${c.borderRadius||8}px;height:${c.imgHeight||200}px"><img src="${img.src||img}" style="width:100%;height:100%;object-fit:cover"></div>`).join('')}</div>`;
            }

            // ── المان‌های مطالب ───────────────────────────────────────────
            if (widget.widget === 'posts-grid') {
                const cols = Math.max(1, Math.min(parseInt(c.columns)||3, 6));
                const previewCount = Math.max(1, Math.min(parseInt(c.count)||6, 24));
                const dbBadge = `<div style="font-size:10px;color:#6b7280;text-align:center;margin-top:8px;background:#f8fafc;border:1px dashed #e2e8f0;border-radius:6px;padding:5px"><i class="fa-solid fa-database" style="color:#1967d2;margin-left:4px"></i>داده از پایگاه داده بارگذاری می‌شود</div>`;
                const card = () => `<div style="border:1px solid #e2e8f0;border-radius:${c.cardRadius||10}px;overflow:hidden;background:${c.cardBg||'#fff'}">${c.showImage!==false?'<div style="background:#f1f5f9;height:110px;display:flex;align-items:center;justify-content:center"><i class="fa-regular fa-image" style="font-size:24px;color:#94a3b8"></i></div>':''}  <div style="padding:10px">${c.showCategory!==false?'<div style="font-size:10px;color:#1967d2;margin-bottom:3px;font-weight:600">دسته‌بندی</div>':''}<div style="font-size:12px;font-weight:700;color:#1e293b;line-height:1.4">عنوان مطلب نمونه</div>${c.showDate!==false?'<div style="font-size:10px;color:#94a3b8;margin-top:3px">۱۴۰۳/۰۱/۰۱</div>':''}${c.showExcerpt!==false?'<div style="font-size:10px;color:#6b7280;margin-top:4px;line-height:1.5">خلاصه کوتاه متن مطلب اینجا...</div>':''}</div></div>`;
                const cards = Array.from({length:previewCount}, card).join('');
                return `<div style="padding:6px">${c.title?`<div style="font-size:14px;font-weight:700;color:#1e293b;margin-bottom:10px">${c.title}</div>`:''}<div style="display:grid;grid-template-columns:repeat(${cols},1fr);gap:10px">${cards}</div>${dbBadge}</div>`;
            }
            if (widget.widget === 'posts-list') {
                const previewCount = Math.max(1, Math.min(parseInt(c.count)||5, 20));
                const imgW = c.imageWidth||120, imgH = c.imgHeight||90;
                const dbBadge = `<div style="font-size:10px;color:#6b7280;text-align:center;margin-top:6px;background:#f8fafc;border:1px dashed #e2e8f0;border-radius:6px;padding:5px"><i class="fa-solid fa-database" style="color:#1967d2;margin-left:4px"></i>داده از پایگاه داده بارگذاری می‌شود</div>`;
                const row = () => `<div style="display:flex;gap:10px;align-items:flex-start;padding:8px 0;${c.divider!==false?'border-bottom:1px solid #f1f5f9':''}">${c.showImage!==false?`<div style="background:#f1f5f9;width:${imgW}px;height:${imgH}px;flex-shrink:0;border-radius:6px;display:flex;align-items:center;justify-content:center"><i class="fa-regular fa-image" style="color:#94a3b8;font-size:16px"></i></div>`:''}<div style="flex:1;min-width:0">${c.showCategory!==false?'<div style="font-size:10px;color:#1967d2;font-weight:600;margin-bottom:2px">دسته‌بندی</div>':''}<div style="font-size:12px;font-weight:700;color:#1e293b">عنوان مطلب نمونه</div>${c.showExcerpt!==false?'<div style="font-size:10px;color:#6b7280;margin-top:3px;line-height:1.5">خلاصه کوتاه مطلب...</div>':''}${c.showDate!==false?'<div style="font-size:10px;color:#94a3b8;margin-top:3px">۱۴۰۳/۰۱/۰۱</div>':''}</div></div>`;
                return `<div style="padding:6px">${Array.from({length:previewCount},row).join('')}${dbBadge}</div>`;
            }

            // ── المان‌های محصولات ─────────────────────────────────────────
            if (widget.widget === 'products-grid') {
                const cols = Math.max(1, Math.min(parseInt(c.columns)||4, 6));
                const previewCount = Math.max(1, Math.min(parseInt(c.count)||8, 24));
                const dbBadge = `<div style="font-size:10px;color:#6b7280;text-align:center;margin-top:8px;background:#f8fafc;border:1px dashed #e2e8f0;border-radius:6px;padding:5px"><i class="fa-solid fa-database" style="color:#1967d2;margin-left:4px"></i>داده از پایگاه داده بارگذاری می‌شود</div>`;
                const card = () => `<div style="border:1px solid #e2e8f0;border-radius:${c.cardRadius||10}px;overflow:hidden;background:${c.cardBg||'#fff'}">${c.showImage!==false?'<div style="background:#f1f5f9;height:100px;display:flex;align-items:center;justify-content:center"><i class="fa-solid fa-box" style="font-size:22px;color:#94a3b8"></i></div>':''}<div style="padding:8px"><div style="font-size:11px;font-weight:700;color:#1e293b;margin-bottom:4px">نام محصول</div>${c.showPrice!==false?'<div style="font-size:11px;color:#1967d2;font-weight:700">۱۵۰,۰۰۰ تومان</div>':''}${c.showAddToCart!==false?'<div style="margin-top:6px;background:#1967d2;color:#fff;border-radius:5px;padding:4px;text-align:center;font-size:10px">افزودن به سبد</div>':''}</div></div>`;
                const cards = Array.from({length:previewCount}, card).join('');
                return `<div style="padding:6px">${c.title?`<div style="font-size:14px;font-weight:700;color:#1e293b;margin-bottom:10px">${c.title}</div>`:''}<div style="display:grid;grid-template-columns:repeat(${cols},1fr);gap:8px">${cards}</div>${dbBadge}</div>`;
            }
            if (widget.widget === 'product-categories') {
                const cols = Math.max(1, Math.min(parseInt(c.columns)||3, 6));
                const previewCount = Math.max(1, Math.min(parseInt(c.count)||6, 24));
                const dbBadge = `<div style="font-size:10px;color:#6b7280;text-align:center;margin-top:8px;background:#f8fafc;border:1px dashed #e2e8f0;border-radius:6px;padding:5px"><i class="fa-solid fa-database" style="color:#1967d2;margin-left:4px"></i>داده از پایگاه داده بارگذاری می‌شود</div>`;
                const card = () => `<div style="border:1px solid #e2e8f0;border-radius:8px;text-align:center;padding:12px;background:#fff">${c.showIcon!==false?'<div style="background:#eef2ff;width:40px;height:40px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 8px"><i class="fa-solid fa-tag" style="color:#1967d2;font-size:16px"></i></div>':''}<div style="font-size:11px;font-weight:700;color:#1e293b">نام دسته‌بندی</div>${c.showCount!==false?'<div style="font-size:10px;color:#94a3b8;margin-top:2px">۱۲ محصول</div>':''}</div>`;
                const cards = Array.from({length:previewCount}, card).join('');
                return `<div style="padding:6px">${c.title?`<div style="font-size:14px;font-weight:700;color:#1e293b;margin-bottom:10px">${c.title}</div>`:''}<div style="display:grid;grid-template-columns:repeat(${cols},1fr);gap:8px">${cards}</div>${dbBadge}</div>`;
            }
            // ── Form ──────────────────────────────────────────────────────────
            if (widget.widget === 'form') {
                const fields = (c.fields || []).slice(0, 4);
                const fHTML = fields.map(f => {
                    const inp = f.type === 'textarea'
                        ? `<div style="height:56px;background:${c.inputBg||'#fff'};border:1px solid ${c.inputBorderColor||'#e5e7eb'};border-radius:${c.inputRadius||8}px;padding:6px 10px;font-size:11px;color:#9ca3af;direction:rtl;line-height:1.5">${f.placeholder||''}</div>`
                        : `<div style="height:34px;background:${c.inputBg||'#fff'};border:1px solid ${c.inputBorderColor||'#e5e7eb'};border-radius:${c.inputRadius||8}px;padding:0 10px;display:flex;align-items:center;font-size:11px;color:#9ca3af;direction:rtl">${f.placeholder||''}</div>`;
                    return `<div style="margin-bottom:9px"><label style="display:block;font-size:12px;font-weight:600;color:${c.labelColor||'#374151'};margin-bottom:4px;direction:rtl">${f.label||''}${f.required?'<span style="color:#ef4444;margin-right:2px">*</span>':''}</label>${inp}</div>`;
                }).join('');
                const bAlign = c.submitAlign==='center'?'center':c.submitAlign==='left'?'flex-start':'flex-end';
                return `<div style="padding:12px">${fHTML}<div style="display:flex;justify-content:${bAlign};margin-top:4px"><div style="background:${c.submitBg||'#1967d2'};color:${c.submitColor||'#fff'};padding:8px 20px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer">${c.submitText||'ارسال پیام'}</div></div></div>`;
            }
            // ── CTA ───────────────────────────────────────────────────────────
            if (widget.widget === 'cta') {
                const bg = c.bgType==='image'&&c.bgImage ? `url('${c.bgImage}') center/cover no-repeat` : (c.bgColor||'#1e293b');
                const pad = Math.min(parseInt(c.padding)||60, 40);
                const aMap = {center:'center', left:'flex-start', right:'flex-end'};
                const bAlign = aMap[c.align] || 'center';
                return `<div style="background:${bg};border-radius:${c.borderRadius||12}px;padding:${pad}px 20px;text-align:${c.align||'center'};position:relative;overflow:hidden">
                    ${c.bgType==='image'&&c.bgImage?`<div style="position:absolute;inset:0;background:${c.overlayColor||'#000'};opacity:${c.overlay||0.4}"></div>`:''}
                    <div style="position:relative;z-index:1">
                        <div style="font-size:${Math.min(parseInt(c.titleSize)||30,22)}px;font-weight:700;color:${c.titleColor||'#fff'};margin-bottom:10px;line-height:1.4">${c.title||'عنوان CTA'}</div>
                        ${c.subtitle?`<div style="font-size:${Math.min(parseInt(c.subtitleSize)||16,13)}px;color:${c.subtitleColor||'#94a3b8'};margin-bottom:18px">${c.subtitle}</div>`:''}
                        <div style="display:flex;justify-content:${bAlign}"><div style="background:${c.btnBg||'#1967d2'};color:${c.btnColor||'#fff'};padding:10px 24px;border-radius:8px;font-size:13px;font-weight:600">${c.btnText||'شروع کنید'}</div></div>
                    </div>
                </div>`;
            }
            // ── Price Table ───────────────────────────────────────────────────
            if (widget.widget === 'price-table') {
                const plans = (c.plans||[]).slice(0,3);
                const featBg = c.featuredBg||'#1967d2', featClr = c.featuredColor||'#fff';
                const chk = c.checkColor||'#10b981', crs = c.crossColor||'#ef4444';
                const pHTML = plans.map(p => {
                    const feat = p.featured;
                    const fList = (p.features||[]).slice(0,5).map(f =>
                        `<div style="display:flex;align-items:center;gap:5px;padding:4px 0;font-size:10px;color:#374151;border-bottom:1px solid #f1f5f9">
                            <i class="fa-solid ${f.ok?'fa-check':'fa-xmark'}" style="color:${f.ok?chk:crs};font-size:9px;min-width:10px"></i><span>${f.text}</span>
                        </div>`).join('');
                    return `<div style="border:${feat?`2px solid ${featBg}`:`1px solid ${c.cardBorderColor||'#e5e7eb'}`};border-radius:${c.borderRadius||12}px;overflow:hidden;background:${c.cardBg||'#fff'};flex:1;min-width:0">
                        ${feat?`<div style="background:${featBg};color:${featClr};text-align:center;padding:3px;font-size:10px;font-weight:700">${c.featuredLabel||'پرطرفدار'}</div>`:''}
                        <div style="padding:12px">
                            <div style="font-size:12px;font-weight:700;color:#1e293b;margin-bottom:5px">${p.name}</div>
                            <div style="font-size:18px;font-weight:800;color:${feat?featBg:'#1e293b'};line-height:1">${p.price}</div>
                            <div style="font-size:9px;color:#94a3b8;margin-bottom:8px">${c.currency||'تومان'} / ${p.period||'ماهانه'}</div>
                            ${fList}
                            <div style="margin-top:10px;background:${feat?featBg:'#f1f5f9'};color:${feat?featClr:'#374151'};border-radius:6px;padding:6px;text-align:center;font-size:11px;font-weight:600">${p.btnText||'شروع کنید'}</div>
                        </div>
                    </div>`;
                }).join('');
                return `<div style="padding:8px;display:flex;gap:${Math.min(parseInt(c.gap)||20,10)}px">${pHTML}</div>`;
            }
            // ── Testimonial Carousel ──────────────────────────────────────────
            if (widget.widget === 'testimonial-carousel') {
                const items = c.items || [];
                const item = items[0] || {name:'نام کاربر', role:'مشتری', text:'نظر کاربر', rating:5};
                const stars = Array.from({length:5},(_,i) => `<i class="fa-${i<(item.rating||5)?'solid':'regular'} fa-star" style="color:${c.starColor||'#f59e0b'};font-size:12px"></i>`).join('');
                const initials = ((item.name||'').split(' ').map(w=>w[0]||'').join('').substring(0,2)) || 'کا';
                const dots = items.length>1&&c.showDots!==false ? `<div style="display:flex;justify-content:center;gap:5px;margin-top:12px">${items.map((_,i)=>`<div style="width:${i===0?'18px':'7px'};height:7px;border-radius:10px;background:${i===0?'#1967d2':'#cbd5e1'}"></div>`).join('')}</div>` : '';
                return `<div style="background:${c.bgColor||'#f8fafc'};padding:16px;border-radius:${c.borderRadius||12}px">
                    <div style="background:${c.cardBg||'#fff'};border-radius:${c.borderRadius||12}px;padding:16px;${c.cardShadow!==false?'box-shadow:0 2px 10px rgba(0,0,0,0.07)':''}">
                        ${c.showRating!==false?`<div style="margin-bottom:8px">${stars}</div>`:''}
                        <p style="font-size:12px;color:${c.textColor||'#374151'};line-height:1.8;margin-bottom:12px;direction:rtl">"${item.text}"</p>
                        <div style="display:flex;align-items:center;gap:8px;justify-content:flex-end">
                            <div>
                                <div style="font-size:12px;font-weight:700;color:${c.nameColor||'#1e293b'};text-align:right">${item.name}</div>
                                <div style="font-size:10px;color:${c.roleColor||'#6b7280'};text-align:right">${item.role||''}</div>
                            </div>
                            ${c.showAvatar!==false?`<div style="width:36px;height:36px;border-radius:50%;background:#eef2ff;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#1967d2;flex-shrink:0">${initials}</div>`:''}
                        </div>
                    </div>
                    ${dots}
                </div>`;
            }
            // ── TOC ──────────────────────────────────────────────────────────────
            if (widget.widget === 'toc') {
                const c = widget.content;
                const items = [
                    {text:'مقدمه', level:'h2'},
                    {text:'بخش اول', level:'h2'},
                    {text:'جزئیات بخش اول', level:'h3'},
                    {text:'بخش دوم', level:'h2'},
                    {text:'نتیجه‌گیری', level:'h2'},
                ];
                const itemsHtml = items.map((it,i) => {
                    const indent = it.level==='h3'&&c.indentH3!==false ? 'padding-right:14px;' : it.level==='h4'&&c.indentH4!==false ? 'padding-right:28px;' : '';
                    const prefix = c.style==='numbers' ? `${i+1}. ` : c.style==='bullets' ? '• ' : '';
                    return `<div style="${indent}padding:4px 8px;font-size:12px;color:${c.linkColor||'#374151'};cursor:pointer">${prefix}${it.text}</div>`;
                }).join('');
                const borderStyle = c.borderLeft!==false ? `border-right:3px solid ${c.borderColor||'#1967d2'};` : '';
                return `<div style="background:${c.bgColor||'#f8fafc'};border-radius:${c.borderRadius||8}px;padding:${Math.min(parseInt(c.padding)||16,12)}px;${borderStyle}">
                    ${c.showTitle!==false?`<div style="font-size:14px;font-weight:700;color:${c.titleColor||'#1e293b'};margin-bottom:8px;padding-bottom:6px;border-bottom:1px solid #e5e7eb">${c.title||'فهرست مطالب'}</div>`:''}
                    ${itemsHtml}
                </div>`;
            }
            // ── Header Widgets ────────────────────────────────────────────────────
            if (widget.widget === 'site-logo') {
                // Auto-sync precedence, mirroring the real Elementor Site
                // Logo widget: an explicitly-chosen image wins; otherwise the
                // widget silently follows the site's configured logo
                // (this.siteLogoUrl, injected from Setting::get('site_logo')
                // — same source the PHP renderer falls back to) so the
                // canvas preview matches the published page without the
                // user picking anything. `c.showSiteName` (old data only —
                // removed from the editor UI and from new defaults) is kept
                // as a last-resort fallback so pre-existing pages don't
                // regress to the empty-state placeholder.
                const logoSrc = c.logoUrl || this.siteLogoUrl || '';
                const w = c.width || 120;
                if (logoSrc) {
                    return `<img src="${logoSrc}" alt="${c.alt||'لوگو'}" style="width:${w}px;max-height:60px;object-fit:contain">`;
                }
                if (c.showSiteName) {
                    return `<span style="font-size:20px;font-weight:700;color:${c.siteNameColor||'#1e293b'}">نام سایت</span>`;
                }
                return `<div style="width:${w}px;height:50px;background:#f1f5f9;border:2px dashed #e2e8f0;border-radius:8px;display:flex;align-items:center;justify-content:center"><i class="fa-solid fa-image" style="font-size:20px;color:#94a3b8;margin-left:6px"></i><span style="font-size:12px;color:#94a3b8">لوگو سایت</span></div>`;
            }
            if (widget.widget === 'nav-menu') {
                const gap = c.gap || 24;
                const dir = c.direction || 'horizontal';
                const linkColor = c.linkColor || '#1e293b';
                const fs = c.fontSize || 14;
                const fw = c.fontWeight || 500;
                const flexDir = dir === 'vertical' ? 'column' : 'row';
                const sampleLinks = ['خانه','درباره ما','خدمات','تماس با ما'];
                const linksHtml = sampleLinks.map((t,i) => `<a href="#" style="color:${linkColor};font-size:${fs}px;font-weight:${fw};text-decoration:none;white-space:nowrap${i===0?';color:#1967d2':''}">${t}</a>`).join('');
                return `<nav style="display:flex;flex-direction:${flexDir};gap:${gap}px;align-items:center;flex-wrap:wrap;padding:8px">${linksHtml}</nav>`;
            }
            if (widget.widget === 'search-bar') {
                const w = c.width || '100%';
                const radius = c.borderRadius || 8;
                const bg = c.bgColor || '#f1f5f9';
                const ic = c.iconColor || '#1967d2';
                const ph = c.placeholder || 'جستجو کنید...';
                return `<div style="display:flex;align-items:center;background:${bg};border-radius:${radius}px;padding:8px 12px;width:${w};border:1px solid #e2e8f0"><i class="fa-solid fa-magnifying-glass" style="color:${ic};font-size:14px;margin-left:8px;flex-shrink:0"></i><span style="font-size:13px;color:#94a3b8;flex:1">${ph}</span></div>`;
            }
            if (widget.widget === 'header-cart') {
                const ic = c.iconColor || '#1e293b';
                const badge = c.badgeColor || '#1967d2';
                const sz = c.iconSize || 22;
                const label = c.showLabel ? '<span style="font-size:12px;margin-right:6px">سبد خرید</span>' : '';
                return `<a href="${c.cartUrl||'/cart'}" style="display:inline-flex;align-items:center;gap:4px;text-decoration:none;color:${ic};position:relative;padding:8px">
                    ${label}<i class="fa-solid fa-cart-shopping" style="font-size:${sz}px;color:${ic}"></i>
                    <span style="position:absolute;top:0;right:0;background:${badge};color:#fff;border-radius:50%;width:18px;height:18px;font-size:10px;display:flex;align-items:center;justify-content:center;font-weight:700">3</span>
                </a>`;
            }
            if (widget.widget === 'header-button') {
                const bg = c.bgColor || '#1967d2';
                const tc = c.textColor || '#ffffff';
                const px = c.paddingX || 20;
                const py = c.paddingY || 10;
                const fs = c.fontSize || 14;
                const radius = c.borderRadius || 8;
                const icon = c.icon ? `<i class="${c.icon}" style="margin-left:6px"></i>` : '';
                return `<a href="${c.url||'#'}" target="${c.target||'_self'}" style="display:inline-flex;align-items:center;background:${bg};color:${tc};padding:${py}px ${px}px;border-radius:${radius}px;font-size:${fs}px;font-weight:600;text-decoration:none">${icon}${c.text||'دکمه هدر'}</a>`;
            }

            return '';
        },

        renderChildrenHTML(container, depth = 0) {
            if (!container.children || container.children.length === 0) return '';
            const isRow = container.layout && container.layout.direction === 'row' && container.type !== 'grid';
            let html = '';
            container.children.forEach((child, index) => {
                const selClass = this.selected && this.selected.id === child.id ? 'pb-selected' : '';
                if (child.type === 'widget') {
                    html += `<div class="pb-widget-wrapper ${selClass}" data-container-id="${child.id}">
                        <div class="pb-widget-overlay"><div class="pb-overlay-label" style="color:#fff;font-size:11px">${this.widgetLabel(child)}</div></div>
                        <div class="pb-widget-preview">${this.renderWidgetHTML(child)}</div>
                    </div>`;
                } else {
                    const style = this.generateContainerStyle(child, this.activeBreakpoint);
                    const inner = this.renderChildrenHTML(child, depth + 1);
                    const emptyClass = (!child.children || child.children.length === 0) ? 'empty' : '';
                    html += `<div class="pb-container-wrapper ${selClass}" data-container-id="${child.id}" style="width:${(child.layout.width.value||100)+(child.layout.width.unit||'%')}">
                        <div class="pb-container-overlay">
                            <div class="pb-overlay-label"><span class="pb-drag-handle">&#10783;</span> ستون</div>
                            <div class="pb-overlay-actions">
                                <button class="pb-overlay-btn" onclick="window.pbAddChild('${child.id}')" title="افزودن فرزند">＋</button>
                                <button class="pb-overlay-btn" onclick="window.pbDuplicate('${child.id}')" title="تکثیر">⎘</button>
                                <button class="pb-overlay-btn pb-overlay-danger" onclick="window.pbDelete('${child.id}')" title="حذف">✕</button>
                            </div>
                        </div>
                        <div class="pb-container-inner" style="${style}">
                            <div class="pb-children-area ${emptyClass}" data-parent-id="${child.id}">
                                ${inner || '<span style="color:#94a3b8;font-size:11px">محتوا اینجا</span>'}
                            </div>
                        </div>
                    </div>`;
                }
                if (isRow && index < container.children.length - 1) {
                    const nextId = container.children[index + 1].id;
                    html += `<div class="pb-resize-handle" data-left-id="${child.id}" data-right-id="${nextId}" data-parent-id="${container.id}"></div>`;
                }
            });
            return html;
        },

        // ── HISTORY ───────────────────────────────────────────
        saveHistory() {
            const clone = JSON.parse(JSON.stringify(this.config));
            this.history = this.history.slice(0, this.historyIndex + 1);
            this.history.push(clone);
            if (this.history.length > 50) this.history.shift();
            this.historyIndex = this.history.length - 1;
            // وقتی تغییر جدیدی ثبت شد، status رو به unsaved برگردون
            if (this.saveStatus === 'saved' || this.saveStatus === 'published') {
                this.saveStatus = 'idle';
                clearTimeout(this._saveStatusTimer);
            }
        },

        undo() {
            if (this.historyIndex > 0) {
                this.historyIndex--;
                this.config = JSON.parse(JSON.stringify(this.history[this.historyIndex]));
                this.selected = null;
                this.$nextTick(() => { this.refreshSortable(); this.refreshResize(); this.clearDragArtifacts(); });
            }
        },

        redo() {
            if (this.historyIndex < this.history.length - 1) {
                this.historyIndex++;
                this.config = JSON.parse(JSON.stringify(this.history[this.historyIndex]));
                this.selected = null;
                this.$nextTick(() => { this.refreshSortable(); this.refreshResize(); this.clearDragArtifacts(); });
            }
        },

        // Native HTML5 drag-and-drop (element panel) and SortableJS
        // (container reordering) both run on this page and toggle each
        // other on/off via s.option('disabled', ...) — a fast or
        // interrupted drag in that handoff can leave one of their transient
        // state classes stuck on a container after the drag has actually
        // ended: .pb-drop-active (native DnD hover hint, purple bg),
        // .pb-ghost/.pb-chosen/.pb-dragging (SortableJS's ghostClass/
        // chosenClass/dragClass — .pb-ghost's opacity:0.4 + light-lavender
        // background is what reads as "the container turned gray", and
        // compounds into a visibly darker tint on nested containers if it
        // gets stuck on both a parent and its child at once). Alpine's
        // x-for morphs/reuses DOM nodes on undo/redo rather than recreating
        // them, so any of these raw classList-added classes survive the
        // config swap. Called as a safety net after undo/redo and on every
        // dragend, when no drag should be in progress.
        clearDragArtifacts() {
            document.querySelectorAll('.pb-drop-active, .pb-ghost, .pb-chosen, .pb-dragging').forEach(el => {
                el.classList.remove('pb-drop-active', 'pb-ghost', 'pb-chosen', 'pb-dragging');
            });
        },

        // ── SAVE / PUBLISH ────────────────────────────────────

        /** تنظیم وضعیت دکمه با auto-reset بعد از N ثانیه */
        _setSaveStatus(status, resetAfterMs = 3000) {
            this.saveStatus = status;
            clearTimeout(this._saveStatusTimer);
            if (resetAfterMs > 0) {
                this._saveStatusTimer = setTimeout(() => {
                    // فقط اگر تغییر جدیدی نداده باشن reset نشه به idle
                    if (!this.isDirty) this.saveStatus = 'idle';
                }, resetAfterMs);
            }
        },

        async save() {
            if (this.isSaving) return;
            this.isSaving = true;
            this._setSaveStatus('saving', 0);
            try {
                const res = await fetch(saveUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({ config: this.config })
                });
                const data = await res.json();
                this.isDirty = false;
                this._setSaveStatus('saved', 3000);
                this.showToast(data.message || 'ذخیره شد', 'success');
            } catch (e) {
                this._setSaveStatus('idle', 0);
                this.showToast('خطا در ذخیره‌سازی', 'error');
            } finally {
                this.isSaving = false;
            }
        },

        autoSave() {
            clearTimeout(this.saveTimer);
            this.saveTimer = setTimeout(() => this.save(), 2000);
        },

        async publish() {
            if (this.isPublishing) return;
            this.isPublishing = true;
            this._setSaveStatus('publishing', 0);
            try {
                // اول ذخیره کن بدون تغییر status
                const saveRes = await fetch(saveUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({ config: this.config })
                });
                await saveRes.json();
                this.isDirty = false;

                const res = await fetch(publishUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
                });
                const data = await res.json();
                this._setSaveStatus('published', 4000);
                this.showToast(data.message || 'منتشر شد', 'success');
            } catch (e) {
                this._setSaveStatus('idle', 0);
                this.showToast('خطا در انتشار', 'error');
            } finally {
                this.isPublishing = false;
            }
        },

        showToast(message, type = 'success') {
            this.toast = { show: true, message, type };
            setTimeout(() => this.toast.show = false, 3000);
        },

        // ── HELPERS ───────────────────────────────────────────
        toggleSection(key) {
            this.activeSidebarSections[key] = !this.activeSidebarSections[key];
        },

        setPaddingLinked(value, unit) {
            if (this.selected.style.padding.linked) {
                ['top', 'right', 'bottom', 'left'].forEach(s => this.selected.style.padding[s] = parseInt(value) || 0);
            }
        },

        setMarginLinked(value, unit) {
            if (this.selected.style.margin.linked) {
                ['top', 'right', 'bottom', 'left'].forEach(s => this.selected.style.margin[s] = parseInt(value) || 0);
            }
        },

        // ── ELEMENT PANEL DRAG ────────────────────────────────
        initElementPanelDrag() {
            if (this._panelDragInitialized) return;
            this._panelDragInitialized = true;

            const self = this;
            let draggedWidgetType = null;

            document.querySelectorAll('#pb-panel-elements .pb-element-item').forEach(item => {
                item.addEventListener('dragstart', (e) => {
                    self.clearDragArtifacts();
                    draggedWidgetType = item.getAttribute('data-widget-type');
                    e.dataTransfer.effectAllowed = 'copy';
                    e.dataTransfer.setData('text/widget', draggedWidgetType);
                    if (window.__pbSortableInstances) {
                        window.__pbSortableInstances.forEach(s => { try { s.option('disabled', true); } catch(ex){} });
                    }
                });
                item.addEventListener('dragend', () => {
                    draggedWidgetType = null;
                    if (window.__pbSortableInstances) {
                        window.__pbSortableInstances.forEach(s => { try { s.option('disabled', false); } catch(ex){} });
                    }
                    self.clearDragArtifacts();
                });
            });

            // Safety net (capture phase, same pattern as BUG-01's context-menu
            // fix): native dragenter/dragleave firing order is unreliable
            // across nested/overlapping drop targets, so a fast or
            // interrupted drag can leave .pb-drop-active stuck on a
            // container even when the per-item 'dragend' above fires
            // normally on some other element. This document-level listener
            // guarantees cleanup regardless of which element the browser's
            // dragend actually lands on.
            document.addEventListener('dragend', () => self.clearDragArtifacts(), true);

            const canvas = document.getElementById('pb-canvas');
            if (!canvas) return;

            canvas.addEventListener('dragover', (e) => {
                if (!draggedWidgetType) return;
                const dropZone = e.target.closest('.pb-children-area, .pb-container-inner');
                if (dropZone) {
                    e.preventDefault();
                    e.dataTransfer.dropEffect = 'copy';
                    document.querySelectorAll('.pb-drop-active').forEach(el => el.classList.remove('pb-drop-active'));
                    dropZone.classList.add('pb-drop-active');
                } else if (e.target.closest('#pb-canvas') && (draggedWidgetType === 'container' || draggedWidgetType === 'grid' || self.config.containers.length === 0)) {
                    // Fully empty canvas has no .pb-children-area yet for any
                    // widget type to land in — allow the drop directly on
                    // #pb-canvas (the drop-zone markup lives there) so the
                    // 'drop' handler's empty-canvas branch below can run.
                    e.preventDefault();
                    e.dataTransfer.dropEffect = 'copy';
                }
            });

            canvas.addEventListener('dragleave', (e) => {
                const dropZone = e.target.closest('.pb-children-area, .pb-container-inner');
                if (dropZone && !dropZone.contains(e.relatedTarget)) {
                    dropZone.classList.remove('pb-drop-active');
                }
            });

            canvas.addEventListener('drop', (e) => {
                if (!draggedWidgetType) return;
                const type = draggedWidgetType;
                draggedWidgetType = null;
                e.preventDefault();
                e.stopPropagation();
                document.querySelectorAll('.pb-drop-active').forEach(el => el.classList.remove('pb-drop-active'));

                // Empty-canvas auto-container: ANY widget (or the 'container'
                // element itself) dropped directly on a fully empty canvas
                // skips the structure picker entirely — single-column flex
                // container (same shape as the 'c100' preset), dropped
                // widget goes straight inside its one column, no popup.
                // 'grid' gets its own branch here (not folded into the
                // widget-push path below) since defaultWidget('grid') isn't
                // a real widget content type — dropping Grid on an empty
                // canvas creates a real grid container directly, same as
                // dropping it with existing siblings does via addGrid().
                if (self.config.containers.length === 0 && type === 'grid') {
                    const newGrid = self.defaultGrid();
                    self.config.containers.push(newGrid);
                    self.saveHistory();
                    self.isDirty = true;
                    self.refreshSortable();
                    self.$nextTick(() => self.selectContainer(newGrid.id));
                    if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab();
                    return;
                }
                if (self.config.containers.length === 0) {
                    const newContainer = self.buildPresetContainer('c100');
                    const column = newContainer.children[0];
                    if (type !== 'container') {
                        column.children.push(self.defaultWidget(type));
                    }
                    self.config.containers.push(newContainer);
                    self.saveHistory();
                    self.isDirty = true;
                    self.refreshSortable();
                    self.$nextTick(() => self.selectContainer(column.id));
                    if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab();
                    return;
                }

                const resolveParentId = (target) => {
                    const childrenArea = target.closest('.pb-children-area');
                    if (childrenArea) {
                        const pid = childrenArea.getAttribute('data-parent-id') || childrenArea.dataset.parentId;
                        if (pid) return pid;
                    }
                    const nodeWrapper = target.closest('[data-node-id]');
                    if (nodeWrapper) {
                        return nodeWrapper.getAttribute('data-node-id') || null;
                    }
                    return null;
                };

                if (type === 'container') {
                    const parentId = resolveParentId(e.target);
                    if (parentId) {
                        self.openContainerChooser(parentId);
                    } else {
                        self.addContainer(null);
                    }
                    if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab();
                    return;
                }

                if (type === 'grid') {
                    const parentId = resolveParentId(e.target);
                    if (parentId) {
                        self.openGridChooser(parentId);
                    } else {
                        self.addGrid(null);
                    }
                    if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab();
                    return;
                }

                const parentId = resolveParentId(e.target);
                if (parentId) {
                    self.addWidget(parentId, type);
                    if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab();
                }
            });
        },

        // ── WIDGETS ───────────────────────────────────────────
        openWidgetPicker(containerId) {
            this.widgetPickerFor = this.widgetPickerFor === containerId ? null : containerId;
        },

        addWidget(parentId, widgetType) {
            const parent = this.findContainer(parentId);
            if (!parent) return null;
            const widget = this.defaultWidget(widgetType);
            parent.children.push(widget);
            this.widgetPickerFor = null;
            this.saveHistory();
            this.isDirty = true;
            this.$nextTick(() => this.selectContainer(widget.id));
            return widget.id;
        },

        defaultWidget(widgetType) {
            const base = {
                id: 'w_' + Date.now() + '_' + Math.random().toString(36).substr(2, 5),
                type: 'widget',
                widget: widgetType,
                // border/borderHover/shadow/shadowHover mirror defaultContainer()'s
                // shape exactly (width.linked, radius.linked, transitionDuration on
                // hover, inset on shadow) — the widget-side Border+Shadow section
                // (heading's Advanced tab) reads/writes these paths generically via
                // selected.style.*, same as the container Style-tab version it was
                // copied from, so the shapes must match or those bindings throw.
                style: {
                    background: { type: 'color', color: '' },
                    border: { type: 'none', width: { top:0, right:0, bottom:0, left:0, linked:true }, color: '#e5e7eb', radius: { tl:'', tr:'', br:'', bl:'', unit:'px', linked:true } },
                    borderHover: { type: 'none', width: { top:0, right:0, bottom:0, left:0, linked:true }, color: '#e5e7eb', radius: { tl:'', tr:'', br:'', bl:'', unit:'px', linked:true }, transitionDuration: 300 },
                    shadow: { enabled: false, x:0, y:4, blur:16, spread:0, color:'rgba(0,0,0,0.1)', inset:false },
                    shadowHover: { enabled: false, x:0, y:4, blur:16, spread:0, color:'rgba(0,0,0,0.1)', inset:false },
                    padding: { top:8, right:8, bottom:8, left:8, unit:'px', linked:true },
                    margin:  { top:0, right:0, bottom:0, left:0, unit:'px', linked:true }
                },
                advanced: { cssId:'', cssClass:'', customCss:'', hideDesktop:false, hideTablet:false, hideMobile:false }
            };
            const contents = {
                // Typography/shadow/blend fields mirror real Elementor's Heading
                // Style tab (minus Color, which the user keeps in Content).
                // '' for transform/style/decoration/lineHeight/letterSpacing/
                // wordSpacing means "unset" (CSS property omitted entirely by
                // the renderers) rather than a real forced value — same
                // empty-string-as-placeholder convention used for padding/
                // margin/radius elsewhere in this file.
                // fontSize/lineHeight/letterSpacing/wordSpacing are {value,unit}
                // objects (matching layout.width's shape) so each gets its own
                // unit dropdown + slider, mirroring real Elementor's Typography
                // panel exactly — see the Style tab markup and readSizeField()
                // in renderWidgetHTML(). value:'' means unset (CSS property
                // omitted), same empty-placeholder convention used for
                // padding/margin/radius elsewhere in this file. fontWeight has
                // no unit (never did) so it stays a plain number.
                // color:'' — no inline color, so the heading inherits the theme's
                // own text color via normal CSS cascade (see renderWidgetHTML()/
                // _render_functions.blade.php: the `color:` declaration is only
                // emitted when this is non-empty).
                heading: {
                    text:'عنوان جدید', tag:'h2', color:'', align:'right',
                    fontFamily:'', fontSize:{value:32,unit:'px'}, fontWeight:700,
                    textTransform:'', fontStyle:'', textDecoration:'',
                    lineHeight:{value:'',unit:'px'}, letterSpacing:{value:'',unit:'px'}, wordSpacing:{value:'',unit:'px'},
                    textShadow: { enabled:false, color:'rgba(0,0,0,0.3)', blur:0, offsetX:0, offsetY:0 },
                    blendMode:'',
                },
                text:    { text:'متن نمونه خود را اینجا وارد کنید.', color:'#374151', align:'right', fontSize:16, lineHeight:1.8 },
                html:    { html:'<p>محتوای HTML اینجا</p>' },
                richtext: { html:'<p>محتوای خود را اینجا وارد کنید.</p>' },
                button:  { text:'کلیک کنید', url:'#', target:'_self', align:'center', bgColor:'#1967d2', textColor:'#ffffff', paddingX:24, paddingY:12, borderRadius:8, fontSize:14 },
                image:   { src:'', alt:'', align:'center', width:'100%', link:'', linkTarget:'_self' },
                video:   { src:'', type:'url', align:'center', autoplay:false, loop:false, muted:true, controls:true, width:'100%' },
                divider: { color:'#e5e7eb', thickness:1, style:'solid', width:'100%', align:'center' },
                spacer:  { height:40 },
                // ── New Elementor-parity widgets ──────────────────
                icon:          { icon:'fa-solid fa-star', color:'#1967d2', size:48, align:'center', link:'', linkTarget:'_self' },
                alert:         { type:'info', title:'توجه', text:'این یک پیام هشدار است.', dismissible:false },
                'star-rating': { rating:4, maxStars:5, color:'#f59e0b', size:24, align:'right', label:'', labelPos:'right' },
                counter:       { number:250, prefix:'', suffix:'+', title:'مشتری راضی', duration:2000, color:'#1967d2', titleColor:'#374151', fontSize:48, titleFontSize:16, align:'center' },
                audio:         { src:'', type:'url', controls:true, autoplay:false, loop:false, width:'100%' },
                'menu-anchor': { anchorId:'' },
                'image-box':   { src:'', alt:'', title:'عنوان جعبه', text:'توضیحات مختصر در مورد این آیتم را اینجا بنویسید.', titleTag:'h3', imgPos:'top', imgWidth:'100%', align:'center', titleColor:'#1e293b', textColor:'#6b7280', titleSize:20, textSize:14, link:'', linkTarget:'_self' },
                'icon-box':    { icon:'fa-solid fa-rocket', iconColor:'#1967d2', iconSize:40, iconBg:'', iconBgRadius:50, title:'عنوان جعبه', text:'توضیحات کوتاه را اینجا بنویسید.', titleTag:'h3', titleColor:'#1e293b', textColor:'#6b7280', titleSize:20, textSize:14, align:'center', link:'', linkTarget:'_self' },
                'icon-list':   { items:[{icon:'fa-solid fa-check', text:'آیتم اول', color:'#1967d2'},{icon:'fa-solid fa-check', text:'آیتم دوم', color:'#1967d2'},{icon:'fa-solid fa-check', text:'آیتم سوم', color:'#1967d2'}], iconSize:16, textColor:'#374151', textSize:14, spacing:10, divider:false, dividerColor:'#e5e7eb' },
                'progress-bar':{ items:[{label:'طراحی', value:85, color:'#1967d2'},{label:'توسعه', value:70, color:'#8b5cf6'}], height:12, borderRadius:6, bgColor:'#e5e7eb', labelColor:'#374151', labelSize:13, showPercent:true, animated:true },
                testimonial:   { text:'این یک نظر کاربر نمونه است. محصول عالی بود و از خریدم راضی هستم.', name:'نام کاربر', role:'مشتری', avatar:'', rating:5, showRating:true, align:'center', bgColor:'#f8fafc', borderColor:'#e2e8f0', textColor:'#374151', nameColor:'#1e293b', roleColor:'#6b7280' },
                'social-icons':{ items:[{platform:'instagram',url:'#',color:'#e1306c'},{platform:'telegram',url:'#',color:'#2CA5E0'},{platform:'whatsapp',url:'#',color:'#25D366'}], size:36, spacing:8, align:'center', style:'filled', borderRadius:8 },
                'google-map':  { address:'', embedUrl:'', lat:35.6892, lng:51.3890, zoom:14, height:350 },
                tabs:          { items:[{label:'تب اول', content:'محتوای تب اول را اینجا بنویسید.'},{label:'تب دوم', content:'محتوای تب دوم را اینجا بنویسید.'},{label:'تب سوم', content:'محتوای تب سوم را اینجا بنویسید.'}], activeTab:0, tabBg:'#f1f5f9', activeTabBg:'#1967d2', activeTabColor:'#ffffff', tabColor:'#374151', contentBg:'#ffffff', borderRadius:8 },
                accordion:     { items:[{title:'سوال یا عنوان اول', content:'پاسخ یا محتوای مربوطه را اینجا بنویسید.', _open:true},{title:'سوال یا عنوان دوم', content:'پاسخ یا محتوای مربوطه را اینجا بنویسید.', _open:false}], openFirst:true, iconOpen:'fa-solid fa-minus', iconClosed:'fa-solid fa-plus', headerBg:'#f8fafc', headerColor:'#1e293b', contentBg:'#ffffff', contentColor:'#374151', borderColor:'#e5e7eb', borderRadius:8 },
                countdown:     { targetDate:'', targetTime:'23:59', title:'تا رویداد مهم', showDays:true, showHours:true, showMinutes:true, showSeconds:true, bgColor:'#1967d2', textColor:'#ffffff', labelColor:'rgba(255,255,255,0.8)', digitSize:42, labelSize:12, gap:12, borderRadius:12 },
                'image-gallery':{ images:[], columns:3, gap:12, borderRadius:8, imgHeight:200, lightbox:true, hoverEffect:'zoom' },
                'image-carousel':{ images:[], height:300, autoplay:true, interval:3000, showArrows:true, showDots:true, borderRadius:8, objectFit:'cover', _slide:0 },
                toggle:        { items:[{title:'عنوان اول', content:'محتوای اول را اینجا بنویسید.', _open:false},{title:'عنوان دوم', content:'محتوای دوم را اینجا بنویسید.', _open:false}], iconOpen:'fa-solid fa-minus', iconClosed:'fa-solid fa-plus', headerBg:'#f8fafc', headerColor:'#1e293b', contentBg:'#ffffff', contentColor:'#374151', borderColor:'#e5e7eb', borderRadius:8 },
                'read-more':   { previewText:'این متن کوتاه در ابتدا نمایش داده می‌شود. برای مشاهده محتوای کامل روی دکمه کلیک کنید.', fullText:'این محتوای کامل است که پس از کلیک روی دکمه بیشتر بخوانید نمایش داده می‌شود. می‌توانید متن طولانی‌تری را اینجا قرار دهید.', btnText:'بیشتر بخوانید', lessText:'کمتر', btnColor:'#1967d2', btnTextColor:'#ffffff', textColor:'#374151', fontSize:14, align:'right', btnAlign:'right' },
                // ── المان‌های مطالب و محصولات ──────────────────────────────
                'posts-grid':       { title:'', count:6, columns:3, category:'', orderBy:'latest', layout:'card', showImage:true, showExcerpt:true, showDate:true, showCategory:true, showAuthor:false, btnText:'بیشتر بخوانید', cardBg:'#ffffff', cardRadius:10 },
                'posts-list':       { count:5, category:'', orderBy:'latest', showImage:true, showExcerpt:true, showDate:true, showCategory:true, showAuthor:false, imageWidth:120, imgHeight:90, divider:true },
                'products-grid':    { title:'', count:8, columns:4, category:'', orderBy:'latest', featured:false, showImage:true, showPrice:true, showComparePrice:true, showAddToCart:true, cardBg:'#ffffff', cardRadius:10 },
                'product-categories':{ title:'دسته‌بندی‌ها', count:6, columns:3, parentOnly:true, showCount:true, showIcon:true },
                // ── المان‌های جدید: Form / CTA / Price Table / Testimonial Carousel ──
                form: {
                    fields:[
                        {id:'f1',type:'text',    label:'نام',    name:'name',    placeholder:'نام شما',       required:true,  width:'100'},
                        {id:'f2',type:'email',   label:'ایمیل',  name:'email',   placeholder:'ایمیل شما',     required:true,  width:'100'},
                        {id:'f3',type:'tel',     label:'تلفن',   name:'phone',   placeholder:'شماره تماس',    required:false, width:'100'},
                        {id:'f4',type:'textarea',label:'پیام',   name:'message', placeholder:'پیام شما',      required:true,  rows:5, width:'100'},
                    ],
                    submitText:'ارسال پیام', submitBg:'#1967d2', submitColor:'#ffffff', submitAlign:'right',
                    toEmail:'', subject:'پیام جدید از فرم تماس',
                    successMsg:'پیام شما با موفقیت ارسال شد.', errorMsg:'خطایی رخ داد. لطفاً دوباره تلاش کنید.',
                    labelColor:'#374151', inputBg:'#ffffff', inputBorderColor:'#e5e7eb',
                    inputRadius:8, labelSize:14, inputSize:14,
                },
                cta: {
                    title:'آماده شروع هستید؟', subtitle:'همین امروز با ما تماس بگیرید و از خدمات ما بهره‌مند شوید.',
                    btnText:'شروع کنید', btnUrl:'#', btnBg:'#1967d2', btnColor:'#ffffff',
                    btnStyle:'filled', btnSize:'lg', align:'center',
                    bgType:'color', bgColor:'#1e293b', bgImage:'',
                    overlay:0.4, overlayColor:'#000000',
                    titleColor:'#ffffff', subtitleColor:'#94a3b8', titleSize:30, subtitleSize:16,
                    padding:60, borderRadius:12,
                },
                'price-table': {
                    plans:[
                        {name:'پایه',    price:'رایگان',   period:'ماهانه', desc:'برای شروع مناسب',             features:[{text:'۵ پروژه',ok:true},{text:'۱۰ گیگابایت',ok:true},{text:'پشتیبانی ایمیل',ok:true},{text:'دسترسی API',ok:false},{text:'پشتیبانی ۲۴ ساعته',ok:false}], btnText:'شروع رایگان', btnUrl:'#', featured:false},
                        {name:'حرفه‌ای', price:'۱۹۹,۰۰۰', period:'ماهانه', desc:'برای کسب‌وکارهای در حال رشد', features:[{text:'پروژه نامحدود',ok:true},{text:'۱۰۰ گیگابایت',ok:true},{text:'پشتیبانی ایمیل',ok:true},{text:'دسترسی API',ok:true},{text:'پشتیبانی ۲۴ ساعته',ok:false}], btnText:'شروع کنید', btnUrl:'#', featured:true},
                        {name:'سازمانی', price:'۴۹۹,۰۰۰', period:'ماهانه', desc:'برای سازمان‌های بزرگ',          features:[{text:'پروژه نامحدود',ok:true},{text:'فضای نامحدود',ok:true},{text:'پشتیبانی اختصاصی',ok:true},{text:'دسترسی API',ok:true},{text:'پشتیبانی ۲۴ ساعته',ok:true}], btnText:'تماس با ما', btnUrl:'#', featured:false},
                    ],
                    currency:'تومان', featuredLabel:'پرطرفدار',
                    featuredBg:'#1967d2', featuredColor:'#ffffff',
                    checkColor:'#10b981', crossColor:'#ef4444',
                    cardBg:'#ffffff', cardBorderColor:'#e5e7eb', borderRadius:12, gap:20, columns:3,
                },
                'testimonial-carousel': {
                    items:[
                        {name:'علی محمدی',  role:'مدیرعامل',        avatar:'', text:'این محصول کاملاً کار ما را متحول کرد. کیفیت بی‌نظیر و پشتیبانی عالی دارد.', rating:5},
                        {name:'سارا احمدی', role:'مدیر بازاریابی',  avatar:'', text:'بهترین سرمایه‌گذاری که تا به حال انجام داده‌ایم. به همه توصیه می‌کنم.', rating:5},
                        {name:'رضا کریمی',  role:'توسعه‌دهنده',     avatar:'', text:'ابزار فوق‌العاده‌ای برای تیم‌های توسعه. کار با آن بسیار لذت‌بخش است.', rating:4},
                    ],
                    autoplay:true, interval:4000, showArrows:true, showDots:true, showRating:true, showAvatar:true,
                    bgColor:'#f8fafc', cardBg:'#ffffff',
                    textColor:'#374151', nameColor:'#1e293b', roleColor:'#6b7280', starColor:'#f59e0b',
                    borderRadius:12, cardShadow:true, _slide:0,
                },
                toc: {
                    title:'فهرست مطالب', showTitle:true,
                    levels:['h2','h3'], style:'bullets',
                    sticky:false, stickyTop:20,
                    bgColor:'#f8fafc', borderRadius:8, padding:16,
                    titleColor:'#1e293b', titleSize:16,
                    linkColor:'#374151', activeColor:'#1967d2',
                    borderLeft:true, borderColor:'#1967d2',
                    indentH3:true, indentH4:true,
                },
                // ── Header Widgets ────────────────────────────────────
                // Elementor's real Site Logo widget has no "site name" text
                // fallback (that's a separate "Site Title" widget) — an empty
                // logoUrl here means "auto-sync with the site's configured
                // logo" (see renderWidgetHTML()/site-logo and the PHP
                // renderer's Setting::get('site_logo') fallback), not a
                // request for placeholder text. linkType mirrors Elementor's
                // Home/Custom/None link control.
                'site-logo':    { logoUrl:'', alt:'لوگوی سایت', width:140, linkType:'home', link:'' },
                'nav-menu':     { menuSlug:'main-menu', direction:'horizontal', linkColor:'#1e293b', hoverColor:'#1967d2', fontSize:14, fontWeight:500, gap:24 },
                'search-bar':   { placeholder:'جستجو کنید...', action:'/search', paramName:'q', bgColor:'#f1f5f9', iconColor:'#1967d2', width:'100%', borderRadius:8 },
                'header-cart':  { cartUrl:'/cart', iconColor:'#1e293b', badgeColor:'#1967d2', iconSize:22, showLabel:false },
                'header-button':{ text:'تماس با ما', url:'#', target:'_self', bgColor:'#1967d2', textColor:'#ffffff', fontSize:14, borderRadius:8, paddingX:20, paddingY:10, icon:'' },
            };
            return { ...base, content: contents[widgetType] || {} };
        },

        generateWidgetStyle(widget) {
            const s = widget.style || {};
            const p = s.padding || {};
            const m = s.margin  || {};
            const css = [];
            if (p.unit !== undefined) {
                const pu = p.unit || 'px';
                css.push(`padding:${p.top||0}${pu} ${p.right||0}${pu} ${p.bottom||0}${pu} ${p.left||0}${pu}`);
            }
            if (m.unit !== undefined) {
                const mu = m.unit || 'px';
                css.push(`margin:${m.top||0}${mu} ${m.right||0}${mu} ${m.bottom||0}${mu} ${m.left||0}${mu}`);
            }
            if (s.background && s.background.color) css.push(`background-color:${s.background.color}`);

            // Border + Shadow (heading's Advanced tab, 3rd item) — mirrors
            // the same block in _render_functions.blade.php's widget-wrapper
            // renderer, just against the reactive widget object instead of
            // the saved array. Reads generically off any widget's
            // style.border/.shadow; harmless no-op for widgets that don't
            // expose UI for them (type stays 'none'/enabled stays false).
            const b = s.border || {};
            if ((b.type || 'none') !== 'none') {
                const bw = b.width || {};
                css.push(`border-style:${b.type}`);
                css.push(`border-color:${b.color || '#e5e7eb'}`);
                css.push(`border-top-width:${bw.top||0}px`);
                css.push(`border-right-width:${bw.right||0}px`);
                css.push(`border-bottom-width:${bw.bottom||0}px`);
                css.push(`border-left-width:${bw.left||0}px`);
            }
            const r = b.radius || {};
            const rtl = r.tl !== '' && r.tl != null ? r.tl : 0;
            const rtr = r.tr !== '' && r.tr != null ? r.tr : 0;
            const rbr = r.br !== '' && r.br != null ? r.br : 0;
            const rbl = r.bl !== '' && r.bl != null ? r.bl : 0;
            if ((rtl + rtr + rbr + rbl) > 0) {
                const ru = r.unit || 'px';
                css.push(`border-radius:${rtl}${ru} ${rtr}${ru} ${rbr}${ru} ${rbl}${ru}`);
            }
            const sh = s.shadow || {};
            if (sh.enabled) {
                const inset = sh.inset ? 'inset ' : '';
                css.push(`box-shadow:${inset}${sh.x||0}px ${sh.y||4}px ${sh.blur||16}px ${sh.spread||0}px ${sh.color||'rgba(0,0,0,0.1)'}`);
            }

            return css.join(';');
        },

        // ── Canvas preview helpers (used by container-node.blade.php via x-html) ──
        renderAlertHTML(c) {
            const cfgs = {
                info:    {bg:'#eff6ff',border:'#3b82f6',text:'#1d4ed8',icon:'fa-solid fa-circle-info'},
                success: {bg:'#f0fdf4',border:'#22c55e',text:'#15803d',icon:'fa-solid fa-circle-check'},
                warning: {bg:'#fffbeb',border:'#f59e0b',text:'#b45309',icon:'fa-solid fa-triangle-exclamation'},
                danger:  {bg:'#fef2f2',border:'#ef4444',text:'#b91c1c',icon:'fa-solid fa-circle-xmark'},
            };
            const t = cfgs[c.type||'info'] || cfgs.info;
            return `<div style="background:${t.bg};border-right:4px solid ${t.border};border-radius:6px;padding:10px 14px;display:flex;gap:10px;align-items:flex-start"><i class="${t.icon}" style="color:${t.border};font-size:15px;margin-top:2px"></i><div><div style="font-weight:700;color:${t.text};font-size:13px">${c.title||'توجه'}</div><div style="color:${t.text};font-size:12px;margin-top:3px;opacity:.85">${c.text||''}</div></div></div>`;
        },

        renderSocialHTML(c) {
            const iconMap = {instagram:'fa-brands fa-instagram',telegram:'fa-brands fa-telegram',whatsapp:'fa-brands fa-whatsapp',twitter:'fa-brands fa-x-twitter',facebook:'fa-brands fa-facebook-f',linkedin:'fa-brands fa-linkedin-in',youtube:'fa-brands fa-youtube',github:'fa-brands fa-github'};
            const size = c.size||36, spacing = c.spacing||8, style = c.style||'filled', radius = c.borderRadius||8;
            const justify = c.align==='left'?'flex-start':(c.align==='right'?'flex-end':'center');
            const icons = (c.items||[]).map(it=>{
                const fa = iconMap[it.platform||'instagram']||'fa-brands fa-instagram';
                let bg, border, clr;
                if (style === 'filled') {
                    bg = `background:${it.color||'#1967d2'}`;
                    border = ';border:none';
                    clr = '#fff';
                } else if (style === 'outline') {
                    bg = 'background:transparent';
                    border = `;border:2px solid ${it.color||'#1967d2'}`;
                    clr = it.color||'#1967d2';
                } else {
                    // minimal — icon only, no bg, no border
                    bg = 'background:transparent';
                    border = ';border:none';
                    clr = it.color||'#1967d2';
                }
                return `<a href="${it.url||'#'}" style="display:inline-flex;align-items:center;justify-content:center;width:${size}px;height:${size}px;${bg}${border};border-radius:${radius}px;color:${clr};text-decoration:none"><i class="${fa}" style="font-size:${Math.round(size*.45)}px"></i></a>`;
            }).join('');
            return `<div style="display:flex;gap:${spacing}px;flex-wrap:wrap;justify-content:${justify};padding:6px">${icons}</div>`;
        },

        widgetLabel(w) {
            return {
                heading:'عنوان', text:'متن', html:'HTML', richtext:'ویرایشگر متن', button:'دکمه', image:'تصویر',
                video:'ویدیو', divider:'جداکننده', spacer:'فاصله‌گذار',
                icon:'آیکون', alert:'هشدار', 'star-rating':'ستاره‌بندی',
                counter:'شمارنده', audio:'صدا', 'menu-anchor':'لنگر',
                'image-box':'جعبه تصویر', 'icon-box':'جعبه آیکون',
                'icon-list':'لیست آیکون', 'progress-bar':'نوار پیشرفت',
                testimonial:'نظر کاربر', 'social-icons':'شبکه‌های اجتماعی',
                'google-map':'نقشه', tabs:'تب‌بندی', accordion:'آکاردئون',
                countdown:'شمارش معکوس', 'image-gallery':'گالری تصاویر',
                'image-carousel':'کاروسل تصویر', toggle:'تغییر وضعیت', 'read-more':'بیشتر بخوانید',
                'posts-grid':'شبکه مطالب', 'posts-list':'لیست مطالب',
                'products-grid':'شبکه محصولات', 'product-categories':'دسته‌بندی محصولات',
                form:'فرم تماس', cta:'CTA', 'price-table':'جدول قیمت', 'testimonial-carousel':'کاروسل نظرات',
                toc:'فهرست مطالب',
                'site-logo':'لوگو سایت', 'nav-menu':'منوی ناوبری',
                'search-bar':'نوار جستجو', 'header-cart':'سبد خرید',
                'header-button':'دکمه هدر'
            }[w.widget] || w.widget;
        },

        // ── TINYMCE RICH TEXT EDITOR ──────────────────────────
        /**
         * مقداردهی اولیه TinyMCE برای المان ویرایشگر متن
         * این متد وقتی selected.widget === 'richtext' می‌شود فراخوانی می‌شود
         */
        _pbInitTinyMCE() {
            if (typeof tinymce === 'undefined') return;
            const el = document.getElementById('pb-richtext-editor');
            if (!el) return;

            // اگر نمونه قبلی وجود دارد حذف می‌کنیم
            const existing = tinymce.get('pb-richtext-editor');
            if (existing) existing.remove();

            const self = this;
            tinymce.init({
                selector: '#pb-richtext-editor',
                license_key: 'gpl',
                language: 'fa',
                language_url: '/tinymce/langs/fa.js',
                directionality: 'rtl',
                base_url: '/tinymce',
                suffix: '.min',
                height: 450,
                resize: false,
                menubar: false,
                plugins: [
                    'lists', 'link', 'image', 'table', 'code', 'fullscreen',
                    'searchreplace', 'wordcount'
                ],
                toolbar: 'undo redo | styles | bold italic underline | forecolor backcolor | alignright aligncenter alignleft | bullist numlist | link | removeformat | code fullscreen',
                toolbar_mode: 'sliding',
                toolbar_sticky: false,
                content_style: [
                    'body { font-family: Vazirmatn, Tahoma, Arial, sans-serif;',
                    '       font-size: 15px; line-height: 1.8; direction: rtl;',
                    '       text-align: right; margin: 8px 12px; color: #1e293b; }',
                    'img { max-width: 100%; height: auto; }',
                    'table { border-collapse: collapse; width: 100%; }',
                    'td, th { border: 1px solid #e5e7eb; padding: 6px 10px; }',
                    'blockquote { border-right: 4px solid #1967d2; margin: 0; padding: 8px 16px; background: #f8fafc; }'
                ].join(''),
                skin: 'oxide',
                content_css: false,
                promotion: false,
                branding: false,
                setup(editor) {
                    editor.on('init', () => {
                        // محتوای فعلی را در ادیتور بارگذاری می‌کنیم
                        if (self.selected && self.selected.widget === 'richtext') {
                            editor.setContent(self.selected.content.html || '');
                        }
                    });
                    // همگام‌سازی محتوا با Alpine هر بار که تغییر می‌کند
                    editor.on('change keyup input NodeChange', () => {
                        if (self.selected && self.selected.widget === 'richtext') {
                            self.selected.content.html = editor.getContent();
                            self.isDirty = true;
                        }
                    });
                }
            });
        },

        /**
         * حذف TinyMCE و ذخیره محتوا قبل از حذف
         */
        _pbDestroyTinyMCE(widgetToSave) {
            if (typeof tinymce === 'undefined') return;
            const ed = tinymce.get('pb-richtext-editor');
            if (ed) {
                if (widgetToSave && widgetToSave.widget === 'richtext') {
                    widgetToSave.content.html = ed.getContent();
                }
                ed.remove();
            }
        },

        // ── UPLOAD ────────────────────────────────────────────
        async pbUploadFile(file, type, widget) {
            if (!file) return;

            // حجم فایل را قبل از آپلود چک کن (100MB)
            const maxBytes = 100 * 1024 * 1024;
            if (file.size > maxBytes) {
                alert('حجم فایل بیشتر از ۱۰۰ مگابایت است.');
                return;
            }

            this.pbUploadProgress = 2;
            this.pbUploadTarget = widget.id;

            return new Promise((resolve, reject) => {
                const form = new FormData();
                form.append('file', file);

                const xhr = new XMLHttpRequest();
                xhr.open('POST', '/api/builder/upload');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.upload.onprogress = (e) => {
                    if (e.lengthComputable) {
                        this.pbUploadProgress = Math.round((e.loaded / e.total) * 90) + 5;
                    }
                };
                xhr.onload = () => {
                    this.pbUploadProgress = 0;
                    this.pbUploadTarget = null;

                    // وقتی post_max_size از سرور رد میشه، 413 برمیگردونه
                    if (xhr.status === 413) {
                        alert('حجم فایل از محدودیت سرور بیشتر است. لطفاً فایل کوچک‌تری انتخاب کنید.');
                        reject(new Error('413'));
                        return;
                    }

                    // گاهی PHP یک warning HTML قبل از JSON اضافه میکنه — JSON را extract میکنیم
                    let res = null;
                    const raw = xhr.responseText;
                    const jsonStart = raw.indexOf('{');
                    try {
                        res = JSON.parse(jsonStart >= 0 ? raw.slice(jsonStart) : raw);
                    } catch (e) {
                        alert('خطای سرور — لطفاً مجدد تلاش کنید.');
                        reject(e);
                        return;
                    }

                    if (xhr.status >= 200 && xhr.status < 300 && res.success) {
                        // gallery-image: push to images array instead of setting src
                        if (type === 'gallery-image') {
                            if (!Array.isArray(widget.content.images)) widget.content.images = [];
                            widget.content.images.push({ src: res.url, alt: '' });
                        } else if (type === 'avatar') {
                            widget.content.avatar = res.url;
                        } else if (type === 'site-logo') {
                            widget.content.logoUrl = res.url;
                        } else {
                            widget.content.src = res.url;
                        }
                        this.pbUploadProgress = 100;
                        this.isDirty = true;
                        setTimeout(() => { this.pbUploadProgress = 0; }, 1500);
                        resolve(res.url);
                    } else {
                        const msg = res.message || res.errors?.file?.[0] || 'خطا در آپلود';
                        alert(msg);
                        reject(new Error(msg));
                    }
                };
                xhr.onerror = () => {
                    this.pbUploadProgress = 0;
                    this.pbUploadTarget = null;
                    alert('خطای شبکه — مجدد تلاش کنید');
                    reject(new Error('network error'));
                };
                xhr.send(form);
            });
        },

        // ── MEDIA PICKER METHODS ──────────────────────────────────

        /** باز کردن media picker برای یک المان */
        openMediaPicker(widget, field = 'src', fileType = 'image') {
            this.mediaPicker._widget  = widget;
            this.mediaPicker._field   = field;
            this.mediaPicker.fileType = fileType;
            this.mediaPicker.open     = true;
            this.mediaPicker.tab      = 'library';
            this.mediaPicker.search   = '';
            this.fetchMediaFiles();
        },

        closeMediaPicker() {
            this.mediaPicker.open = false;
        },

        // ── ICON PICKER METHODS ──────────────────────────────────
        /**
         * باز کردن Icon Picker — callback با کلاس FA انتخابی صدا می‌شود
         * مثال: openIconPicker(cls => selected.content.icon = cls)
         */
        openIconPicker(callback) {
            this.iconPicker.callback = callback;
            this.iconPicker.search   = '';
            this.iconPicker.category = 'all';
            this.iconPicker.open     = true;
        },

        /** انتخاب آیکون و بستن پاپ‌آپ */
        selectIcon(cls) {
            if (typeof this.iconPicker.callback === 'function') {
                this.iconPicker.callback(cls);
                this.isDirty = true;
            }
            this.iconPicker.open     = false;
            this.iconPicker.callback = null;
        },

        /** بستن Icon Picker بدون انتخاب */
        closeIconPicker() {
            this.iconPicker.open     = false;
            this.iconPicker.callback = null;
        },

        /** لیست آیکون‌های فیلترشده بر اساس جستجو و دسته */
        filteredIcons() {
            const q   = (this.iconPicker.search || '').toLowerCase().trim();
            const cat = this.iconPicker.category;
            return FA_ICONS.filter(ic => {
                if (cat !== 'all' && ic.cat !== cat) return false;
                if (q && !ic.name.includes(q) && !ic.cls.includes(q))  return false;
                return true;
            });
        },

        /** باز کردن media picker با callback (برای مسیرهای nested مثل style.background.image.src) */
        openMediaPickerWithCallback(callback, fileType = 'image') {
            this.mediaPicker._callback = callback;
            this.mediaPicker._widget   = null;
            this.mediaPicker._field    = null;
            this.mediaPicker.fileType  = fileType;
            this.mediaPicker.open      = true;
            this.mediaPicker.tab       = 'library';
            this.mediaPicker.search    = '';
            this.fetchMediaFiles();
        },

        /** انتخاب یک فایل از کتابخانه و اعمال روی المان */
        selectMediaFile(url) {
            const { _widget, _field, _callback } = this.mediaPicker;
            if (_callback) {
                // حالت callback — مستقیم تابع را صدا می‌زنیم
                _callback(url);
                this.mediaPicker._callback = null;
                this.isDirty = true;
            } else if (_widget) {
                if (_field === 'avatar') {
                    _widget.content.avatar = url;
                } else if (_field === 'gallery') {
                    if (!Array.isArray(_widget.content.images)) _widget.content.images = [];
                    _widget.content.images.push({ src: url, alt: '' });
                } else {
                    _widget.content[_field] = url;
                }
                this.isDirty = true;
            }
            this.closeMediaPicker();
        },

        /** بارگذاری لیست فایل‌ها از API با فیلتر نوع */
        async fetchPostCategories() {
            try {
                const res = await fetch('/api/builder/post-categories');
                this.postCategories = await res.json();
            } catch (e) {
                // در صورت خطا، آرایه خالی باقی می‌ماند
            }
        },

        async fetchMediaFiles() {
            this.mediaPicker.loading = true;
            try {
                const url = `/api/builder/media-files?type=${this.mediaPicker.fileType}`;
                const res = await fetch(url, {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                });
                this.mediaPicker.files = await res.json();
            } catch (e) {
                console.error('media-files fetch error', e);
            }
            this.mediaPicker.loading = false;
        },

        /** آپلود از تب upload در media picker و بازگشت به library */
        async pbMediaPickerUpload(file) {
            if (!file) return;
            this.mediaPicker._uploadProgress = 2;
            const form = new FormData();
            form.append('file', file);
            form.append('_token', this.csrf);
            return new Promise((resolve) => {
                const xhr = new XMLHttpRequest();
                xhr.open('POST', '/api/builder/media-upload');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.upload.onprogress = (e) => {
                    if (e.lengthComputable) {
                        this.mediaPicker._uploadProgress = Math.round((e.loaded / e.total) * 90) + 5;
                    }
                };
                xhr.onload = async () => {
                    this.mediaPicker._uploadProgress = 0;
                    let res = null;
                    try { res = JSON.parse(xhr.responseText); } catch {}
                    if (res && res.success) {
                        // رفرش کتابخانه و انتخاب فایل آپلودشده
                        await this.fetchMediaFiles();
                        this.mediaPicker.tab = 'library';
                        this.selectMediaFile(res.url);
                    }
                    resolve(res);
                };
                xhr.onerror = () => { this.mediaPicker._uploadProgress = 0; resolve(null); };
                xhr.send(form);
            });
        },

        pbYoutubeEmbed(url) {
            if (!url) return '';
            const match = url.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|shorts\/))([A-Za-z0-9_-]{11})/);
            return match ? 'https://www.youtube.com/embed/' + match[1] : url;
        },

        // ── HOVER CSS INJECTION (Part A — file 02, extended file 03/06) ─
        generateHoverCSS(container, depth = 0) {
            const hoverStyles = this.generateContainerStyle(container, this.activeBreakpoint, 'hover', depth);
            let css = '';
            if (hoverStyles) {
                css += `[data-container-id="${container.id}"]:hover .pb-container-inner { ${hoverStyles} }`;
            }
            const gc = container.style.globalColors;
            if (gc && gc.linkColor) {
                css += `\n[data-container-id="${container.id}"] a { color: ${gc.linkColor}; }`;
            }
            // Hover transform (Part E — file 06)
            const th = container.advanced && container.advanced.transformHover;
            if (th) {
                const ht = [];
                if (th.rotate) ht.push(`rotate(${th.rotate}deg)`);
                if (th.rotateX) ht.push(`rotateX(${th.rotateX}deg)`);
                if (th.rotateY) ht.push(`rotateY(${th.rotateY}deg)`);
                if (th.skewX) ht.push(`skewX(${th.skewX}deg)`);
                if (th.skewY) ht.push(`skewY(${th.skewY}deg)`);
                if (th.scaleX !== 1 || th.scaleY !== 1) ht.push(`scale(${th.scaleX}, ${th.scaleY})`);
                if (th.offsetX || th.offsetY) ht.push(`translate(${th.offsetX}px, ${th.offsetY}px)`);
                if (th.flipH) ht.push('scaleX(-1)');
                if (th.flipV) ht.push('scaleY(-1)');
                if (ht.length) {
                    css += `\n[data-container-id="${container.id}"]:hover { transform: ${ht.join(' ')}; transition: transform ${th.transitionDuration || 300}ms ease; }`;
                }
            }
            return css;
        },

        generateHoverCSSRecursive(container, depth = 0) {
            let css = this.generateHoverCSS(container, depth);
            if (container.children) {
                container.children.forEach(child => {
                    if (child.type !== 'widget') {
                        css += '\n' + this.generateHoverCSSRecursive(child, depth + 1);
                    }
                });
            }
            return css;
        },

        // ── CUSTOM CSS INJECTION (Part D/E — file 06) ─────────
        generateCustomCSS(container) {
            const customCss = container.advanced && container.advanced.customCss;
            if (!customCss || !customCss.trim()) return '';
            return customCss.replace(/\bselector\b/g, `[data-container-id="${container.id}"]`);
        },

        generateCustomCSSRecursive(container) {
            let css = this.generateCustomCSS(container);
            if (container.children) {
                container.children.forEach(child => {
                    if (child.type !== 'widget') {
                        css += '\n' + this.generateCustomCSSRecursive(child);
                    }
                });
            }
            return css;
        },

        // ── CUSTOM ATTRIBUTES (Phase 7.3 — Elementor's key|value-per-line
        // textarea convention: the designer types the FULL attribute name
        // themselves, one per line, so a `data-` prefix is only present when
        // they actually typed it — this function must NOT add one on top).
        customAttrsObject(container) {
            const attrs = container.advanced && container.advanced.customAttributes;
            if (!attrs || !attrs.length) return {};
            const result = {};
            attrs.forEach(attr => {
                if (attr.key && attr.key.trim()) {
                    result[attr.key.trim()] = attr.value || '';
                }
            });
            return result;
        },

        // Bare `x-bind="obj"` (Alpine's multi-attribute form) only evaluates
        // once at mount — Alpine's own directive source wraps the `x-bind:foo`
        // single-attribute form in a reactive `effect()`, but NOT the bare
        // object form, so it never re-applies attributes after the initial
        // render. That's fine for attributes fixed at creation time, but the
        // whole point of Phase 7.3's textarea is editing this live and seeing
        // it reflected immediately — so this container-node's custom
        // attributes go through `x-effect` (genuinely reactive) calling this,
        // which manually diffs and re-applies data-* mounts to the target
        // element instead of relying on x-bind's one-shot object binding.
        applyCustomAttrs(el, container) {
            const next = this.customAttrsObject(container);
            const prevKeys = el._pbCustomAttrKeys || [];
            prevKeys.forEach(key => { if (!(key in next)) el.removeAttribute(key); });
            Object.entries(next).forEach(([key, value]) => el.setAttribute(key, value));
            el._pbCustomAttrKeys = Object.keys(next);
        },

        // Textarea getter/setter pair (same pattern as conditionalRulesText/
        // setConditionalRulesText): the array of {key,value} stays the real
        // stored shape (unchanged from before this phase, so nothing about
        // persistence/save format changes), the textarea is just a derived
        // one-line-per-entry text view of it.
        customAttributesText(container) {
            const attrs = (container.advanced && container.advanced.customAttributes) || [];
            return attrs.map(a => `${a.key || ''}|${a.value || ''}`).join('\n');
        },
        setCustomAttributesText(container, text) {
            container.advanced.customAttributes = text.split('\n')
                .map(line => {
                    const idx = line.indexOf('|');
                    if (idx === -1) return { key: line.trim(), value: '' };
                    return { key: line.slice(0, idx).trim(), value: line.slice(idx + 1).trim() };
                })
                .filter(a => a.key);
        },

        // ── SHAPE DIVIDERS (Part B/D — file 03) ───────────────
        renderShapeDividers(container) {
            const dividers = container.style.shapeDividers;
            if (!dividers) return '';
            const render = (cfg, position) => {
                if (!cfg || cfg.type === 'none' || !SHAPE_DIVIDERS[cfg.type]) return '';
                const path = SHAPE_DIVIDERS[cfg.type];
                const posStyle = position === 'top' ? 'top:0' : 'bottom:0';
                const isTop = position === 'top';
                const flipX = cfg.flip ? 'scaleX(-1)' : '';
                const flipY = isTop ? 'scaleY(-1)' : '';
                const transform = [flipX, flipY].filter(Boolean).join(' ') || 'none';
                const zIndex = cfg.front ? 2 : 0;
                return `<div style="position:absolute;left:0;right:0;${posStyle};height:${cfg.height || 100}px;width:100%;overflow:hidden;z-index:${zIndex};transform:${transform};line-height:0"><svg viewBox="0 0 1000 100" preserveAspectRatio="none" style="display:block;margin:0 auto;width:${cfg.width || 100}%;height:100%;fill:${cfg.color || '#ffffff'}"><path d="${path}"/></svg></div>`;
            };
            return render(dividers.top, 'top') + render(dividers.bottom, 'bottom');
        },

        getShapeDividerKeys() {
            return Object.keys(SHAPE_DIVIDERS);
        },

        getShapePath(key) {
            return SHAPE_DIVIDERS[key] || '';
        },

        getShapeDividerName(key) {
            return SHAPE_DIVIDER_NAMES[key] || key;
        },

        // ── MOTION EFFECTS (Part B — file 05) ────────────────
        initEntranceAnimations() {
            if (this._entranceObserver) {
                this._entranceObserver.disconnect();
                this._entranceObserver = null;
            }
            const root = document.getElementById('pb-canvas-wrap');
            if (!root) return;

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (!entry.isIntersecting) return;
                    const el = entry.target;
                    const cid = el.dataset.containerId;
                    if (!cid) return;
                    const container = this.findContainer(cid);
                    if (!container || !container.advanced) return;

                    const entrance = container.advanced.motionEffects && container.advanced.motionEffects.entrance;
                    if (entrance && entrance.animation !== 'none') {
                        el.style.animationDuration = (entrance.duration || 1000) + 'ms';
                        el.style.animationDelay   = (entrance.delay   || 0)    + 'ms';
                        el.classList.add('pb-anim-' + entrance.animation);
                    }

                    const blockReveal = container.advanced.blockReveal;
                    if (blockReveal && blockReveal.enabled) {
                        const panel = el.querySelector('.pb-reveal-left,.pb-reveal-right,.pb-reveal-top,.pb-reveal-bottom');
                        if (panel) panel.classList.add('pb-reveal-active');
                    }

                    observer.unobserve(el);
                });
            }, { threshold: 0.2, root });

            document.querySelectorAll('[data-container-id]').forEach(el => {
                const cid = el.dataset.containerId;
                const container = this.findContainer(cid);
                if (!container || !container.advanced) return;
                const entrance = container.advanced.motionEffects && container.advanced.motionEffects.entrance;
                const blockReveal = container.advanced.blockReveal;
                if ((entrance && entrance.animation !== 'none') || (blockReveal && blockReveal.enabled)) {
                    observer.observe(el);
                }
            });

            this._entranceObserver = observer;
        },

        initScrollParallax() {
            const wrap = document.getElementById('pb-canvas-wrap');
            if (!wrap || this._scrollListenerAttached) return;
            let ticking = false;
            wrap.addEventListener('scroll', () => {
                if (!ticking) {
                    requestAnimationFrame(() => {
                        this.applyScrollParallax(wrap);
                        ticking = false;
                    });
                    ticking = true;
                }
            });
            this._scrollListenerAttached = true;
        },

        applyScrollParallax(wrap) {
            const wrapRect = wrap.getBoundingClientRect();
            document.querySelectorAll('[data-container-id]').forEach(el => {
                const cid = el.dataset.containerId;
                const container = this.findContainer(cid);
                if (!container || !container.advanced) return;
                const scroll = container.advanced.motionEffects && container.advanced.motionEffects.scroll;
                if (!scroll || !scroll.enabled) return;

                const elRect = el.getBoundingClientRect();
                const elTop = elRect.top - wrapRect.top;
                const progress = 1 - (elTop + elRect.height) / (wrapRect.height + elRect.height);
                const clamped = Math.max(0, Math.min(1, progress));

                const start = (scroll.viewportStart || 0)   / 100;
                const end   = (scroll.viewportEnd   || 100) / 100;
                if (clamped < start || clamped > end) return;

                const scrollProgress = (clamped - start) / Math.max(end - start, 0.001);
                const offset = (scrollProgress - 0.5) * (scroll.speed || 4) * 50;
                const inner = el.querySelector('.pb-container-inner');
                if (!inner) return;
                inner.style.transform = scroll.direction === 'horizontal'
                    ? `translateX(${offset}px)`
                    : `translateY(${offset}px)`;
            });
        },

        initMouseTrack() {
            const wrap = document.getElementById('pb-canvas-wrap');
            if (!wrap || this._mouseListenerAttached) return;
            wrap.addEventListener('mousemove', (e) => this.applyMouseTrack(e, wrap));
            wrap.addEventListener('mouseleave', () => {
                document.querySelectorAll('[data-container-id]').forEach(el => {
                    const inner = el.querySelector('.pb-container-inner');
                    if (inner) inner.style.transform = '';
                });
            });
            this._mouseListenerAttached = true;
        },

        applyMouseTrack(e, wrap) {
            document.querySelectorAll('[data-container-id]').forEach(el => {
                const cid = el.dataset.containerId;
                const container = this.findContainer(cid);
                if (!container || !container.advanced) return;
                const mouse = container.advanced.motionEffects && container.advanced.motionEffects.mouse;
                if (!mouse || !mouse.enabled) return;

                const rect = el.getBoundingClientRect();
                const x = (e.clientX - (rect.left + rect.width  / 2)) / (rect.width  / 2);
                const y = (e.clientY - (rect.top  + rect.height / 2)) / (rect.height / 2);
                const speed = mouse.speed || 1;
                const inner = el.querySelector('.pb-container-inner');
                if (!inner) return;

                if (mouse.effect === 'tilt') {
                    inner.style.transform = `perspective(1000px) rotateX(${y * speed * 10}deg) rotateY(${x * speed * 10}deg)`;
                } else if (mouse.effect === 'move') {
                    inner.style.transform = `translate(${x * speed * 10}px, ${y * speed * 10}px)`;
                } else if (mouse.effect === 'scale') {
                    inner.style.transform = `scale(${1 + Math.abs(x) * speed * 0.05})`;
                }
            });
        },

        _forEachContainer(list, fn) {
            for (const c of list) {
                fn(c);
                if (c.children) this._forEachContainer(c.children, fn);
            }
        },

        initParticles() {
            if (typeof tsParticles === 'undefined') return;
            clearTimeout(this._particlesTimer);
            this._particlesTimer = setTimeout(() => {
                this._forEachContainer(this.config.containers, container => {
                    if (!container.advanced || !container.advanced.particles) return;
                    const p = container.advanced.particles;
                    if (!p.enabled) return;
                    const elId = 'particles-' + container.id;
                    const el = document.getElementById(elId);
                    if (!el) return;
                    tsParticles.load(elId, {
                        fullScreen: { enable: false },
                        particles: {
                            number:  { value: p.density || 80 },
                            color:   { value: p.color   || '#1967d2' },
                            move:    { enable: true, speed: p.speed || 1 },
                            opacity: { value: p.opacity ?? 1 },
                            shape:   { type: p.shape || 'circle' },
                            size:    { value: { min: p.sizeMin ?? 2, max: p.sizeMax ?? 5 } }
                        },
                        background: { color: 'transparent' }
                    });
                });
            }, 300);
        },

        // ── STRUCTURE PICKER ─────────────────────────────────
        applyStructurePreset(containerId, presetIndex) {
            const container = this.findContainer(containerId);
            if (!container) return;

            const presets = [
                [50, 50],
                [33.33, 33.33, 33.34],
                [33.33, 66.67],
                [25, 25, 25, 25],
                [100],
                [66.67, 33.33]
            ];
            const gridColsMap = [2, 3, 2, 4, 1, 2];

            if (container.layout.containerType === 'grid') {
                container.layout.gridCols = gridColsMap[presetIndex];
                container.structurePickerDismissed = true;
            } else {
                if (!container.layout.direction) container.layout.direction = 'row';
                // No Wrap, matching real Elementor's default — see the note
                // in childrenAreaStyle().
                container.layout.wrap = false;
                presets[presetIndex].forEach(w => {
                    const child = this.defaultContainer();
                    child.layout.width = { value: w, unit: '%' };
                    child.layout.flexGrow = true;
                    child.structurePickerDismissed = true;
                    container.children.push(child);
                });
            }

            this.isDirty = true;
            this.saveHistory();
            this.$nextTick(() => {
                this.refreshSortable();
                this.refreshResize();
            });
        },

        addFlexColumn() {
            if (!this.selected || this.selected.layout.containerType === 'grid') return;
            if (this.selected.children.length >= 12) return;

            const child = this.defaultContainer();
            child.structurePickerDismissed = true;
            this.selected.children.push(child);

            const count = this.selected.children.length;
            const equalWidth = Math.round((100 / count) * 100) / 100;
            this.selected.children.forEach(c => {
                if (c.layout && c.layout.width) {
                    c.layout.width = { value: equalWidth, unit: '%' };
                }
            });

            this.isDirty = true;
            this.saveHistory();
            this.$nextTick(() => {
                this.refreshSortable();
                this.refreshResize();
            });
        },

        removeFlexColumn() {
            if (!this.selected || this.selected.layout.containerType === 'grid') return;
            if (this.selected.children.length === 0) return;

            this.selected.children.pop();

            if (this.selected.children.length > 0) {
                const count = this.selected.children.length;
                const equalWidth = Math.round((100 / count) * 100) / 100;
                this.selected.children.forEach(c => {
                    if (c.layout && c.layout.width) {
                        c.layout.width = { value: equalWidth, unit: '%' };
                    }
                });
            }

            this.isDirty = true;
            this.saveHistory();
            this.$nextTick(() => {
                this.refreshSortable();
                this.refreshResize();
            });
        },

        // ── OVERLAY STYLE (Part D — file 02) ──────────────────
        generateOverlayStyle(container) {
            const ov = container.style.overlay;
            // Visibility used to be a separate x-show="...overlay.enabled" on
            // the element in container-node.blade.php, alongside this :style
            // binding. After undo()/redo() replace this.config wholesale,
            // that x-show could go stale and keep the layer visible even
            // though .enabled had gone back to false in the real data — a
            // container showing a dark rgba(0,0,0,0.5) tint that no longer
            // matched its own stored overlay.enabled:false (confirmed live:
            // config showed enabled:false on every container while the
            // canvas still rendered the overlay). Returning 'display:none'
            // from THIS single already-reactive binding, instead of relying
            // on a second independently-tracked directive, removes the
            // second reactive dependency that was going stale.
            if (!ov || !ov.enabled) return 'display:none';
            // Positioning lives HERE now, not as a separate static style="" on
            // the element in container-node.blade.php — Alpine's :style (string
            // form) replaces the whole cssText, so a static style="" sitting
            // next to it on the same element gets silently wiped (documented
            // rule in CLAUDE.md, first found on the shape-divider grid).
            const styles = ['position:absolute', 'inset:0', 'pointer-events:none', 'z-index:1'];
            if (ov.type === 'gradient' && ov.gradient) {
                const g = ov.gradient;
                const stops = g.stops.map(s => `${s.color} ${s.position}%`).join(', ');
                const bg = g.type === 'linear'
                    ? `linear-gradient(${g.angle || 135}deg, ${stops})`
                    : `radial-gradient(circle, ${stops})`;
                styles.push(`background:${bg}`);
            } else if (ov.type === 'image' && ov.image && ov.image.src) {
                styles.push(`background-image:url('${ov.image.src}')`);
                styles.push(`background-position:${ov.image.position || 'center center'}`);
                styles.push(`background-size:${ov.image.size || 'cover'}`);
                styles.push(`background-repeat:${ov.image.repeat || 'no-repeat'}`);
                styles.push(`background-attachment:${ov.image.attachment || 'scroll'}`);
            } else {
                styles.push(`background:${ov.color || 'rgba(0,0,0,0.5)'}`);
            }
            styles.push(`opacity:${(ov.opacity || 0) / 100}`);
            return styles.join(';');
        }
    };
}

window.pageBuilder = pageBuilder;
