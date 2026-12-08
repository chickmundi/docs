import { Archivo } from "next/font/google";

/** One family; contrast comes from the width axis (expanded display, normal text). */
export const archivo = Archivo({
  subsets: ["latin", "latin-ext"],
  axes: ["wdth"],
  variable: "--font-archivo",
  display: "swap",
});
