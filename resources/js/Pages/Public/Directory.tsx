import { PageHeader } from "@/components/koneksa/PageHeader";
import AdaptiveLayout from "@/layouts/AdaptiveLayout";
import { DirectoryView } from "@/modules/organization/DirectoryView";
import type { DirectoryResult, Facets } from "@/lib/types";

export default function Directory({ facets, result }: { facets: Facets; result: DirectoryResult }) {
  return (
    <AdaptiveLayout title="Direktori UMKM">
        <PageHeader
          title="Direktori UMKM"
          description="Temukan UMKM berdasarkan kebutuhan kerja sama, kategori, dan lokasi. Data transaksi dan proposal tidak pernah ditampilkan di sini."
          crumbs={[{ label: "Beranda", href: "/" }, { label: "Direktori UMKM" }]}
        />
        <DirectoryView facets={facets} result={result} basePath="/umkm" />
    </AdaptiveLayout>
  );
}
