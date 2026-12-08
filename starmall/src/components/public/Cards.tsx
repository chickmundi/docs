import Link from "next/link";
import { Picture } from "../Picture";
import { StarMark } from "../icons";
import { TrackImpression } from "./Interactive";
import { href, loc, formatDate, type Dict, type Locale } from "@/lib/i18n";
import type { Tenant } from "@/lib/services/tenants";
import type { Promotion } from "@/lib/services/promotions";
import type { MallEvent } from "@/lib/services/events";

export function StoreCard({ t, locale, d }: { t: Tenant; locale: Locale; d: Dict }) {
  const cat = locale === "en" ? t.category_name_en : t.category_name_fr;
  return (
    <Link href={href(locale, "boutiques", t.slug)} className="store-card" data-testid="store-card">
      <div className="frame">
        <Picture mediaId={t.cover_media_id} alt="" seed={t.slug} className="cover" />
        {t.logo_media_id ? (
          // eslint-disable-next-line @next/next/no-img-element
          <img className="logo" src={`/media/${t.logo_media_id}`} alt={t.name} loading="lazy" />
        ) : (
          <span className="wordmark">{t.name}</span>
        )}
        <span className="badges">
          {(t.active_promotions ?? 0) > 0 && <span className="badge badge-amber">{d.stores.promo}</span>}
          {t.is_new ? <span className="badge">{d.stores.newBadge}</span> : null}
        </span>
      </div>
      <div>
        <h3>{t.name}</h3>
        <div className="meta">
          <span>{cat}</span>
          {t.location_verified && t.location_label ? <span>{t.location_label}</span> : null}
        </div>
      </div>
    </Link>
  );
}

export function daysLeft(iso: string) {
  return Math.floor((new Date(iso).getTime() - Date.now()) / 86400_000);
}

export function PromoCard({ p, locale, d, eager }: { p: Promotion; locale: Locale; d: Dict; eager?: boolean }) {
  const title = loc(p, "title", locale);
  return (
    <TrackImpression entityId={p.id} locale={locale}>
      <Link href={href(locale, "promotions", p.slug)} className="promo-card" data-testid="promo-card">
        <div className="frame">
          <Picture mediaId={p.image_media_id} alt={title} seed={p.slug} eager={eager} />
          <span className="badges">
            <span className="badge badge-amber">{d.promo.types[p.type] ?? p.type}</span>
          </span>
        </div>
        <div className="body">
          <span className="store">{p.tenant_name ?? d.promo.mall}</span>
          <h3>{title}</h3>
          <span className="dates">
            {d.promo.until} {formatDate(p.ends_at, locale, { day: "numeric", month: "long" })} — {d.promo.endsIn(daysLeft(p.ends_at))}
          </span>
        </div>
      </Link>
    </TrackImpression>
  );
}

export function EventRow({ e, locale, d }: { e: MallEvent; locale: Locale; d: Dict }) {
  const start = new Date(e.starts_at);
  const title = loc(e, "title", locale);
  return (
    <Link href={href(locale, "evenements", e.slug)} className="event-row">
      <time className="event-date" dateTime={e.starts_at}>
        <span className="d">{start.toLocaleDateString(locale === "fr" ? "fr-FR" : "en-GB", { day: "2-digit", timeZone: "Africa/Douala" })}</span>
        <span className="m">{formatDate(e.starts_at, locale, { month: "short", year: "numeric" })}</span>
      </time>
      <div>
        <span className="kind">
          {d.events.kinds[e.kind] ?? e.kind}
          {e.tenant_name ? `, ${e.tenant_name}` : ""}
        </span>
        <h3>{title}</h3>
      </div>
      <div className="thumb">
        <Picture mediaId={e.cover_media_id} alt="" seed={e.slug} />
      </div>
    </Link>
  );
}

export function BrandTile({ t, locale }: { t: Tenant; locale: Locale }) {
  return (
    <Link href={href(locale, "boutiques", t.slug)} className="brand-tile">
      <StarMark className="star-dot" />
      {t.logo_media_id ? (
        // eslint-disable-next-line @next/next/no-img-element
        <img className="logo" src={`/media/${t.logo_media_id}`} alt={t.name} loading="lazy" />
      ) : (
        <span className="wordmark">{t.name}</span>
      )}
      <span className="cat">{loc(t, "tagline", locale) || (locale === "en" ? t.category_name_en : t.category_name_fr)}</span>
    </Link>
  );
}
