import React, { useEffect, useRef, useState } from 'react';

export const appearanceFields = ['backgroundColor', 'cardColor', 'fontFamily', 'fontSize', 'cardStyle'];
export const fontFamilies = {
    inter: 'Inter, ui-sans-serif, system-ui, sans-serif', arial: 'Arial, sans-serif',
    georgia: 'Georgia, serif', times: '"Times New Roman", serif', verdana: 'Verdana, sans-serif',
    system: 'system-ui, sans-serif',
};

export function appearanceStyle(appearance = {}) {
    const color = appearance.cardColor;
    let ink;
    if (/^#[\da-f]{6}$/i.test(color ?? '')) {
        const rgb = [1, 3, 5].map((offset) => parseInt(color.slice(offset, offset + 2), 16) / 255)
            .map((value) => value <= .04045 ? value / 12.92 : ((value + .055) / 1.055) ** 2.4);
        ink = .2126 * rgb[0] + .7152 * rgb[1] + .0722 * rgb[2] > .179 ? '#0f172a' : '#ffffff';
    }
    return {
        '--org-card-bg': color || undefined, '--org-card-ink': ink,
        '--org-font-size': appearance.fontSize ? `${appearance.fontSize}px` : undefined,
        fontFamily: fontFamilies[appearance.fontFamily] || undefined,
    };
}

