import React, { useEffect, useRef, useState } from 'react';
import { AppearanceControls, AppearancePreview, appearanceFields } from './organization-chart-appearance';

export const placements = ['head', 'sad-lead', 'web-lead', 'sad-staff', 'web-staff'];

export function placementLabel(value, labels) {
    if (value === 'head') return labels.head;
    if (value === 'unassigned') return labels.remove_from_chart;
    const [track, role] = value.split('-');
    return `${labels[track].toUpperCase()} · ${role === 'lead' ? 'KPRO' : labels.staff_role}`;
}

export function ChartEditor({ person, chart, labels, busy, errors, onSave, onClose }) {
    const dialog = useRef(null);
    const [form, setForm] = useState({});
    const [file, setFile] = useState(null);
    const [preview, setPreview] = useState(null);
    const [removeBackground, setRemoveBackground] = useState(false);
    const [inheritAppearance, setInheritAppearance] = useState(false);

    useEffect(() => {
        const element = dialog.current;
        element.showModal();
        return () => element.close();
    }, []);

    useEffect(() => {
        setForm({
            name: person.name ?? '', email: person.email ?? '', phone: person.phone ?? '',
            position: person.position ?? '', grade: person.grade ?? '', staff_short_code: person.shortCode ?? '',
            placement: person.placement ?? 'sad-staff', cardStyle: person.appearance?.cardStyle ?? 'classic',
            backgroundColor: person.appearance?.backgroundColor ?? '',
            cardColor: person.appearance?.cardColor ?? '', fontFamily: person.appearance?.fontFamily ?? '', fontSize: person.appearance?.fontSize ?? '',
            before_id: 'unchanged',
        });
        setFile(null);
        setRemoveBackground(false);
        setInheritAppearance(false);
    }, [person]);

    useEffect(() => {
        if (!file) { setPreview(null); return; }
        const url = URL.createObjectURL(file);
        setPreview(url);
        return () => URL.revokeObjectURL(url);
    }, [file]);

    const change = (key, value) => setForm((current) => ({ ...current, [key]: value }));
    const choosePlacement = (value) => {
        const role = { head: 'KETUA JABATAN', 'sad-lead': 'KETUA PROGRAM (SAD)', 'web-lead': 'KETUA PROGRAM (WEB)' }[value];
        setForm((current) => ({ ...current, placement: value, before_id: 'unchanged', position: role ?? (['head', 'sad-lead', 'web-lead'].includes(current.placement) ? 'PENSYARAH' : current.position) }));
    };
    const incumbent = [chart.head, ...chart.tracks.map((track) => track.lead)].find((leader) => leader && leader.placement === form.placement && leader.id !== person.id);
    const save = (event) => {
        event.preventDefault();
        const data = new FormData();
        Object.entries(form).forEach(([key, value]) => data.set(key, value));
        appearanceFields.forEach((key) => {
            if (inheritAppearance || String(form[key] ?? '') === String(person.appearance?.[key] ?? '')) data.delete(key);
        });
        if (inheritAppearance) data.set('reset_appearance', '1');
        // Profile/style edits alone must preserve the person's current place in the row.
        if (form.placement === person.placement && form.before_id === 'unchanged') data.delete('placement');
        if (form.before_id === 'unchanged' || !form.before_id) data.delete('before_id');
        if (file) data.set('background', file);
        data.set('remove_background', removeBackground ? '1' : '0');
        onSave(person.id, data);
    };

    return (
        <dialog ref={dialog} className="org-editor" aria-labelledby="org-editor-title" onCancel={(event) => { event.preventDefault(); if (!busy) onClose(); }}>
            <div className="org-editor__heading">
                <div><p className="org-editor__eyebrow">{labels.customize}</p><h2 id="org-editor-title">{labels.edit_staff}</h2></div>
                <button type="button" onClick={onClose} disabled={busy} className="org-action">{labels.close}</button>
            </div>
            <form onSubmit={save}>
                <fieldset disabled={busy}>
                    <p className="org-editor__hint">{labels.profile_sync}</p>
                    {Object.keys(errors).length > 0 && <div className="org-editor__errors" role="alert">{Object.values(errors).flat().map((message, index) => <p key={index}>{message}</p>)}</div>}
                    {[
                        ['name', labels.name, 'text', 255], ['staff_short_code', labels.short_code, 'text', 20],
                        ['grade', labels.grade, 'text', 255], ['position', labels.position, 'text', 255],
                        ['email', labels.email, 'email', 255], ['phone', labels.phone, 'tel', 30],
                    ].map(([key, label, type, max]) => <label className="org-editor__field" key={key}>
                        <span>{label}</span><input className="org-chart__field" type={type} value={form[key] ?? ''} required={key === 'name' || key === 'email'} maxLength={max} onChange={(event) => change(key, key === 'staff_short_code' ? event.target.value.toUpperCase() : event.target.value)} />
                    </label>)}
                    <label className="org-editor__field"><span>{labels.placement}</span>
                        <select className="org-chart__field" value={form.placement ?? 'sad-staff'} onChange={(event) => choosePlacement(event.target.value)}>
                            {placements.map((value) => <option value={value} key={value}>{placementLabel(value, labels)}</option>)}
                            {person.placement && <option value="unassigned">{labels.remove_from_chart}</option>}
                        </select>
                    </label>
                    {incumbent && <p className="org-editor__notice">{labels.replace_leader.replace(':name', incumbent.name)}</p>}
                    {form.placement !== person.placement && <p className="org-editor__hint">{labels.role_sync}</p>}
                    {form.placement?.endsWith('-staff') && <label className="org-editor__field"><span>{labels.order}</span><select className="org-chart__field" value={form.before_id ?? 'unchanged'} onChange={(event) => change('before_id', event.target.value)}>
                        <option value="unchanged">{labels.keep_order}</option><option value="">{labels.last_in_row}</option>
                        {chart.tracks.flatMap((track) => track.groups.flatMap((group) => group.people)).filter((entry) => entry.placement === form.placement && entry.id !== person.id).map((entry) => <option key={entry.id} value={entry.id}>{labels.before_staff.replace(':name', entry.name)}</option>)}
                    </select></label>}
                    <h3>{labels.appearance}</h3>
                    <label className="org-inherit-toggle"><input type="checkbox" checked={inheritAppearance} onChange={(event) => setInheritAppearance(event.target.checked)} /><span>{labels.use_shared_style}</span></label>
                    <fieldset disabled={inheritAppearance}>
                    <div className="org-editor__styles" role="group" aria-label={labels.card_style}>
                        {['classic', 'lower-third', 'minimal'].map((style) => <button type="button" key={style} aria-pressed={form.cardStyle === style} onClick={() => change('cardStyle', style)}>
                            <span className={`org-style-sample org-style-sample--${style}`} aria-hidden="true"><i /><b /><em /></span>
                            {labels[style]}
                        </button>)}
                    </div>
                    <AppearanceControls values={form} onChange={change} labels={labels} fields={['backgroundColor', 'cardColor', 'fontFamily', 'fontSize']} />
                    </fieldset>
                    <AppearancePreview appearance={{ ...person.inheritedAppearance, ...(inheritAppearance ? {} : Object.fromEntries(Object.entries(form).filter(([, value]) => value !== ''))), backgroundUrl: preview || (!removeBackground ? person.appearance?.backgroundUrl : null) }} person={{ ...person, name: form.name, grade: form.grade, shortCode: form.staff_short_code }} labels={labels} />
                    <label className="org-editor__field"><span>{labels.background_image}</span><input type="file" accept="image/png,image/jpeg,image/webp" onChange={(event) => { setFile(event.target.files?.[0] ?? null); setRemoveBackground(false); }} /><small>{labels.background_limit}</small></label>
                    {(preview || (!removeBackground && person.appearance?.backgroundUrl)) && <img className="org-editor__preview" src={preview || person.appearance.backgroundUrl} alt={labels.background_image} />}
                    {(file || person.appearance?.backgroundUrl) && <button type="button" className="org-chart__text-button" onClick={() => { setFile(null); setRemoveBackground(true); }}>{labels.remove_background}</button>}
                </fieldset>
                <div className="org-editor__footer"><button type="submit" className="org-action theme-button-primary" disabled={busy}>{busy ? labels.saving : labels.save}</button><button type="button" className="org-action" onClick={onClose} disabled={busy}>{labels.cancel}</button></div>
            </form>
        </dialog>
    );
}
