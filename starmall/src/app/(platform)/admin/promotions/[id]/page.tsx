import Link from "next/link";
import { requireStaff } from "@/lib/auth";
import { can } from "@/lib/rbac";
import { getPromotionForActor, PLACEMENTS } from "@/lib/services/promotions";
import { reviewPromotionAction, placementAction, archivePromotionAction, mallPromotionAction } from "@/app/actions/admin";
import { ActionForm, Submit, ActionButton, TextArea, Check, Field } from "@/components/platform/ui";
import { PromotionFields } from "@/components/platform/fields";
import { orNotFound } from "@/lib/platform";
import { MainHead, Pill, fmt } from "@/components/platform/Shell";
import { Picture } from "@/components/Picture";
import { t } from "@/lib/i18n";

export const metadata = { title: "Promotion" };

const PLACEMENT_LABELS: Record<string, string> = {
  hero: "Bandeau d'accueil (hero)",
  home: "Section promotions de l'accueil",
  category: "Pages de catégorie",
  landing: "En tête de la page Promotions",
};

export default async function AdminPromotion({ params, searchParams }: { params: Promise<{ id: string }>; searchParams: Promise<{ ok?: string }> }) {
  const actor = await requireStaff("promotions.review");
  const { id } = await params;
  const { ok } = await searchParams;
  const p = orNotFound(() => getPromotionForActor(actor, id));
  const types = t("fr").promo.types;
  return (
    <>
      <MainHead title={p.title_fr} lead={`${p.tenant_name ?? "STAR MALL"} · ${types[p.type]} · du ${fmt(p.starts_at, true)} au ${fmt(p.ends_at, true)}`}>
        <Pill status={p.status} />
        <Link className="btn btn-ghost" href="/admin/promotions">
          Retour
        </Link>
      </MainHead>
      {ok && <p className="notice">Enregistré.</p>}
      <div className="split">
        <section className="panel">
          <h2>Contenu soumis</h2>
          <div style={{ aspectRatio: "16/10", overflow: "hidden", marginBottom: "1rem", background: "var(--night)" }}>
            <Picture mediaId={p.image_media_id} alt="" seed={p.slug} />
          </div>
          <p style={{ whiteSpace: "pre-line" }}>{p.description_fr}</p>
          {p.description_en && <p className="muted" style={{ whiteSpace: "pre-line" }}>EN : {p.description_en}</p>}
          {p.terms_fr && (
            <p className="small">
              <strong>Conditions :</strong> {p.terms_fr}
            </p>
          )}
          <p className="small muted">
            Bouton : {p.cta_label_fr || "—"} {p.cta_url ? `→ ${p.cta_url}` : "(WhatsApp de l'enseigne)"} · soumise le {fmt(p.submitted_at, true)}
          </p>
          {p.review_note && <div className="review-note">Dernière note : {p.review_note}</div>}
        </section>
        <div>
          {p.status === "pending" && (
            <section className="panel">
              <h2>Décision</h2>
              <ActionForm action={reviewPromotionAction.bind(null, p.id)}>
                <TextArea name="note" label="Message au commerçant" rows={3} hint="Obligatoire pour un refus ou une demande de modification." />
                <div className="actions-row">
                  <Submit name="decision" value="approve" variant="amber">
                    Approuver
                  </Submit>
                  <Submit name="decision" value="changes" variant="ghost">
                    Demander des modifications
                  </Submit>
                  <Submit name="decision" value="reject" variant="danger">
                    Refuser
                  </Submit>
                </div>
              </ActionForm>
            </section>
          )}
          {p.status === "approved" && can(actor, "campaigns.manage") && (
            <section className="panel">
              <h2>Mise en avant</h2>
              <ActionForm action={placementAction.bind(null, p.id)}>
                <Check name="featured" label="Promotion à la une" defaultChecked={!!p.featured} />
                {PLACEMENTS.map((pl) => (
                  <Check key={pl} name="placements" value={pl} label={PLACEMENT_LABELS[pl]} defaultChecked={p.placements.includes(pl)} />
                ))}
                <Field name="placement_order" label="Ordre d'affichage" inputMode="numeric" defaultValue={p.placement_order} hint="Plus petit = affiché en premier." />
                <div>
                  <Submit>Enregistrer</Submit>
                </div>
              </ActionForm>
            </section>
          )}
          {p.status !== "archived" && can(actor, "campaigns.manage") && (
            <section className="panel">
              <h2>Archiver</h2>
              <p className="small muted">Retire immédiatement l&apos;offre du site. Les offres expirées sont archivées automatiquement.</p>
              <ActionButton action={archivePromotionAction.bind(null, p.id)} label="Archiver" variant="danger" confirm="Archiver cette promotion ?" />
            </section>
          )}
        </div>
      </div>
      {can(actor, "campaigns.manage") && p.status !== "archived" && (
        <details className="panel">
          <summary style={{ cursor: "pointer" }}>
            <strong>Corriger le contenu</strong> <span className="muted small">(coquilles, traduction, visuel)</span>
          </summary>
          <ActionForm action={mallPromotionAction.bind(null, p.id)}>
            <PromotionFields p={p} mall={!p.tenant_id} />
            <div>
              <Submit>Enregistrer les corrections</Submit>
            </div>
          </ActionForm>
        </details>
      )}
    </>
  );
}
