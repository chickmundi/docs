"use server";

import { redirect } from "next/navigation";
import { login, logout } from "@/lib/auth";
import { acceptInvite } from "@/lib/services/users";
import { isStaff } from "@/lib/rbac";
import { toState, type ActionState } from "@/lib/action-result";
import { createSession } from "@/lib/auth";

const safeNext = (n: unknown) => (typeof n === "string" && /^\/(admin|portail-commercant)(\/|$)/.test(n) ? n : null);

export async function loginAction(_: ActionState, fd: FormData): Promise<ActionState> {
  const email = String(fd.get("email") ?? "");
  const password = String(fd.get("password") ?? "");
  if (!email || !password) return { ok: false, message: "Saisissez votre e-mail et votre mot de passe." };
  const r = await login(email, password);
  if (!r.ok) return { ok: false, message: r.error };
  const home = isStaff(r.actor) ? "/admin" : "/portail-commercant";
  const next = safeNext(fd.get("next"));
  redirect(next && next.startsWith(home) ? next : home);
}

export async function logoutAction(): Promise<void> {
  await logout();
  redirect("/connexion");
}

export async function acceptInviteAction(token: string, _: ActionState, fd: FormData): Promise<ActionState> {
  let dest = "/portail-commercant";
  try {
    if (fd.get("password") !== fd.get("password2")) return { ok: false, message: "Les mots de passe ne correspondent pas.", fields: { password2: "Différent" } };
    const u = acceptInvite(token, String(fd.get("password") ?? ""));
    await createSession(u.id);
    dest = isStaff({ userId: u.id, role: u.role, tenantId: u.tenant_id, name: u.name, email: u.email }) ? "/admin" : "/portail-commercant";
  } catch (e) {
    return toState(e);
  }
  redirect(dest);
}
