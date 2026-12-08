"use client";

import { Field, TextArea, Select, Check, ImageField } from "./ui";
import type { Tenant } from "@/lib/services/tenants";

export function TenantFields({ t, categories }: { t?: Tenant; categories: { id: string; name_fr: string }[] }) {
  return (
    <>
      <div className="form-row">
        <Field name="name" label="Nom de l'enseigne" required defaultValue={t?.name} />
        <Select name="category_id" label="Catégorie" required defaultValue={t?.category_id} options={[{ value: "", label: "Choisir…" }, ...categories.map((c) => ({ value: c.id, label: c.name_fr }))]} />
      </div>
      <div className="form-row">
        <Field name="slug" label="Adresse de la page (slug)" defaultValue={t?.slug} hint="Généré depuis le nom si vide. Ex. : maison-kayser" />
        <Select
          name="status"
          label="Statut"
          defaultValue={t?.status ?? "active"}
          options={[
            { value: "active", label: "Active (visible)" },
            { value: "inactive", label: "Inactive (masquée)" },
          ]}
        />
      </div>
      <Field name="tagline_fr" label="Accroche (français)" defaultValue={t?.tagline_fr} />
      <Field name="tagline_en" label="Accroche (anglais)" defaultValue={t?.tagline_en} />
      <TextArea name="description_fr" label="Présentation (français)" defaultValue={t?.description_fr} />
      <TextArea name="description_en" label="Présentation (anglais)" defaultValue={t?.description_en} />
      <div className="form-row">
        <ImageField name="logo_media_id" label="Logo" defaultValue={t?.logo_media_id} folder="logos" tenantId={t?.id} />
        <ImageField name="cover_media_id" label="Couverture" defaultValue={t?.cover_media_id} folder="couvertures" tenantId={t?.id} />
      </div>
      <div className="form-row">
        <Field name="phone" label="Téléphone" type="tel" placeholder="+237 6XX XX XX XX" defaultValue={t?.phone} />
        <Field name="whatsapp" label="WhatsApp" type="tel" placeholder="+237 6XX XX XX XX" defaultValue={t?.whatsapp} />
      </div>
      <div className="form-row">
        <Field name="email" label="E-mail" type="email" defaultValue={t?.email} />
        <Field name="website" label="Site web" type="url" placeholder="https://" defaultValue={t?.website} />
      </div>
      <Field name="location_label" label="Emplacement dans le mall" defaultValue={t?.location_label} hint="Ex. : Rez-de-chaussée, cellule 12. N'est affiché que s'il est confirmé ci-dessous." />
      <Check name="location_verified" label="Emplacement confirmé (affiché sur le site et par l'assistant)" defaultChecked={!!t?.location_verified} />
      <Check name="featured" label="Marque à la une (page d'accueil)" defaultChecked={!!t?.featured} />
      <Check name="is_new" label="Nouvelle enseigne" defaultChecked={!!t?.is_new} />
      <Check name="catalogue_enabled" label="Module catalogue produits activé" defaultChecked={!!t?.catalogue_enabled} />
    </>
  );
}
