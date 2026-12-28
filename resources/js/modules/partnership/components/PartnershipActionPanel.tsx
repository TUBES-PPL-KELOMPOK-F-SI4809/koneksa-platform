import { useMutation, useQueryClient } from "@/lib/query";
import {
  AlertTriangle,
  Check,
  CheckCircle2,
  ClipboardCheck,
  Clock4,
  Eye,
  FileSignature,
  LineChart,
  Megaphone,
  PenLine,
  Plus,
  Trophy,
  X,
} from "lucide-react";
import { toast } from "sonner";
import { ConfirmDialog } from "@/components/koneksa/ConfirmDialog";
import { Button } from "@/components/ui/button";
import { errorMessage } from "@/lib/errors";
import { daysSince, formatDateId, timeAgo } from "@/lib/format";
import { useTRPC } from "@/lib/trpc/client";
import type { RouterOutputs } from "@/lib/types-router";
import { AgreementDialog, CompletionDialog, ProgressDialog } from "./forms";
import { ActionBox, CancelButton } from "./parts";

type PartnershipData = RouterOutputs["partnership"]["get"];
type AgreementVersion = PartnershipData["versions"][number];

function resolveOrgName(
  p: Pick<PartnershipData, "umkmOrgId" | "mitraOrgId" | "umkm" | "mitra">,
  orgId: string | null | undefined
) {
  if (orgId === p.umkmOrgId) return p.umkm?.name;
  if (orgId === p.mitraOrgId) return p.mitra?.name;
  return "Sistem";
}

function toAgreementForm(v: AgreementVersion) {
  return {
    summary: v.summary,
    scope: v.scope,
    targets: v.targets,
    startDate: v.startDate,
    endDate: v.endDate,
  };
}

function usePartnershipActions() {
  const trpc = useTRPC();
  const qc = useQueryClient();
  const invalidate = () => qc.invalidateQueries({ queryKey: trpc.partnership.pathKey() });
  const onError = (err: unknown) => toast.error(errorMessage(err));

  const approve = useMutation(
    trpc.partnership.approveAgreement.mutationOptions({
      onSuccess: (r) => {
        toast.success(
          r.status === "ongoing"
            ? "Kedua pihak setuju. Kemitraan kini berjalan!"
            : "Persetujuan Anda tercatat."
        );
        invalidate();
      },
      onError,
    })
  );
  const approveCompletion = useMutation(
    trpc.partnership.approveCompletion.mutationOptions({
      onSuccess: () => {
        toast.success("Penyelesaian dikonfirmasi. Kemitraan selesai.");
        invalidate();
      },
      onError,
    })
  );
  const rejectCompletion = useMutation(
    trpc.partnership.rejectCompletion.mutationOptions({
      onSuccess: () => {
        toast.success("Klaim penyelesaian ditolak; kemitraan kembali berjalan.");
        invalidate();
      },
      onError,
    })
  );
  const remind = useMutation(
    trpc.monitoring.remind.mutationOptions({
      onSuccess: () => {
        toast.success("Pengingat terkirim ke UMKM dan Mitra.");
        invalidate();
      },
      onError,
    })
  );
  const cancel = useMutation(
    trpc.partnership.cancel.mutationOptions({
      onSuccess: () => {
        toast.success("Kemitraan dibatalkan.");
        invalidate();
      },
      onError,
    })
  );

  return { approve, approveCompletion, rejectCompletion, remind, cancel };
}

function DraftingAction({
  partnershipId,
  onCancel,
}: {
  partnershipId: string;
  onCancel: (reason: string) => Promise<unknown>;
}) {
  return (
    <ActionBox
      tone="info"
      icon={PenLine}
      title="Susun kesepakatan"
      text="Tuliskan ringkasan, ruang lingkup, periode, dan target. Pihak lain akan meninjau dan menyetujuinya."
    >
      <AgreementDialog
        partnershipId={partnershipId}
        nextVersion={1}
        trigger={
          <Button>
            <FileSignature /> Susun kesepakatan
          </Button>
        }
      />
      <CancelButton onConfirm={onCancel} />
    </ActionBox>
  );
}

