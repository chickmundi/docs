"use client";

import { Field, TextArea, Select, Check, DateTimeField, ImageField } from "./ui";
import { t } from "@/lib/i18n";
import type { Promotion } from "@/lib/services/promotions";
import type { MallEvent } from "@/lib/services/events";
import type { Product } from "@/lib/services/products";

const fr = t("fr");
const TYPES = ["discount", "special_offer", "seasonal_sale", "new_arrivals", "bogo", "product_launch", "restaurant_special", "limited_time", "mall_wide"];
const KINDS = ["mall", "retailer", "activation", "launch", "seasonal", "community", "family"];

export function PromotionFields({ p, mall, tenantId }: { p?: Partial<Promotion>; mall?: boolean; tenantId?: string | null }) {
  const types = TYPES.filter((x) => mall || x !== "mall_wide");
  return (
    <>
      <Select name="type" label="Type d'offre" required defaultValue={p?.type ?? (mall ? "mall_wide" : "discount")} options={types.map((x) => ({ value: x, label: fr.promo.types[x] }))} />
      <Field name="title_fr" label="Titre (français)" required defaultValue={p?.title_fr} maxLength={140} />
      <Field name="title_en" label="Titre (anglais)" hint="Facultatif : le titre français est utilisé à défaut." defaultValue={p?.title_en} maxLength={140} />
      <TextArea name="description_fr" label="Description (français)" required defaultValue={p?.description_fr} />
      <TextArea name="description_en" label="Description (anglais)" defaultValue={p?.description_en} />
      <div className="form-row">
        <DateTimeField name="starts_at" label="Début" required defaultValue={p?.starts_at} />
        <DateTimeField name="ends_at" label="Fin" required defaultValue={p?.ends_at} hint="L'offre disparaît automatiquement du site à cette date." />
      </div>
      <ImageField name="image_media_id" label="Visuel" defaultValue={p?.image_media_id} folder="promotions" tenantId={tenantId} />
      <TextArea name="terms_fr" label="Conditions (français)" rows={3} defaultValue={p?.terms_fr} hint="Ex. : dans la limite des stocks disponibles, hors articles signalés." />
      <TextArea name="terms_en" label="Conditions (anglais)" rows={3} defaultValue={p?.terms_en} />
      <div className="form-row">
        <Field name="cta_label_fr" label="Texte du bouton" defaultValue={p?.cta_label_fr} hint="Sans lien, le bouton ouvre WhatsApp." maxLength={40} />
        <Field name="cta_url" label="Lien du bouton" type="url" inputMode="url" placeholder="https://" defaultValue={p?.cta_url} />
      </div>
      <Field name="cta_label_en" label="Texte du bouton (anglais)" defaultValue={p?.cta_label_en} maxLength={40} />
    </>
  );
}

export function EventFields({ e, mall, tenantId }: { e?: Partial<MallEvent>; mall?: boolean; tenantId?: string | null }) {
  const kinds = KINDS.filter((k) => mall || k !== "mall");
  return (
    <>
      <Select name="kind" label="Type d'événement" defaultValue={e?.kind ?? (mall ? "mall" : "retailer")} options={kinds.map((k) => ({ value: k, label: fr.events.kinds[k] }))} />
      <Field name="title_fr" label="Titre (français)" required defaultValue={e?.title_fr} maxLength={140} />
      <Field name="title_en" label="Titre (anglais)" defaultValue={e?.title_en} maxLength={140} />
      <TextArea name="description_fr" label="Description (français)" required defaultValue={e?.description_fr} />
      <TextArea name="description_en" label="Description (anglais)" defaultValue={e?.description_en} />
      <div className="form-row">
        <DateTimeField name="starts_at" label="Début" required defaultValue={e?.starts_at} />
        <DateTimeField name="ends_at" label="Fin" required defaultValue={e?.ends_at} />
      </div>
      <Field name="location_text" label="Lieu dans le mall" defaultValue={e?.location_text} hint="Ex. : devant la boutique, atrium. Laissez vide si non défini." />
      <Field name="registration_url" label="Lien d'inscription" type="url" placeholder="https://" defaultValue={e?.registration_url} />
      <ImageField name="cover_media_id" label="Visuel" defaultValue={e?.cover_media_id} folder="evenements" tenantId={tenantId} />
      <TextArea name="terms_fr" label="Conditions (français)" rows={3} defaultValue={e?.terms_fr} />
      {mall && <Check name="featured" label="Mettre en avant" defaultChecked={!!e?.featured} />}
    </>
  );
}

export function ProductFields({ p }: { p?: Partial<Product> }) {
  return (
    <>
      <Field name="name_fr" label="Nom du produit" required defaultValue={p?.name_fr} maxLength={140} />
      <Field name="name_en" label="Nom (anglais)" defaultValue={p?.name_en} maxLength={140} />
      <TextArea name="description_fr" label="Description" rows={3} defaultValue={p?.description_fr} />
      <TextArea name="description_en" label="Description (anglais)" rows={3} defaultValue={p?.description_en} />
      <ImageField name="image_media_id" label="Photo" defaultValue={p?.image_media_id} folder="produits" />
      <div className="form-row">
        <Field name="price_xaf" label="Prix (FCFA)" inputMode="numeric" defaultValue={p?.price_xaf ?? ""} hint="Laissez vide pour ne pas afficher de prix." />
        <Field name="promo_price_xaf" label="Prix promotionnel (FCFA)" inputMode="numeric" defaultValue={p?.promo_price_xaf ?? ""} />
      </div>
      <div className="form-row">
        <Field name="category" label="Rayon / catégorie" defaultValue={p?.category} />
        <Select
          name="availability"
          label="Disponibilité"
          defaultValue={p?.availability ?? "in_stock"}
          options={[
            { value: "in_stock", label: "En stock" },
            { value: "limited", label: "Stock limité" },
            { value: "out_of_stock", label: "Épuisé" },
            { value: "on_order", label: "Sur commande" },
          ]}
        />
      </div>
      <Field name="tags" label="Mots-clés" defaultValue={p?.tags} hint="Séparés par des virgules ; utilisés par la recherche et STAR Assistant." />
      <div className="form-row">
        <Field name="cta_label" label="Texte du bouton" defaultValue={p?.cta_label} hint="Sans lien, le bouton ouvre WhatsApp." />
        <Field name="cta_url" label="Lien" type="url" placeholder="https://" defaultValue={p?.cta_url} />
      </div>
      <Check name="is_new" label="Nouveauté" defaultChecked={!!p?.is_new} />
      <Check name="published" label="Publier sur ma fiche" defaultChecked={p ? !!p.published : true} />
    </>
  );
}
