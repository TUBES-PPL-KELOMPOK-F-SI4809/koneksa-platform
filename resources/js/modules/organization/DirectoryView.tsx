import { Link } from "@inertiajs/react";
import { SearchX } from "lucide-react";
import { DirectoryFilters } from "./components/DirectoryFilters";
import { EmptyState } from "@/components/koneksa/EmptyState";
import { UmkmCard } from "./UmkmCard";
import { Button } from "@/components/ui/button";
import { useSearchParams } from "@/lib/navigation";
import type { DirectoryResult, Facets } from "@/lib/types";

/** Hasil direktori UMKM dari controller Laravel. Dipakai halaman publik, "Cari UMKM" Mitra & Pemda. */
export function DirectoryView({
  facets,
  result,
  basePath,
  detailBasePath = "/umkm",
}: {
  facets: Facets;
  result: DirectoryResult;
  basePath: string;
  /** Awalan tautan profil UMKM; area Pemda & Mitra memakai profil di dalam shell-nya. */
  detailBasePath?: string;
}) {
  const searchParams = useSearchParams();
  const page = result.page;
  const totalPages = Math.max(1, Math.ceil(result.total / result.pageSize));
  const pageHref = (p: number) => {
    const sp = new URLSearchParams();
    searchParams.forEach((val, k) => {
      if (val && k !== "page") sp.set(k, val);
    });
    if (p > 1) sp.set("page", String(p));
    const s = sp.toString();
    return s ? `${basePath}?${s}` : basePath;
  };

  return (
    <div className="flex flex-col gap-6">
      <DirectoryFilters categories={facets.categories} cities={facets.cities} />
      <p className="text-sm text-ink-muted" aria-live="polite">
        Menampilkan <span className="font-semibold text-ink">{result.items.length}</span> dari{" "}
        <span className="font-semibold text-ink">{result.total}</span> UMKM
      </p>
      {result.items.length ? (
        <div className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
          {result.items.map((u) => (
            <UmkmCard key={u.id} umkm={u} href={`${detailBasePath}/${u.slug}`} />
          ))}
        </div>
      ) : (
        <EmptyState
          icon={SearchX}
          title="Tidak ada UMKM yang cocok"
          description="Coba kata kunci lain atau hapus beberapa filter. Hanya profil yang sudah dipublikasikan pemiliknya yang tampil di sini."
          action={
            <Button variant="outline" asChild>
              <Link href={basePath}>Reset pencarian</Link>
            </Button>
          }
        />
      )}
      {totalPages > 1 ? (
        <nav aria-label="Halaman" className="flex items-center justify-center gap-2">
          <Button variant="outline" size="sm" asChild disabled={page <= 1}>
            <Link
              href={pageHref(page - 1)}
              aria-disabled={page <= 1}
              className={page <= 1 ? "pointer-events-none opacity-50" : ""}
            >
              Sebelumnya
            </Link>
          </Button>
          <span className="text-sm text-ink-muted">
            {page} / {totalPages}
          </span>
          <Button variant="outline" size="sm" asChild>
            <Link
              href={pageHref(page + 1)}
              aria-disabled={page >= totalPages}
              className={page >= totalPages ? "pointer-events-none opacity-50" : ""}
            >
              Berikutnya
            </Link>
          </Button>
        </nav>
      ) : null}
    </div>
  );
}
