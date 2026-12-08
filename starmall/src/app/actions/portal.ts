"use server";

/**
 * Retailer portal actions. None of them accept a tenant id: every service derives
 * the tenant from the signed-in user's session and refuses rows of other tenants.
 */
import { revalidatePath } from "next/cache";
import { redirect } from "next/navigation";
import { currentActor, readForm } from "@/lib/platform";
import { toState, type ActionState } from "@/lib/action-result";
import { updateOwnProfile, addGalleryImage, removeGalleryImage, createAnnouncement, deleteAnnouncement } from "@/lib/services/tenants";
import { createOwnPromotion, updateOwnPromotion, withdrawOwnPromotion } from "@/lib/services/promotions";
import { saveOwnProduct, deleteOwnProduct } from "@/lib/services/products";
import { proposeEvent } from "@/lib/services/events";
import { updateEnquiry } from "@/lib/services/enquiries";
import { markAllRead } from "@/lib/services/notifications";
import { inviteUser, setUserStatus } from "@/lib/services/users";

const P = "/portail-commercant";

export async function saveProfileAction(_: ActionState, fd: FormData): Promise<ActionState> {
  try {
    const r = updateOwnProfile(await currentActor(), readForm(fd));
    revalidatePath(P, "layout");
    return {
      ok: true,
      message: r.pendingApproval.length
        ? "Profil enregistré. Le changement de nom ou de catégorie a été transmis à STAR MALL pour validation."
        : "Profil enregistré et publié.",
    };
  } catch (e) {
    return toState(e);
  }
}

export async function addGalleryAction(_: ActionState, fd: FormData): Promise<ActionState> {
  try {
    const id = String(fd.get("media_id") ?? "");
    if (!id) return { ok: false, message: "Choisissez d'abord une image." };
    addGalleryImage(await currentActor(), id);
    revalidatePath(`${P}/profil`);
    return { ok: true, message: "Image ajoutée à la galerie." };
  } catch (e) {
    return toState(e);
  }
}

export async function removeGalleryAction(_: ActionState, fd: FormData): Promise<ActionState> {
  try {
    removeGalleryImage(await currentActor(), String(fd.get("media_id")));
    revalidatePath(`${P}/profil`);
    return { ok: true };
  } catch (e) {
    return toState(e);
  }
}

const PROMO_DATES = ["starts_at", "ends_at"];

export async function savePromotionAction(id: string | null, _: ActionState, fd: FormData): Promise<ActionState> {
  let dest: string;
  try {
    const actor = await currentActor();
    const submit = fd.get("intent") === "submit";
    const data = readForm(fd, PROMO_DATES);
    if (id) updateOwnPromotion(actor, id, data, submit);
    else id = createOwnPromotion(actor, data, submit);
    revalidatePath(`${P}/promotions`);
    dest = `${P}/promotions/${id}?${submit ? "soumise" : "enregistree"}=1`;
  } catch (e) {
    return toState(e);
  }
  redirect(dest);
}

export async function withdrawPromotionAction(id: string, _: ActionState): Promise<ActionState> {
  try {
    withdrawOwnPromotion(await currentActor(), id);
    revalidatePath(`${P}/promotions`);
    return { ok: true, message: "Promotion retirée." };
  } catch (e) {
    return toState(e);
  }
}

export async function saveProductAction(id: string | null, _: ActionState, fd: FormData): Promise<ActionState> {
  try {
    saveOwnProduct(await currentActor(), readForm(fd), id ?? undefined);
  } catch (e) {
    return toState(e);
  }
  revalidatePath(`${P}/produits`);
  redirect(`${P}/produits?ok=1`);
}

export async function deleteProductAction(id: string, _: ActionState): Promise<ActionState> {
  try {
    deleteOwnProduct(await currentActor(), id);
  } catch (e) {
    return toState(e);
  }
  revalidatePath(`${P}/produits`);
  redirect(`${P}/produits`);
}

export async function proposeEventAction(id: string | null, _: ActionState, fd: FormData): Promise<ActionState> {
  try {
    proposeEvent(await currentActor(), readForm(fd, PROMO_DATES), id ?? undefined);
  } catch (e) {
    return toState(e);
  }
  revalidatePath(`${P}/evenements`);
  redirect(`${P}/evenements?soumis=1`);
}

export async function createAnnouncementAction(_: ActionState, fd: FormData): Promise<ActionState> {
  try {
    createAnnouncement(await currentActor(), readForm(fd, ["expires_at"]));
    revalidatePath(`${P}/annonces`);
    return { ok: true, message: "Annonce publiée sur votre fiche." };
  } catch (e) {
    return toState(e);
  }
}

export async function deleteAnnouncementAction(id: string, _: ActionState): Promise<ActionState> {
  try {
    deleteAnnouncement(await currentActor(), id);
    revalidatePath(`${P}/annonces`);
    return { ok: true };
  } catch (e) {
    return toState(e);
  }
}

export async function updateEnquiryAction(id: string, _: ActionState, fd: FormData): Promise<ActionState> {
  try {
    updateEnquiry(await currentActor(), id, readForm(fd));
    revalidatePath(`${P}/demandes`);
    revalidatePath("/admin/demandes");
    return { ok: true, message: "Enregistré." };
  } catch (e) {
    return toState(e);
  }
}

export async function markReadAction(): Promise<void> {
  markAllRead(await currentActor());
  revalidatePath(P, "layout");
  revalidatePath("/admin", "layout");
}

export async function inviteTeamAction(_: ActionState, fd: FormData): Promise<ActionState> {
  try {
    const r = inviteUser(await currentActor(), { ...readForm(fd), role: "retailer_staff" });
    revalidatePath(`${P}/equipe`);
    return { ok: true, message: `Invitation créée. Lien à transmettre (valable 7 jours) : ${r.inviteUrl}` };
  } catch (e) {
    return toState(e);
  }
}

export async function setTeamStatusAction(id: string, status: "active" | "suspended", _: ActionState): Promise<ActionState> {
  try {
    setUserStatus(await currentActor(), id, status);
    revalidatePath(`${P}/equipe`);
    return { ok: true };
  } catch (e) {
    return toState(e);
  }
}
