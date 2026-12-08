import Link from "next/link";
import { redirect } from "next/navigation";
import { getActor } from "@/lib/auth";
import { isStaff } from "@/lib/rbac";
import { StarMark } from "@/components/icons";
import { LoginForm } from "@/components/platform/LoginForm";

export const metadata = { title: "Connexion" };

export default async function LoginPage({ searchParams }: { searchParams: Promise<{ next?: string }> }) {
  const a = await getActor();
  if (a) redirect(isStaff(a) ? "/admin" : "/portail-commercant");
  const { next } = await searchParams;
  return (
    <main className="auth">
      <div className="auth-card">
        <Link href="/fr" className="brand">
          <StarMark width={22} style={{ color: "var(--amber)" }} /> STAR MALL
        </Link>
        <h1>Espace commerçants &amp; administration</h1>
        <p className="muted">Connectez-vous pour gérer votre enseigne, vos promotions et vos demandes.</p>
        <LoginForm next={next} />
        <p className="muted small">
          Pas encore de compte ? L&apos;accès est créé par la direction de STAR MALL : vous recevez un lien d&apos;invitation par e-mail. Mot de passe oublié : contactez l&apos;administration du mall, qui vous enverra un nouveau lien.
        </p>
      </div>
    </main>
  );
}
