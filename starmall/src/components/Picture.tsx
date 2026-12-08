import { Art } from "./Art";

/** Uploaded image when available, architectural art otherwise. */
export function Picture({
  mediaId,
  alt,
  seed,
  variant,
  className,
  eager,
  sizes,
}: {
  mediaId: string | null | undefined;
  alt: string;
  seed: string;
  variant?: Parameters<typeof Art>[0]["variant"];
  className?: string;
  eager?: boolean;
  sizes?: string;
}) {
  if (mediaId)
    return (
      // eslint-disable-next-line @next/next/no-img-element
      <img
        src={`/media/${mediaId}`}
        alt={alt}
        className={className}
        loading={eager ? "eager" : "lazy"}
        fetchPriority={eager ? "high" : undefined}
        decoding="async"
        sizes={sizes}
      />
    );
  return <Art seed={seed} variant={variant} className={className} />;
}
