import { PageHeader } from "@/components/koneksa/PageHeader";
import ShellLayout from "@/layouts/ShellLayout";
import type { DirectoryResult, Facets } from "@/lib/types";
import { DirectoryView } from "@/modules/organization/DirectoryView";

/** Direktori UMKM di dalam area Pemda (read-only) agar sidebar & navigasi tetap di /pemda. */
export default function Directory({ facets, result }: { facets: Facets; result: DirectoryResult }) {
  return (
    <ShellLayout title="Direktori UMKM">
      <PageHeader
        title="Direktori UMKM"
        description="Telusuri UMKM yang sudah dipublikasikan berdasarkan kebutuhan kerja sama, kategori, dan lokasi."
        crumbs={[{ label: "Monitoring", href: "/pemda" }, { label: "Direktori UMKM" }]}
      />
      <DirectoryView facets={facets} result={result} basePath="/pemda/direktori" detailBasePath="/pemda/direktori" />
    </ShellLayout>
  );
}
