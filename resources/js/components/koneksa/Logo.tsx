import { cn } from "@/lib/utils";

/** Logo KONEKSA: dua mata rantai saling terhubung (UMKM dan Mitra Industri). */
export function Logo({
  className,
  showWordmark = true,
  size = 34,
}: {
  className?: string;
  showWordmark?: boolean;
  size?: number;
}) {
  return (
    <span className={cn("inline-flex items-center gap-2.5 select-none", className)}>
      <svg width={size} height={size} viewBox="0 0 64 64" fill="none" aria-hidden="true">
        <path
          d="M28.80 55.74A14.53 14.53 0 1 1 8.26 35.20L18.71 24.75A14.53 14.53 0 0 1 42.29 29.20L36.67 34.83A7.69 7.69 0 0 0 23.54 29.58L13.09 40.04A7.69 7.69 0 1 0 23.96 50.91L29.40 45.48A17.43 17.43 0 0 0 38.48 46.06Z"
          fill="var(--logo-primary)"
        />
        <path
          d="M35.20 8.26A14.53 14.53 0 1 1 55.74 28.80L45.29 39.25A14.53 14.53 0 0 1 21.71 34.80L27.33 29.17A7.69 7.69 0 0 0 40.46 34.42L50.91 23.96A7.69 7.69 0 1 0 40.04 13.09L34.60 18.52A17.43 17.43 0 0 0 25.52 17.94Z"
          fill="var(--logo-accent)"
        />
      </svg>
      {showWordmark ? (
        <span className="text-xl font-bold tracking-tight text-ink">Koneksa</span>
      ) : (
        <span className="sr-only">Koneksa</span>
      )}
    </span>
  );
}
