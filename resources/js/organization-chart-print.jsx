import React, { useLayoutEffect, useRef, useState } from 'react';
import { fontFamilies } from './organization-chart-appearance';

export function paperDimensions(size, orientation) {
    const [short, long] = size === 'A3' ? [297, 420] : [210, 297];
    const [widthMm, heightMm] = orientation === 'portrait' ? [short, long] : [long, short];
    return { widthMm, heightMm, width: widthMm * 96 / 25.4, height: heightMm * 96 / 25.4 };
}

export function readPrintOptions() {
    const defaults = { mode: 'detailed', size: 'A4', orientation: 'landscape', background: '#ffffff', fontFamily: 'arial', session: '', semester: '', year: '' };
    try {
        const saved = JSON.parse(localStorage.getItem('jtmk-chart-print') || '{}');
        return {
            mode: ['detailed', 'simple', 'compact'].includes(saved.mode) ? saved.mode : defaults.mode,
            size: ['A4', 'A3'].includes(saved.size) ? saved.size : defaults.size,
            orientation: ['portrait', 'landscape'].includes(saved.orientation) ? saved.orientation : defaults.orientation,
            background: /^#[\da-f]{6}$/i.test(saved.background || '') ? saved.background : defaults.background,
            fontFamily: Object.hasOwn(fontFamilies, saved.fontFamily) ? saved.fontFamily : defaults.fontFamily,
            session: typeof saved.session === 'string' ? saved.session.slice(0, 40) : '',
            semester: typeof saved.semester === 'string' ? saved.semester.slice(0, 30) : '',
            year: typeof saved.year === 'string' ? saved.year.slice(0, 20) : '',
        };
    } catch { return defaults; }
}

