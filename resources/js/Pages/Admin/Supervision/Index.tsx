import { type FormEvent } from "react";
import { Link, useForm } from "@inertiajs/react";
import { BadgeCheck, Building2, CalendarDays, FolderTree, Handshake, ScrollText, Store, Tags } from "lucide-react";
import { toast } from "sonner";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { StatCard } from "@/components/koneksa/StatCard";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import ShellLayout from "@/layouts/ShellLayout";
import { visit } from "@/lib/laravel";

type Props = {
  metrics: Partial<
    Record<
      | "businesses_total"
      | "businesses_published"
      | "partners_total"
      | "categories_total"
      | "verifications_total"
      | "programs_total"
      | "collaborations_total"
      | "audit_logs_total",
      number
    >
  >;
  businesses: { id: number; name: string; district: string | null; published_at: string | null; user?: { name: string } | null; category?: { name: string } | null }[];
  partners: { id: number; organization_name: string; contact_phone: string | null; user?: { name: string; email: string } | null }[];
  categories: { id: number; name: string; businesses_count?: number }[];
  recentAudits: { id: number; module: string; action: string; description: string; actor_role: string | null; actor?: { name: string } | null }[];
};

/** FR-31: supervisi administratif lintas modul oleh Superadmin. */
export default function Supervision({ metrics, businesses, partners, categories, recentAudits }: Props) {
  const form = useForm({ name: "" });
  const addCategory = (e: FormEvent) => {
    e.preventDefault();
    form.post("/admin/business-categories", {
      preserveScroll: true,
      onSuccess: () => {
        form.reset();
        toast.success("Kategori ditambahkan.");
      },
    });
  };
  const togglePublication = (b: Props["businesses"][number]) => {
    const publish = !b.published_at;
    visit("patch", `/admin/businesses/${b.id}/publication`, {
      publish,
      reason: publish
        ? "Publikasi profil usaha disetujui via supervisi Superadmin"
        : "Publikasi profil usaha ditangguhkan via supervisi Superadmin",
    })
      .then(() => toast.success("Status publikasi diperbarui."))
      .catch((e: Error) => toast.error(e.message));
  };
  const m = (k: keyof Props["metrics"]) => metrics[k] ?? 0;

  return (
    <ShellLayout title="Supervisi sistem">
      <PageHeader
        title="Supervisi sistem"
        description="Pantau entitas UMKM, organisasi Mitra, referensi master, dan tindakan administratif lintas modul."
        icon={FolderTree}
        actions={
          <>
            <Button variant="outline" asChild>
              <Link href="/admin/users">Pengguna</Link>
            </Button>
            <Button asChild>
              <Link href="/admin/audit-logs">Audit trail</Link>
            </Button>
          </>
        }
      />
      <div className="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
        <StatCard label="Profil UMKM" value={m("businesses_total")} hint={`${m("businesses_published")} publik`} icon={Store} />
        <StatCard label="Organisasi Mitra" value={m("partners_total")} icon={Building2} tone="info" />
        <StatCard label="Kategori" value={m("categories_total")} icon={Tags} tone="secondary" />
        <StatCard label="Verifikasi" value={m("verifications_total")} icon={BadgeCheck} tone="warning" />
        <StatCard label="Program" value={m("programs_total")} icon={CalendarDays} tone="success" />
        <StatCard label="Proposal" value={m("collaborations_total")} icon={Handshake} tone="secondary" />
      </div>

      <div className="grid gap-6 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <Card>
          <CardHeader>
            <CardTitle>Profil usaha UMKM</CardTitle>
          </CardHeader>
          <CardContent>
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Nama usaha</TableHead>
                  <TableHead>Pemilik & kategori</TableHead>
                  <TableHead>Wilayah</TableHead>
                  <TableHead>Publikasi</TableHead>
                  <TableHead className="text-right">Tindakan</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {businesses.length ? (
                  businesses.map((b) => (
                    <TableRow key={b.id}>
                      <TableCell className="font-medium">{b.name}</TableCell>
                      <TableCell>
                        <p>{b.user?.name ?? "-"}</p>
                        <p className="text-xs text-ink-muted">{b.category?.name ?? "-"}</p>
                      </TableCell>
                      <TableCell>{b.district ?? "-"}</TableCell>
                      <TableCell>
                        <StatusBadge tone={b.published_at ? "success" : "neutral"}>
                          {b.published_at ? "Terpublikasi" : "Draf / ditangguhkan"}
                        </StatusBadge>
                      </TableCell>
                      <TableCell className="text-right">
                        <Button size="sm" variant={b.published_at ? "soft-error" : "outline"} onClick={() => togglePublication(b)}>
                          {b.published_at ? "Tangguhkan" : "Publikasikan"}
                        </Button>
                      </TableCell>
                    </TableRow>
                  ))
                ) : (
                  <TableRow>
                    <TableCell colSpan={5} className="text-center text-ink-muted">
                      Belum ada UMKM terdaftar.
                    </TableCell>
                  </TableRow>
                )}
              </TableBody>
            </Table>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>Kategori usaha</CardTitle>
          </CardHeader>
          <CardContent className="space-y-4">
            <form onSubmit={addCategory} className="flex gap-2">
              <Input
                aria-label="Nama kategori baru"
                placeholder="Contoh: Kuliner & Pangan"
                value={form.data.name}
                onChange={(e) => form.setData("name", e.target.value)}
                required
              />
              <Button type="submit" disabled={form.processing}>
                Tambah
              </Button>
            </form>
            {form.errors.name ? <p className="text-sm text-error">{form.errors.name}</p> : null}
            <ul className="divide-y divide-hairline text-sm">
              {categories.map((c) => (
                <li key={c.id} className="flex justify-between py-2">
                  <span>{c.name}</span>
                  <span className="text-ink-muted">{c.businesses_count ?? 0} UMKM</span>
                </li>
              ))}
              {!categories.length ? <li className="py-2 text-ink-muted">Belum ada kategori.</li> : null}
            </ul>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>Organisasi Mitra</CardTitle>
          </CardHeader>
          <CardContent>
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Organisasi</TableHead>
                  <TableHead>Akun PIC</TableHead>
                  <TableHead>Kontak</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {partners.length ? (
                  partners.map((p) => (
                    <TableRow key={p.id}>
                      <TableCell className="font-medium">{p.organization_name}</TableCell>
                      <TableCell>
                        <p>{p.user?.name ?? "-"}</p>
                        <p className="text-xs text-ink-muted">{p.user?.email ?? "-"}</p>
                      </TableCell>
                      <TableCell>{p.contact_phone ?? "-"}</TableCell>
                    </TableRow>
                  ))
                ) : (
                  <TableRow>
                    <TableCell colSpan={3} className="text-center text-ink-muted">
                      Belum ada organisasi Mitra.
                    </TableCell>
                  </TableRow>
                )}
              </TableBody>
            </Table>
          </CardContent>
        </Card>

        <Card>
          <CardHeader className="flex-row items-center justify-between">
            <CardTitle>Audit terbaru</CardTitle>
            <Link href="/admin/audit-logs" className="text-sm font-medium text-primary hover:underline">
              Semua ({m("audit_logs_total")})
            </Link>
          </CardHeader>
          <CardContent>
            {recentAudits.length ? (
              <ul className="space-y-3">
                {recentAudits.map((a) => (
                  <li key={a.id} className="flex gap-3 text-sm">
                    <ScrollText className="mt-0.5 size-4 shrink-0 text-ink-subtle" aria-hidden="true" />
                    <div>
                      <p className="font-medium text-ink">
                        {a.module} · {a.action}
                      </p>
                      <p className="text-ink-muted">{a.description}</p>
                      <p className="text-xs text-ink-subtle">
                        {a.actor?.name ?? "Sistem"} ({a.actor_role ?? "-"})
                      </p>
                    </div>
                  </li>
                ))}
              </ul>
            ) : (
              <p className="text-sm text-ink-muted">Belum ada catatan audit.</p>
            )}
          </CardContent>
        </Card>
      </div>
    </ShellLayout>
  );
}
