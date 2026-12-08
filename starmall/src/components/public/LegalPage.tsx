import { href, type Locale, type Dict } from "@/lib/i18n";
import { PageHead } from "./PageHead";

/** Renders admin-managed legal text; shows a clearly-labelled provisional version until the mall publishes its own. */
export function LegalPage({ locale, d, section, title, body, fallback }: { locale: Locale; d: Dict; section: string; title: string; body: string; fallback: string[] }) {
  const paragraphs = body.trim() ? body.split(/\n{2,}/) : fallback;
  return (
    <>
      <PageHead
        crumbs={[
          { name: d.common.home, url: href(locale) },
          { name: title, url: href(locale, section) },
        ]}
        title={title}
      />
      <section className="section-tight">
        <div className="wrap">
          {!body.trim() && <p className="note" style={{ marginBottom: "2rem", maxWidth: "70ch" }}>{d.legal.draft}</p>}
          <div className="prose" style={{ maxWidth: "70ch" }}>
            {paragraphs.map((p, i) => (p.startsWith("## ") ? <h2 key={i} className="h3">{p.slice(3)}</h2> : <p key={i}>{p}</p>))}
          </div>
        </div>
      </section>
    </>
  );
}
