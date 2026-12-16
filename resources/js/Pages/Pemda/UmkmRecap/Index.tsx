import { useState, type FormEvent } from "react";
import { router } from "@inertiajs/react";
import { BadgeCheck, Download, Globe, Search, Store } from "lucide-react";
import { EmptyState } from "@/components/koneksa/EmptyState";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { Pagination } from "@/components/koneksa/Pagination";
import { StatCard } from "@/components/koneksa/StatCard";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Select } from "@/components/ui/select";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import ShellLayout from "@/layouts/ShellLayout";
import type { Paginated } from "@/lib/laravel";

type Row = {
  id: number;
  name: string;
  owner_name: string | null;
  category_name: string | null;
  district: string | null;
  subdistrict: string | null;
  publication_status: "published" | "draft";
  verification_status: "approved" | "pending" | "rejected" | "unverified";
  registered_at: string;
};
type Filters = { search: string; category_id: string; publication_status: string; verification_status: string };
type Props = {
  businesses: Paginated<Row>;
  categories: { id: number; name: string }[];
  filters: Partial<Filters> & { category_id?: string | number };
  summary: { total: number; published: number; verified: number };
};

const VERIF = {
  approved: { tone: "success", label: "Terverifikasi" },
  pending: { tone: "warning", label: "Menunggu" },
  rejected: { tone: "error", label: "Ditolak" },
  unverified: { tone: "neutral", label: "Belum diajukan" },
} as const;

/** FR-20: rekap data UMKM daerah dengan filter dan ekspor CSV. */
export default function UmkmRecap({ businesses, categories, filters, summary }: Props) {
  const [f, setF] = useState<Filters>({
    search: filters.search ?? "",
    category_id: String(filters.category_id ?? ""),
    publication_status: filters.publication_status ?? "",
    verification_status: filters.verification_status ?? "",
  });
  const clean = (v: Filters) => Object.fromEntries(Object.entries(v).filter(([, x]) => x !== ""));
  const go = (v: Filters) => router.get("/pemda/umkm-recap", clean(v), { preserveState: true, replace: true });
  const set = (k: keyof Filters, v: string) => {
    const next = { ...f, [k]: v };
    setF(next);
    if (k !== "search") go(next);
  };
  const submit = (e: FormEvent) => {
    e.preventDefault();
    go(f);
  };
  const qs = new URLSearchParams(clean(f) as Record<string, string>).toString();
  const exportUrl = `/pemda/umkm-recap/export${qs ? `?${qs}` : ""}`;
  const empty: Filters = { search: "", category_id: "", publication_status: "", verification_status: "" };

  return (
    <ShellLayout title="Rekap data UMKM">
      <PageHeader
        title="Rekapitulasi data UMKM"
        description="Pantau sebaran UMKM berdasarkan kategori, status publikasi, dan status verifikasi administratif."
        crumbs={[{ label: "Monitoring", href: "/pemda" }, { label: "Rekap data UMKM" }]}
        actions={
          <Button asChild>
            <a href={exportUrl}>
              <Download /> Ekspor CSV
            </a>
          </Button>
        }
      />
      <div className="mb-6 grid gap-4 sm:grid-cols-3">
        <StatCard label="Total UMKM terdaftar" value={summary.total} icon={Store} />
        <StatCard label="UMKM terpublikasi" value={summary.published} icon={Globe} tone="secondary" />
        <StatCard label="UMKM terverifikasi" value={summary.verified} icon={BadgeCheck} tone="success" />
      </div>
      <Card>
        <CardContent>
          <form onSubmit={submit} className="mb-4 grid gap-3 md:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_200px_200px_200px_auto_auto]">
            <div className="relative">
              <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" aria-hidden="true" />
              <Input
                type="search"
                value={f.search}
                onChange={(e) => set("search", e.target.value)}
                placeholder="Cari nama usaha, pemilik, kecamatan"
                className="pl-9"
                aria-label="Cari UMKM"
              />
            </div>
            <Select
              aria-label="Kategori"
              value={f.category_id}
              onValueChange={(v) => set("category_id", v)}
              options={[{ value: "", label: "Semua kategori" }, ...categories.map((c) => ({ value: String(c.id), label: c.name }))]}
            />
            <Select
              aria-label="Status publikasi"
              value={f.publication_status}
              onValueChange={(v) => set("publication_status", v)}
              options={[
                { value: "", label: "Semua publikasi" },
                { value: "published", label: "Terpublikasi" },
                { value: "draft", label: "Draf (privat)" },
              ]}
            />
            <Select
              aria-label="Status verifikasi"
              value={f.verification_status}
              onValueChange={(v) => set("verification_status", v)}
              options={[
                { value: "", label: "Semua verifikasi" },
                { value: "approved", label: "Terverifikasi" },
                { value: "pending", label: "Menunggu verifikasi" },
                { value: "rejected", label: "Ditolak" },
                { value: "unverified", label: "Belum diajukan" },
              ]}
            />
            <Button type="submit" variant="outline">
              Terapkan
            </Button>
            <Button
              type="button"
              variant="ghost"
              onClick={() => {
                setF(empty);
                go(empty);
              }}
            >
              Reset
            </Button>
          </form>
          {businesses.data.length ? (
            <>
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>Nama usaha</TableHead>
                    <TableHead>Pemilik</TableHead>
                    <TableHead>Kategori</TableHead>
                    <TableHead>Wilayah</TableHead>
                    <TableHead>Publikasi</TableHead>
                    <TableHead>Verifikasi</TableHead>
                    <TableHead>Terdaftar</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {businesses.data.map((r) => (
                    <TableRow key={r.id}>
                      <TableCell className="font-medium">{r.name}</TableCell>
                      <TableCell>{r.owner_name ?? "-"}</TableCell>
                      <TableCell>{r.category_name ?? "-"}</TableCell>
                      <TableCell>
                        {r.district ?? "-"}
                        {r.subdistrict ? ` / ${r.subdistrict}` : ""}
                      </TableCell>
                      <TableCell>
                        <StatusBadge tone={r.publication_status === "published" ? "primary" : "neutral"}>
                          {r.publication_status === "published" ? "Terpublikasi" : "Draf"}
                        </StatusBadge>
                      </TableCell>
                      <TableCell>
                        <StatusBadge tone={VERIF[r.verification_status].tone}>{VERIF[r.verification_status].label}</StatusBadge>
                      </TableCell>
                      <TableCell>{r.registered_at}</TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
              <Pagination page={businesses} className="mt-4" />
            </>
          ) : (
            <EmptyState title="Tidak ada data UMKM" description="Tidak ada UMKM yang sesuai dengan filter." />
          )}
        </CardContent>
      </Card>
    </ShellLayout>
  );
}
