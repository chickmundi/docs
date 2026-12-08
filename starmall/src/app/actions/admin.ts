"use server";

/**
 * Mall administration actions. Each one re-reads the session; the services enforce
 * the role permissions (see src/lib/rbac.ts) so a hidden button is never the only guard.
 */
import { revalidatePath } from "next/cache";
import { redirect } from "next/navigation";
import { z } from "zod";
import { currentActor, readForm } from "@/lib/platform";
import { toState, type ActionState } from "@/lib/action-result";
import { parse, optionalText, optionalUrl, optionalEmail, optionalCmPhone, requiredText, checkbox } from "@/lib/validation";
import { ValidationError } from "@/lib/errors";
import { saveTenantAdmin, setTenantStatus, deleteTenant, setFeaturedTenants, reviewChangeRequest } from "@/lib/services/tenants";
import { saveCategory, deleteCategory } from "@/lib/services/categories";
import { createMallPromotion, updatePromotionAdmin, reviewPromotion, setPromotionPlacement, archivePromotion, type ReviewDecision } from "@/lib/services/promotions";
import { saveEventAdmin, reviewEvent, archiveEvent } from "@/lib/services/events";
import { setProductPublished } from "@/lib/services/products";
import { getSettings, updateSettings, type MallSettings } from "@/lib/services/settings";
import { addSocialPost, removeSocialPost } from "@/lib/services/social";
import { inviteUser, setUserStatus, resetAccess, changeRole } from "@/lib/services/users";
import { updateMediaMeta, deleteMedia } from "@/lib/services/media";
import { markAllRead } from "@/lib/services/notifications";
import type { Role } from "@/lib/rbac";

const A = "/admin";
const DATES = ["starts_at", "ends_at"];
const ok = (message?: string): ActionState => ({ ok: true, message });

// ---------- Tenants ----------
export async function saveTenantAction(id: string | null, _: ActionState, fd: FormData): Promise<ActionState> {
  let newId: string;
  try {
    newId = saveTenantAdmin(await currentActor(), readForm(fd), id ?? undefined);
  } catch (e) {
    return toState(e);
  }
  revalidatePath("/", "layout");
  if (!id) redirect(`${A}/enseignes/${newId}?cree=1`);
  return ok("Enseigne enregistrée.");
}

export async function tenantStatusAction(id: string, status: "active" | "inactive", _: ActionState): Promise<ActionState> {
  try {
    setTenantStatus(await currentActor(), id, status);
    revalidatePath("/", "layout");
    return ok(status === "active" ? "Enseigne réactivée : elle est de nouveau visible." : "Enseigne désactivée : elle n'apparaît plus sur le site.");
  } catch (e) {
    return toState(e);
  }
}

export async function deleteTenantAction(id: string, _: ActionState, fd: FormData): Promise<ActionState> {
  try {
    if (String(fd.get("confirm") ?? "").trim().toUpperCase() !== "SUPPRIMER") throw new ValidationError("Tapez SUPPRIMER pour confirmer.", { confirm: "Confirmation requise" });
    deleteTenant(await currentActor(), id);
  } catch (e) {
    return toState(e);
  }
  revalidatePath("/", "layout");
  redirect(`${A}/enseignes?supprimee=1`);
}

export async function reviewChangeAction(id: string, approve: boolean, _: ActionState, fd: FormData): Promise<ActionState> {
  try {
    reviewChangeRequest(await currentActor(), id, approve, String(fd.get("note") ?? ""));
    revalidatePath("/", "layout");
    return ok(approve ? "Modification appliquée." : "Modification refusée.");
  } catch (e) {
    return toState(e);
  }
}

export async function featuredBrandsAction(_: ActionState, fd: FormData): Promise<ActionState> {
  try {
    const chosen = fd.getAll("featured").map(String);
    const ordered = chosen.map((id) => ({ id, o: Number(fd.get(`order_${id}`) ?? 999) })).sort((a, b) => a.o - b.o).map((x) => x.id);
    setFeaturedTenants(await currentActor(), ordered);
    revalidatePath("/", "layout");
    return ok("Marques à la une mises à jour.");
  } catch (e) {
    return toState(e);
  }
}

