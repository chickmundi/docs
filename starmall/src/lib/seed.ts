/**
 * Seed the STAR MALL platform.
 *
 *   npm run seed                 -> categories, the 11 initial tenants, default settings, a super admin
 *   npm run seed -- --demo       -> + demo accounts, demo promotions/events/products (local & staging only)
 *
 * Tenant copy is deliberately generic: no store addresses, phone numbers, opening
 * hours, floor positions or inventories are invented. Retailers complete their
 * profiles from the portal.
 */
import { randomBytes } from "node:crypto";
import { databasePath, get, insert, run, uid, nowIso } from "./db.ts";
import { createActiveUser } from "./services/users.ts";
import { slugify } from "./validation.ts";

const CATEGORIES: [string, string, string][] = [
  ["mode-vetements", "Mode & vêtements", "Fashion & apparel"],
  ["chaussures-accessoires", "Chaussures & accessoires", "Shoes & accessories"],
  ["voyage-bagagerie", "Voyage & bagagerie", "Travel & luggage"],
  ["beaute-bien-etre", "Beauté & bien-être", "Beauty & wellness"],
  ["supermarche-alimentation", "Supermarché & alimentation", "Supermarket & groceries"],
  ["electronique", "Électronique", "Electronics"],
  ["maison-electromenager", "Maison & électroménager", "Home & appliances"],
  ["restaurants-cafes", "Restaurants & cafés", "Restaurants & cafés"],
  ["desserts-gourmandises", "Desserts & gourmandises", "Desserts & treats"],
  ["lifestyle-loisirs", "Lifestyle & loisirs", "Lifestyle & leisure"],
  ["services", "Services", "Services"],
];

