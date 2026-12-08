"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import { ImageField } from "./ui";

/** Library upload: reuses the image picker (client-side downscale) and refreshes the grid. */
export function MediaUploader() {
  const router = useRouter();
  const [key, setKey] = useState(0);
  return (
    <div
      onChange={() => {
        setTimeout(() => {
          router.refresh();
          setKey((k) => k + 1);
        }, 1500);
      }}
    >
      <ImageField key={key} name="new" label="Ajouter une image" folder="bibliotheque" />
    </div>
  );
}