// ---------- Categories ----------
export async function saveCategoryAction(id: string | null, _: ActionState, fd: FormData): Promise<ActionState> {
  try {
    saveCategory(await currentActor(), readForm(fd), id ?? undefined);
    revalidatePath("/", "layout");
    return ok("Catégorie enregistrée.");
  } catch (e) {
    return toState(e);
  }
}

export async function deleteCategoryAction(id: string, _: ActionState): Promise<ActionState> {
  try {
    deleteCategory(await currentActor(), id);
    revalidatePath("/", "layout");
    return ok("Catégorie supprimée.");
  } catch (e) {
    return toState(e);
  }
}

// ---------- Promotions ----------
export async function mallPromotionAction(id: string | null, _: ActionState, fd: FormData): Promise<ActionState> {
  let dest: string;
  try {
    const actor = await currentActor();
    const data = readForm(fd, DATES);
    if (id) updatePromotionAdmin(actor, id, data);
    else id = createMallPromotion(actor, data);
    dest = `${A}/promotions/${id}?ok=1`;
  } catch (e) {
    return toState(e);
  }
  revalidatePath("/", "layout");
  redirect(dest);
}

export async function reviewPromotionAction(id: string, _: ActionState, fd: FormData): Promise<ActionState> {
  try {
    const decision = String(fd.get("decision")) as ReviewDecision;
    if (!["approve", "reject", "changes"].includes(decision)) throw new ValidationError("Décision inconnue.");
    reviewPromotion(await currentActor(), id, decision, String(fd.get("note") ?? ""));
    revalidatePath("/", "layout");
    return ok(decision === "approve" ? "Promotion approuvée et publiée aux dates prévues." : "Décision envoyée au commerçant.");
  } catch (e) {
    return toState(e);
  }
}

export async function placementAction(id: string, _: ActionState, fd: FormData): Promise<ActionState> {
  try {
    setPromotionPlacement(await currentActor(), id, {
      featured: fd.get("featured") === "on",
      placements: fd.getAll("placements").map(String),
      placement_order: String(fd.get("placement_order") ?? "0"),
    });
    revalidatePath("/", "layout");
    return ok("Emplacements mis à jour.");
  } catch (e) {
    return toState(e);
  }
}

export async function archivePromotionAction(id: string, _: ActionState): Promise<ActionState> {
  try {
    archivePromotion(await currentActor(), id);
    revalidatePath("/", "layout");
    return ok("Promotion archivée.");
  } catch (e) {
    return toState(e);
  }
}

// ---------- Events ----------
export async function saveEventAction(id: string | null, _: ActionState, fd: FormData): Promise<ActionState> {
  let dest: string;
  try {
    const newId = saveEventAdmin(await currentActor(), readForm(fd, DATES), {
      id: id ?? undefined,
      publish: fd.get("intent") !== "draft",
      tenantId: (fd.get("tenant_id") as string) || null,
    });
    dest = `${A}/evenements/${newId}?ok=1`;
  } catch (e) {
    return toState(e);
  }
  revalidatePath("/", "layout");
  redirect(dest);
}

export async function reviewEventAction(id: string, _: ActionState, fd: FormData): Promise<ActionState> {
  try {
    const decision = String(fd.get("decision")) as ReviewDecision;
    reviewEvent(await currentActor(), id, decision, String(fd.get("note") ?? ""));
    revalidatePath("/", "layout");
    return ok("Décision enregistrée.");
  } catch (e) {
    return toState(e);
  }
}

export async function archiveEventAction(id: string, _: ActionState): Promise<ActionState> {
  try {
    archiveEvent(await currentActor(), id);
    revalidatePath("/", "layout");
    return ok("Événement archivé.");
  } catch (e) {
    return toState(e);
  }
}

// ---------- Products ----------
export async function productPublishAction(id: string, published: boolean, _: ActionState): Promise<ActionState> {
  try {
    setProductPublished(await currentActor(), id, published);
    revalidatePath("/", "layout");
    return ok(published ? "Produit republié." : "Produit masqué.");
  } catch (e) {
    return toState(e);
  }
}

