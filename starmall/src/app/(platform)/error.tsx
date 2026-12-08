"use client";

export default function PlatformError({ reset }: { error: Error; reset: () => void }) {
  return (
    <main className="auth">
      <div className="auth-card">
        <h1>Une erreur est survenue</h1>
        <p className="muted">L&apos;action n&apos;a pas pu aboutir. Réessayez ; si le problème persiste, contactez l&apos;administration de STAR MALL.</p>
        <button type="button" className="btn btn-primary" onClick={reset}>
          Réessayer
        </button>
      </div>
    </main>
  );
}
