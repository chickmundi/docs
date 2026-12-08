"use client";

export default function PublicError({ reset }: { error: Error; reset: () => void }) {
  return (
    <section className="page-head" style={{ minHeight: "50vh" }}>
      <div className="wrap">
        <h1>Une erreur est survenue</h1>
        <p className="lead">Veuillez réessayer. Something went wrong, please try again.</p>
        <button type="button" className="btn btn-primary" onClick={reset} style={{ marginTop: "1.5rem" }}>
          Réessayer / Retry
        </button>
      </div>
    </section>
  );
}
