"use client";

import { createContext, useActionState, useContext, useEffect, useRef, useState, type ReactNode } from "react";
import { useFormStatus } from "react-dom";
import type { ActionState } from "@/lib/action-result";

type Action = (state: ActionState, fd: FormData) => Promise<ActionState>;
const FieldErrors = createContext<Record<string, string>>({});

/**
 * Form bound to a server action. Field-level errors from the service's validation
 * are shown next to each field; general errors above the buttons.
 */
export function ActionForm({
  action,
  children,
  success,
  className = "form",
  resetOnSuccess,
  id,
}: {
  action: Action;
  children: ReactNode;
  success?: string;
  className?: string;
  resetOnSuccess?: boolean;
  id?: string;
}) {
  const [state, formAction] = useActionState(action, null);
  const ref = useRef<HTMLFormElement>(null);
  useEffect(() => {
    if (state?.ok && resetOnSuccess) ref.current?.reset();
  }, [state, resetOnSuccess]);
  const fields = state?.fields ?? {};
  return (
    <form ref={ref} action={formAction} className={className} noValidate id={id}>
      <FieldErrors.Provider value={fields}>{children}</FieldErrors.Provider>
      {state && !state.ok && (
        <p className="notice notice-error" role="alert">
          {state.message ?? "Vérifiez les champs signalés."}
        </p>
      )}
      {state?.ok && (success || state.message) && (
        <p className="notice" role="status">
          {state.message ?? success}
        </p>
      )}
    </form>
  );
}

function useFieldError(name: string) {
  return useContext(FieldErrors)[name];
}

type Common = { name: string; label: string; hint?: string; required?: boolean; defaultValue?: string | number | null };

function Wrap({ name, label, hint, required, children }: { name: string; label: string; hint?: string; required?: boolean; children: ReactNode }) {
  const err = useFieldError(name);
  return (
    <div className="field" data-invalid={!!err}>
      <label htmlFor={`f-${name}`}>
        {label}
        {required ? <span aria-hidden="true"> *</span> : null}
      </label>
      {children}
      {hint && <span className="hint">{hint}</span>}
      {err && (
        <span className="error" id={`f-${name}-err`}>
          {err}
        </span>
      )}
    </div>
  );
}

export function Field({ name, label, hint, required, defaultValue, type = "text", placeholder, inputMode, maxLength, autoComplete }: Common & { type?: string; placeholder?: string; inputMode?: "tel" | "email" | "numeric" | "url" | "text"; maxLength?: number; autoComplete?: string }) {
  const err = useFieldError(name);
  return (
    <Wrap name={name} label={label} hint={hint} required={required}>
      <input
        id={`f-${name}`}
        name={name}
        type={type}
        defaultValue={defaultValue ?? ""}
        placeholder={placeholder}
        inputMode={inputMode}
        maxLength={maxLength}
        autoComplete={autoComplete}
        required={required}
        aria-invalid={!!err}
        aria-describedby={err ? `f-${name}-err` : undefined}
      />
    </Wrap>
  );
}

export function TextArea({ name, label, hint, required, defaultValue, rows = 5, maxLength }: Common & { rows?: number; maxLength?: number }) {
  return (
    <Wrap name={name} label={label} hint={hint} required={required}>
      <textarea id={`f-${name}`} name={name} rows={rows} defaultValue={defaultValue ?? ""} required={required} maxLength={maxLength} />
    </Wrap>
  );
}

export function Select({ name, label, hint, required, defaultValue, options }: Common & { options: { value: string; label: string }[] }) {
  return (
    <Wrap name={name} label={label} hint={hint} required={required}>
      <select id={`f-${name}`} name={name} defaultValue={defaultValue ?? ""} required={required}>
        {options.map((o) => (
          <option key={o.value} value={o.value}>
            {o.label}
          </option>
        ))}
      </select>
    </Wrap>
  );
}

export function Check({ name, label, defaultChecked, value = "on" }: { name: string; label: string; defaultChecked?: boolean; value?: string }) {
  const err = useFieldError(name);
  return (
    <>
      <label className="check">
        <input type="checkbox" name={name} value={value} defaultChecked={defaultChecked} />
        <span>{label}</span>
      </label>
      {err && <span className="error">{err}</span>}
    </>
  );
}

/** ISO (UTC) -> value for <input type="datetime-local"> in Yaoundé time (UTC+1, no DST). */
export function toLocalInput(iso: string | null | undefined) {
  if (!iso) return "";
  const d = new Date(new Date(iso).getTime() + 3600_000);
  return d.toISOString().slice(0, 16);
}

