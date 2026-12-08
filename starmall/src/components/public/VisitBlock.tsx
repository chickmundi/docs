import Link from "next/link";
import { href, formatPhone, type Dict, type Locale } from "@/lib/i18n";
import type { MallSettings } from "@/lib/services/settings";

export function VisitBlock({ locale, d, s, compact }: { locale: Locale; d: Dict; s: MallSettings; compact?: boolean }) {
  const fr = locale === "fr";
  const mapsUrl = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(s.map_query)}`;
  const embed = `https://www.google.com/maps?q=${encodeURIComponent(s.map_query)}&output=embed`;
  return (
    <div className="visit">
      <dl>
        <div>
          <dt>{d.visit.address}</dt>
          <dd>
            {s.name}
            <br />
            {s.address}, {s.city}
            <br />
            {s.country === "Cameroun" && !fr ? "Cameroon" : s.country}
          </dd>
        </div>
        <div>
          <dt>{d.visit.phone}</dt>
          <dd>
            <a href={`tel:${s.phone}`} className="link">
              {formatPhone(s.phone)}
            </a>
          </dd>
        </div>
        <div>
          <dt>{d.visit.hours}</dt>
          <dd>
            {s.hours_confirmed && s.hours.length ? (
              <table className="hours-table">
                <tbody>
                  {s.hours.map((h, i) => (
                    <tr key={i}>
                      <td>{fr ? h.days_fr : h.days_en}</td>
                      <td>{h.closed ? (fr ? "Fermé" : "Closed") : `${h.open} – ${h.close}`}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            ) : (
              <span className="muted" style={{ fontSize: "var(--t-md)" }}>
                {fr ? s.hours_note_fr : s.hours_note_en}
              </span>
            )}
          </dd>
        </div>
        {!compact && (
          <div>
            <dt>{d.visit.directions}</dt>
            <dd style={{ fontSize: "var(--t-md)" }}>{fr ? s.directions_fr : s.directions_en}</dd>
          </div>
        )}
        <div style={{ display: "flex", flexWrap: "wrap", gap: "0.6rem" }}>
          <a className="btn btn-primary" href={mapsUrl} target="_blank" rel="noopener noreferrer">
            {d.visit.openMap}
          </a>
          <a className="btn btn-ghost" href={`https://wa.me/${s.whatsapp.replace(/\D/g, "")}`} target="_blank" rel="noopener noreferrer">
            WhatsApp
          </a>
          {compact && (
            <Link className="btn btn-ghost" href={href(locale, "visite")}>
              {d.common.learnMore}
            </Link>
          )}
        </div>
      </dl>
      <iframe className="map-frame" src={embed} title={fr ? "Carte : STAR MALL, Nouvelle Route Bastos" : "Map: STAR MALL, Nouvelle Route Bastos"} loading="lazy" referrerPolicy="no-referrer-when-downgrade" />
    </div>
  );
}
