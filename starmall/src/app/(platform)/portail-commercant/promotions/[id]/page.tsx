import Link from "next/link";
import { requireRetailer } from "@/lib/auth";
import { getPromotionForActor } from "@/lib/services/promotions";
import { savePromotionAction, withdrawPromotionAction } from "@/app/actions/portal";
import { ActionForm, Submit, ActionButton } from "@/components/platform/ui";
import { PromotionFields } from "@/components/platform/fields";
import { orNotFound } from "@/lib/platform";
import { MainHead, Pill, fmt } from "@/components/platform/Shell";
import { t } from "@/lib/i18n";

export const metadata = { title: "Promotion" };

const EDITABLE = ["draft", "changes_requested", "rejected"];

export default async function EditPromotion({ params, searchParams }: { params: Promise<{ id: string }>; searchParams: Promise<Record<string, string>> }) {
  const actor = await requireRetailer("tenant.promotions");
  const { id } = await params;
  const sp = await searchParams;
  const p = orNotFound(() => getPromotionForActor(actor, id)); // another tenant's promotion: 404
  const editable = EDITABLE.includes(p.status);
  const live = p.status === "approved" && p.starts_at <= new Date().toISOString() && p.ends_at >= new Date().toISOString();
  return (
    <>
      <MainHead title={p.title_fr} lead={`${t("fr").promo.types[p.type]} · du ${fmt(p.starts_at)} au ${fmt(p.ends_at)}`}>
        <Pill status={p.status} />
        <Link className="btn btn-ghost" href="/portail-commercant/promotions">
          Retour
        </Link>
      </MainHead>
      {sp.soumise && <p className="notice" role="status">Promotion soumise. STAR MALL vous notifiera dès qu&apos;elle sera validée.</p>}
      {sp.enregistree && <p className="notice" role="status">Brouillon enregistré.</p>}
      {p.review_note && (p.status === "changes_requested" || p.status === "rejected") && (
        <div className="review-note">
          <strong>{p.status === "rejected" ? "Motif du refus" : "Modifications demandées par STAR MALL"} :</strong> {p.review_note}
        </div>
      )}
      {editable ? (
        <section className="panel">
          <ActionForm action={savePromotionAction.bind(null, p.id)}>
            <PromotionFields p={p} />
            <div className="actions-row">
              <Submit name="intent" value="submit" variant="amber">
                {p.status === "draft" ? "Soumettre pour validation" : "Soumettre à nouveau"}
              </Submit>
              <Submit name="intent" value="draft" variant="ghost">
                Enregistrer sans soumettre
              </Submit>
            </div>
          </ActionForm>
        </section>
      ) : (
        <section className="panel">
          <h2>{p.status === "pending" ? "En cours de validation" : p.status === "archived" ? "Promotion archivée" : live ? "En ligne" : "Approuvée"}</h2>
          <p style={{ whiteSpace: "pre-line" }}>{p.description_fr}</p>
          {p.status === "pending" && <p className="muted small">La promotion ne peut pas être modifiée pendant sa validation. Retirez-la pour la reprendre.</p>}
          <div className="actions-row" style={{ marginTop: "1rem" }}>
            {live && (
              <Link className="btn btn-ghost" href={`/fr/promotions/${p.slug}`} target="_blank">
                Voir sur le site
              </Link>
            )}
            {p.status !== "archived" && (
              <ActionButton action={withdrawPromotionAction.bind(null, p.id)} label="Retirer la promotion" variant="danger" confirm="Retirer cette promotion du site ?" />
            )}
          </div>
        </section>
      )}
    </>
  );
}
