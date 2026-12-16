import { useState, type FormEvent } from "react";
import { Link, router, useForm } from "@inertiajs/react";
import { LifeBuoy, Pencil } from "lucide-react";
import { EmptyState } from "@/components/koneksa/EmptyState";
import { Field } from "@/components/koneksa/Field";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { Pagination } from "@/components/koneksa/Pagination";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Textarea } from "@/components/ui/input";
import { Select } from "@/components/ui/select";
import ShellLayout from "@/layouts/ShellLayout";
import type { Tone } from "@/lib/domain";
import type { Paginated } from "@/lib/laravel";
import { wib } from "@/lib/programs";

type Item = {
  id: number;
  status: "pending" | "in_progress" | "resolved" | "closed";
  collaboration_proposal_id: number;
  issue_description: string;
  follow_up_note: string | null;
  created_at: string;
  resolved_at: string | null;
  requester: { name: string } | null;
  handler: { name: string } | null;
};

const STATUS: Record<Item["status"], { label: string; tone: Tone }> = {
  pending: { label: "Menunggu", tone: "warning" },
  in_progress: { label: "Sedang ditangani", tone: "info" },
  resolved: { label: "Selesai", tone: "success" },
  closed: { label: "Ditutup", tone: "neutral" },
};

/** FR-28.2: Pemda meninjau permintaan mediasi, mencatat tindak lanjut, dan memperbarui status. */
export default function MediationIndex({ mediationRequests, filters }: { mediationRequests: Paginated<Item>; filters: { status?: string } }) {
  const [status, setStatus] = useState(filters.status ?? "all");
  const [target, setTarget] = useState<Item | null>(null);
  const form = useForm({ status: "in_progress", follow_up_note: "" });

  const open = (item: Item) => {
    form.clearErrors();
    form.setData({ status: item.status === "pending" ? "in_progress" : item.status, follow_up_note: item.follow_up_note ?? "" });
    setTarget(item);
  };
  const submit = (e: FormEvent) => {
    e.preventDefault();
    if (!target) return;
    form.patch(`/pemda/mediation/${target.id}`, { preserveScroll: true, onSuccess: () => setTarget(null) });
  };

  return (
    <ShellLayout title="Mediasi kemitraan">
      <PageHeader
        title="Fasilitasi & mediasi kemitraan"
        description="Pantau kendala kemitraan yang diajukan UMKM dan Mitra Industri, lalu catat tindak lanjut penyelesaiannya."
        crumbs={[{ label: "Monitoring", href: "/pemda" }, { label: "Mediasi" }]}
        icon={LifeBuoy}
      />
      <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
        <StatusBadge tone="primary">{mediationRequests.total} pengajuan</StatusBadge>
        <Select
          aria-label="Filter status mediasi"
          className="sm:w-60"
          value={status}
          onValueChange={(v) => {
            setStatus(v);
            router.get(
              "/pemda/mediation",
              { status: v !== "all" ? v : undefined },
              { preserveState: true, preserveScroll: true, replace: true },
            );
          }}
          options={[
            { value: "all", label: "Semua status" },
            ...(Object.keys(STATUS) as Item["status"][]).map((k) => ({ value: k, label: STATUS[k].label })),
          ]}
        />
      </div>
      {mediationRequests.data.length ? (
        <>
          <div className="space-y-4">
            {mediationRequests.data.map((m) => (
              <Card key={m.id}>
                <CardContent className="space-y-3">
                  <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                      <h3 className="font-semibold text-ink">Pengajuan mediasi #{m.id}</h3>
                      <p className="text-xs text-ink-muted">
                        {m.requester?.name ?? "Pengguna tidak tersedia"} · {wib(m.created_at)} ·{" "}
                        <Link href={`/pemda/kemitraan/${m.collaboration_proposal_id}`} className="text-primary hover:underline">
                          Kemitraan #{m.collaboration_proposal_id}
                        </Link>
                      </p>
                    </div>
                    <div className="flex items-center gap-2">
                      <StatusBadge tone={STATUS[m.status].tone}>{STATUS[m.status].label}</StatusBadge>
                      <Button size="sm" variant="outline" onClick={() => open(m)}>
                        <Pencil /> Perbarui
                      </Button>
                    </div>
                  </div>
                  <div className="rounded-lg bg-muted/60 p-3 text-sm">
                    <p className="font-semibold text-ink">Deskripsi kendala</p>
                    <p className="whitespace-pre-line text-ink-muted">{m.issue_description}</p>
                  </div>
                  {m.follow_up_note ? (
                    <div className="rounded-lg bg-lightinfo p-3 text-sm">
                      <p className="font-semibold text-ink">Catatan tindak lanjut</p>
                      <p className="whitespace-pre-line text-ink-muted">{m.follow_up_note}</p>
                    </div>
                  ) : null}
                  <p className="text-xs text-ink-subtle">
                    Petugas: {m.handler?.name ?? "Belum ditugaskan"}
                    {m.resolved_at ? ` · diselesaikan ${wib(m.resolved_at)}` : ""}
                  </p>
                </CardContent>
              </Card>
            ))}
          </div>
          <Pagination page={mediationRequests} className="mt-6" />
        </>
      ) : (
        <EmptyState
          icon={LifeBuoy}
          title="Belum ada pengajuan mediasi"
          description="Pengajuan fasilitasi dari UMKM atau Mitra Industri akan muncul di sini."
        />
      )}

      <Dialog open={Boolean(target)} onOpenChange={(o) => !o && !form.processing && setTarget(null)}>
        <DialogContent>
          <form onSubmit={submit} className="space-y-4">
            <DialogHeader>
              <DialogTitle>Perbarui penanganan</DialogTitle>
              <DialogDescription>Pengajuan mediasi #{target?.id}</DialogDescription>
            </DialogHeader>
            <Field id="med-status" label="Status penanganan" required error={form.errors.status}>
              <Select
                id="med-status"
                value={form.data.status}
                onValueChange={(v) => form.setData("status", v)}
                options={[
                  { value: "in_progress", label: "Sedang ditangani" },
                  { value: "resolved", label: "Selesai" },
                  { value: "closed", label: "Ditutup" },
                ]}
              />
            </Field>
            <Field id="med-note" label="Catatan tindak lanjut" error={form.errors.follow_up_note}>
              <Textarea
                id="med-note"
                rows={4}
                value={form.data.follow_up_note}
                onChange={(e) => form.setData("follow_up_note", e.target.value)}
              />
            </Field>
            <DialogFooter>
              <Button type="button" variant="outline" onClick={() => setTarget(null)} disabled={form.processing}>
                Batal
              </Button>
              <Button type="submit" disabled={form.processing}>
                Simpan
              </Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>
    </ShellLayout>
  );
}