function AwaitingApprovalAction({
  p,
  current,
  onApprove,
  onCancel,
}: {
  p: PartnershipData;
  current: AgreementVersion;
  onApprove: () => Promise<unknown>;
  onCancel: (reason: string) => Promise<unknown>;
}) {
  const me = p.viewer;
  const currentApprovals = p.approvals.filter(
    (a) => a.subject === "agreement" && a.version === current.version
  );
  const iApproved = Boolean(me.orgId) && currentApprovals.some((a) => a.orgId === me.orgId);

  if (iApproved) {
    const counterpartyOrgId = me.side === "umkm" ? p.mitraOrgId : p.umkmOrgId;
    return (
      <ActionBox
        tone="warning"
        icon={Clock4}
        title={`Menunggu persetujuan ${resolveOrgName(p, counterpartyOrgId)}`}
        text={`Anda sudah menyetujui versi ${current.version}. Kemitraan berjalan otomatis setelah pihak lain menyetujui versi yang sama.`}
      >
        <AgreementDialog
          partnershipId={p.id}
          nextVersion={p.currentVersion + 1}
          initial={toAgreementForm(current)}
          trigger={
            <Button variant="outline">
              <PenLine /> Revisi
            </Button>
          }
        />
        <CancelButton onConfirm={onCancel} />
      </ActionBox>
    );
  }

  return (
    <ActionBox
      tone="warning"
      icon={FileSignature}
      title={`Tinjau kesepakatan versi ${current.version}`}
      text="Setujui jika isi sudah sesuai, atau ajukan revisi (versi baru; persetujuan lama tidak berlaku)."
    >
      <ConfirmDialog
        title={`Setujui kesepakatan versi ${current.version}?`}
        description="Persetujuan dicatat dengan identitas dan waktu Anda. Jika pihak lain sudah setuju, kemitraan langsung berjalan."
        confirmLabel="Setujui"
        onConfirm={onApprove}
        trigger={
          <Button variant="success">
            <Check /> Setujui versi {current.version}
          </Button>
        }
      />
      <AgreementDialog
        partnershipId={p.id}
        nextVersion={p.currentVersion + 1}
        initial={toAgreementForm(current)}
        trigger={
          <Button variant="outline">
            <PenLine /> Ajukan revisi
          </Button>
        }
      />
      <CancelButton onConfirm={onCancel} />
    </ActionBox>
  );
}

function OngoingAction({ p }: { p: PartnershipData }) {
  const lastPct = p.progress[0]?.progressPct ?? 0;
  const statusCopy = p.stalled
    ? {
        tone: "error" as const,
        icon: AlertTriangle,
        title: `Tanpa aktivitas ${daysSince(p.lastActivityAt)} hari`,
        text: "Pemda menandai kemitraan ini macet. Catat progres terbaru.",
      }
    : {
        tone: "primary" as const,
        icon: LineChart,
        title: "Kemitraan berjalan",
        text: "Catat progres secara berkala. Ajukan penyelesaian setelah target tercapai.",
      };

  return (
    <ActionBox
      tone={statusCopy.tone}
      icon={statusCopy.icon}
      title={statusCopy.title}
      text={statusCopy.text}
    >
      <ProgressDialog
        partnershipId={p.id}
        lastPct={lastPct}
        trigger={
          <Button>
            <Plus /> Catat progres
          </Button>
        }
      />
      <CompletionDialog
        partnershipId={p.id}
        initial={p.result}
        trigger={
          <Button variant="outline">
            <Trophy /> Ajukan penyelesaian
          </Button>
        }
      />
    </ActionBox>
  );
}

function CompletionRequestedAction({
  p,
  onApproveCompletion,
  onRejectCompletion,
}: {
  p: PartnershipData;
  onApproveCompletion: () => Promise<unknown>;
  onRejectCompletion: (reason: string) => Promise<unknown>;
}) {
  if (p.completionRequestedBy === p.viewer.orgId) {
    return (
      <ActionBox
        tone="secondary"
        icon={Clock4}
        title="Menunggu konfirmasi penyelesaian"
        text="Pihak lain perlu mengonfirmasi hasil. Satu pihak tidak dapat menyelesaikan kemitraan secara sepihak."
      />
    );
  }

  return (
    <ActionBox
      tone="secondary"
      icon={ClipboardCheck}
      title="Konfirmasi penyelesaian"
      text={`${resolveOrgName(p, p.completionRequestedBy)} mengajukan penyelesaian. Tinjau tab Hasil sebelum mengonfirmasi.`}
    >
      <ConfirmDialog
        title="Konfirmasi kemitraan selesai?"
        description="Status akan menjadi selesai dan tidak dapat diubah lagi."
        confirmLabel="Konfirmasi selesai"
        onConfirm={onApproveCompletion}
        trigger={
          <Button variant="success">
            <CheckCircle2 /> Konfirmasi selesai
          </Button>
        }
      />
      <ConfirmDialog
        title="Tolak klaim penyelesaian?"
        description="Kemitraan kembali berstatus berjalan. Jelaskan apa yang belum tercapai."
        confirmLabel="Tolak"
        tone="destructive"
        reasonLabel="Alasan"
        onConfirm={onRejectCompletion}
        trigger={
          <Button variant="soft-error">
            <X /> Tolak
          </Button>
        }
      />
    </ActionBox>
  );
}

