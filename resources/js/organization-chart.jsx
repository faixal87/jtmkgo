import React, { useEffect, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import '../css/organization-chart.css';
import { ChartEditor } from './organization-chart-editor';
import { appearanceStyle, ChartAppearanceEditor, fontFamilies } from './organization-chart-appearance';
import { PaperChart, PaperPreview, PrintOptions, PrintHeadingDetails, paperDimensions, readPrintOptions } from './organization-chart-print';
import '../css/organization-chart-print.css';

function Photo({ person }) {
    const [brokenPhotos, setBrokenPhotos] = useState([]);
    const photoUrls = [person?.photoUrl, ...(person?.photoFallbackUrls ?? [])];
    const photoUrl = photoUrls.find((url) => url && !brokenPhotos.includes(url));

    return (
        <span className="org-photo" aria-hidden="true" style={{ backgroundColor: person?.appearance?.backgroundColor || undefined, backgroundImage: person?.appearance?.backgroundUrl ? `url("${person.appearance.backgroundUrl}")` : undefined }}>
            {photoUrl ? (
                <img key={photoUrl} src={photoUrl} alt="" decoding="async" onError={() => setBrokenPhotos((urls) => [...urls, photoUrl])} />
            ) : person?.initials || '—'}
        </span>
    );
}

// Records mix "NOR AINI BINTI ALI" with "Ts.Nor Aini binti Ali"; show them all one way.
function displayName(name) {
    return name.replace(/\p{L}[\p{L}'’]+/gu, (word) => {
        if (word !== word.toUpperCase() || /^(?:II|III|IV)$/.test(word)) return word;
        if (/^(?:BIN|BINTI|BT|BTE)$/.test(word)) return word.toLowerCase();
        return word[0] + word.slice(1).toLowerCase();
    }).replace(/\.(?=\p{L})/gu, '. ');
}

function PersonCard({ person, labels, level, role, onSelect, filtered = false, editing = false, onMove }) {
    const className = `org-node org-node--${level} org-node--${person?.appearance?.cardStyle || 'classic'}${filtered && person?.matches ? ' org-node--match' : ''}`;
    const contents = (
        <>
            {person?.shortCode && <span className="org-node__code">{person.shortCode}</span>}
            <Photo person={person} />
            <span className="org-node__caption">
            <span className="org-node__name">{person ? displayName(person.name) : labels.not_assigned}</span>
            {role && <span className="org-node__role">{role}</span>}
            {person && (
                <span className="org-node__facts">
                    <span>{person.grade || labels.ungraded}</span>
                </span>
            )}
            </span>
            {editing && person && <span className="org-node__edit">{labels.edit_staff}</span>}
        </>
    );

    return person ? (
        <button type="button" className={className} style={appearanceStyle(person.appearance)} aria-haspopup={editing ? undefined : 'dialog'}
            draggable={editing} onDragStart={(event) => { event.dataTransfer.setData('application/x-jtmk-staff', String(person.id)); event.dataTransfer.effectAllowed = 'move'; }}
            onDragOver={(event) => { if (editing && event.dataTransfer.types.includes('application/x-jtmk-staff')) event.preventDefault(); }}
            onDrop={(event) => { if (!editing) return; event.preventDefault(); event.stopPropagation(); const id = Number(event.dataTransfer.getData('application/x-jtmk-staff')); if (id && id !== person.id) onMove(id, person.placement, level === 'staff' ? person.id : null); }}
            onClick={(event) => onSelect(person, event.currentTarget)}>{contents}</button>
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
                        <Photo key={person.id} person={person} />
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

function Track({ track, labels, filtered, onSelect, editing, onMove, exportMode = false }) {
    const [expanded, setExpanded] = useState(() => window.matchMedia('(min-width: 900px)').matches);
    const bodyId = `organization-track-${track.id}${exportMode ? '-export' : ''}`;

    useEffect(() => {
        if (filtered && track.matches > 0) {
            setExpanded(true);
        }
    }, [filtered, track.matches]);

    const people = track.groups.flatMap((group) => group.people);

    return (
        <section className="org-chart__track" aria-labelledby={`${bodyId}-title`}>
            <h2 id={`${bodyId}-title`}>
                <button className="org-chart__track-label" type="button" aria-controls={bodyId} aria-expanded={expanded} onClick={() => setExpanded(!expanded)}>
                    <span>{labels[track.id].toUpperCase()}</span>
                    {!exportMode && <span className="org-chart__track-count">{labels.staff.replace(':count', filtered ? `${track.matches}/${track.total}` : track.total)}</span>}
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                </button>
            </h2>
            <div className="org-chart__lead">
                <PersonCard person={track.lead} labels={labels} level="lead" role={labels.lead} onSelect={onSelect} filtered={filtered} editing={editing} onMove={onMove} />
            </div>
            <div id={bodyId} className={`org-chart__staff${editing ? ' org-chart__dropzone' : ''}`} hidden={!expanded && !editing && !exportMode}
                onDragOver={(event) => { if (editing && event.dataTransfer.types.includes('application/x-jtmk-staff')) event.preventDefault(); }}
                onDrop={(event) => { if (!editing) return; event.preventDefault(); const id = Number(event.dataTransfer.getData('application/x-jtmk-staff')); if (id) onMove(id, `${track.id}-staff`, null); }}>
                {editing && <p className="org-chart__drop-hint">{labels.drop_here}</p>}
                {people.length ? (
                    <ul className="org-chart__people" style={{ '--count': people.length }}>
                        {people.map((person) => (
                            <li key={person.id}><PersonCard person={person} labels={labels} level="staff" onSelect={onSelect} editing={editing} onMove={onMove} /></li>
                        ))}
                    </ul>
                ) : <p className="org-chart__empty">{filtered && track.total ? labels.no_match : labels.no_staff}</p>}
            </div>
        </section>
    );
}

function OrganizationChart({ initialChart, labels, endpoint }) {
    const [baseChart, setBaseChart] = useState(initialChart);
    const [chart, setChart] = useState(initialChart);
    const [search, setSearch] = useState('');
    const [grade, setGrade] = useState('');
    const [status, setStatus] = useState('idle');
    const [retry, setRetry] = useState(0);
    const [selected, setSelected] = useState(null);
    const [editing, setEditing] = useState(false);
    const [editPerson, setEditPerson] = useState(null);
    const [appearanceOpen, setAppearanceOpen] = useState(false);
    const [addId, setAddId] = useState('');
    const [busy, setBusy] = useState(false);
    const [errors, setErrors] = useState({});
    const [notice, setNotice] = useState('');
    const [exporting, setExporting] = useState(false);
    const [printOptions, setPrintOptions] = useState(readPrintOptions);
    const paperMode = printOptions.mode !== 'detailed';
    const page = paperDimensions(printOptions.size, printOptions.orientation);
    const paperProps = { chart: baseChart, labels, ...printOptions };
    const exportTree = useRef(null);
    const select = (person, trigger) => { if (busy) return; setErrors({}); editing ? setEditPerson(person) : setSelected({ person, trigger }); };
    const query = search.trim();
    const filtersActive = Boolean(query || grade);

    useEffect(() => {
        let printCopy;
        const cleanup = () => { printCopy?.remove(); printCopy = null; };
        const prepare = () => {
            cleanup(); printCopy = exportTree.current.cloneNode(true); printCopy.classList.add('org-print-root', 'org-canvas');
            if (paperMode) {
                printCopy.classList.add('org-print-root--paper');
                printCopy.style.setProperty('--print-height', `${page.heightMm}mm`);
                printCopy.style.width = `${page.widthMm}mm`;
            }
            document.body.append(printCopy);
        };
        window.addEventListener('beforeprint', prepare);
        window.addEventListener('afterprint', cleanup);
        return () => { window.removeEventListener('beforeprint', prepare); window.removeEventListener('afterprint', cleanup); cleanup(); };
    }, [printOptions.mode, printOptions.size, printOptions.orientation]);

    useEffect(() => { try { localStorage.setItem('jtmk-chart-print', JSON.stringify(printOptions)); } catch {} }, [printOptions]);

    useEffect(() => {
        if (!filtersActive) {
            setChart(baseChart);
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
    }, [endpoint, filtersActive, grade, baseChart, query, retry]);

    const save = async (id, data, closeEditor = true, url = baseChart.updateUrl.replace('__USER__', id)) => {
        if (busy) return;
        setBusy(true); setErrors({}); setNotice('');
        data.set('revision', baseChart.revision);
        try {
            const response = await fetch(url, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }, body: data });
            const result = await response.json();
            if (!response.ok) {
                setErrors(result.errors || { form: [result.message || labels.save_error] });
                if (response.status === 409) { const fresh = await fetch(endpoint, { headers: { Accept: 'application/json' } }); if (fresh.ok) setBaseChart(await fresh.json()); }
                return;
            }
            const fresh = await fetch(endpoint, { headers: { Accept: 'application/json' } });
            if (!fresh.ok) throw new Error(labels.refresh_error);
            const next = await fresh.json();
            setBaseChart(next); setChart(next); setSearch(''); setGrade('');
            if (closeEditor) { setEditPerson(null); setAppearanceOpen(false); }
            if (!next.canCustomize) { setEditing(false); setEditPerson(null); setAppearanceOpen(false); }
            setNotice(result.message);
        } catch (error) { setErrors({ form: [error.message === labels.refresh_error ? labels.refresh_error : labels.save_error] }); }
        finally { setBusy(false); }
    };

    const move = (id, placement, beforeId) => {
        if (busy || editPerson) return;
        const incumbent = [baseChart.head, ...baseChart.tracks.map((track) => track.lead)].find((person) => person?.placement === placement && person.id !== id);
        if (incumbent && !window.confirm(labels.replace_leader.replace(':name', incumbent.name))) return;
        const data = new FormData(); data.set('placement', placement);
        if (beforeId) data.set('before_id', beforeId);
        save(id, data, false);
    };

    const download = async (format) => {
        setExporting(true); setNotice('');
        try {
            await document.fonts.ready;
            const { toCanvas } = await import('html-to-image');
            const canvas = await toCanvas(exportTree.current, {
                pixelRatio: 2,
                backgroundColor: getComputedStyle(exportTree.current).backgroundColor,
                style: { position: 'relative', left: '0', top: '0', margin: '0', opacity: '1' },
            });
            const png = canvas.toDataURL('image/png');
            if (format === 'png') {
                const link = document.createElement('a'); link.download = 'JTMK-Organization-Chart.png'; link.href = png; link.click();
            } else {
                const { jsPDF } = await import('jspdf');
                const width = paperMode ? page.widthMm : 420, height = paperMode ? page.heightMm : width * canvas.height / canvas.width;
                const pdf = new jsPDF({ orientation: height > width ? 'portrait' : 'landscape', unit: 'mm', format: paperMode ? printOptions.size.toLowerCase() : [width, height], compress: true });
                pdf.addImage(canvas.toDataURL('image/jpeg', .94), 'JPEG', 0, 0, width, height); pdf.save('JTMK-Organization-Chart.pdf');
            }
        } catch { setErrors({ form: [labels.export_error] }); }
        finally { setExporting(false); }
    };

    const resultMessage = chart.filtered ? labels.matches.replace(':count', chart.matches).replace(':total', chart.total) : '';

    return (
        <div className="org-chart">
            <div className="org-chart__actions">
                <div><button type="button" className="org-action" disabled={exporting || busy} onClick={() => download('pdf')}>{labels.export_pdf}</button><button type="button" className="org-action" disabled={exporting || busy} onClick={() => download('png')}>{labels.export_png}</button><button type="button" className="org-action" disabled={exporting} onClick={() => window.print()}>{labels.print}</button></div>
                {baseChart.canCustomize && <button type="button" className={`org-action ${editing ? 'theme-button-primary' : 'theme-button-secondary'}`} aria-pressed={editing} disabled={busy} onClick={() => { if (!editing) setPrintOptions((current) => ({ ...current, mode: 'detailed' })); setEditing(!editing); setEditPerson(null); setErrors({}); setSearch(''); setGrade(''); }}>{editing ? labels.done : labels.customize}</button>}
            </div>
            <PrintOptions options={printOptions} labels={labels} disabled={busy || exporting} onChange={(patch) => { setPrintOptions((current) => ({ ...current, ...patch })); if (patch.mode && patch.mode !== 'detailed') { setEditing(false); setEditPerson(null); setAppearanceOpen(false); } }} />
            {paperMode && <style media="print">{`@page { size: ${printOptions.size} ${printOptions.orientation}; margin: 0; }`}</style>}
            {(notice || exporting) && <p className="org-chart__notice" role="status">{exporting ? labels.exporting : notice}</p>}
            {!editPerson && !appearanceOpen && Object.keys(errors).length > 0 && <div className="org-editor__errors" role="alert">{Object.values(errors).flat().map((error, index) => <p key={index}>{error}</p>)}</div>}
            {editing && <div className="org-chart__appearance-action"><button type="button" className="org-action theme-button-secondary" disabled={busy} onClick={() => { setErrors({}); setAppearanceOpen(true); }}>{labels.shared_appearance}</button><p>{labels.shared_appearance_hint}</p></div>}
            {editing && <div className="org-chart__customize-bar"><p>{labels.edit_hint}</p><label><span className="org-chart__sr-only">{labels.add_staff}</span><select className="org-chart__field" value={addId} onChange={(event) => setAddId(event.target.value)}><option value="">{labels.choose_staff}</option>{baseChart.available.map((person) => <option value={person.id} key={person.id}>{person.name}</option>)}</select></label><button type="button" className="org-action theme-button-secondary" disabled={!addId || busy} onClick={() => { const person = baseChart.available.find((entry) => entry.id === Number(addId)); if (person) { const data = new FormData(); data.set('placement', 'sad-staff'); save(person.id, data); setAddId(''); } }}>{labels.add_staff}</button></div>}
            {!paperMode && <div className="org-chart__filters" role="search">
                <label className="org-chart__search">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg>
                    <span className="org-chart__sr-only">{labels.search}</span>
                    <input type="search" className="org-chart__field" value={search} maxLength={100} onChange={(event) => setSearch(event.target.value)} placeholder={labels.search} />
                </label>
                <label>
                    <span className="org-chart__sr-only">{labels.grade}</span>
                    <select className="org-chart__field org-chart__field--select" value={grade} onChange={(event) => setGrade(event.target.value)}>
                        <option value="">{labels.all_grades}</option>
                        {baseChart.grades.map((value) => (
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
            </div>}

            {paperMode ? <PaperPreview {...paperProps} /> : <div className="org-chart__tree" aria-busy={status === 'loading'}>
                <section className="org-chart__head" aria-label={labels.head}>
                    <PersonCard person={chart.head} labels={labels} level="head" role={labels.head} onSelect={select} filtered={chart.filtered} editing={editing} onMove={move} />
                </section>
                <div className="org-chart__tracks">
                    {chart.tracks.map((track) => <Track track={track} labels={labels} filtered={chart.filtered} onSelect={select} key={track.id} editing={editing} onMove={move} />)}
                </div>
            </div>}

            <StaffCard selected={selected} labels={labels} />
            {editing && editPerson && <ChartEditor person={editPerson} chart={baseChart} labels={labels} busy={busy} errors={errors} onSave={save} onClose={() => setEditPerson(null)} />}
            {editing && appearanceOpen && <ChartAppearanceEditor chart={baseChart} labels={labels} busy={busy} errors={errors} onSave={(data) => save(null, data, true, baseChart.appearanceUrl)} onClose={() => setAppearanceOpen(false)} />}
            <div className={`org-export-frame${paperMode ? ' org-export-frame--paper' : ''}`} style={{ ...(paperMode ? { width: page.width, backgroundColor: printOptions.background } : {}), fontFamily: fontFamilies[printOptions.fontFamily] }} data-print-font={printOptions.fontFamily} ref={exportTree} aria-hidden="true" inert>
                {paperMode ? <PaperChart {...paperProps} /> : <><h1>{labels.print_title}</h1><PrintHeadingDetails options={printOptions} labels={labels} />
                <div className="org-chart org-chart--export"><div className="org-chart__tree"><section className="org-chart__head"><PersonCard person={baseChart.head} labels={labels} level="head" role={labels.head} onSelect={() => {}} /></section><div className="org-chart__tracks">{baseChart.tracks.map((track) => <Track key={track.id} track={track} labels={labels} onSelect={() => {}} exportMode />)}</div></div></div>
                </>}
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