// ---------- Content & settings ----------
const lines = (v: FormDataEntryValue | null) =>
  String(v ?? "")
    .split("\n")
    .map((l) => l.trim())
    .filter(Boolean);

const contactSchema = z.object({
  name: requiredText(80),
  address: requiredText(200),
  city: requiredText(80),
  country: requiredText(80),
  phone: optionalCmPhone,
  whatsapp: optionalCmPhone,
  email: optionalEmail,
  map_query: requiredText(200),
  instagram: optionalUrl,
  facebook: optionalUrl,
  tiktok: optionalUrl,
  linkedin: optionalUrl,
  youtube: optionalUrl,
});

export async function saveSettingsAction(section: string, _: ActionState, fd: FormData): Promise<ActionState> {
  try {
    const actor = await currentActor();
    const s = getSettings();
    const f = readForm(fd);
    const patch: Partial<MallSettings> = {};
    if (section === "contact") {
      const d = parse(contactSchema, f);
      Object.assign(patch, {
        name: d.name,
        address: d.address,
        city: d.city,
        country: d.country,
        phone: d.phone ?? s.phone,
        whatsapp: d.whatsapp ?? s.whatsapp,
        email: d.email ?? "",
        map_query: d.map_query,
      });
      patch.socials = Object.fromEntries(Object.entries({ instagram: d.instagram, facebook: d.facebook, tiktok: d.tiktok, linkedin: d.linkedin, youtube: d.youtube }).filter(([, v]) => v)) as MallSettings["socials"];
    } else if (section === "hours") {
      const hours = lines(fd.get("hours")).map((l, i) => {
        const [days_fr, days_en, open, close] = l.split("|").map((x) => x.trim());
        const closed = /ferm|closed/i.test(open ?? "");
        if (!days_fr || (!closed && !/^\d{1,2}:\d{2}$/.test(open ?? "")) || (!closed && !/^\d{1,2}:\d{2}$/.test(close ?? "")))
          throw new ValidationError(`Ligne ${i + 1} : format attendu « Jours FR | Jours EN | 09:00 | 21:00 » ou « … | fermé ».`, { hours: "Format" });
        return { days_fr, days_en: days_en || days_fr, open: closed ? "" : open, close: closed ? "" : close, closed };
      });
      patch.hours = hours;
      patch.hours_confirmed = fd.get("hours_confirmed") === "on" && hours.length > 0;
      patch.hours_note_fr = f.hours_note_fr ?? "";
      patch.hours_note_en = f.hours_note_en ?? "";
      patch.directions_fr = f.directions_fr ?? "";
      patch.directions_en = f.directions_en ?? "";
      patch.services = lines(fd.get("services")).map((l) => {
        const [fr, en] = l.split("|").map((x) => x.trim());
        return { fr, en: en || fr };
      });
    } else if (section === "hero") {
      patch.hero = {
        ...s.hero,
        eyebrow_fr: f.eyebrow_fr ?? "",
        eyebrow_en: f.eyebrow_en ?? "",
        title_fr: (f.title_fr ?? "").slice(0, 120) || s.hero.title_fr,
        title_en: (f.title_en ?? "").slice(0, 120) || s.hero.title_en,
        subtitle_fr: f.subtitle_fr ?? "",
        subtitle_en: f.subtitle_en ?? "",
        cta_primary_fr: f.cta_primary_fr || s.hero.cta_primary_fr,
        cta_primary_en: f.cta_primary_en || s.hero.cta_primary_en,
        cta_secondary_fr: f.cta_secondary_fr || s.hero.cta_secondary_fr,
        cta_secondary_en: f.cta_secondary_en || s.hero.cta_secondary_en,
        media_id: f.media_id || null,
        video_url: parse(optionalUrl, f.video_url) ?? null,
      };
    } else if (section === "about") {
      patch.about = { title_fr: f.title_fr ?? "", title_en: f.title_en ?? "", body_fr: f.body_fr ?? "", body_en: f.body_en ?? "", media_id: f.media_id || null };
      patch.experiences = s.experiences.map((x) => ({
        ...x,
        title_fr: f[`${x.key}_title_fr`] || x.title_fr,
        title_en: f[`${x.key}_title_en`] || x.title_en,
        body_fr: f[`${x.key}_body_fr`] ?? x.body_fr,
        body_en: f[`${x.key}_body_en`] ?? x.body_en,
        media_id: f[`${x.key}_media_id`] || null,
      }));
    } else if (section === "seo") {
      patch.seo = { description_fr: (f.description_fr ?? "").slice(0, 300), description_en: (f.description_en ?? "").slice(0, 300) };
    } else if (section === "legal") {
      patch.legal = { privacy_fr: f.privacy_fr ?? "", privacy_en: f.privacy_en ?? "", terms_fr: f.terms_fr ?? "", terms_en: f.terms_en ?? "" };
    } else if (section === "features") {
      const d = parse(z.object({ catalogue_default: checkbox, retailer_can_schedule: checkbox, assistant_enabled: checkbox }), f);
      patch.features = { catalogue_default: !!d.catalogue_default, retailer_can_schedule: !!d.retailer_can_schedule, assistant_enabled: !!d.assistant_enabled };
    } else throw new ValidationError("Section inconnue.");
    updateSettings(actor, patch);
    revalidatePath("/", "layout");
    return ok("Enregistré et publié.");
  } catch (e) {
    return toState(e);
  }
}