export function DateTimeField({ name, label, hint, required, defaultValue }: Common) {
  return (
    <Wrap name={name} label={label} hint={hint ?? "Heure de Yaoundé"} required={required}>
      <input id={`f-${name}`} name={name} type="datetime-local" defaultValue={toLocalInput(defaultValue as string)} required={required} />
    </Wrap>
  );
}

export function Submit({ children, name, value, variant = "primary", confirm }: { children: ReactNode; name?: string; value?: string; variant?: "primary" | "ghost" | "amber" | "danger"; confirm?: string }) {
  const { pending } = useFormStatus();
  return (
    <button
      type="submit"
      name={name}
      value={value}
      className={`btn btn-${variant === "danger" ? "danger" : variant}`}
      disabled={pending}
      onClick={(e) => {
        if (confirm && !window.confirm(confirm)) e.preventDefault();
      }}
    >
      {pending ? "…" : children}
    </button>
  );
}

/** Resize large photos in the browser before upload (faster on mobile data), then POST to the media API. */
async function downscale(file: File, max = 2000): Promise<Blob> {
  if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return file;
  try {
    const bmp = await createImageBitmap(file);
    const scale = Math.min(1, max / Math.max(bmp.width, bmp.height));
    if (scale === 1 && file.size < 1.5 * 1024 * 1024) return file;
    const canvas = document.createElement("canvas");
    canvas.width = Math.round(bmp.width * scale);
    canvas.height = Math.round(bmp.height * scale);
    canvas.getContext("2d")!.drawImage(bmp, 0, 0, canvas.width, canvas.height);
    const type = file.type === "image/png" ? "image/png" : "image/jpeg";
    return await new Promise((res) => canvas.toBlob((b) => res(b ?? file), type, 0.85));
  } catch {
    return file;
  }
}

export function ImageField({ name, label, hint, defaultValue, folder, tenantId }: { name: string; label: string; hint?: string; defaultValue?: string | null; folder?: string; tenantId?: string | null }) {
  const [id, setId] = useState(defaultValue ?? "");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const err = useFieldError(name) || error;
  async function onFile(f: File | undefined) {
    if (!f) return;
    setBusy(true);
    setError("");
    try {
      const blob = await downscale(f);
      const fd = new FormData();
      fd.append("file", new File([blob], f.name, { type: blob.type || f.type }));
      if (folder) fd.append("folder", folder);
      if (tenantId) fd.append("tenant_id", tenantId);
      const r = await fetch("/api/v1/media", { method: "POST", body: fd });
      const j = await r.json();
      if (!r.ok) throw new Error(j?.error?.message ?? "Échec de l'envoi");
      setId(j.id);
    } catch (e) {
      setError(e instanceof Error ? e.message : "Échec de l'envoi");
    } finally {
      setBusy(false);
    }
  }
  return (
    <div className="field image-field" data-invalid={!!err}>
      <span className="label">{label}</span>
      <input type="hidden" name={name} value={id} />
      <div className="image-pick">
        <div className="thumb">
          {/* eslint-disable-next-line @next/next/no-img-element */}
          {id ? <img src={`/media/${id}`} alt="" /> : <span className="muted small">Aucune image</span>}
        </div>
        <div className="image-actions">
          <label className="btn btn-ghost btn-sm">
            {busy ? "Envoi…" : id ? "Remplacer" : "Choisir une image"}
            <input type="file" accept="image/jpeg,image/png,image/webp,image/avif,image/gif" className="sr-only" onChange={(e) => onFile(e.target.files?.[0])} disabled={busy} />
          </label>
          {id && (
            <button type="button" className="btn btn-ghost btn-sm" onClick={() => setId("")}>
              Retirer
            </button>
          )}
        </div>
      </div>
      <span className="hint">{hint ?? "JPG, PNG ou WebP, 6 Mo maximum. Les grandes photos sont réduites automatiquement."}</span>
      {err && <span className="error">{err}</span>}
    </div>
  );
}

/** Small form for one-click actions (approve, delete…) bound to a server action. */
export function ActionButton({ action, label, variant = "ghost", confirm, hidden }: { action: Action; label: string; variant?: "primary" | "ghost" | "amber" | "danger"; confirm?: string; hidden?: Record<string, string> }) {
  return (
    <ActionForm action={action} className="inline-action">
      {hidden && Object.entries(hidden).map(([k, v]) => <input key={k} type="hidden" name={k} value={v} />)}
      <Submit variant={variant} confirm={confirm}>
        {label}
      </Submit>
    </ActionForm>
  );
}
