import React, { useEffect, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import '../css/organization-chart.css';

function Avatar({ person, featured = false, className = featured ? 'org-chart__avatar org-chart__avatar--featured' : 'org-chart__avatar' }) {
    const [brokenPhotos, setBrokenPhotos] = useState([]);
    const photoUrls = [person?.photoUrl, ...(person?.photoFallbackUrls ?? [])];
    const photoUrl = photoUrls.find((url) => url && !brokenPhotos.includes(url));

    return (
        <span className={className} aria-hidden="true">
            {photoUrl ? (
                <img key={photoUrl} src={photoUrl} alt="" loading={featured ? 'eager' : 'lazy'} decoding="async" onError={() => setBrokenPhotos((urls) => [...urls, photoUrl])} />
            ) : person?.initials || '—'}
        </span>
    );
}

// Records mix "NOR AINI BINTI ALI" with "Ts. Nor Aini binti Ali"; show them all one way.
function displayName(name) {
    return name.replace(/\p{L}[\p{L}'’]+/gu, (word) => {
        if (word !== word.toUpperCase() || /^(?:II|III|IV)$/.test(word)) return word;
        if (/^(?:BIN|BINTI|BT|BTE)$/.test(word)) return word.toLowerCase();
        return word[0] + word.slice(1).toLowerCase();
    });
}

function PersonCard({ person, labels, role, groupGrade, onSelect, featured = false, filtered = false }) {
    const className = [
        'org-chart__person',
        featured && 'org-chart__person--featured',
        filtered && person?.matches && 'org-chart__person--match',
    ].filter(Boolean).join(' ');

    // Inside a grade group the heading already states the grade, so only repeat it when it adds something, e.g. "DH12 (M)".
    const grade = groupGrade === undefined ? person?.grade || labels.ungraded : person?.grade !== groupGrade && person?.grade;
    const details = person ? [person.shortCode, grade].filter(Boolean).join(' · ') : '';

    const contents = (
        <>
            <Avatar person={person} featured={featured} />
            <span className="org-chart__identity">
                <span className="org-chart__name">{person ? displayName(person.name) : labels.not_assigned}</span>
                {role && <span className="org-chart__role">{role}</span>}
                {details && <span className="org-chart__person-details">{details}</span>}
            </span>
        </>
    );

    return person ? (
        <button type="button" className={className} aria-haspopup="dialog" onClick={(event) => onSelect(person, event.currentTarget)}>{contents}</button>
    ) : <div className={className}>{contents}</div>;
}

// Lets a long address wrap before the "@" instead of mid-word.
function EmailText({ email }) {
    const at = email.lastIndexOf('@');

    return <>{email.slice(0, at)}<wbr />{email.slice(at)}</>;
}

function StaffCard({ selected, labels }) {
    const dialog = useRef(null);
    const person = selected?.person;

    useEffect(() => {
        if (!selected) return;

        const element = dialog.current;
        const trigger = selected.trigger.getBoundingClientRect();
        element.showModal();
        // Grow from the person that was clicked rather than from the middle of the screen.
        element.style.transformOrigin = `${trigger.left + trigger.width / 2 - element.offsetLeft}px ${trigger.top + trigger.height / 2 - element.offsetTop}px`;
    }, [selected]);

    const [track, level] = (person?.placement ?? '').split('-');
    const role = { head: labels.head, lead: labels.lead }[level ?? track] ?? displayName(person?.position ?? '');
    const facts = person ? [
        [labels.grade, person.grade || labels.ungraded],
        [labels.short_code, person.shortCode],
        [labels.email, <EmailText email={person.email} />, `mailto:${person.email}`],
        [labels.phone, person.phone, `tel:${person.phone.replace(/[^\d+]/g, '')}`],
    ].filter(([, value]) => value) : [];

    return (
        <dialog
            ref={dialog}
            className="org-card"
            aria-labelledby="org-card-name"
            onClick={(event) => event.target === dialog.current && dialog.current.close()}
        >
            {person && (
                <div className="org-card__body">
                    <button type="button" className="org-card__close" aria-label={labels.close} onClick={() => dialog.current.close()}>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" /></svg>
                    </button>
                    <div className="org-card__top">
                        <Avatar key={person.id} person={person} featured className="org-chart__avatar org-card__photo" />
                        <div className="org-card__identity">
                            <h2 id="org-card-name">{displayName(person.name)}</h2>
                            {role && <p className="org-card__role">{role}</p>}
                            {level && <p className="org-card__track">{labels[track]}</p>}
                        </div>
                    </div>
                    <dl className="org-card__facts">
                        {facts.map(([label, value, href]) => (
                            <div key={label}>
                                <dt>{label}</dt>
                                <dd>{href ? <a href={href}>{value}</a> : value}</dd>
                            </div>
                        ))}
                    </dl>
                    <a className="org-card__profile theme-button-secondary" href={person.profileUrl}>{labels.view_profile}</a>
                </div>
            )}
        </dialog>
    );
}

function Track({ track, labels, filtered, onSelect }) {
    const [expanded, setExpanded] = useState(() => window.matchMedia('(min-width: 900px)').matches);
    const bodyId = `organization-track-${track.id}`;

    useEffect(() => {
        if (filtered && track.matches > 0) {
            setExpanded(true);
        }
    }, [filtered, track.matches]);

    return (
        <section className="org-chart__track" aria-labelledby={`${bodyId}-title`}>
            <div className="org-chart__track-heading">
                <h2 id={`${bodyId}-title`}>{labels[track.id]}</h2>
                <button
                    className="org-chart__track-toggle"
                    type="button"
                    aria-controls={bodyId}
                    aria-expanded={expanded}
                    onClick={() => setExpanded(!expanded)}
                >
                    {labels.staff.replace(':count', filtered ? `${track.matches}/${track.total}` : track.total)}
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                </button>
            </div>
            <div className="org-chart__track-lead">
                <PersonCard person={track.lead} labels={labels} role={labels.lead} onSelect={onSelect} featured filtered={filtered} />
            </div>
            <div id={bodyId} hidden={!expanded}>
                {track.groups.length ? track.groups.map((group) => (
                    <section className="org-chart__grade-group" key={group.grade}>
                        <h3>{group.grade === 'ungraded' ? labels.ungraded : group.grade}</h3>
                        <ul className="org-chart__people">
                            {group.people.map((person) => (
                                <li key={person.id}><PersonCard person={person} labels={labels} groupGrade={group.grade} onSelect={onSelect} /></li>
                            ))}
                        </ul>
                    </section>
                )) : <p className="org-chart__empty">{filtered && track.total ? labels.no_match : labels.no_staff}</p>}
            </div>
        </section>
    );
}

function OrganizationChart({ initialChart, labels, endpoint }) {
    const [chart, setChart] = useState(initialChart);
    const [search, setSearch] = useState('');
    const [grade, setGrade] = useState('');
    const [status, setStatus] = useState('idle');
    const [retry, setRetry] = useState(0);
    const [selected, setSelected] = useState(null);
    const select = (person, trigger) => setSelected({ person, trigger });
    const query = search.trim();
    const filtersActive = Boolean(query || grade);

    useEffect(() => {
        if (!filtersActive) {
            setChart(initialChart);
            setStatus('idle');
            return;
        }

        const controller = new AbortController();
        const url = new URL(endpoint, window.location.href);
        if (query) url.searchParams.set('q', query);
        if (grade) url.searchParams.set('grade', grade);
        setStatus('loading');

        const timer = window.setTimeout(async () => {
            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: controller.signal });
                if (!response.ok) throw new Error('Organization chart request failed');
                const result = await response.json();
                if (!controller.signal.aborted) {
                    setChart(result);
                    setStatus('idle');
                }
            } catch {
                if (!controller.signal.aborted) setStatus('error');
            }
        }, 220);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [endpoint, filtersActive, grade, initialChart, query, retry]);

    const resultMessage = chart.filtered ? labels.matches.replace(':count', chart.matches).replace(':total', chart.total) : '';

    return (
        <div className="org-chart">
            <div className="org-chart__filters" role="search">
                <label className="org-chart__search">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg>
                    <span className="org-chart__sr-only">{labels.search}</span>
                    <input type="search" className="org-chart__field" value={search} maxLength={100} onChange={(event) => setSearch(event.target.value)} placeholder={labels.search} />
                </label>
                <label>
                    <span className="org-chart__sr-only">{labels.grade}</span>
                    <select className="org-chart__field org-chart__field--select" value={grade} onChange={(event) => setGrade(event.target.value)}>
                        <option value="">{labels.all_grades}</option>
                        {initialChart.grades.map((value) => (
                            <option value={value} key={value}>{value === 'ungraded' ? labels.ungraded : value}</option>
                        ))}
                    </select>
                </label>
                {filtersActive && <button type="button" className="org-chart__text-button" onClick={() => { setSearch(''); setGrade(''); }}>{labels.clear}</button>}
                <div className="org-chart__filter-status" role="status" aria-live="polite">
                    {status === 'loading' ? labels.loading : status === 'error' ? (
                        <>{labels.load_error} <button type="button" className="org-chart__text-button" onClick={() => setRetry(retry + 1)}>{labels.retry}</button></>
                    ) : resultMessage}
                </div>
            </div>

            <div className="org-chart__tree" aria-busy={status === 'loading'}>
                <section className="org-chart__head" aria-label={labels.head}>
                    <PersonCard person={chart.head} labels={labels} role={labels.head} onSelect={select} featured filtered={chart.filtered} />
                </section>
                <div className="org-chart__tracks">
                    {chart.tracks.map((track) => <Track track={track} labels={labels} filtered={chart.filtered} onSelect={select} key={track.id} />)}
                </div>
            </div>

            <StaffCard selected={selected} labels={labels} />
        </div>
    );
}

export function mountOrganizationChart(element) {
    createRoot(element).render(
        <OrganizationChart
            initialChart={JSON.parse(element.dataset.chart)}
            labels={JSON.parse(element.dataset.labels)}
            endpoint={element.dataset.endpoint}
        />,
    );
}