function CompletedAction({ completedAt }: { completedAt: string | null }) {
  const completedDate = completedAt ? formatDateId(completedAt) : "-";
  return (
    <ActionBox
      tone="success"
      icon={Trophy}
      title="Kemitraan selesai"
      text={`Dikonfirmasi kedua pihak pada ${completedDate}.`}
    />
  );
}

function ReadOnlyAction({
  p,
  onRemind,
}: {
  p: PartnershipData;
  onRemind: (message: string) => Promise<unknown>;
}) {
  if (p.status === "completed" || p.status === "cancelled") {
    return (
      <ActionBox
        tone="info"
        icon={Eye}
        title="Mode pemantauan (read-only)"
        text="Petugas Pemda dapat melihat kesepakatan, progres, dan hasil, tetapi tidak dapat mengubah kemitraan."
      />
    );
  }

  const lastReminder = [...p.timeline].reverse().find((e) => e.action === "pemda.remind");
  const header = p.stalled
    ? {
        tone: "error" as const,
        icon: AlertTriangle,
        title: `Kemitraan macet ${daysSince(p.lastActivityAt)} hari`,
        buttonVariant: "default" as const,
      }
    : {
        tone: "info" as const,
        icon: Eye,
        title: "Mode pemantauan (read-only)",
        buttonVariant: "outline" as const,
      };
  const reminderText = lastReminder
    ? `Pengingat terakhir dikirim ${timeAgo(lastReminder.createdAt)}. Pemda tidak dapat mengubah kemitraan, tetapi dapat mengirim pengingat ke kedua pihak.`
    : "Pemda tidak dapat mengubah kemitraan, tetapi dapat mengirim pengingat ke UMKM dan Mitra untuk menindaklanjuti.";

  return (
    <ActionBox tone={header.tone} icon={header.icon} title={header.title} text={reminderText}>
      <ConfirmDialog
        title="Kirim pengingat ke kedua pihak?"
        description={`${p.umkm?.name} dan ${p.mitra?.name} menerima notifikasi berisi pesan ini. Status kemitraan tidak berubah; maksimal satu pengingat per 24 jam.`}
        confirmLabel="Kirim pengingat"
        reasonLabel="Pesan untuk UMKM & Mitra"
        onConfirm={onRemind}
        trigger={
          <Button variant={header.buttonVariant}>
            <Megaphone /> Kirim pengingat
          </Button>
        }
      />
    </ActionBox>
  );
}

/** Panel aksi kontekstual sesuai status kemitraan dan peran pengguna. */
export function PartnershipActionPanel({ p }: { p: PartnershipData }) {
  const { approve, approveCompletion, rejectCompletion, remind, cancel } = usePartnershipActions();

  if (p.viewer.readOnly) {
    return (
      <ReadOnlyAction
        p={p}
        onRemind={(message) => remind.mutateAsync({ partnershipId: p.id, message })}
      />
    );
  }

  const handleCancel = (reason: string) => cancel.mutateAsync({ id: p.id, reason });

  switch (p.status) {
    case "drafting":
      return <DraftingAction partnershipId={p.id} onCancel={handleCancel} />;
    case "awaiting_approval": {
      const current = p.versions.find((v) => v.version === p.currentVersion) ?? null;
      if (!current) return null;
      return (
        <AwaitingApprovalAction
          p={p}
          current={current}
          onApprove={() => approve.mutateAsync({ id: p.id, version: current.version })}
          onCancel={handleCancel}
        />
      );
    }
    case "ongoing":
      return <OngoingAction p={p} />;
    case "completion_requested":
      return (
        <CompletionRequestedAction
          p={p}
          onApproveCompletion={() => approveCompletion.mutateAsync({ id: p.id })}
          onRejectCompletion={(reason) => rejectCompletion.mutateAsync({ id: p.id, reason })}
        />
      );
    case "completed":
      return <CompletedAction completedAt={p.completedAt} />;
    default:
      return null;
  }
}
