import Link from "next/link";
import { breadcrumbJsonLd, JsonLdScript } from "@/lib/seo";
import type { ReactNode } from "react";

export type Crumb = { name: string; url: string };

/** Page title block with visible breadcrumbs and matching BreadcrumbList JSON-LD. */
export function PageHead({ crumbs, title, lead, children }: { crumbs: Crumb[]; title: string; lead?: string; children?: ReactNode }) {
  return (
    <header className="page-head">
      <div className="wrap">
        <script type="application/ld+json" dangerouslySetInnerHTML={JsonLdScript(breadcrumbJsonLd(crumbs))} />
        <nav aria-label="Breadcrumb">
          <ol className="crumbs">
            {crumbs.map((c, i) => (
              <li key={c.url}>{i < crumbs.length - 1 ? <Link href={c.url}>{c.name}</Link> : <span aria-current="page">{c.name}</span>}</li>
            ))}
          </ol>
        </nav>
        <h1>{title}</h1>
        {lead ? <p className="lead">{lead}</p> : null}
        {children}
      </div>
    </header>
  );
}
