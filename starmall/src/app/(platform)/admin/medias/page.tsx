import { requireStaff } from "@/lib/auth";
import { listMedia } from "@/lib/services/media";
import { mediaMetaAction, deleteMediaAction } from "@/app/actions/admin";
import { ActionForm, Field, Submit, ActionButton } from "@/components/platform/ui";
import { MediaUploader } from "@/components/platform/MediaUploader";
import { MainHead, fmt } from "@/components/platform/Shell";

export const metadata = { title: "Médiathèque" };

export default async function MediaLibrary({ searchParams }: { searchParams: Promise<{ dossier?: string }> }) {
  const actor = await requireStaff("media.manage");
  const { dossier } = await searchParams;
  const all = listMedia(actor);
  const folders = [...new Set(all.map((m) => m.folder).filter(Boolean))].sort();
  const list = dossier ? all.filter((m) => m.folder === dossier) : all;
  return (
    <>
      <MainHead title="Médiathèque" lead="Toutes les images du site. Les textes alternatifs améliorent l'accessibilité et le référencement." />
      <section className="panel">
        <MediaUploader />
      </section>
      <div className="chips tabs">
        <a className="chip" aria-pressed={!dossier} href="?">
          Tout ({all.length})
        </a>
        {folders.map((f) => (
          <a key={f} className="chip" aria-pressed={dossier === f} href={`?dossier=${encodeURIComponent(f)}`}>
            {f}
          </a>
        ))}
      </div>
      {list.length ? (
        <div style={{ display: "grid", gridTemplateColumns: "repeat(auto-fill, minmax(240px, 1fr))", gap: "1rem" }}>
          {list.map((m) => (
            <div className="panel" key={m.id} style={{ marginBottom: 0 }}>
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img src={`/media/${m.id}`} alt={m.alt_fr} style={{ width: "100%", aspectRatio: "4/3", objectFit: "cover", background: "var(--porcelain)" }} loading="lazy" />
              <p className="small muted" style={{ margin: "0.5rem 0" }}>
                {m.tenant_name ?? "STAR MALL"} · {Math.round(m.size / 1024)} Ko · {fmt(m.created_at)}
              </p>
              <ActionForm action={mediaMetaAction.bind(null, m.id)}>
                <Field name="alt_fr" label="Texte alternatif (FR)" defaultValue={m.alt_fr} />
                <Field name="alt_en" label="Texte alternatif (EN)" defaultValue={m.alt_en} />
                <Field name="folder" label="Dossier" defaultValue={m.folder} />
                <div className="actions-row">
                  <Submit variant="ghost">Enregistrer</Submit>
                  <span className="small muted">/media/{m.id.slice(0, 8)}…</span>
                </div>
              </ActionForm>
              <div style={{ marginTop: "0.5rem" }}>
                <ActionButton action={deleteMediaAction.bind(null, m.id)} label="Supprimer" variant="danger" confirm="Supprimer définitivement cette image ? Elle disparaîtra des pages qui l'utilisent." />
              </div>
            </div>
          ))}
        </div>
      ) : (
        <section className="panel">
          <p className="muted">Aucune image pour le moment.</p>
        </section>
      )}
    </>
  );
}