export function PrintOptions({ options, onChange, labels, disabled }) {
    const [hex, setHex] = useState(options.background);
    useLayoutEffect(() => setHex(options.background), [options.background]);
    return <div className="org-print-options">
        <label><span>{labels.view_mode}</span><select className="org-chart__field" aria-label={labels.view_mode} disabled={disabled} value={options.mode} onChange={(event) => onChange({ mode: event.target.value })}>{['detailed', 'simple', 'compact'].map((value) => <option value={value} key={value}>{labels[`view_${value}`]}</option>)}</select></label>
        <label><span>{labels.print_font}</span><select className="org-chart__field" aria-label={labels.print_font} disabled={disabled} value={options.fontFamily} onChange={(event) => onChange({ fontFamily: event.target.value })}>{Object.keys(fontFamilies).map((key) => <option value={key} key={key}>{({ inter: 'Inter', arial: 'Arial', georgia: 'Georgia', times: 'Times New Roman', verdana: 'Verdana', system: labels.system_font })[key]}</option>)}</select></label>
        {['session', 'semester', 'year'].map((key) => <label key={key}><span>{labels[`print_${key}`]}</span><input className="org-chart__field" aria-label={labels[`print_${key}`]} type="text" disabled={disabled} value={options[key]} maxLength={{ session: 40, semester: 30, year: 20 }[key]} placeholder={labels[`print_${key}_placeholder`]} onChange={(event) => onChange({ [key]: event.target.value })} /></label>)}
        {options.mode !== 'detailed' && <>
            <label><span>{labels.paper_size}</span><select className="org-chart__field" aria-label={labels.paper_size} disabled={disabled} value={options.size} onChange={(event) => onChange({ size: event.target.value })}>{['A4', 'A3'].map((value) => <option value={value} key={value}>{value}</option>)}</select></label>
            <label><span>{labels.paper_orientation}</span><select className="org-chart__field" aria-label={labels.paper_orientation} disabled={disabled} value={options.orientation} onChange={(event) => onChange({ orientation: event.target.value })}>{['landscape', 'portrait'].map((value) => <option value={value} key={value}>{labels[value]}</option>)}</select></label>
            <div><label><span>{labels.paper_background}</span></label><div className="org-print-options__color"><input type="color" aria-label={labels.paper_background} disabled={disabled} value={options.background} onChange={(event) => onChange({ background: event.target.value })} /><input className="org-chart__field" aria-label={`${labels.paper_background} HEX`} disabled={disabled} type="text" maxLength={7} value={hex} onChange={(event) => { setHex(event.target.value); if (/^#[\da-f]{6}$/i.test(event.target.value)) onChange({ background: event.target.value }); }} onBlur={() => setHex(options.background)} /></div></div>
            <div className="org-print-options__presets" role="group" aria-label={labels.paper_presets}>{['#ffffff', '#eef6ff', '#f6f5ef', '#edf5ef', '#f1f5f9'].map((color, index) => <button type="button" key={color} disabled={disabled} aria-label={labels[`paper_color_${index}`]} aria-pressed={options.background === color} style={{ backgroundColor: color }} onClick={() => onChange({ background: color })} />)}</div>
            <p className="org-print-options__hint">{labels.paper_hint}</p>
        </>}
    </div>;
}

export function PrintHeadingDetails({ options, labels }) {
    const parts = ['session', 'semester', 'year'].filter((key) => options[key]?.trim()).map((key) => `${labels[`print_${key}`]} ${options[key].trim()}`);
    return parts.length ? <p className="org-paper__session">{parts.join(' · ')}</p> : null;
}

function PaperPhoto({ person }) {
    const [broken, setBroken] = useState([]);
    const url = [person.photoUrl, ...(person.photoFallbackUrls ?? [])].find((src) => src && !broken.includes(src));
    return <span className="org-paper__photo" aria-hidden="true" style={{ backgroundColor: person.appearance?.backgroundColor || undefined }}>
        {url ? <img src={url} alt="" onError={() => setBroken((current) => [...current, url])} /> : person.initials}
    </span>;
}

function PaperPerson({ person, mode, level = 'staff', labels }) {
    return <article className={`org-paper-person org-paper-person--${level}`} data-person-id={person?.id}>
        {person ? <>
            {mode === 'simple' && <PaperPhoto person={person} />}
            <div className="org-paper-person__text"><p className="org-paper-person__name">{person.name} <span className="org-paper-person__grade">{person.grade || labels.ungraded}</span></p><p className="org-paper-person__position">{person.chartPosition || person.position || labels.print_lecturer}</p></div>
        </> : <p>{labels.not_assigned}</p>}
    </article>;
}

export function PaperChart({ chart, labels, mode, size, orientation, background, fontFamily = 'arial', session = '', semester = '', year = '' }) {
    const content = useRef(null);
    const [scale, setScale] = useState(1);
    const page = paperDimensions(size, orientation);
    const padding = size === 'A3' ? 32 : 24;
    const columns = mode === 'simple' && size === 'A4' ? 2 : (page.width >= 1000 ? 3 : 2);

    useLayoutEffect(() => {
        const node = content.current;
        const fit = () => {
            // The live app is hidden during native printing; retain the measured screen layout.
            if (node.offsetWidth && node.offsetHeight) setScale(Math.min(1, (page.height - padding * 2 - 2) / Math.max(1, node.scrollHeight)));
        };
        fit();
        const observer = new ResizeObserver(fit); observer.observe(node);
        return () => observer.disconnect();
    }, [chart, mode, size, orientation, fontFamily, session, semester, year]);

    return <div className={`org-paper org-paper--${mode} org-paper--${size.toLowerCase()}`} data-paper-size={size} data-orientation={orientation} data-fit-scale={scale}
        style={{ width: page.width, height: page.height, padding, backgroundColor: background, fontFamily: fontFamilies[fontFamily], '--paper-columns': columns }}>
        <div className="org-paper__content" ref={content} style={{ transform: `translateX(${(page.width - padding * 2) * (1 - scale) / 2}px) scale(${scale})` }}>
            <header className="org-paper__header">
                <img src={chart.branding?.polimasUrl || '/images/organization-chart/polimas.png'} alt="POLIMAS" />
                <div><p>{labels.print_institution}</p><h1>{labels.print_title}</h1><h2>{labels.print_department}</h2><PrintHeadingDetails options={{ session, semester, year }} labels={labels} /></div>
                <img src={chart.branding?.polyccUrl || '/images/organization-chart/polycc.png'} alt="PolyCC" />
            </header>
            <div className="org-paper__head"><PaperPerson person={chart.head} mode={mode} level="head" labels={labels} /></div>
            <div className="org-paper__tracks">{chart.tracks.map((track) => <section className="org-paper__track" key={track.id}>
                <h2 className="org-paper__track-title">{labels[track.id].toUpperCase()}</h2>
                <div className="org-paper__lead"><PaperPerson person={track.lead} mode={mode} level="lead" labels={labels} /></div>
                <ul className="org-paper__staff">{track.groups.flatMap((group) => group.people).map((person) => <li key={person.id}><PaperPerson person={person} mode={mode} labels={labels} /></li>)}</ul>
            </section>)}</div>
        </div>
    </div>;
}

export function PaperPreview(props) {
    const container = useRef(null);
    const [width, setWidth] = useState(0);
    const page = paperDimensions(props.size, props.orientation);
    const scale = Math.min(1, (width || page.width) / page.width);
    useLayoutEffect(() => {
        const node = container.current;
        const measure = () => setWidth(node.clientWidth);
        measure(); const observer = new ResizeObserver(measure); observer.observe(node);
        return () => observer.disconnect();
    }, []);
    return <div className="org-paper-preview" ref={container}><div className="org-paper-preview__stage" style={{ width: page.width * scale, height: page.height * scale }}><div style={{ transform: `scale(${scale})`, transformOrigin: 'top left' }}><PaperChart {...props} /></div></div></div>;
}
