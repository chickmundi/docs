import Link from "next/link";

export default function PlatformNotFound() {
  return (
    <main className="auth">
      <div className="auth-card">
        <h1>Page introuvable</h1>
        <p className="muted">Cet élément n&apos;existe pas ou vous n&apos;y avez pas accès.</p>
        <Link className="btn btn-primary" href="/connexion">
          Retour à mon espace
        </Link>
      </div>
    </main>
  );
}
