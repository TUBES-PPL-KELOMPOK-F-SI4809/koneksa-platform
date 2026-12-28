import { useState, type FormEvent } from "react";
import { Link, router, useForm } from "@inertiajs/react";
import { CalendarCheck, ChevronDown, ChevronUp, Crown, MailQuestion, XCircle } from "lucide-react";
import { EmptyState } from "@/components/koneksa/EmptyState";
import { Field } from "@/components/koneksa/Field";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { Pagination } from "@/components/koneksa/Pagination";
import { StatCard } from "@/components/koneksa/StatCard";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Textarea } from "@/components/ui/input";
import { Select } from "@/components/ui/select";
import ShellLayout from "@/layouts/ShellLayout";
import type { Tone } from "@/lib/domain";
import type { Paginated } from "@/lib/laravel";
import { wib, type ProgramCard } from "@/lib/programs";

type Invitation = {
  id: number;
  status: "pending" | "confirmed" | "accepted" | "rejected";
  invitation_note: string | null;
  invited_by_name: string | null;
  created_at: string;
  responded_at: string | null;
  response_note: string | null;
  program: (ProgramCard & { requirements: string | null; starts_at: string | null }) | null;
};
type Props = {
  invitations: Paginated<Invitation>;
  summary: { total: number; pending: number; confirmed: number; rejected: number };
  filters: { status?: string };
  hasProfile: boolean;
  organizationName: string;
};

const STATUS: Record<string, { label: string; tone: Tone }> = {
  pending: { label: "Menunggu konfirmasi", tone: "warning" },
  confirmed: { label: "Terkonfirmasi hadir", tone: "success" },
  accepted: { label: "Diterima", tone: "success" },
  rejected: { label: "Undangan ditolak", tone: "error" },
};

function InvitationRow({ inv, onRespond }: { inv: Invitation; onRespond: (d: "confirmed" | "rejected") => void }) {
  const [open, setOpen] = useState(false);
  const st = STATUS[inv.status] ?? { label: inv.status, tone: "neutral" as Tone };
  const full = inv.program ? inv.program.remaining_quota <= 0 : false;
  return (
    <li className="py-4">
      <div className="flex flex-wrap items-start gap-3">
        <div className="min-w-0 flex-1 space-y-1.5">
          <h3 className="font-semibold text-ink">
            {inv.program ? (
              <Link href={`/programs/${inv.program.id}`} className="hover:text-primary">
                {inv.program.title}
              </Link>
            ) : (
              "Program dihapus"
            )}
          </h3>
          <div className="flex flex-wrap gap-2">
            <StatusBadge tone="info" dot={false}>
              Undangan VIP
            </StatusBadge>
            <StatusBadge tone="primary" dot={false}>
              {inv.program?.category || "Umum"}
            </StatusBadge>
          </div>
          {inv.program ? (
            <p className="text-xs text-ink-muted">
              Pelaksanaan {wib(inv.program.starts_at)} · sisa kuota {inv.program.remaining_quota}/{inv.program.quota}
            </p>
          ) : null}
        </div>
        <StatusBadge tone={st.tone}>{st.label}</StatusBadge>
        {inv.status === "pending" ? (
          <>
            <Button size="sm" disabled={full} onClick={() => onRespond("confirmed")}>
              Konfirmasi hadir
            </Button>
            <Button size="sm" variant="soft-error" onClick={() => onRespond("rejected")}>
              Tolak
            </Button>
          </>
        ) : null}
        <Button variant="ghost" size="sm" aria-expanded={open} onClick={() => setOpen((o) => !o)}>
          Rincian {open ? <ChevronUp /> : <ChevronDown />}
        </Button>
      </div>
      {open ? (
        <div className="mt-3 grid gap-3 rounded-lg bg-muted/60 p-4 text-sm sm:grid-cols-2">
          <div>
            <p className="font-semibold text-ink">Pesan undangan Pemda</p>
            <p className="text-ink-muted">{inv.invitation_note || "Tidak ada pesan tambahan."}</p>
            <p className="text-xs text-ink-subtle">
              Diundang oleh {inv.invited_by_name ?? "Pemda"} pada {wib(inv.created_at)}
            </p>
          </div>
          <div>
            <p className="font-semibold text-ink">Persyaratan & lokasi</p>
            <p className="text-ink-muted">{inv.program?.requirements || "Tidak ada persyaratan khusus."}</p>
            <p className="text-ink-muted">Lokasi: {inv.program?.location || "Akan diinformasikan"}</p>
          </div>
          {inv.responded_at ? (
            <p className="text-ink-muted sm:col-span-2">
              <strong className="text-ink">Respon Anda ({wib(inv.responded_at)}):</strong>{" "}
              {inv.response_note || "Tidak ada catatan tambahan."}
            </p>
          ) : null}
        </div>
      ) : null}
    </li>
  );
}

