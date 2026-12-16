import { Fragment, useState, type FormEvent } from "react";
import { router, useForm } from "@inertiajs/react";
import { BadgeCheck, ChevronDown, ChevronUp, Clock, Search, XCircle } from "lucide-react";
import { EmptyState } from "@/components/koneksa/EmptyState";
import { Field } from "@/components/koneksa/Field";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { Pagination } from "@/components/koneksa/Pagination";
import { StatCard } from "@/components/koneksa/StatCard";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Input, Textarea } from "@/components/ui/input";
import { Select } from "@/components/ui/select";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import ShellLayout from "@/layouts/ShellLayout";
import type { Paginated } from "@/lib/laravel";

type Item = {
  id: number;
  status: "pending" | "approved" | "rejected";
  created_at: string;
  submitted_data: { nib?: string; npwp?: string; notes?: string } | null;
  review_note: string | null;
  reviewer_name: string | null;
  business: { name: string; category_name: string | null; owner_name: string | null; district: string | null };
};
type Props = {
  requests: Paginated<Item>;
  filters: { status?: string; search?: string };
  counts: { pending: number; approved: number; rejected: number };
};

const STATUS = {
  approved: { tone: "success", label: "Disetujui" },
  rejected: { tone: "error", label: "Ditolak" },
  pending: { tone: "warning", label: "Menunggu" },
} as const;

