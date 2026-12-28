import type { FormEvent } from "react";
import { Link, useForm } from "@inertiajs/react";
import { Field } from "@/components/koneksa/Field";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Textarea } from "@/components/ui/input";
import { Progress } from "@/components/ui/progress";
import AdaptiveLayout from "@/layouts/AdaptiveLayout";
import { applicationStatus, programStatus, quotaPercent, TARGET_LABEL, wib, type ProgramCard } from "@/lib/programs";

type ProgramDetail = ProgramCard & { requirements: string | null; creator_name: string | null };

type MyApplication = {
  status: string;
  entry_type: "general" | "vip_invitation";
  created_at: string;
  application_note: string | null;
  review_note: string | null;
};

type Eligibility = {
  eligible: boolean;
  reason?: string;
  code?: string;
  profile_route?: string | null;
};

type Props = {
  program: ProgramDetail;
  myApplication: MyApplication | null;
  eligibility: Eligibility;
};

const ENTRY_TYPE_LABEL: Record<MyApplication["entry_type"], string> = {
  vip_invitation: "undangan khusus (VIP)",
  general: "pendaftaran umum",
};

const VIP_ACTION_LABEL: Record<string, string> = {
  pending: "Konfirmasi / tolak undangan",
};

function vipActionLabel(status: string): string {
  return VIP_ACTION_LABEL[status] ?? "Lihat undangan VIP";
}

function ProgramInfoCard({ program }: { program: ProgramDetail }) {
  const st = programStatus(program);

  return (
    <Card>
      <CardContent className="space-y-4">
        <div className="flex flex-wrap gap-2">
          <StatusBadge tone="primary" dot={false}>
            {program.category || "Umum"}
          </StatusBadge>
          <StatusBadge tone="secondary" dot={false}>
            Sasaran: {TARGET_LABEL[program.target_participant]}
          </StatusBadge>
          <StatusBadge tone={st.tone}>{st.label}</StatusBadge>
        </div>
        <div>
          <h2 className="mb-1 font-semibold text-ink">Deskripsi program</h2>
          <p className="text-sm whitespace-pre-line text-ink-muted">{program.description}</p>
        </div>
        <div>
          <h2 className="mb-1 font-semibold text-ink">Persyaratan peserta</h2>
          <p className="text-sm whitespace-pre-line text-ink-muted">
            {program.requirements || "Tidak ada persyaratan khusus yang dicantumkan."}
          </p>
        </div>
      </CardContent>
    </Card>
  );
}

function ProgramScheduleCard({ program }: { program: ProgramDetail }) {
  const items: [string, string][] = [
    ["Buka pendaftaran", wib(program.registration_opens_at)],
    ["Tutup pendaftaran", wib(program.registration_closes_at)],
    ["Mulai kegiatan", wib(program.starts_at)],
    ["Selesai kegiatan", wib(program.ends_at)],
    ["Lokasi / media", program.location || "Akan diinformasikan lebih lanjut"],
  ];

  return (
    <Card>
      <CardHeader>
        <CardTitle>Jadwal & lokasi</CardTitle>
      </CardHeader>
      <CardContent>
        <dl className="grid gap-3 text-sm sm:grid-cols-2">
          {items.map(([k, v]) => (
            <div key={k}>
              <dt className="text-ink-muted">{k}</dt>
              <dd className="font-medium text-ink">{v}</dd>
            </div>
          ))}
        </dl>
      </CardContent>
    </Card>
  );
}

function ProgramQuotaCard({ program }: { program: ProgramDetail }) {
  return (
    <Card>
      <CardHeader>
        <CardTitle>Kapasitas & kuota</CardTitle>
      </CardHeader>
      <CardContent className="space-y-2">
        <p className="text-3xl font-bold text-ink tabular-nums">
          {program.remaining_quota} <span className="text-sm font-normal text-ink-muted">kursi tersisa</span>
        </p>
        <Progress value={quotaPercent(program)} aria-label="Kuota terisi" />
        <p className="text-xs text-ink-muted tabular-nums">
          {program.accepted_count} / {program.quota} terisi
        </p>
      </CardContent>
    </Card>
  );
}

function ApplicationActions({ application }: { application: MyApplication }) {
  return (
    <div className="flex flex-col gap-2">
      {application.entry_type === "vip_invitation" ? (
        <Button asChild>
          <Link href="/my-invitations">{vipActionLabel(application.status)}</Link>
        </Button>
      ) : null}
      <Button variant="outline" asChild>
        <Link href="/my-programs">Pantau riwayat pendaftaran</Link>
      </Button>
    </div>
  );
}