type T = { name: string; cat: string; tfr: string; ten: string; dfr: string; den: string };
const TENANTS: T[] = [
  {
    name: "SPAR",
    cat: "supermarche-alimentation",
    tfr: "Votre supermarché au quotidien",
    ten: "Your everyday supermarket",
    dfr: "Enseigne internationale de supermarchés, SPAR propose les courses du quotidien : épicerie, produits frais et essentiels de la maison.",
    den: "An international supermarket brand, SPAR offers everyday shopping: groceries, fresh produce and household essentials.",
  },
  {
    name: "DEFACTO",
    cat: "mode-vetements",
    tfr: "La mode pour toute la famille",
    ten: "Fashion for the whole family",
    dfr: "Marque de prêt-à-porter internationale, DEFACTO habille femmes, hommes et enfants avec des collections tendance et accessibles.",
    den: "An international ready-to-wear brand, DEFACTO dresses women, men and children with on-trend, accessible collections.",
  },
  {
    name: "D'S DAMAT",
    cat: "mode-vetements",
    tfr: "L'élégance masculine",
    ten: "Men's elegance",
    dfr: "Spécialiste de la mode masculine, D'S DAMAT propose costumes, chemises et accessoires pour un style soigné en toute occasion.",
    den: "A menswear specialist, D'S DAMAT offers suits, shirts and accessories for a polished look on every occasion.",
  },
  {
    name: "361°",
    cat: "mode-vetements",
    tfr: "Sport & performance",
    ten: "Sport & performance",
    dfr: "Marque internationale de sport, 361° conçoit chaussures et vêtements de sport pour l'entraînement comme pour le quotidien.",
    den: "An international sportswear brand, 361° designs sports footwear and apparel for training and everyday wear.",
  },
  {
    name: "DELSEY PARIS",
    cat: "voyage-bagagerie",
    tfr: "Bagagerie parisienne depuis 1946",
    ten: "Parisian luggage since 1946",
    dfr: "Maison française de bagagerie, DELSEY PARIS propose valises, sacs et accessoires de voyage pensés pour voyager l'esprit léger.",
    den: "A French luggage house, DELSEY PARIS offers suitcases, bags and travel accessories designed for carefree travel.",
  },
  {
    name: "LG",
    cat: "electronique",
    tfr: "Life's Good",
    ten: "Life's Good",
    dfr: "Marque internationale d'électronique grand public et d'électroménager : téléviseurs, audio, réfrigérateurs, lave-linge, climatisation.",
    den: "An international consumer electronics and home appliance brand: TVs, audio, refrigerators, washing machines, air conditioning.",
  },
  {
    name: "SPAR ÉLECTROMÉNAGER",
    cat: "maison-electromenager",
    tfr: "L'électroménager pour toute la maison",
    ten: "Appliances for the whole home",
    dfr: "L'espace électroménager de SPAR : appareils pour la cuisine, l'entretien et le confort de la maison.",
    den: "SPAR's home appliance store: appliances for the kitchen, cleaning and home comfort.",
  },
  {
    name: "CENSA COFFEE",
    cat: "restaurants-cafes",
    tfr: "Une pause café",
    ten: "A coffee break",
    dfr: "Café et boissons chaudes ou fraîches, pour une pause pendant votre visite.",
    den: "Coffee and hot or cold drinks, for a break during your visit.",
  },
  {
    name: "WACCAO",
    cat: "restaurants-cafes",
    tfr: "Une adresse gourmande",
    ten: "A treat to discover",
    dfr: "Une adresse gourmande à découvrir à STAR MALL.",
    den: "A delicious spot to discover at STAR MALL.",
  },
  {
    name: "COLD STONE",
    cat: "desserts-gourmandises",
    tfr: "Glaces préparées devant vous",
    ten: "Ice cream made in front of you",
    dfr: "Enseigne internationale de glaces, COLD STONE prépare des créations glacées personnalisées, mélangées sous vos yeux.",
    den: "An international ice cream brand, COLD STONE prepares customised ice cream creations, mixed right in front of you.",
  },
  {
    name: "MAISON KAYSER",
    cat: "restaurants-cafes",
    tfr: "Boulangerie artisanale française",
    ten: "French artisan bakery",
    dfr: "Boulangerie française : pains au levain, viennoiseries, pâtisseries et formules pour le petit-déjeuner ou le déjeuner.",
    den: "French bakery: sourdough breads, viennoiseries, pastries and breakfast or lunch options.",
  },
];

/**
 * Idempotent: existing categories, tenants and users are kept. `demoPassword` is used for the
 * demo accounts (default: the documented local password; set DEMO_PASSWORD on public previews).
 */