function InvitationsContent({
  hasProfile,
  invitations,
  totalSummary,
  onRespond,
}: {
  hasProfile: boolean;
  invitations: Paginated<Invitation>;
  totalSummary: number;
  onRespond: (inv: Invitation, decision: "confirmed" | "rejected") => void;
}) {
  if (!hasProfile) {
    return (
      <EmptyState
        title="Profil organisasi belum dilengkapi"
        description="Lengkapi profil agar dapat menerima dan merespon undangan resmi Pemda."
        action={
          <Button asChild>
            <Link href="/app/profil">Lengkapi profil</Link>
          </Button>
        }
      />
    );
  }

  if (!invitations.data.length) {
    return (
      <EmptyState
        icon={Crown}
        title={totalSummary ? "Undangan tidak ditemukan" : "Belum ada undangan VIP"}
        description={totalSummary ? "Coba pilih filter status lainnya." : "Undangan khusus dari Pemda akan muncul di sini."}
      />
    );
  }

  return (
    <>
      <ul className="divide-y divide-hairline">
        {invitations.data.map((inv) => (
          <InvitationRow key={inv.id} inv={inv} onRespond={(d) => onRespond(inv, d)} />
        ))}
      </ul>
      <Pagination page={invitations} className="mt-4" />
    </>
  );
}

/** FR-26.2: penerima undangan VIP mengonfirmasi atau menolak kehadiran. */
export default function Invitations({ invitations, summary, filters, hasProfile, organizationName }: Props) {
  const [status, setStatus] = useState(filters.status ?? "all");
  const [active, setActive] = useState<Invitation | null>(null);
  const form = useForm({ status: "confirmed", response_note: "" });

  const respond = (inv: Invitation, decision: "confirmed" | "rejected") => {
    form.clearErrors();
    form.setData({ status: decision, response_note: "" });
    setActive(inv);
  };
  const submit = (e: FormEvent) => {
    e.preventDefault();
    if (!active) return;
    form.patch(`/my-invitations/${active.id}/respond`, {
      preserveScroll: true,
      onSuccess: () => {
        setActive(null);
        form.reset();
      },
    });
  };
  const errors = form.errors as Record<string, string | undefined>;

  return (
    <ShellLayout title="Undangan VIP">
      <PageHeader
        title="Undangan khusus (VIP)"
        description={`Undangan resmi Pemerintah Daerah untuk ${organizationName}. Konfirmasi atau tolak kehadiran sesuai jadwal.`}
        crumbs={[{ label: "Dashboard", href: "/app" }, { label: "Undangan VIP" }]}
        icon={Crown}
        actions={
          <Button variant="outline" asChild>
            <Link href="/my-programs">Riwayat pendaftaran</Link>
          </Button>
        }
      />
      <div className="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Total undangan" value={summary.total} icon={Crown} />
        <StatCard label="Menunggu konfirmasi" value={summary.pending} icon={MailQuestion} tone="warning" />
        <StatCard label="Terkonfirmasi hadir" value={summary.confirmed} icon={CalendarCheck} tone="success" />
        <StatCard label="Ditolak" value={summary.rejected} icon={XCircle} tone="error" />
      </div>
      <Card>
        <CardContent>
          <div className="mb-2 flex justify-end">
            <Select
              aria-label="Filter status undangan"
              className="sm:w-60"
              value={status}
              onValueChange={(v) => {
                setStatus(v);
                router.get(
                  "/my-invitations",
                  { status: v !== "all" ? v : undefined },
                  { preserveState: true, preserveScroll: true, replace: true },
                );
              }}
              options={[
                { value: "all", label: "Semua status" },
                { value: "pending", label: "Menunggu konfirmasi" },
                { value: "confirmed", label: "Terkonfirmasi hadir" },
                { value: "rejected", label: "Ditolak" },
              ]}
            />
          </div>
          <InvitationsContent
            hasProfile={hasProfile}
            invitations={invitations}
            totalSummary={summary.total}
            onRespond={respond}
          />
        </CardContent>
      </Card>

      <Dialog open={Boolean(active)} onOpenChange={(o) => !o && !form.processing && setActive(null)}>
        <DialogContent>
          <form onSubmit={submit} className="space-y-4">
            <DialogHeader>
              <DialogTitle>{form.data.status === "confirmed" ? "Konfirmasi kehadiran" : "Tolak undangan"}</DialogTitle>
              <DialogDescription>{active?.program?.title}</DialogDescription>
            </DialogHeader>
            {errors.decision ? (
              <p role="alert" className="rounded-lg bg-lighterror p-3 text-sm text-error">
                {errors.decision}
              </p>
            ) : null}
            <Field id="response-note" label="Catatan untuk Pemda" hint="Opsional" error={errors.response_note || errors.status}>
              <Textarea
                id="response-note"
                rows={3}
                autoFocus
                value={form.data.response_note}
                onChange={(e) => form.setData("response_note", e.target.value)}
              />
            </Field>
            <DialogFooter>
              <Button type="button" variant="outline" onClick={() => setActive(null)} disabled={form.processing}>
                Batal
              </Button>
              <Button
                type="submit"
                variant={form.data.status === "confirmed" ? "default" : "destructive"}
                disabled={form.processing}
              >
                {form.data.status === "confirmed" ? "Konfirmasi hadir" : "Tolak undangan"}
              </Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>
    </ShellLayout>
  );
}
