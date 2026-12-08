import { z } from "zod";
import { ValidationError } from "./errors.ts";

/** Parse with zod and convert failures into a field-level ValidationError (French messages). */
export function parse<T extends z.ZodType>(schema: T, input: unknown): z.infer<T> {
  const r = schema.safeParse(input);
  if (r.success) return r.data;
  const fields: Record<string, string> = {};
  for (const issue of r.error.issues) {
    const k = issue.path.join(".") || "_";
    if (!fields[k]) fields[k] = issue.message;
  }
  throw new ValidationError("Certains champs sont invalides.", fields);
}

const trimmed = (max: number) => z.string().trim().max(max, `Maximum ${max} caractères`);
export const text = (max = 200) => trimmed(max);
export const requiredText = (max = 200) => trimmed(max).min(1, "Champ obligatoire");
export const optionalText = (max = 2000) =>
  z
    .string()
    .trim()
    .max(max, `Maximum ${max} caractères`)
    .optional()
    .transform((v) => v ?? "");

export const optionalUrl = z
  .string()
  .trim()
  .max(500)
  .optional()
  .transform((v) => (v ? v : null))
  .refine((v) => v === null || /^https:\/\/[^\s]+$/i.test(v) || /^http:\/\/[^\s]+$/i.test(v), {
    message: "Adresse web invalide (doit commencer par https://)",
  });

/** Cameroon numbers: +237 followed by 9 digits starting with 2 or 6. Stored in E.164. */
export function normalizeCmPhone(raw: string): string | null {
  const digits = raw.replace(/[^\d+]/g, "");
  let d = digits.startsWith("+") ? digits.slice(1) : digits;
  if (d.startsWith("00")) d = d.slice(2);
  if (d.length === 9) d = "237" + d;
  if (/^237[26]\d{8}$/.test(d)) return "+" + d;
  return null;
}
export const optionalCmPhone = z
  .string()
  .trim()
  .max(30)
  .optional()
  .transform((v, ctx) => {
    if (!v) return null;
    const n = normalizeCmPhone(v);
    if (!n) {
      ctx.addIssue({ code: "custom", message: "Numéro camerounais invalide (ex. +237 6 50 46 36 36)" });
      return z.NEVER;
    }
    return n;
  });

export const optionalEmail = z
  .string()
  .trim()
  .max(200)
  .optional()
  .transform((v) => (v ? v.toLowerCase() : null))
  .refine((v) => v === null || z.email().safeParse(v).success, { message: "Adresse e-mail invalide" });

export const isoDate = z
  .string()
  .trim()
  .min(1, "Date obligatoire")
  .refine((v) => !Number.isNaN(Date.parse(v)), { message: "Date invalide" })
  .transform((v) => new Date(v).toISOString());

export const optionalXaf = z
  .union([z.string(), z.number()])
  .optional()
  .transform((v, ctx) => {
    if (v === undefined || v === "") return null;
    const n = typeof v === "number" ? v : Number(String(v).replace(/[\s.,]/g, ""));
    if (!Number.isInteger(n) || n < 0 || n > 1_000_000_000) {
      ctx.addIssue({ code: "custom", message: "Montant en FCFA invalide" });
      return z.NEVER;
    }
    return n;
  });

export function slugify(input: string): string {
  return (
    input
      .normalize("NFD")
      .replace(/[̀-ͯ]/g, "")
      .toLowerCase()
      .replace(/['’]/g, "")
      .replace(/°/g, "")
      .replace(/[^a-z0-9]+/g, "-")
      .replace(/^-+|-+$/g, "")
      .slice(0, 80) || "item"
  );
}

export const checkbox = z
  .union([z.literal("on"), z.literal("true"), z.literal("1"), z.literal("false"), z.literal("0"), z.boolean(), z.literal("")])
  .optional()
  .transform((v) => v === true || v === "on" || v === "true" || v === "1");
