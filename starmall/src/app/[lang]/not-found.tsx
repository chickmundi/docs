import Link from "next/link";

export default function NotFound() {
  return (
    <section className="page-head" style={{ minHeight: "50vh" }}>
      <div className="wrap">
        <h1>Page introuvable</h1>
        <p className="lead">Cette page n'existe pas ou n'est plus disponible. This page could not be found.</p>
        <div className="hero-ctas" style={{ marginTop: "2rem" }}>
          <Link className="btn btn-primary" href="/fr">
            Accueil
          </Link>
          <Link className="btn btn-ghost" href="/en">
            Home (English)
          </Link>
        </div>
      </div>
    </section>
  );
}
