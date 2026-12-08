"use client";

import { useMemo, useState, useEffect, type ReactNode } from "react";
import { SearchIcon } from "../icons";

export type DirItem = { slug: string; search: string; category: string | null; promo: boolean; isNew: boolean; featured: boolean };
type Cat = { slug: string; name: string; count: number };

const norm = (s: string) =>
  s
    .toLowerCase()
    .normalize("NFD")
    .replace(/[̀-ͯ]/g, "");

/**
 * Instant client-side filtering on top of a server-rendered, crawlable list.
 * Filters are mirrored in the URL (?q=&categorie=&filtre=) so results are shareable.
 */
export function Directory({
  items,
  cards,
  categories,
  labels,
  initial,
}: {
  items: DirItem[];
  cards: Record<string, ReactNode>;
  categories: Cat[];
  labels: { search: string; placeholder: string; all: string; withPromo: string; isNew: string; featured: string; empty: string; reset: string; results: string[] };
  initial: { q: string; category: string; filter: string };
}) {
  const [q, setQ] = useState(initial.q);
  const [category, setCategory] = useState(initial.category);
  const [filter, setFilter] = useState(initial.filter);

  const visible = useMemo(() => {
    const nq = norm(q.trim());
    return items.filter(
      (i) =>
        (!nq || i.search.includes(nq)) &&
        (!category || i.category === category) &&
        (filter !== "promo" || i.promo) &&
        (filter !== "new" || i.isNew) &&
        (filter !== "featured" || i.featured),
    );
  }, [items, q, category, filter]);

  useEffect(() => {
    const p = new URLSearchParams();
    if (q) p.set("q", q);
    if (category) p.set("categorie", category);
    if (filter) p.set("filtre", filter);
    const s = p.toString();
    window.history.replaceState(null, "", `${window.location.pathname}${s ? "?" + s : ""}`);
  }, [q, category, filter]);

  const count = visible.length;
  const resultLabel = count === 0 ? labels.results[0] : count === 1 ? labels.results[1] : labels.results[2].replace("{n}", String(count));

  return (
    <>
      <div className="dir-tools">
        <form className="search" role="search" onSubmit={(e) => e.preventDefault()}>
          <label htmlFor="dir-q" className="sr-only">
            {labels.search}
          </label>
          <SearchIcon />
          <input id="dir-q" type="search" name="q" value={q} onChange={(e) => setQ(e.target.value)} placeholder={labels.placeholder} autoComplete="off" />
        </form>
        <div className="chips" role="group" aria-label={labels.all}>
          <button type="button" className="chip" aria-pressed={!category} onClick={() => setCategory("")}>
            {labels.all}
          </button>
          {categories.map((c) => (
            <button key={c.slug} type="button" className="chip" aria-pressed={category === c.slug} onClick={() => setCategory(category === c.slug ? "" : c.slug)}>
              {c.name} <span className="count">{c.count}</span>
            </button>
          ))}
        </div>
        <div className="chips" role="group">
          {(
            [
              ["promo", labels.withPromo],
              ["new", labels.isNew],
              ["featured", labels.featured],
            ] as const
          ).map(([k, l]) => (
            <button key={k} type="button" className="chip" aria-pressed={filter === k} onClick={() => setFilter(filter === k ? "" : k)}>
              {l}
            </button>
          ))}
        </div>
        <p className="muted small" role="status" aria-live="polite">
          {resultLabel}
        </p>
      </div>
      {count ? (
        <div className="store-grid">{visible.map((i) => <div key={i.slug}>{cards[i.slug]}</div>)}</div>
      ) : (
        <div className="empty">
          <p>{labels.empty}</p>
          <button
            type="button"
            className="btn btn-ghost btn-sm"
            onClick={() => {
              setQ("");
              setCategory("");
              setFilter("");
            }}
          >
            {labels.reset}
          </button>
        </div>
      )}
    </>
  );
}
