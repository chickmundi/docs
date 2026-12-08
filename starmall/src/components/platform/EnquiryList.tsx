import { updateEnquiryAction } from "@/app/actions/portal";
import type { Enquiry } from "@/lib/services/enquiries";
import { ActionForm, Select, TextArea, Submit } from "./ui";
import { Pill, fmt } from "./Shell";
import { formatPhone } from "@/lib/i18n";

/** Shared by the retailer portal (own enquiries only) and the admin (mall-level enquiries). */
export function EnquiryList({ items, showTenant }: { items: Enquiry[]; showTenant?: boolean }) {
  if (!items.length) return <section className="panel"><p className="muted">Aucune demande pour le moment.</p></section>;
  return (
    <>
      {items.map((e) => (
        <details className="panel" key={e.id} open={e.status === "new"}>
          <summary className="actions-row" style={{ justifyContent: "space-between", cursor: "pointer" }}>
            <span>
              <strong>{e.subject}</strong> — {e.name}
              {showTenant && <span className="muted"> · {e.tenant_name ?? "STAR MALL"}</span>}
            </span>
            <span className="actions-row">
              <span className="muted small">{fmt(e.created_at, true)}</span>
              <Pill status={e.status} />
            </span>
          </summary>
          <div className="split" style={{ marginTop: "1rem" }}>
            <div>
              <p style={{ whiteSpace: "pre-line" }}>{e.message}</p>
              <p className="small">
                {e.email && (
                  <a className="link" href={`mailto:${e.email}?subject=${encodeURIComponent("Re: " + e.subject)}`}>
                    {e.email}
                  </a>
                )}
                {e.email && e.phone ? " · " : ""}
                {e.phone && (
                  <>
                    <a className="link" href={`tel:${e.phone}`}>
                      {formatPhone(e.phone)}
                    </a>{" "}
                    ·{" "}
                    <a className="link" href={`https://wa.me/${e.phone.replace(/\D/g, "")}`} target="_blank" rel="noopener noreferrer">
                      WhatsApp
                    </a>
                  </>
                )}
              </p>
              <p className="muted small">Langue : {e.locale === "en" ? "anglais" : "français"} · Consentement au recontact : {e.consent_contact ? "oui" : "non"}</p>
            </div>
            <ActionForm action={updateEnquiryAction.bind(null, e.id)}>
              <Select
                name="status"
                label="Statut"
                defaultValue={e.status}
                options={[
                  { value: "new", label: "Nouvelle" },
                  { value: "in_progress", label: "En cours" },
                  { value: "closed", label: "Traitée" },
                ]}
              />
              <TextArea name="notes" label="Notes internes" rows={3} defaultValue={e.notes} />
              <div className="field">
                <label htmlFor={`fu-${e.id}`}>Relance prévue le</label>
                <input id={`fu-${e.id}`} type="date" name="follow_up_at" defaultValue={e.follow_up_at?.slice(0, 10) ?? ""} />
              </div>
              <div>
                <Submit variant="ghost">Mettre à jour</Submit>
              </div>
            </ActionForm>
          </div>
        </details>
      ))}
    </>
  );
}
