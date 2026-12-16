import type { FormEvent } from "react";
import { Link, useForm } from "@inertiajs/react";
import { BadgeCheck, FileCheck2, Send } from "lucide-react";
import { EmptyState } from "@/components/koneksa/EmptyState";
import { Field } from "@/components/koneksa/Field";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Input, Textarea } from "@/components/ui/input";
import ShellLayout from "@/layouts/ShellLayout";

type Request = {
  id: number;
  status: "pending" | "approved" | "rejected";
  submitted_data: { nib?: string; npwp?: string } | null;
  created_at: string;
  reviewed_at: string | null;
  reviewer_name: string | null;
  review_note: string | null;
};
type Props = {
  business: { id: number; name: string; is_verified: boolean } | null;
  hasPending: boolean;
  requests: Request[];
};

const STATUS = {
  approved: { tone: "success", label: "Disetujui" },
  rejected: { tone: "error", label: "Ditolak" },
  pending: { tone: "warning", label: "Menunggu pemeriksaan" },
} as const;

/** FR-21: UMKM mengajukan verifikasi administratif ke Pemda. */
export default function VerificationIndex({ business, hasPending, requests }: Props) {
  const form = useForm<{ nib: string; npwp: string; notes: string; attachment: File | null }>({
    nib: "",
    npwp: "",
    notes: "",
    attachment: null,
  });
  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.post("/umkm/verification", { forceFormData: true, onSuccess: () => form.reset() });
  };
  const errors = form.errors as Record<string, string | undefined>;

  return (
    <ShellLayout title="Verifikasi administratif">
      <PageHeader
        title="Verifikasi administratif"
        description="Status verifikasi adalah hasil pemeriksaan administratif oleh Pemerintah Daerah, bukan sertifikasi legal usaha."
        crumbs={[{ label: "Dashboard", href: "/app" }, { label: "Verifikasi usaha" }]}
        icon={BadgeCheck}
      />
      {!business ? (
        <EmptyState
          title="Profil usaha belum dilengkapi"
          description="Lengkapi identitas usaha terlebih dahulu sebelum mengajukan verifikasi administratif."
          action={
            <Button asChild>
              <Link href="/app/profil">Lengkapi profil</Link>
            </Button>
          }
        />
      ) : (
        <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_420px]">
          {business.is_verified ? (
            <Card className="h-fit bg-lightsuccess">
              <CardContent className="flex items-center gap-4">
                <BadgeCheck className="size-10 text-success" aria-hidden="true" />
                <div className="flex-1">
                  <p className="font-semibold text-ink">Usaha Anda telah terverifikasi</p>
                  <p className="text-sm text-ink-muted">Lencana terverifikasi aktif pada profil publik {business.name}.</p>
                </div>
                <StatusBadge tone="success">Terverifikasi</StatusBadge>
              </CardContent>
            </Card>
          ) : (
            <Card className="h-fit">
              <CardHeader>
                <CardTitle>Formulir pengajuan</CardTitle>
                <CardDescription>
                  Pastikan NIB dan dokumen pendukung sesuai dengan profil usaha <strong>{business.name}</strong>.
                </CardDescription>
              </CardHeader>
              <CardContent>
                {hasPending ? (
                  <div role="status" className="rounded-lg bg-lightwarning p-4 text-sm text-ink">
                    Anda masih memiliki pengajuan berstatus <strong>menunggu pemeriksaan</strong>. Pengajuan baru dapat
                    dikirim setelah pemeriksaan selesai.
                  </div>
                ) : (
                  <form onSubmit={submit} className="space-y-4">
                    <Field id="nib" label="Nomor Induk Berusaha (NIB)" required error={errors.nib}>
                      <Input
                        id="nib"
                        required
                        value={form.data.nib}
                        onChange={(e) => form.setData("nib", e.target.value)}
                        placeholder="Contoh: 1234567890123"
                      />
                    </Field>
                    <Field id="npwp" label="NPWP usaha" hint="Opsional" error={errors.npwp}>
                      <Input
                        id="npwp"
                        value={form.data.npwp}
                        onChange={(e) => form.setData("npwp", e.target.value)}
                        placeholder="Contoh: 01.234.567.8-901.000"
                      />
                    </Field>
                    <Field id="attachment" label="Lampiran dokumen pendukung" hint="PDF/JPG/PNG, maks 2 MB" error={errors.attachment}>
                      <Input
                        id="attachment"
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png"
                        onChange={(e) => form.setData("attachment", e.target.files?.[0] ?? null)}
                      />
                    </Field>
                    <Field id="notes" label="Catatan tambahan" hint="Opsional" error={errors.notes}>
                      <Textarea
                        id="notes"
                        rows={3}
                        value={form.data.notes}
                        onChange={(e) => form.setData("notes", e.target.value)}
                        placeholder="Informasi tambahan untuk petugas pemeriksa Pemda"
                      />
                    </Field>
                    {errors.verification ? (
                      <p role="alert" className="text-sm text-error-emphasis">
                        {errors.verification}
                      </p>
                    ) : null}
                    <Button type="submit" disabled={form.processing}>
                      <Send /> {form.processing ? "Mengirim…" : "Ajukan verifikasi"}
                    </Button>
                  </form>
                )}
              </CardContent>
            </Card>
          )}
          <Card className="h-fit">
            <CardHeader>
              <CardTitle>Riwayat pengajuan</CardTitle>
            </CardHeader>
            <CardContent>
              {requests.length ? (
                <ul className="space-y-3">
                  {requests.map((r) => (
                    <li key={r.id} className="rounded-xl border border-hairline p-4">
                      <div className="flex flex-wrap items-center justify-between gap-2">
                        <p className="text-sm font-semibold text-ink">
                          Pengajuan #{r.id} · NIB {r.submitted_data?.nib ?? "-"}
                        </p>
                        <StatusBadge tone={STATUS[r.status].tone}>{STATUS[r.status].label}</StatusBadge>
                      </div>
                      <p className="mt-1 text-xs text-ink-muted">
                        Diajukan {r.created_at}
                        {r.reviewed_at ? ` · diperiksa ${r.reviewed_at} oleh ${r.reviewer_name ?? "Pemda"}` : ""}
                      </p>
                      {r.review_note ? (
                        <p className="mt-2 text-sm text-ink">
                          <strong>Catatan pemeriksa:</strong> {r.review_note}
                        </p>
                      ) : null}
                    </li>
                  ))}
                </ul>
              ) : (
                <EmptyState
                  icon={FileCheck2}
                  title="Belum ada riwayat pengajuan"
                  description="Ajukan verifikasi administratif untuk melihat status pemeriksaan di sini."
                />
              )}
            </CardContent>
          </Card>
        </div>
      )}
    </ShellLayout>
  );
}
