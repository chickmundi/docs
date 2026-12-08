import type { Metadata } from "next";
import { href, type Locale } from "@/lib/i18n";
import { pageLocale, metaLocale, dict, type LangParams } from "@/lib/page";
import { pageMeta } from "@/lib/seo";
import { listPublicTenants } from "@/lib/services/tenants";
import { listCategories } from "@/lib/services/categories";
import { StoreCard } from "@/components/public/Cards";
import { Directory, type DirItem } from "@/components/public/Directory";
import { PageHead } from "@/components/public/PageHead";

export async function generateMetadata({ params }: LangParams): Promise<Metadata> {
  const locale = await metaLocale(params);
  const d = dict(locale);
  return pageMeta({ locale, section: "boutiques", title: `${d.stores.title} — STAR MALL Yaoundé`, description: d.stores.lead });
}

const norm = (s: string) =>
  s
    .toLowerCase()
    .normalize("NFD")
    .replace(/[̀-ͯ]/g, "");

export default async function StoresPage({ params, searchParams }: LangParams & { searchParams: Promise<Record<string, string | undefined>> }) {
  const locale: Locale = await pageLocale(params);
  const sp = await searchParams;
  const d = dict(locale);
  const tenants = listPublicTenants();
  const categories = listCategories({ activeOnly: true }).filter((c) => Number(c.store_count) > 0);

  const items: DirItem[] = tenants.map((t) => ({
    slug: t.slug,
    search: norm([t.name, t.tagline_fr, t.tagline_en, t.category_name_fr, t.category_name_en].filter(Boolean).join(" ")),
    category: t.category_slug,
    promo: (t.active_promotions ?? 0) > 0,
    isNew: !!t.is_new,
    featured: !!t.featured,
  }));
  const cards = Object.fromEntries(tenants.map((t) => [t.slug, <StoreCard key={t.id} t={t} locale={locale} d={d} />]));

  return (
    <>
      <PageHead
        crumbs={[
          { name: d.common.home, url: href(locale) },
          { name: d.nav.stores, url: href(locale, "boutiques") },
        ]}
        title={d.stores.title}
        lead={d.stores.lead}
      />
      <section className="section-tight" style={{ paddingBottom: "clamp(4rem, 8vw, 7rem)" }}>
        <div className="wrap">
          <Directory
            items={items}
            cards={cards}
            categories={categories.map((c) => ({ slug: c.slug, name: locale === "fr" ? c.name_fr : c.name_en, count: Number(c.store_count) }))}
            labels={{
              search: d.stores.search,
              placeholder: d.stores.searchPlaceholder,
              all: d.stores.all,
              withPromo: d.stores.withPromo,
              isNew: d.stores.new,
              featured: d.stores.featured,
              empty: d.stores.empty,
              reset: d.stores.reset,
              results: [d.stores.results(0), d.stores.results(1), d.stores.results(2).replace("2", "{n}")],
            }}
            initial={{ q: sp.q ?? "", category: sp.categorie ?? "", filter: sp.filtre ?? "" }}
          />
        </div>
      </section>
    </>
  );
}