export function seed(opts: { demo?: boolean; demoPassword?: string } = {}) {
  const DEMO = !!opts.demo;
  const DEMO_PW = opts.demoPassword || "StarMall-Demo-2026";
  const now = nowIso();
  const catIds: Record<string, string> = {};
  CATEGORIES.forEach(([slug, fr, en], i) => {
    const existing = get<{ id: string }>("SELECT id FROM categories WHERE slug = ?", [slug]);
    catIds[slug] = existing?.id ?? uid();
    if (!existing) insert("categories", { id: catIds[slug], slug, name_fr: fr, name_en: en, sort: i + 1, active: 1, created_at: now });
  });

  const tenantIds: Record<string, string> = {};
  TENANTS.forEach((t, i) => {
    const slug = slugify(t.name);
    const existing = get<{ id: string }>("SELECT id FROM tenants WHERE slug = ?", [slug]);
    tenantIds[t.name] = existing?.id ?? uid();
    if (existing) return;
    insert("tenants", {
      id: tenantIds[t.name],
      slug,
      name: t.name,
      category_id: catIds[t.cat],
      status: "active",
      featured: 1,
      featured_order: i + 1,
      tagline_fr: t.tfr,
      tagline_en: t.ten,
      description_fr: t.dfr,
      description_en: t.den,
      hours: JSON.stringify({ fr: "", en: "" }),
      created_at: now,
      updated_at: now,
    });
  });
  console.log(`Categories: ${CATEGORIES.length}, tenants: ${TENANTS.length}`);

  // Super admin
  const adminEmail = (process.env.SEED_ADMIN_EMAIL || (DEMO ? "admin@starmall.test" : "admin@starmall.cm")).toLowerCase();
  if (!get("SELECT 1 FROM users WHERE email = ?", [adminEmail])) {
    const password = process.env.SEED_ADMIN_PASSWORD || (DEMO ? DEMO_PW : randomBytes(12).toString("base64url"));
    createActiveUser({ email: adminEmail, name: "Super administrateur", role: "super_admin", password });
    const shown = process.env.SEED_ADMIN_PASSWORD ? "(SEED_ADMIN_PASSWORD)" : opts.demoPassword ? "(DEMO_PASSWORD)" : `${password}  <- store it now and change it`;
    console.log(`Super admin: ${adminEmail} / ${shown}`);
  }

  if (DEMO) {
    const PW = DEMO_PW;
    const demoUsers = [
      { email: "mall@starmall.test", name: "Amina Admin", role: "mall_admin" as const },
      { email: "marketing@starmall.test", name: "Marc Marketing", role: "marketing_manager" as const },
      { email: "editor@starmall.test", name: "Edith Éditrice", role: "content_editor" as const },
      { email: "spar@starmall.test", name: "Gérant SPAR", role: "retailer_owner" as const, tenant: "SPAR" },
      { email: "defacto@starmall.test", name: "Gérante DEFACTO", role: "retailer_owner" as const, tenant: "DEFACTO" },
      { email: "lg@starmall.test", name: "Gérant LG", role: "retailer_owner" as const, tenant: "LG" },
      { email: "kayser@starmall.test", name: "Gérant Maison Kayser", role: "retailer_owner" as const, tenant: "MAISON KAYSER" },
    ];
    for (const u of demoUsers) {
      if (get("SELECT 1 FROM users WHERE email = ?", [u.email])) continue;
      createActiveUser({ ...u, tenantId: "tenant" in u ? tenantIds[u.tenant!] : null, password: PW });
    }
    run("UPDATE tenants SET catalogue_enabled = 1 WHERE id IN (?, ?, ?)", [tenantIds["LG"], tenantIds["DELSEY PARIS"], tenantIds["MAISON KAYSER"]]);
    run("UPDATE tenants SET is_new = 1 WHERE id = ?", [tenantIds["CENSA COFFEE"]]);

    const day = 86400_000;
    const iso = (offsetDays: number) => new Date(Date.now() + offsetDays * day).toISOString();
    const promo = (tenant: string | null, type: string, fr: string, en: string, dfr: string, den: string, start: number, end: number, placements: string[] = [], status = "approved") => {
      const id = uid();
      insert("promotions", {
        id,
        slug: `${slugify(fr)}-${id.slice(0, 6)}`,
        tenant_id: tenant ? tenantIds[tenant] : null,
        type,
        title_fr: fr,
        title_en: en,
        description_fr: dfr,
        description_en: den,
        terms_fr: "Offre de démonstration — non contractuelle.",
        terms_en: "Demo offer — not binding.",
        starts_at: iso(start),
        ends_at: iso(end),
        status,
        featured: placements.length ? 1 : 0,
        placements: JSON.stringify(placements),
        submitted_at: now,
        created_at: now,
        updated_at: now,
      });
    };
    if (!get("SELECT 1 FROM promotions LIMIT 1")) {
      promo(null, "mall_wide", "Les Fêtes à STAR MALL", "The festive season at STAR MALL", "Animations, idées cadeaux et offres dans vos enseignes pendant toute la période des fêtes.", "Activities, gift ideas and offers across our stores throughout the festive season.", -2, 25, ["hero", "home", "landing"]);
      promo("DEFACTO", "seasonal_sale", "Nouvelle collection de fin d'année", "New end-of-year collection", "Découvrez la nouvelle collection DEFACTO pour femmes, hommes et enfants.", "Discover DEFACTO's new collection for women, men and children.", -1, 20, ["home"]);
      promo("DELSEY PARIS", "discount", "Prêts pour les vacances", "Ready for the holidays", "Une sélection de valises et sacs de voyage à prix spécial.", "A selection of suitcases and travel bags at special prices.", 0, 14, ["home", "category"]);
      promo("COLD STONE", "restaurant_special", "Le goûter glacé", "The ice cream break", "Une offre gourmande à partager l'après-midi.", "A sweet afternoon offer to share.", -3, 10, ["home"]);
      promo("LG", "product_launch", "Semaine de l'électroménager", "Home appliance week", "Découvrez les nouveautés réfrigérateurs et lave-linge en magasin.", "Discover the latest refrigerators and washing machines in store.", 30, 40);
      promo("SPAR", "special_offer", "Offre expirée (démo)", "Expired offer (demo)", "Cette promotion est terminée et ne doit pas apparaître.", "This promotion has ended and must not appear.", -20, -1);
      promo("SPAR", "discount", "Paniers de fin d'année", "End-of-year baskets", "Proposition en attente de validation.", "Proposal awaiting approval.", 1, 15, [], "pending");
    }
    if (!get("SELECT 1 FROM events LIMIT 1")) {
      const ev = (tenant: string | null, kind: string, fr: string, en: string, dfr: string, den: string, start: number, hours: number) => {
        const id = uid();
        insert("events", {
          id,
          slug: `${slugify(fr)}-${id.slice(0, 6)}`,
          tenant_id: tenant ? tenantIds[tenant] : null,
          kind,
          title_fr: fr,
          title_en: en,
          description_fr: dfr,
          description_en: den,
          location_text: "STAR MALL",
          starts_at: iso(start),
          ends_at: new Date(Date.now() + start * day + hours * 3600_000).toISOString(),
          status: "approved",
          created_at: now,
          updated_at: now,
        });
      };
      ev(null, "seasonal", "Village de Noël", "Christmas village", "Ateliers pour enfants, photos et surprises pour toute la famille.", "Kids' workshops, photos and surprises for the whole family.", 5, 6);
      ev("MAISON KAYSER", "launch", "Atelier viennoiseries", "Pastry workshop", "Découvrez les secrets de la viennoiserie française avec l'équipe Maison Kayser.", "Learn the secrets of French pastries with the Maison Kayser team.", 9, 2);
      ev(null, "community", "Journée portes ouvertes (archive)", "Open day (archive)", "Événement passé.", "Past event.", -30, 5);
    }
    if (!get("SELECT 1 FROM products LIMIT 1")) {
      const prod = (tenant: string, fr: string, en: string, cat: string, tags: string, price: number | null, promoPrice: number | null = null, isNew = 0) =>
        insert("products", {
          id: uid(),
          tenant_id: tenantIds[tenant],
          name_fr: fr,
          name_en: en,
          category: cat,
          tags,
          price_xaf: price,
          promo_price_xaf: promoPrice,
          is_new: isNew,
          published: 1,
          created_at: now,
          updated_at: now,
        });
      prod("DELSEY PARIS", "Valise cabine (démo)", "Cabin suitcase (demo)", "Bagagerie", "valise, suitcase, cabine, voyage, travel", null, null, 1);
      prod("LG", "Réfrigérateur (démo)", "Refrigerator (demo)", "Électroménager", "frigo, réfrigérateur, fridge, appliance", null);
      prod("MAISON KAYSER", "Croissant au beurre (démo)", "Butter croissant (demo)", "Viennoiserie", "croissant, viennoiserie, breakfast", null);
    }
    console.log(`Demo data loaded. Demo accounts use the password: ${opts.demoPassword ? "(DEMO_PASSWORD)" : PW}`);
  }

  console.log(`Done. Database: ${databasePath()}`);
}