export async function addSocialAction(_: ActionState, fd: FormData): Promise<ActionState> {
  try {
    addSocialPost(await currentActor(), readForm(fd));
    revalidatePath("/", "layout");
    return ok("Publication ajoutée à la galerie sociale.");
  } catch (e) {
    return toState(e);
  }
}

export async function removeSocialAction(id: string, _: ActionState): Promise<ActionState> {
  try {
    removeSocialPost(await currentActor(), id);
    revalidatePath("/", "layout");
    return ok();
  } catch (e) {
    return toState(e);
  }
}

// ---------- Users ----------
export async function inviteUserAction(_: ActionState, fd: FormData): Promise<ActionState> {
  try {
    const r = inviteUser(await currentActor(), readForm(fd));
    revalidatePath(A, "layout");
    return ok(`Invitation créée (valable 7 jours). Lien à transmettre si aucun service e-mail n'est configuré : ${r.inviteUrl}`);
  } catch (e) {
    return toState(e);
  }
}

export async function userStatusAction(id: string, status: "active" | "suspended", _: ActionState): Promise<ActionState> {
  try {
    setUserStatus(await currentActor(), id, status);
    revalidatePath(A, "layout");
    return ok(status === "suspended" ? "Compte suspendu, sessions fermées." : "Compte réactivé.");
  } catch (e) {
    return toState(e);
  }
}

export async function resetAccessAction(id: string, _: ActionState): Promise<ActionState> {
  try {
    const url = resetAccess(await currentActor(), id);
    revalidatePath(A, "layout");
    return ok(`Accès réinitialisé. Nouveau lien : ${url}`);
  } catch (e) {
    return toState(e);
  }
}

export async function changeRoleAction(id: string, _: ActionState, fd: FormData): Promise<ActionState> {
  try {
    changeRole(await currentActor(), id, String(fd.get("role")) as Role);
    revalidatePath(A, "layout");
    return ok("Rôle modifié.");
  } catch (e) {
    return toState(e);
  }
}

// ---------- Media ----------
export async function mediaMetaAction(id: string, _: ActionState, fd: FormData): Promise<ActionState> {
  try {
    const f = readForm(fd);
    updateMediaMeta(await currentActor(), id, { alt_fr: parse(optionalText(200), f.alt_fr), alt_en: parse(optionalText(200), f.alt_en), folder: parse(optionalText(60), f.folder) });
    revalidatePath(`${A}/medias`);
    return ok("Enregistré.");
  } catch (e) {
    return toState(e);
  }
}

export async function deleteMediaAction(id: string, _: ActionState): Promise<ActionState> {
  try {
    deleteMedia(await currentActor(), id);
    revalidatePath(`${A}/medias`);
    return ok("Image supprimée.");
  } catch (e) {
    return toState(e);
  }
}

export async function adminMarkReadAction(): Promise<void> {
  markAllRead(await currentActor());
  revalidatePath(A, "layout");
}
