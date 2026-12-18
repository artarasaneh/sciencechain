<style>
    .academy-student {
        --student-text: #192b4d;
        --student-muted: #526179;
        --student-green: #08734f;
        background: #f5f7fb;
        color: var(--student-text);
        padding: clamp(1rem, 3vw, 2.5rem);
    }
    .academy-student__grid {
        display: grid;
        grid-template-columns: minmax(12rem, 15rem) minmax(0, 1fr);
        max-width: 100rem;
        margin-inline: auto;
        gap: clamp(1rem, 3vw, 2rem);
        align-items: start;
    }
    .academy-student__panel {
        background: #fff;
        border: 1px solid #e8edf3;
        border-radius: 1.1rem;
        box-shadow: 0 8px 26px rgb(23 43 76 / 5%);
    }
    .academy-student__profile { text-align: center; padding: 1.4rem .8rem .8rem; }
    .academy-student__profile strong { display: block; margin: .7rem 0 1rem; overflow-wrap: anywhere; }
    .academy-student__avatar {
        display: grid;
        place-items: center;
        object-fit: cover;
        inline-size: 5.25rem;
        block-size: 5.25rem;
        margin: auto;
        border-radius: 50%;
        background: #e4efff;
        color: #284f8e;
        font-size: 2rem;
    }
    .academy-student__profile nav { display: grid; gap: .25rem; text-align: start; }
    .academy-student__profile nav a {
        display: flex;
        align-items: center;
        gap: .65rem;
        border-radius: .65rem;
        color: var(--student-text);
        padding: .7rem;
        text-decoration: none;
    }
    .academy-student__profile nav a:hover, .academy-student__profile nav [aria-current] {
        background: #e8f7ef;
        color: var(--student-green);
    }
    .academy-student__body { min-width: 0; }
    .academy-student__body > section + section { margin-block-start: 1.6rem; }
    .academy-student__heading { font-size: 1.25rem; font-weight: 800; margin: 0 0 .9rem; }
    .academy-student__stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        padding: clamp(.85rem, 2vw, 1.75rem);
        margin: 0;
        text-align: center;
    }
    .academy-student__stats > div { display: flex; flex-direction: column; align-items: center; gap: .3rem; padding: .45rem; }
    .academy-student__stats > div + div { border-inline-start: 1px solid #edf0f5; }
    .academy-student__stats i {
        display: grid;
        place-items: center;
        inline-size: 3.25rem;
        block-size: 3.25rem;
        background: #e9f1fb;
        color: #294d7f;
        border-radius: .9rem;
        font-size: 1.35rem;
        margin-bottom: .15rem;
    }
    .academy-student__stats dt { order: 2; color: var(--student-muted); font-weight: 500; font-size: .85rem; }
    .academy-student__stats dd { order: 1; margin: 0; font-size: clamp(1.05rem, 3vw, 1.8rem); font-weight: 800; }
    .academy-student__purchase {
        display: grid;
        grid-template-columns: minmax(9rem, 23%) minmax(0, 1fr);
        margin-block-end: 1rem;
    }
    .academy-student__cover {
        width: 100%;
        height: 100%;
        min-height: 10rem;
        object-fit: cover;
        border-start-start-radius: 1.1rem;
        border-end-start-radius: 1.1rem;
    }
    .academy-student__cover--fallback { display: grid; place-items: center; font-size: 2rem; background: #e6effc; color: #294d7f; }
    .academy-student__purchase-body { padding: clamp(.9rem, 2vw, 1.5rem); min-width: 0; }
    .academy-student__purchase-body header { display: flex; align-items: start; justify-content: space-between; gap: .8rem; }
    .academy-student__purchase-body h3 { font-size: 1.06rem; font-weight: 750; margin: .15rem 0; overflow-wrap: anywhere; }
    .academy-student__purchase-body h3 a { color: inherit; }
    .academy-student__status { margin: .25rem 0 .6rem; font-size: .86rem; color: var(--student-muted); }
    .academy-student__amount { display: block; font-size: 1.2rem; color: var(--student-green); margin-bottom: .65rem; }
    .academy-student__metadata { display: flex; flex-wrap: wrap; gap: .5rem 1.75rem; margin: 0; }
    .academy-student__metadata dt { color: var(--student-muted); font-weight: 500; font-size: .8rem; }
    .academy-student__metadata dd { margin: 0; font-size: .9rem; }
    .academy-student__actions { position: relative; }
    .academy-student__actions summary { display: grid; place-items: center; cursor: pointer; list-style: none; inline-size: 2.25rem; block-size: 2.25rem; border-radius: .5rem; background: #f4f6fb; }
    .academy-student__actions summary::-webkit-details-marker { display: none; }
    .academy-student__actions > div { position: absolute; z-index: 1; inset-inline-end: 0; top: 100%; min-width: 9rem; padding: .4rem; border: 1px solid #dfe6ef; border-radius: .5rem; background: #fff; box-shadow: 0 6px 20px rgb(23 43 76 / 12%); }
    .academy-student__actions a { display: block; padding: .35rem; white-space: nowrap; }
    @media (max-width: 991px) {
        .academy-student__grid { grid-template-columns: minmax(0, 1fr); }
        .academy-student__profile { display: flex; align-items: center; flex-wrap: wrap; gap: .65rem; padding: .7rem; }
        .academy-student__avatar { inline-size: 2.6rem; block-size: 2.6rem; margin: 0; font-size: 1.25rem; }
        .academy-student__profile strong { margin: 0; }
        .academy-student__profile nav { display: flex; flex-wrap: wrap; width: 100%; }
        .academy-student__profile nav a { padding: .45rem; font-size: .85rem; }
    }
    @media (max-width: 575px) {
        .academy-student__purchase { grid-template-columns: minmax(0, 1fr); }
        .academy-student__cover { height: 10rem; border-end-start-radius: 0; border-start-end-radius: 1.1rem; }
        .academy-student__stats dt { font-size: .75rem; }
    }
</style>
