<style>
    .wa-reservations {
        --wa-navy: #0f172a;
        --wa-blue: #1e59a5;
        --wa-cyan: #06b6d4;
        --wa-cyan-deep: #0e7490;
        color: #1e293b;
    }

    .wa-reservations__hero {
        position: relative;
        overflow: hidden;
        border-radius: 1.25rem;
        padding: clamp(1.5rem, 4vw, 2.5rem);
        color: #fff;
        background: linear-gradient(125deg, var(--wa-navy) 0%, #163b69 58%, var(--wa-blue) 100%);
        box-shadow: 0 1rem 2.5rem rgba(15, 23, 42, .18);
    }

    .wa-reservations__hero::after {
        position: absolute;
        right: -3rem;
        bottom: -7rem;
        width: 18rem;
        height: 18rem;
        border: 1.5rem solid rgba(34, 211, 238, .12);
        border-radius: 50%;
        content: "";
        pointer-events: none;
    }

    .wa-reservations__hero-content {
        position: relative;
        z-index: 1;
    }

    .wa-reservations__eyebrow {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        margin-bottom: .65rem;
        color: #a5f3fc;
        font-size: .75rem;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
    }

    .wa-reservations__hero h1 {
        margin: 0;
        color: #fff;
        font-size: clamp(1.65rem, 4vw, 2.35rem);
        font-weight: 800;
        letter-spacing: -.035em;
        line-height: 1.15;
    }

    .wa-reservations__hero p {
        max-width: 48rem;
        margin: .75rem 0 0;
        color: rgba(255, 255, 255, .94);
        font-size: .98rem;
        line-height: 1.65;
    }

    .wa-reservations__hero-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .5rem;
        min-height: 2.75rem;
        padding: .65rem 1rem;
        border: 1px solid rgba(255, 255, 255, .8);
        border-radius: 999px;
        color: var(--wa-navy);
        background: #fff;
        font-size: .9rem;
        font-weight: 700;
        text-decoration: none;
        transition: transform .18s ease, box-shadow .18s ease;
    }

    .wa-reservations__hero-link:hover,
    .wa-reservations__hero-link:focus {
        color: var(--wa-navy);
        text-decoration: none;
        transform: translateY(-1px);
        box-shadow: 0 .4rem 1rem rgba(0, 0, 0, .2);
    }

    .wa-reservations__summary {
        display: grid;
        grid-template-columns: repeat(2, minmax(8rem, 11rem));
        gap: .75rem;
        margin-top: 1.35rem;
    }

    .wa-reservations__summary-card {
        padding: .75rem .9rem;
        border: 1px solid rgba(255, 255, 255, .2);
        border-radius: .8rem;
        background: rgba(15, 23, 42, .35);
    }

    .wa-reservations__summary-value { display: block; color: #fff; font-size: 1.35rem; font-weight: 800; line-height: 1.1; }
    .wa-reservations__summary-label { display: block; margin-top: .25rem; color: #cffafe; font-size: .78rem; font-weight: 600; }

    .wa-reservations__section {
        overflow: hidden;
        border: 1px solid #e2e8f0;
        border-radius: 1rem;
        background: #fff;
        box-shadow: 0 .5rem 1.5rem rgba(15, 23, 42, .06);
    }

    .wa-reservations__section-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 1.1rem 1.25rem;
        border-bottom: 1px solid #e2e8f0;
        background: #fff;
    }

    .wa-reservations__section-title {
        display: flex;
        align-items: center;
        gap: .65rem;
        margin: 0;
        color: var(--wa-navy);
        font-size: 1.05rem;
        font-weight: 800;
    }

    .wa-reservations__section-title i {
        color: var(--wa-cyan-deep);
        font-size: 1.2rem;
    }

    .wa-reservations__section-note {
        margin: .35rem 0 0;
        color: #475569;
        font-size: .84rem;
        line-height: 1.5;
    }

    .wa-reservation-card {
        height: 100%;
        overflow: hidden;
        border: 1px solid #dbe3ec;
        border-top: 3px solid var(--wa-cyan);
        border-radius: 1rem;
        background: #fff;
        box-shadow: 0 .5rem 1.35rem rgba(15, 23, 42, .07);
        transition: transform .18s ease, box-shadow .18s ease;
    }

    .wa-reservation-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 .8rem 1.8rem rgba(15, 23, 42, .11);
    }

    .wa-reservation-card--confirmed { border-top-color: #198754; }
    .wa-reservation-card--expired { border-top-color: #64748b; }
    .wa-reservation-card--cancelled { border-top-color: #dc3545; }

    .wa-reservation-card__body { padding: 1.25rem; }

    .wa-reservation-card__heading {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: .8rem;
        margin-bottom: 1rem;
    }

    .wa-reservation-card__title {
        margin: .55rem 0 .15rem;
        color: var(--wa-navy);
        font-size: 1.08rem;
        font-weight: 800;
        line-height: 1.35;
        overflow-wrap: anywhere;
    }

    .wa-reservation-card__brand {
        color: #475569;
        font-size: .88rem;
    }

    .wa-reservation-code {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        padding: .3rem .65rem;
        border-radius: 999px;
        color: #fff;
        background: var(--wa-navy);
        font-size: .75rem;
        font-weight: 700;
        letter-spacing: .02em;
    }

    .wa-reservation-status {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        flex: 0 0 auto;
        padding: .38rem .65rem;
        border: 1px solid transparent;
        border-radius: 999px;
        font-size: .74rem;
        font-weight: 800;
        line-height: 1.2;
    }

    .wa-reservation-status--waiting { color: #075985; background: #e0f2fe; border-color: #bae6fd; }
    .wa-reservation-status--confirmed { color: #166534; background: #dcfce7; border-color: #bbf7d0; }
    .wa-reservation-status--expired { color: #334155; background: #e2e8f0; border-color: #cbd5e1; }
    .wa-reservation-status--cancelled { color: #991b1b; background: #fee2e2; border-color: #fecaca; }

    .wa-reservation-meta {
        display: flex;
        flex-wrap: wrap;
        gap: .55rem 1rem;
        margin-bottom: 1rem;
        color: #334155;
        font-size: .86rem;
    }

    .wa-reservation-meta span { display: inline-flex; align-items: center; gap: .4rem; }
    .wa-reservation-meta i { color: var(--wa-cyan-deep); }

    .wa-reservation-state {
        margin: 0 0 1rem;
        padding: .8rem .9rem;
        border: 1px solid #bae6fd;
        border-radius: .75rem;
        color: #164e63;
        background: #ecfeff;
        font-size: .88rem;
        line-height: 1.55;
    }

    .wa-reservation-state--confirmed { color: #14532d; background: #f0fdf4; border-color: #bbf7d0; }
    .wa-reservation-state--expired { color: #334155; background: #f8fafc; border-color: #cbd5e1; }
    .wa-reservation-state--cancelled { color: #7f1d1d; background: #fef2f2; border-color: #fecaca; }

    .wa-reservation-actions { display: flex; flex-wrap: wrap; align-items: center; gap: .55rem; }

    .wa-action-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .45rem;
        min-height: 2.45rem;
        padding: .55rem .85rem;
        border: 1px solid transparent;
        border-radius: .65rem;
        font-size: .84rem;
        font-weight: 700;
        line-height: 1.25;
        text-decoration: none;
        transition: background-color .18s ease, color .18s ease, transform .18s ease;
    }

    .wa-action-button:hover,
    .wa-action-button:focus { text-decoration: none; transform: translateY(-1px); }

    .wa-action-button--whatsapp { color: #fff; background: #198754; }
    .wa-action-button--whatsapp:hover,
    .wa-action-button--whatsapp:focus { color: #fff; background: #146c43; }

    .wa-action-button--confirm { color: #fff; background: var(--wa-cyan-deep); }
    .wa-action-button--confirm:hover,
    .wa-action-button--confirm:focus { color: #fff; background: #155e75; }

    .wa-action-button--cancel { color: #b42332; background: #fff; border-color: #dc3545; }
    .wa-action-button--cancel:hover,
    .wa-action-button--cancel:focus { color: #fff; background: #b42332; }

    .wa-reservation-row {
        display: grid;
        grid-template-columns: minmax(0, 1.25fr) minmax(14rem, 1fr) auto;
        align-items: center;
        gap: 1.25rem;
        padding: 1.15rem 1.25rem;
        border-bottom: 1px solid #e2e8f0;
    }

    .wa-reservation-row:last-child { border-bottom: 0; }
    .wa-reservation-row__title { margin: .4rem 0 .3rem; color: var(--wa-navy); font-weight: 800; overflow-wrap: anywhere; }
    .wa-reservation-row__detail { color: #334155; font-size: .86rem; line-height: 1.6; overflow-wrap: anywhere; }
    .wa-reservation-row__detail + .wa-reservation-row__detail { margin-top: .12rem; }
    .wa-reservation-row__actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: .55rem; }

    .wa-reservations__empty {
        padding: clamp(2rem, 5vw, 3.5rem) 1.25rem;
        text-align: center;
    }

    .wa-reservations__empty-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 4.25rem;
        height: 4.25rem;
        border-radius: 1.25rem;
        color: var(--wa-cyan-deep);
        background: #cffafe;
        font-size: 2rem;
    }

    .wa-reservations__empty h2 { margin: 1rem 0 .4rem; color: var(--wa-navy); font-size: 1.2rem; font-weight: 800; }
    .wa-reservations__empty p { max-width: 34rem; margin: 0 auto 1.15rem; color: #475569; line-height: 1.6; }

    .wa-reservations__alert { border-radius: .75rem; }
    .wa-reservations .pagination { margin: 1.25rem 0 0; }
    .wa-reservations .page-link { color: var(--wa-cyan-deep); }
    .wa-reservations .page-item.active .page-link { color: #fff; background: var(--wa-cyan-deep); border-color: var(--wa-cyan-deep); }

    @media (max-width: 767.98px) {
        .wa-reservations__hero { border-radius: 1rem; }
        .wa-reservations__summary { grid-template-columns: repeat(2, minmax(0, 1fr)); max-width: 24rem; }
        .wa-reservation-row { grid-template-columns: minmax(0, 1fr); gap: .75rem; padding: 1rem; }
        .wa-reservation-row__actions { justify-content: flex-start; }
        .wa-reservation-card__heading { gap: .5rem; }
        .wa-reservation-status { max-width: 48%; white-space: normal; text-align: center; }
    }

    @media (prefers-reduced-motion: reduce) {
        .wa-reservation-card,
        .wa-action-button,
        .wa-reservations__hero-link { transition: none; }
    }
</style>
