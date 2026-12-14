import React, { useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import '../css/organization-chart.css';

function Avatar({ person, featured = false }) {
    const [brokenPhotos, setBrokenPhotos] = useState([]);
    const photoUrls = [person?.photoUrl, ...(person?.photoFallbackUrls ?? [])];
    const photoUrl = photoUrls.find((url) => url && !brokenPhotos.includes(url));

    return (
        <span className={`org-chart__avatar${featured ? ' org-chart__avatar--featured' : ''}`} aria-hidden="true">
            {photoUrl ? (
                <img key={photoUrl} src={photoUrl} alt="" loading={featured ? 'eager' : 'lazy'} decoding="async" onError={() => setBrokenPhotos((urls) => [...urls, photoUrl])} />
            ) : person?.initials || '—'}
        </span>
    );
}

function PersonCard({ person, labels, role, featured = false, filtered = false }) {
    const className = [
        'org-chart__person',
        featured && 'org-chart__person--featured',
        filtered && person?.matches && 'org-chart__person--match',
    ].filter(Boolean).join(' ');

    const contents = (
        <>
            <Avatar person={person} featured={featured} />
            <span className="org-chart__identity">
                {role && <span className="org-chart__role">{role}</span>}
                <span className="org-chart__name">{person?.name || labels.not_assigned}</span>
                {person && (
                    <span className="org-chart__person-details">
                        {person.shortCode && <span className="org-chart__short-code" title={labels.short_code}>{person.shortCode}</span>}
                        <span className="org-chart__grade">{person.grade || labels.ungraded}</span>
                    </span>
                )}
            </span>
        </>
    );

    return person ? (
        <a className={className} href={person.profileUrl}>{contents}</a>
    ) : <div className={className}>{contents}</div>;
}

function Track({ track, labels, filtered }) {
    const [expanded, setExpanded] = useState(() => window.matchMedia('(min-width: 900px)').matches);
    const bodyId = `organization-track-${track.id}`;

    useEffect(() => {
        if (filtered && track.matches > 0) {
            setExpanded(true);
        }
    }, [filtered, track.matches]);

    return (
        <section className={`org-chart__track org-chart__track--${track.id}`} aria-labelledby={`${bodyId}-title`}>
            <header className="org-chart__track-heading">
                <div className="org-chart__track-title">
                    <span className="org-chart__track-code" aria-hidden="true">{track.id.toUpperCase()}</span>
                    <h2 id={`${bodyId}-title`}>{labels[track.id]}</h2>
                </div>
                <PersonCard person={track.lead} labels={labels} role={labels.lead} featured filtered={filtered} />
            </header>
            <button
                className="org-chart__track-toggle"
                type="button"
                aria-controls={bodyId}
                aria-expanded={expanded}
                onClick={() => setExpanded(!expanded)}
            >
                <span>{labels.staff.replace(':count', filtered ? `${track.matches}/${track.total}` : track.total)}</span>
                <span className="org-chart__chevron" aria-hidden="true" />
            </button>
            <div id={bodyId} className="org-chart__track-body" hidden={!expanded}>
                {track.groups.length ? track.groups.map((group) => (
                    <section className="org-chart__grade-group" key={group.grade}>
                        <h3 className="org-chart__group-title">
                            <span>{group.grade === 'ungraded' ? labels.ungraded : group.grade}</span>
                            <span className="org-chart__group-count">{group.people.length}</span>
                        </h3>
                        <ul className="org-chart__people">
                            {group.people.map((person) => (
                                <li key={person.id}><PersonCard person={person} labels={labels} /></li>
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
            <header className="org-chart__masthead">
                <h1>{labels.title}</h1>
                <div className="org-chart__metrics">
                    <span>{labels.staff.replace(':count', initialChart.total)}</span>
                    <span>{labels.tracks}</span>
                </div>
            </header>

            <div className="org-chart__filters" role="search">
                <label className="org-chart__search">
                    <span className="org-chart__search-icon" aria-hidden="true" />
                    <span className="org-chart__sr-only">{labels.search}</span>
                    <input type="search" value={search} maxLength={100} onChange={(event) => setSearch(event.target.value)} placeholder={labels.search} />
                </label>
                <label className="org-chart__select">
                    <span className="org-chart__sr-only">{labels.grade}</span>
                    <select value={grade} onChange={(event) => setGrade(event.target.value)}>
                        <option value="">{labels.all_grades}</option>
                        {initialChart.grades.map((value) => (
                            <option value={value} key={value}>{value === 'ungraded' ? labels.ungraded : value}</option>
                        ))}
                    </select>
                    <span className="org-chart__chevron" aria-hidden="true" />
                </label>
                {filtersActive && <button type="button" className="org-chart__text-button" onClick={() => { setSearch(''); setGrade(''); }}>{labels.clear}</button>}
            </div>
            <div className="org-chart__filter-status" role="status" aria-live="polite">
                {status === 'loading' ? labels.loading : status === 'error' ? (
                    <>{labels.load_error} <button type="button" className="org-chart__text-button" onClick={() => setRetry(retry + 1)}>{labels.retry}</button></>
                ) : resultMessage}
            </div>

            <div className="org-chart__tree" aria-busy={status === 'loading'}>
                <section className="org-chart__head" aria-label={labels.head}>
                    <PersonCard person={chart.head} labels={labels} role={labels.head} featured filtered={chart.filtered} />
                </section>
                <div className="org-chart__connector" aria-hidden="true"><span /><span /><span /></div>
                <div className="org-chart__tracks">
                    {chart.tracks.map((track) => <Track track={track} labels={labels} filtered={chart.filtered} key={track.id} />)}
                </div>
            </div>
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
