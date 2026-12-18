<style>
    .academy-instructor {
        --academy-ink: #172b4c;
        --academy-muted: #526179;
        --academy-accent: #076f4d;
        --academy-line: #e6ebf0;
        background: #f5f7fb;
        color: var(--academy-ink);
        padding: clamp(1rem, 3vw, 2.5rem);
    }

    .academy-instructor__grid {
        display: grid;
        grid-template-columns: minmax(13rem, 15rem) minmax(0, 1fr);
        gap: clamp(1rem, 2vw, 1.75rem);
        max-width: 100rem;
        margin-inline: auto;
        align-items: start;
    }

    .academy-instructor__panel {
        background: #fff;
        border: 1px solid var(--academy-line);
        border-radius: 1.15rem;
        box-shadow: 0 8px 26px rgb(23 43 76 / 5%);
    }

    .academy-instructor__content {
        display: grid;
        gap: 1.25rem;
        min-width: 0;
    }

    .academy-instructor__content > .alert { margin-bottom: 0; }

    .academy-instructor__rail { padding: .8rem; }

    .academy-instructor__profile {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: .55rem;
        text-align: center;
        overflow-wrap: anywhere;
        padding: 1rem .5rem;
        margin-bottom: .65rem;
        border-bottom: 1px solid var(--academy-line);
    }

    .academy-instructor__profile strong { font-size: 1.05rem; }

    .academy-instructor__avatar {
        display: grid;
        place-items: center;
        border-radius: 50%;
        width: 5.5rem;
        height: 5.5rem;
        object-fit: cover;
        background: #e0f6ee;
        color: var(--academy-accent);
        font-size: 2rem;
        margin-bottom: .2rem;
    }

    .academy-instructor__rail nav { display: grid; gap: .2rem; }

    .academy-instructor__rail nav a {
        display: flex;
        gap: .7rem;
        align-items: center;
        padding: .65rem .7rem;
        border-radius: .65rem;
        color: var(--academy-ink);
        font-size: .9rem;
        line-height: 1.45;
        text-decoration: none;
    }

    .academy-instructor__rail nav i { width: 1.15rem; text-align: center; flex-shrink: 0; }

    .academy-instructor__rail nav a:hover,
    .academy-instructor__rail nav a[aria-current="page"] {
        background: #e9f7f0;
        color: var(--academy-accent);
    }

    .academy-instructor__rail nav a[aria-current="page"] { font-weight: 700; }

    .academy-instructor__hero {
        display: grid;
        align-items: center;
        gap: 1rem;
        padding: clamp(1.25rem, 3vw, 2.5rem);
        background: linear-gradient(110deg, #eff4ff, #fff 58%);
    }

    .academy-instructor__hero--illustrated { grid-template-columns: minmax(0, 1fr) minmax(0, .85fr); }
    .academy-instructor__hero img { display: block; width: min(100%, 22rem); height: auto; justify-self: center; }
    .academy-instructor__hero h1 { font-size: clamp(1.45rem, 2.7vw, 2.35rem); font-weight: 800; margin: .35rem 0 .65rem; }
    .academy-instructor__hero p { color: var(--academy-muted); margin: 0 0 1.15rem; }
    .academy-instructor__hero .academy-instructor__eyebrow { color: var(--academy-accent); margin: 0; font-weight: 700; }

    .academy-instructor__primary {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        color: #fff;
        background: var(--academy-accent);
        border-radius: .65rem;
        font-weight: 700;
        text-decoration: none;
        padding: .65rem 1rem;
    }

    .academy-instructor__primary:hover { color: #fff; background: #055d40; }

    .academy-instructor__stats,
    .academy-instructor__overview { display: grid; gap: 1rem; }
    .academy-instructor__stats { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .academy-instructor__overview { grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: start; }

    .academy-instructor__stat {
        display: flex;
        align-items: center;
        gap: .7rem;
        padding: 1rem;
        color: inherit;
        text-decoration: none;
    }

    .academy-instructor__stat:hover { color: inherit; border-color: #9acfb9; }

    .academy-instructor__stat-icon {
        display: grid;
        place-items: center;
        flex: 0 0 2.75rem;
        height: 2.75rem;
        border-radius: 50%;
        color: #fff;
        font-size: 1rem;
    }

    .academy-instructor__stat-icon--green { background: linear-gradient(145deg, #0d976b, #0db283); }
    .academy-instructor__stat-icon--blue { background: linear-gradient(145deg, #1772b6, #18a8d1); }
    .academy-instructor__stat-icon--rose { background: linear-gradient(145deg, #bc3459, #ea6876); }
    .academy-instructor__stat-icon--violet { background: linear-gradient(145deg, #7739ad, #a156cc); }

    .academy-instructor__stat strong {
        display: block;
        font-size: clamp(1rem, 1.6vw, 1.35rem);
        line-height: 1.4;
        overflow-wrap: anywhere;
    }

    .academy-instructor__muted { color: var(--academy-muted); font-size: .86rem; }
    .academy-instructor__section { padding: clamp(1rem, 2vw, 1.4rem); scroll-margin-top: 6rem; }
    .academy-instructor__section h2 { font-size: 1.1rem; font-weight: 750; margin: 0 0 .5rem; }
    .academy-instructor__section-head { display: flex; justify-content: space-between; flex-wrap: wrap; gap: .5rem; }
    .academy-instructor__section-head a, .academy-instructor__profile a { color: var(--academy-accent); font-size: .85rem; }

    .academy-instructor__chart {
        display: grid;
        grid-template-columns: repeat(12, minmax(0, 1fr));
        gap: .3rem;
        direction: ltr;
        text-align: center;
        font-size: .76rem;
        color: var(--academy-muted);
        margin: 1rem 0;
    }

    .academy-instructor__chart-track {
        display: flex;
        align-items: end;
        justify-content: center;
        height: 8rem;
        border-bottom: 1px solid #c8d6cf;
        margin-bottom: .35rem;
        background: repeating-linear-gradient(to top, #fff 0 calc(25% - 1px), #eaf0ed calc(25% - 1px) 25%);
    }

    .academy-instructor__chart-track span {
        width: min(70%, 1.5rem);
        height: max(2px, var(--bar-height));
        border-radius: .3rem .3rem 0 0;
        background: #168963;
    }

    .academy-instructor__chart-values { color: var(--academy-accent); font-size: .85rem; margin-top: .6rem; }
    .academy-instructor__chart-values summary { cursor: pointer; }
    .academy-instructor__chart-values dl { margin: .5rem 0 0; color: var(--academy-ink); }
    .academy-instructor__chart-values dl div { display: flex; justify-content: space-between; gap: .6rem; padding: .25rem 0; }
    .academy-instructor__chart-values dd { margin: 0; }

    .academy-instructor__rows { list-style: none; padding: 0; margin: .45rem 0 0; }

    .academy-instructor__rows > li,
    .academy-instructor__course-list > a {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .7rem;
        padding: .65rem 0;
        overflow-wrap: anywhere;
    }

    .academy-instructor__rows > * + * { border-top: 1px solid var(--academy-line); }
    .academy-instructor__rows strong { display: block; font-size: .93rem; color: var(--academy-ink); }
    .academy-instructor__rows bdi { color: var(--academy-accent); font-size: .85rem; }
    .academy-instructor__course-list > a { color: var(--academy-accent); text-decoration: none; }
    .academy-instructor__course-list > a:hover strong { text-decoration: underline; }

    .academy-instructor :is(a, summary):focus-visible {
        outline: 2px solid #167954;
        outline-offset: 3px;
    }

    @media (max-width: 1199px) {
        .academy-instructor__stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    @media (max-width: 991px) {
        .academy-instructor__grid { grid-template-columns: minmax(0, 1fr); }
        .academy-instructor__profile { flex-direction: row; text-align: start; padding: .3rem .6rem .65rem; gap: .75rem; }
        .academy-instructor__avatar { width: 2.75rem; height: 2.75rem; margin: 0; }
        .academy-instructor__rail nav { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    @media (max-width: 575px) {
        .academy-instructor__overview { grid-template-columns: minmax(0, 1fr); }
        .academy-instructor__hero--illustrated { grid-template-columns: minmax(0, 1fr); }
        .academy-instructor__hero img { width: min(72%, 14rem); }
        .academy-instructor__stat { gap: .45rem; padding: .65rem; }
        .academy-instructor__stat-icon { flex-basis: 2rem; height: 2rem; font-size: .8rem; }
    }
</style>