function AppliedStatusDetails({ application }: { application: MyApplication }) {
  const status = applicationStatus(application.status);
  const entryLabel = ENTRY_TYPE_LABEL[application.entry_type] ?? "pendaftaran umum";

  return (
    <>
      <StatusBadge tone={status.tone}>{status.label}</StatusBadge>
      <p className="text-ink-muted">
        Jalur <strong className="text-ink">{entryLabel}</strong> · dikirim {wib(application.created_at)}
      </p>
      {application.application_note ? (
        <p>
          <strong>Catatan Anda:</strong> {application.application_note}
        </p>
      ) : null}
      {application.review_note ? (
        <p>
          <strong>Catatan peninjau Pemda:</strong> {application.review_note}
        </p>
      ) : null}
      <ApplicationActions application={application} />
    </>
  );
}

function ApplicationForm({ programId }: { programId: number }) {
  const form = useForm({ application_note: "" });
  const errors = form.errors as Record<string, string | undefined>;
  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.post(`/programs/${programId}/apply`, { preserveScroll: true, onSuccess: () => form.reset() });
  };

  return (
    <form onSubmit={submit} className="space-y-3">
      <p className="text-ink-muted">Organisasi Anda memenuhi syarat untuk mendaftar.</p>
      <Field
        id="application_note"
        label="Catatan pendaftaran"
        hint="Opsional"
        error={errors.application_note || errors.program}
      >
        <Textarea
          id="application_note"
          rows={3}
          maxLength={5000}
          value={form.data.application_note}
          onChange={(e) => form.setData("application_note", e.target.value)}
          placeholder="Contoh: kami siap mengirim penanggung jawab usaha pada seluruh sesi."
          disabled={form.processing}
        />
      </Field>
      <Button type="submit" className="w-full" disabled={form.processing}>
        {form.processing ? "Mengirim…" : "Daftar program sekarang"}
      </Button>
    </form>
  );
}

function IneligibleActions({ eligibility, programId }: { eligibility: Eligibility; programId: number }) {
  if (eligibility.code === "unauthenticated") {
    return (
      <div className="flex flex-col gap-2">
        <Button asChild>
          <Link href={`/login?next=/programs/${programId}`}>Masuk untuk mendaftar</Link>
        </Button>
        <Button variant="outline" asChild>
          <Link href="/register">Daftar akun UMKM / Mitra</Link>
        </Button>
      </div>
    );
  }

  if (eligibility.profile_route) {
    return (
      <Button asChild>
        <Link href="/app/profil">Lengkapi profil terlebih dahulu</Link>
      </Button>
    );
  }

  return null;
}

function IneligibleStatus({ eligibility, programId }: { eligibility: Eligibility; programId: number }) {
  return (
    <>
      <p className="text-ink-muted">{eligibility.reason}</p>
      <IneligibleActions eligibility={eligibility} programId={programId} />
    </>
  );
}

function RegistrationStatusBody({
  programId,
  myApplication,
  eligibility,
}: {
  programId: number;
  myApplication: MyApplication | null;
  eligibility: Eligibility;
}) {
  if (myApplication) {
    return <AppliedStatusDetails application={myApplication} />;
  }

  if (eligibility.eligible) {
    return <ApplicationForm programId={programId} />;
  }

  return <IneligibleStatus eligibility={eligibility} programId={programId} />;
}

function RegistrationStatusCard({
  programId,
  myApplication,
  eligibility,
}: {
  programId: number;
  myApplication: MyApplication | null;
  eligibility: Eligibility;
}) {
  return (
    <Card>
      <CardHeader>
        <CardTitle>Status pendaftaran</CardTitle>
      </CardHeader>
      <CardContent className="space-y-3 text-sm">
        <RegistrationStatusBody programId={programId} myApplication={myApplication} eligibility={eligibility} />
      </CardContent>
    </Card>
  );
}

export default function ProgramShow({ program, myApplication, eligibility }: Props) {
  return (
    <AdaptiveLayout title={program.title}>
      <PageHeader
        title={program.title}
        description={`Diselenggarakan oleh ${program.creator_name || "Pemerintah Daerah"}`}
        crumbs={[{ label: "Program Pemda", href: "/programs" }, { label: program.title }]}
      />
      <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
        <div className="space-y-6">
          <ProgramInfoCard program={program} />
          <ProgramScheduleCard program={program} />
        </div>
        <aside className="space-y-6">
          <ProgramQuotaCard program={program} />
          <RegistrationStatusCard programId={program.id} myApplication={myApplication} eligibility={eligibility} />
        </aside>
      </div>
    </AdaptiveLayout>
  );
}
