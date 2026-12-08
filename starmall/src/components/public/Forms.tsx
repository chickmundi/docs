"use client";

import { useActionState } from "react";
import { subscribeAction, enquiryAction } from "@/app/actions/public";
import type { Dict, Locale } from "@/lib/i18n";

export function NewsletterForm({ locale, d: nl, consentText }: { locale: Locale; d: Dict["newsletter"]; consentText: string }) {
  const d = { newsletter: nl };
  const [state, action, pending] = useActionState(subscribeAction, null);
  if (state?.ok)
    return (
      <p className="notice" role="status">
        {d.newsletter.done}
      </p>
    );
  return (
    <form action={action} className="newsletter-form" noValidate>
      <input type="hidden" name="locale" value={locale} />
      <input className="hp" name="website" tabIndex={-1} autoComplete="off" aria-hidden="true" />
      <div className="inline-field">
        <label className="sr-only" htmlFor="nl-email">
          {d.newsletter.email}
        </label>
        <input id="nl-email" name="email" type="email" required autoComplete="email" placeholder={d.newsletter.email} aria-invalid={!!state?.fields?.email} />
        <button type="submit" className="btn btn-amber" disabled={pending}>
          {d.newsletter.subscribe}
        </button>
      </div>
      <fieldset className="topic-list" style={{ border: 0, padding: 0, margin: 0 }}>
        <legend className="sr-only">Topics</legend>
        {Object.entries(d.newsletter.topics).map(([k, label]) => (
          <label key={k} className="check">
            <input type="checkbox" name="topics" value={k} defaultChecked />
            {label}
          </label>
        ))}
      </fieldset>
      <label className="check">
        <input type="checkbox" name="consent" required />
        <span>{consentText}</span>
      </label>
      {state && !state.ok && (
        <p className="notice notice-error" role="alert">
          {state.fields?.email ?? state.fields?.consent ?? state.message}
        </p>
      )}
    </form>
  );
}

export function EnquiryForm({ locale, d: c, tenantSlug, defaultSubject }: { locale: Locale; d: Dict["contact"]; tenantSlug?: string; defaultSubject?: string }) {
  const d = { contact: c };
  const [state, action, pending] = useActionState(enquiryAction, null);
  const f = state?.fields ?? {};
  if (state?.ok)
    return (
      <p className="notice" role="status">
        {d.contact.sent}
      </p>
    );
  const field = (name: string, label: string, input: React.ReactNode, hint?: string) => (
    <div className="field" data-invalid={!!f[name]}>
      <label htmlFor={`enq-${name}`}>{label}</label>
      {input}
      {hint && <span className="hint">{hint}</span>}
      {f[name] && <span className="error">{f[name]}</span>}
    </div>
  );
  return (
    <form action={action} className="form" noValidate>
      <input type="hidden" name="locale" value={locale} />
      {tenantSlug && <input type="hidden" name="tenant_slug" value={tenantSlug} />}
      <input className="hp" name="website" tabIndex={-1} autoComplete="off" aria-hidden="true" />
      {field("name", d.contact.name, <input id="enq-name" name="name" required autoComplete="name" />)}
      <div className="form-row">
        {field("email", d.contact.email, <input id="enq-email" name="email" type="email" autoComplete="email" />, d.contact.either)}
        {field("phone", d.contact.phone, <input id="enq-phone" name="phone" type="tel" inputMode="tel" autoComplete="tel" placeholder="+237 6XX XX XX XX" />)}
      </div>
      {field("subject", d.contact.subject, <input id="enq-subject" name="subject" required defaultValue={defaultSubject} />)}
      {field("message", d.contact.message, <textarea id="enq-message" name="message" required />)}
      <label className="check">
        <input type="checkbox" name="consent" required />
        <span>{d.contact.consent}</span>
      </label>
      {f.consent && <span className="error">{f.consent}</span>}
      {state && !state.ok && !Object.keys(f).length && (
        <p className="notice notice-error" role="alert">
          {state.message}
        </p>
      )}
      <div>
        <button type="submit" className="btn btn-primary" disabled={pending}>
          {d.contact.send}
        </button>
      </div>
    </form>
  );
}
