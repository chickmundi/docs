import Link from "next/link";
import { findInvite } from "@/lib/services/users";
import { ROLE_LABELS } from "@/lib/rbac";
import { get } from "@/lib/db";
import { StarMark } from "@/components/icons";
import { InviteForm } from "@/components/platform/InviteForm";

export const metadata = { title: "Activer mon compte" };

export default async function InvitePage({ params }: { params: Promise<{ token: string }> }) {
  const { token } = await params;
  const u = findInvite(token);
  const tenant = u?.tenant_id ? get<{ name: string }>("SELECT name FROM tenants WHERE id = ?", [u.tenant_id]) : undefined;
  return (
    <main className="auth">
      <div className="auth-card">
        <Link href="/fr" className="brand">
          <StarMark width={22} style={{ color: "var(--amber)" }} /> STAR MALL
        </Link>
        {u ? (
          <>
            <h1>Bienvenue, {u.name}</h1>
            <p className="muted">
              Compte <strong>{ROLE_LABELS[u.role]}</strong>
              {tenant ? <> pour {tenant.name}</> : null} — {u.email}
            </p>
            <InviteForm token={token} />
          </>
        ) : (
          <>
            <h1>Lien invalide ou expiré</h1>
            <p className="muted">Demandez un nouveau lien d&apos;invitation à l&apos;administration de STAR MALL (ou au responsable de votre enseigne).</p>
            <Link className="btn btn-primary" href="/connexion">
              Aller à la connexion
            </Link>
          </>
        )}
      </div>
    </main>
  );
}