export function AppearanceControls({ values, onChange, labels, fields = appearanceFields }) {
    const colorField = (key, label, fallback) => fields.includes(key) && <div className="org-editor__field">
        <span>{label}</span><div className="org-color-control">
            <input type="color" aria-label={label} value={/^#[\da-f]{6}$/i.test(values[key] ?? '') ? values[key] : fallback} onChange={(event) => onChange(key, event.target.value)} />
            <input className="org-chart__field" aria-label={`${label} HEX`} type="text" value={values[key] ?? ''} placeholder={labels.inherit_style} pattern="#[0-9a-fA-F]{6}" maxLength={7} onChange={(event) => onChange(key, event.target.value)} />
            <button type="button" className="org-chart__text-button" onClick={() => onChange(key, '')}>{labels.inherit_style}</button>
        </div>
    </div>;
    return <>
        {colorField('backgroundColor', labels.photo_background, '#f9a825')}
        {colorField('cardColor', labels.card_color, '#ffffff')}
        {fields.includes('fontFamily') && <label className="org-editor__field"><span>{labels.font_type}</span><select className="org-chart__field" aria-label={labels.font_type} value={values.fontFamily ?? ''} onChange={(event) => onChange('fontFamily', event.target.value)}>
            <option value="">{labels.inherit_style}</option>
            {Object.keys(fontFamilies).map((key) => <option value={key} key={key}>{({ inter: 'Inter', arial: 'Arial', georgia: 'Georgia', times: 'Times New Roman', verdana: 'Verdana', system: labels.system_font })[key]}</option>)}
        </select></label>}
        {fields.includes('fontSize') && <label className="org-editor__field"><span>{labels.font_size}</span><input className="org-chart__field" aria-label={labels.font_size} type="number" min={10} max={28} step={1} placeholder={labels.inherit_style} value={values.fontSize ?? ''} onChange={(event) => onChange('fontSize', event.target.value)} /><small>{labels.font_size_hint}</small></label>}
        {fields.includes('cardStyle') && <label className="org-editor__field"><span>{labels.card_style}</span><select className="org-chart__field" aria-label={labels.card_style} value={values.cardStyle ?? 'classic'} onChange={(event) => onChange('cardStyle', event.target.value)}>
            {['classic', 'lower-third', 'minimal'].map((key) => <option key={key} value={key}>{labels[key]}</option>)}
        </select></label>}
    </>;
}

export function AppearancePreview({ appearance, person, labels }) {
    return <div className="org-appearance-preview" aria-label={labels.preview}>
        <p>{labels.preview}</p>
        <div className={`org-node org-node--staff org-node--${appearance.cardStyle || 'classic'}`} style={appearanceStyle(appearance)}>
            <span className="org-node__code">{person?.shortCode || 'ABC'}</span>
            <span className="org-photo" aria-hidden="true" style={{ backgroundColor: appearance.backgroundColor || undefined, backgroundImage: appearance.backgroundUrl ? `url("${appearance.backgroundUrl}")` : undefined }}>
                {person?.photoUrl ? <img src={person.photoUrl} alt="" /> : person?.initials || 'AB'}
            </span>
            <span className="org-node__caption"><span className="org-node__name">{person?.name || labels.preview_name}</span><span className="org-node__facts">{person?.grade || 'DH13'}</span></span>
        </div>
    </div>;
}

export function ChartAppearanceEditor({ chart, labels, busy, errors, onSave, onClose }) {
    const dialog = useRef(null);
    const people = [chart.head, ...chart.tracks.flatMap((track) => [track.lead, ...track.groups.flatMap((group) => group.people)])].filter(Boolean);
    const [scope, setScope] = useState('all');
    const [grade, setGrade] = useState(chart.grades[0] ?? 'ungraded');
    const [userId, setUserId] = useState(String(people[0]?.id ?? ''));
    const [fields, setFields] = useState(['backgroundColor']);
    const [values, setValues] = useState({});
    const selectedPerson = people.find((person) => String(person.id) === userId);

    useEffect(() => { const node = dialog.current; node.showModal(); return () => node.close(); }, []);
    useEffect(() => {
        const rule = scope === 'individual' ? selectedPerson?.appearance : { ...chart.appearanceRules?.all, ...(scope === 'grade' ? chart.appearanceRules?.grades?.[grade] : {}) };
        setValues(rule ?? {});
    }, [scope, grade, userId]);
    const save = (event) => {
        event.preventDefault(); const data = new FormData(); data.set('scope', scope);
        if (scope === 'grade') data.set('grade_group', grade);
        if (scope === 'individual') data.set('user_id', userId);
        fields.forEach((key) => data.set(`appearance[${key}]`, values[key] ?? ''));
        onSave(data);
    };
    return <dialog ref={dialog} className="org-editor" aria-labelledby="org-appearance-title" onCancel={(event) => { event.preventDefault(); if (!busy) onClose(); }}>
        <div className="org-editor__heading"><div><p className="org-editor__eyebrow">{labels.customize}</p><h2 id="org-appearance-title">{labels.shared_appearance}</h2></div><button type="button" className="org-action" disabled={busy} onClick={onClose}>{labels.close}</button></div>
        <form onSubmit={save}><fieldset disabled={busy}>
            {Object.keys(errors).length > 0 && <div className="org-editor__errors" role="alert">{Object.values(errors).flat().map((message, index) => <p key={index}>{message}</p>)}</div>}
            <label className="org-editor__field"><span>{labels.apply_to}</span><select className="org-chart__field" aria-label={labels.apply_to} value={scope} onChange={(event) => setScope(event.target.value)}>{['all', 'grade', 'individual'].map((key) => <option value={key} key={key}>{labels[`scope_${key}`]}</option>)}</select></label>
            {scope === 'grade' && <label className="org-editor__field"><span>{labels.grade}</span><select className="org-chart__field" aria-label={labels.grade} value={grade} onChange={(event) => setGrade(event.target.value)}>{chart.grades.map((value) => <option key={value} value={value}>{value === 'ungraded' ? labels.ungraded : value}</option>)}</select></label>}
            {scope === 'individual' && <label className="org-editor__field"><span>{labels.name}</span><select className="org-chart__field" aria-label={labels.name} value={userId} onChange={(event) => setUserId(event.target.value)}>{people.map((person) => <option key={person.id} value={person.id}>{person.name}</option>)}</select></label>}
            <p className="org-editor__notice">{scope === 'individual' ? labels.individual_style_hint : labels.shared_style_hint}</p>
            <h3>{labels.apply_fields}</h3><div className="org-appearance-fields">{appearanceFields.map((key) => <label key={key}><input type="checkbox" checked={fields.includes(key)} onChange={(event) => setFields((current) => event.target.checked ? [...current, key] : current.filter((field) => field !== key))} /><span>{labels[({ backgroundColor: 'photo_background', cardColor: 'card_color', fontFamily: 'font_type', fontSize: 'font_size', cardStyle: 'card_style' })[key]]}</span></label>)}</div>
            <AppearanceControls values={values} fields={fields} labels={labels} onChange={(key, value) => setValues((current) => ({ ...current, [key]: value }))} />
            <AppearancePreview appearance={values} person={scope === 'individual' ? selectedPerson : null} labels={labels} />
        </fieldset><div className="org-editor__footer"><button className="org-action theme-button-primary" type="submit" disabled={busy || fields.length === 0 || (scope === 'individual' && !userId)}>{busy ? labels.saving : labels.apply_changes}</button><button className="org-action" type="button" disabled={busy} onClick={onClose}>{labels.cancel}</button></div></form>
    </dialog>;
}
