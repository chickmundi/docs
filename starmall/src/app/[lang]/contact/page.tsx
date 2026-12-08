import type { Metadata } from "next";
import { href, formatPhone, waLink, type Locale } from "@/lib/i18n";
import { pageLocale, metaLocale, dict, type LangParams } from "@/lib/page";
import { pageMeta } from "@/lib/seo";
import { getSettings } from "@/lib/services/settings";
import { EnquiryForm } from "@/components/public/Forms";
import { PhoneIcon, WhatsappIcon, PinIcon } from "@/components/icons";
import { PageHead } from "@/components/public/PageHead";

export async function generateMetadata({ params }: LangParams): Promise<Metadata> {
  const locale = await metaLocale(params);
  const d = dict(locale);
  return pageMeta({ locale, section: "contact", title: `${d.contact.title} — STAR MALL Yaoundé`, description: d.contact.lead });
}

export default async function ContactPage({ params }: LangParams) {
  const locale: Locale = await pageLocale(params);
  const d = dict(locale);
  const s = getSettings();
  return (
    <>
      <PageHead
        crumbs={[
          { name: d.common.home, url: href(locale) },
          { name: d.contact.title, url: href(locale, "contact") },
        ]}
        title={d.contact.title}
        lead={d.contact.lead}
      />
      <section className="section-tight">
        <div className="wrap profile-body">
          <div>
            <EnquiryForm locale={locale} d={d.contact} />
          </div>
          <aside className="profile-aside">
            <h2>{d.visit.phone}</h2>
            <p>
              <a className="link" href={`tel:${s.phone}`}>
                <PhoneIcon /> {formatPhone(s.phone)}
              </a>
            </p>
            <p>
              <a className="link" href={waLink(s.whatsapp)} target="_blank" rel="noopener noreferrer">
                <WhatsappIcon /> WhatsApp
              </a>
            </p>
            {s.email && (
              <p>
                <a className="link" href={`mailto:${s.email}`}>
                  {s.email}
                </a>
              </p>
            )}
            <h2>{d.visit.address}</h2>
            <p>
              <PinIcon /> {s.name}, {s.address}, {s.city}
            </p>
          </aside>
        </div>
      </section>
    </>
  );
}
