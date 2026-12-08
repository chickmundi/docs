import type { Metadata } from "next";
import { href, type Locale } from "@/lib/i18n";
import { pageLocale, dict, type LangParams } from "@/lib/page";
import { unsubscribeAction } from "@/app/actions/public";
import { PageHead } from "@/components/public/PageHead";

export const metadata: Metadata = { robots: { index: false } };

/** Two-step unsubscribe (GET shows a button, POST unsubscribes) so link scanners can't unsubscribe people. */
export default async function UnsubscribePage({ params, searchParams }: LangParams & { searchParams: Promise<Record<string, string | undefined>> }) {
  const locale: Locale = await pageLocale(params);
  const d = dict(locale);
  const sp = await searchParams;
  return (
    <>
      <PageHead
        crumbs={[
          { name: d.common.home, url: href(locale) },
          { name: d.newsletter.unsubTitle, url: href(locale, "newsletter", "desabonnement") },
        ]}
        title={d.newsletter.unsubTitle}
      />
      <section className="section-tight">
        <div className="wrap" style={{ maxWidth: "60ch", marginInline: "auto 0" }}>
          {sp.statut === "ok" ? (
            <p role="status">{d.newsletter.unsubDone}</p>
          ) : sp.statut === "invalide" || !sp.token ? (
            <p role="alert">{d.newsletter.unsubFail}</p>
          ) : (
            <form action={unsubscribeAction}>
              <input type="hidden" name="token" value={sp.token} />
              <input type="hidden" name="lang" value={locale} />
              <button className="btn btn-primary" type="submit">
                {d.newsletter.unsubConfirm}
              </button>
            </form>
          )}
        </div>
      </section>
    </>
  );
}
