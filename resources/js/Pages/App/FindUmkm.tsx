import { PageHeader } from "@/components/koneksa/PageHeader";
import ShellLayout from "@/layouts/ShellLayout";
import { OrgTypeGate } from "@/lib/me";
import type { DirectoryResult, Facets } from "@/lib/types";
import { DirectoryView } from "@/modules/organization/DirectoryView";

/** Mitra mencari UMKM berdasarkan kebutuhan (FR-23.2); kirim proposal dari halaman detail. */
export default function FindUmkm({ facets, result }: { facets: Facets; result: DirectoryResult }) {
  return (
    <ShellLayout title="Cari UMKM">
      <OrgTypeGate type="mitra">
        <PageHeader
          title="Cari UMKM"
          description="Filter berdasarkan jenis kebutuhan yang dipublikasikan UMKM, lalu buka profil untuk mengirim proposal."
          crumbs={[{ label: "Dashboard", href: "/app" }, { label: "Cari UMKM" }]}
        />
        <DirectoryView facets={facets} result={result} basePath="/app/cari" detailBasePath="/app/cari" />
      </OrgTypeGate>
    </ShellLayout>
  );
}