/** FR-21.2: Pemda memeriksa pengajuan verifikasi administratif UMKM. */
export default function VerificationsIndex({ requests, filters, counts }: Props) {
  const [search, setSearch] = useState(filters.search ?? "");
  const [status, setStatus] = useState(filters.status ?? "");
  const [expanded, setExpanded] = useState<number | null>(null);
  const [target, setTarget] = useState<Item | null>(null);
  const form = useForm({ decision: "approved", review_note: "" });

  const apply = (s = status, e?: FormEvent) => {
    e?.preventDefault();
    router.get(
      "/pemda/verifications",
      { status: s || undefined, search: search || undefined },
      { preserveState: true, replace: true },
    );
  };
  const open = (item: Item, decision: "approved" | "rejected") => {
    form.clearErrors();
    form.setData({ decision, review_note: "" });
    setTarget(item);
  };
  const submit = (e: FormEvent) => {
    e.preventDefault();
    if (!target) return;
    form.patch(`/pemda/verifications/${target.id}`, {
      preserveScroll: true,
      onSuccess: () => {
        setTarget(null);
        form.reset();
      },
    });
  };
  const rejecting = form.data.decision === "rejected";

  return (
    <ShellLayout title="Verifikasi UMKM">
      <PageHeader
        title="Verifikasi administratif UMKM"
        description="Tinjau NIB/identitas usaha lalu tetapkan keputusan beserta catatan pemeriksaan."
        crumbs={[{ label: "Monitoring", href: "/pemda" }, { label: "Verifikasi UMKM" }]}
        icon={BadgeCheck}
      />
      <div className="mb-6 grid gap-4 sm:grid-cols-3">
        <StatCard label="Menunggu pemeriksaan" value={counts.pending} icon={Clock} tone="warning" />
        <StatCard label="Disetujui" value={counts.approved} icon={BadgeCheck} tone="success" />
        <StatCard label="Ditolak" value={counts.rejected} icon={XCircle} tone="error" />
      </div>
      <Card>
        <CardContent>
          <form onSubmit={(e) => apply(status, e)} className="mb-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_200px_auto]">
            <div className="relative">
              <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" aria-hidden="true" />
              <Input
                type="search"
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Cari nama UMKM atau kecamatan"
                className="pl-9"
                aria-label="Cari pengajuan"
              />
            </div>
            <Select
              aria-label="Status"
              value={status}
              onValueChange={(v) => {
                setStatus(v);
                apply(v);
              }}
              options={[
                { value: "", label: "Semua status" },
                { value: "pending", label: "Menunggu" },
                { value: "approved", label: "Disetujui" },
                { value: "rejected", label: "Ditolak" },
              ]}
            />
            <Button type="submit" variant="outline">
              Filter
            </Button>
          </form>
          {requests.data.length ? (
            <>
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>UMKM</TableHead>
                    <TableHead>Kategori</TableHead>
                    <TableHead>Status</TableHead>
                    <TableHead>Tanggal</TableHead>
                    <TableHead className="text-right">Aksi</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {requests.data.map((item) => (
                    <Fragment key={item.id}>
                      <TableRow>
                        <TableCell className="font-medium">{item.business.name}</TableCell>
                        <TableCell>{item.business.category_name ?? "-"}</TableCell>
                        <TableCell>
                          <StatusBadge tone={STATUS[item.status].tone}>{STATUS[item.status].label}</StatusBadge>
                        </TableCell>
                        <TableCell>{item.created_at}</TableCell>
                        <TableCell>
                          <div className="flex justify-end gap-2">
                            <Button
                              size="sm"
                              variant="ghost"
                              aria-expanded={expanded === item.id}
                              onClick={() => setExpanded(expanded === item.id ? null : item.id)}
                            >
                              NIB {expanded === item.id ? <ChevronUp /> : <ChevronDown />}
                            </Button>
                            {item.status === "pending" ? (
                              <>
                                <Button size="sm" variant="success" onClick={() => open(item, "approved")}>
                                  Setujui
                                </Button>
                                <Button size="sm" variant="soft-error" onClick={() => open(item, "rejected")}>
                                  Tolak
                                </Button>
                              </>
                            ) : null}
                          </div>
                        </TableCell>
                      </TableRow>
                      {expanded === item.id ? (
                        <TableRow>
                          <TableCell colSpan={5} className="bg-muted/50">
                            <dl className="grid gap-2 text-sm sm:grid-cols-2">
                              <div>
                                <dt className="inline font-semibold">Pemilik: </dt>
                                <dd className="inline">{item.business.owner_name ?? "-"}</dd>
                              </div>
                              <div>
                                <dt className="inline font-semibold">NIB: </dt>
                                <dd className="inline font-mono">{item.submitted_data?.nib ?? "-"}</dd>
                              </div>
                              <div>
                                <dt className="inline font-semibold">NPWP: </dt>
                                <dd className="inline font-mono">{item.submitted_data?.npwp ?? "-"}</dd>
                              </div>
                              <div>
                                <dt className="inline font-semibold">Kecamatan: </dt>
                                <dd className="inline">{item.business.district ?? "-"}</dd>
                              </div>
                              {item.submitted_data?.notes ? (
                                <div className="sm:col-span-2">
                                  <dt className="inline font-semibold">Catatan UMKM: </dt>
                                  <dd className="inline">{item.submitted_data.notes}</dd>
                                </div>
                              ) : null}
                              {item.review_note ? (
                                <div className="sm:col-span-2">
                                  <dt className="inline font-semibold">Catatan Pemda: </dt>
                                  <dd className="inline">
                                    {item.review_note} ({item.reviewer_name ?? "Pemda"})
                                  </dd>
                                </div>
                              ) : null}
                            </dl>
                          </TableCell>
                        </TableRow>
                      ) : null}
                    </Fragment>
                  ))}
                </TableBody>
              </Table>
              <p className="mt-4 text-center text-xs text-ink-muted">
                Menampilkan {requests.from ?? 0}–{requests.to ?? 0} dari {requests.total} pengajuan
              </p>
              <Pagination page={requests} className="mt-2" />
            </>
          ) : (
            <EmptyState title="Tidak ada pengajuan verifikasi" description="Belum ada pengajuan yang sesuai dengan filter." />
          )}
        </CardContent>
      </Card>

      <Dialog open={Boolean(target)} onOpenChange={(o) => !o && setTarget(null)}>
        <DialogContent>
          <form onSubmit={submit} className="space-y-4">
            <DialogHeader>
              <DialogTitle>{rejecting ? "Tolak" : "Setujui"} verifikasi</DialogTitle>
              <DialogDescription>{target?.business.name}</DialogDescription>
            </DialogHeader>
            <Field
              id="review-note"
              label="Catatan pemeriksaan"
              hint={rejecting ? "Wajib diisi saat menolak" : "Opsional"}
              required={rejecting}
              error={form.errors.review_note}
            >
              <Textarea
                id="review-note"
                rows={3}
                required={rejecting}
                value={form.data.review_note}
                onChange={(e) => form.setData("review_note", e.target.value)}
                placeholder="Catatan atau alasan hasil pemeriksaan"
              />
            </Field>
            <DialogFooter>
              <Button type="button" variant="outline" onClick={() => setTarget(null)}>
                Batal
              </Button>
              <Button type="submit" variant={rejecting ? "destructive" : "success"} disabled={form.processing}>
                {form.processing ? "Menyimpan…" : "Konfirmasi keputusan"}
              </Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>
    </ShellLayout>
  );
}
