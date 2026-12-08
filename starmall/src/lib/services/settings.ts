import { all, run, nowIso } from "../db.ts";
import { assertCan, type Actor } from "../rbac.ts";
import { audit } from "./audit.ts";

export type HoursRow = { days_fr: string; days_en: string; open: string; close: string; closed?: boolean };
export type Service = { fr: string; en: string };

/** Everything the mall configures without code changes. */
export type MallSettings = {
  name: string;
  address: string;
  city: string;
  country: string;
  phone: string;
  whatsapp: string;
  email: string;
  map_query: string;
  latitude: number | null;
  longitude: number | null;
  hours: HoursRow[];
  hours_note_fr: string;
  hours_note_en: string;
  hours_confirmed: boolean;
  directions_fr: string;
  directions_en: string;
  services: Service[];
  socials: { instagram?: string; facebook?: string; tiktok?: string; linkedin?: string; youtube?: string };
  hero: {
    eyebrow_fr: string;
    eyebrow_en: string;
    title_fr: string;
    title_en: string;
    subtitle_fr: string;
    subtitle_en: string;
    cta_primary_fr: string;
    cta_primary_en: string;
    cta_secondary_fr: string;
    cta_secondary_en: string;
    media_id: string | null;
    video_url: string | null;
  };
  about: {
    title_fr: string;
    title_en: string;
    body_fr: string;
    body_en: string;
    media_id: string | null;
  };
  experiences: { key: string; title_fr: string; title_en: string; body_fr: string; body_en: string; media_id: string | null }[];
  seo: { description_fr: string; description_en: string };
  legal: { privacy_fr: string; privacy_en: string; terms_fr: string; terms_en: string };
  features: { catalogue_default: boolean; retailer_can_schedule: boolean; assistant_enabled: boolean };
};

export const DEFAULT_SETTINGS: MallSettings = {
  name: "STAR MALL",
  address: "Nouvelle Route Bastos",
  city: "Yaoundé",
  country: "Cameroun",
  phone: "+237650463636",
  whatsapp: "+237650463636",
  email: "",
  map_query: "STAR MALL, Nouvelle Route Bastos, Yaoundé, Cameroun",
  latitude: null,
  longitude: null,
  hours: [],
  hours_note_fr: "Horaires communiqués prochainement. Contactez-nous pour toute question.",
  hours_note_en: "Opening hours will be published soon. Please contact us with any question.",
  hours_confirmed: false,
  directions_fr:
    "STAR MALL se situe sur la Nouvelle Route Bastos à Yaoundé. Indiquez « STAR MALL, Nouvelle Route Bastos » à votre chauffeur ou ouvrez l'itinéraire dans votre application de cartes.",
  directions_en:
    "STAR MALL is located on Nouvelle Route Bastos in Yaoundé. Ask your driver for “STAR MALL, Nouvelle Route Bastos” or open directions in your maps app.",
  services: [],
  socials: {},
  hero: {
    eyebrow_fr: "Nouvelle Route Bastos · Yaoundé",
    eyebrow_en: "Nouvelle Route Bastos · Yaoundé",
    title_fr: "Bien plus qu'un lieu de shopping.",
    title_en: "More than a shopping destination.",
    subtitle_fr: "Découvrez STAR MALL, votre destination shopping, gastronomie et lifestyle à Yaoundé.",
    subtitle_en: "Discover a place where shopping, dining and lifestyle come together.",
    cta_primary_fr: "Découvrir le mall",
    cta_primary_en: "Discover the mall",
    cta_secondary_fr: "Explorer les boutiques",
    cta_secondary_en: "Explore the stores",
    media_id: null,
    video_url: null,
  },
  about: {
    title_fr: "Le shopping, la gastronomie et le lifestyle réunis au même endroit.",
    title_en: "Shop, dine and enjoy everything in one destination.",
    body_fr:
      "Au cœur de Bastos, STAR MALL rassemble des enseignes internationales et locales — mode, électronique, supermarché, cafés et gourmandises — dans un cadre contemporain pensé pour flâner, se retrouver et découvrir.",
    body_en:
      "In the heart of Bastos, STAR MALL brings together international and local brands — fashion, electronics, groceries, coffee and treats — in a contemporary setting designed for browsing, meeting and discovering.",
    media_id: null,
  },
  experiences: [
    {
      key: "shopping",
      title_fr: "Shopping",
      title_en: "Shopping",
      body_fr: "Mode, accessoires de voyage, électronique et supermarché : les marques que vous aimez, réunies sous un même toit.",
      body_en: "Fashion, travel accessories, electronics and groceries: the brands you love, under one roof.",
      media_id: null,
    },
    {
      key: "dining",
      title_fr: "Gastronomie",
      title_en: "Dining",
      body_fr: "Un café de spécialité, une boulangerie française, des glaces artisanales : faites une pause gourmande.",
      body_en: "Specialty coffee, a French bakery, handcrafted ice cream: take a delicious break.",
      media_id: null,
    },
    {
      key: "lifestyle",
      title_fr: "Lifestyle",
      title_en: "Lifestyle",
      body_fr: "Lancements, animations et événements de saison : il se passe toujours quelque chose à STAR MALL.",
      body_en: "Launches, activations and seasonal events: there is always something happening at STAR MALL.",
      media_id: null,
    },
  ],
  seo: {
    description_fr:
      "STAR MALL, centre commercial à Yaoundé (Nouvelle Route Bastos) : boutiques de mode, électronique, supermarché SPAR, restaurants, cafés, promotions et événements.",
    description_en:
      "STAR MALL, shopping centre in Yaoundé (Nouvelle Route Bastos): fashion, electronics, SPAR supermarket, restaurants, cafés, promotions and events.",
  },
  legal: { privacy_fr: "", privacy_en: "", terms_fr: "", terms_en: "" },
  features: { catalogue_default: false, retailer_can_schedule: true, assistant_enabled: true },
};

type Key = keyof MallSettings;

export function getSettings(): MallSettings {
  const rows = all<{ key: string; value: string }>("SELECT key, value FROM settings");
  const out = structuredClone(DEFAULT_SETTINGS) as Record<string, unknown>;
  for (const r of rows) {
    if (!(r.key in out)) continue;
    try {
      const v = JSON.parse(r.value);
      const base = out[r.key];
      out[r.key] =
        base && typeof base === "object" && !Array.isArray(base) && v && typeof v === "object" && !Array.isArray(v)
          ? { ...(base as object), ...v }
          : v;
    } catch {
      /* ignore corrupt value */
    }
  }
  return out as MallSettings;
}

const PLATFORM_KEYS: Key[] = ["features"];

export function updateSettings(actor: Actor, patch: Partial<MallSettings>) {
  for (const key of Object.keys(patch) as Key[]) {
    if (!(key in DEFAULT_SETTINGS)) continue;
    assertCan(actor, PLATFORM_KEYS.includes(key) ? "platform.settings" : "content.manage");
    run(
      `INSERT INTO settings (key, value, updated_at) VALUES (?, ?, ?)
       ON CONFLICT(key) DO UPDATE SET value = excluded.value, updated_at = excluded.updated_at`,
      [key, JSON.stringify(patch[key]), nowIso()],
    );
  }
  audit(actor, "settings.update", "settings", null, { keys: Object.keys(patch) });
}

export function setSettingRaw(key: Key, value: unknown) {
  run(
    `INSERT INTO settings (key, value, updated_at) VALUES (?, ?, ?)
     ON CONFLICT(key) DO UPDATE SET value = excluded.value, updated_at = excluded.updated_at`,
    [key, JSON.stringify(value), nowIso()],
  );
}
