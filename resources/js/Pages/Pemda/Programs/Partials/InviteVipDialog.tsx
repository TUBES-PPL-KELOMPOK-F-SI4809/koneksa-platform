import { useMemo, useState, type FormEvent } from "react";
import { useForm } from "@inertiajs/react";
import { toast } from "sonner";
import { Field } from "@/components/koneksa/Field";
import { Button } from "@/components/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Input, Textarea } from "@/components/ui/input";
import { Select } from "@/components/ui/select";
import type { ProgramTarget } from "@/lib/programs";

export type Candidate = { id: number; name: string; subtitle?: string | null; is_verified?: boolean };

const PARTICIPANT_TYPE_OPTIONS: Record<ProgramTarget, { value: string; label: string }[]> = {
  both: [
    { value: "umkm", label: "UMKM" },
    { value: "mitra", label: "Mitra Industri" },
  ],
  mitra: [{ value: "mitra", label: "Mitra Industri" }],
  umkm: [{ value: "umkm", label: "UMKM" }],
};

/** FR-27: undangan khusus (VIP) untuk UMKM/Mitra sesuai sasaran program. */
export function InviteVipDialog({
  open,
  onOpenChange,
  program,
  candidates,
}: {
  open: boolean;
  onOpenChange: (o: boolean) => void;
  program: { id: number; title: string; target_participant: ProgramTarget; remaining_quota: number };
  candidates: { umkm?: Candidate[]; mitra?: Candidate[] };
}) {
  const types = PARTICIPANT_TYPE_OPTIONS[program.target_participant];
  const form = useForm({ participant_type: types[0].value, organization_id: "", invitation_note: "" });
  const [q, setQ] = useState("");
  const list = useMemo(() => {
    const all = candidates[form.data.participant_type as "umkm" | "mitra"] ?? [];
    const s = q.trim().toLowerCase();
    return s ? all.filter((c) => c.name.toLowerCase().includes(s) || c.subtitle?.toLowerCase().includes(s)) : all;
  }, [candidates, form.data.participant_type, q]);
  const errors = form.errors as Record<string, string | undefined>;

  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.post(`/pemda/programs/${program.id}/invitations`, {
      preserveScroll: true,
      onSuccess: () => {
        form.reset("organization_id", "invitation_note");
        onOpenChange(false);
        toast.success("Undangan VIP terkirim.");
      },
    });
  };

  return (
    <Dialog open={open} onOpenChange={(o) => !form.processing && onOpenChange(o)}>
      <DialogContent>
        <form onSubmit={submit} className="flex flex-col gap-4">
          <DialogHeader>
            <DialogTitle>Undangan khusus (VIP)</DialogTitle>
            <DialogDescription>
              {program.title} · sisa kuota {program.remaining_quota} kursi.
            </DialogDescription>
          </DialogHeader>
          {errors.program || errors.quota ? (
            <p role="alert" className="rounded-lg bg-lighterror p-3 text-sm text-error">
              {errors.program || errors.quota}
            </p>
          ) : null}
          {types.length > 1 ? (
            <Field id="vip-type" label="Jenis peserta" error={form.errors.participant_type}>
              <Select
                id="vip-type"
                value={form.data.participant_type}
                onValueChange={(v) => {
                  form.setData({ ...form.data, participant_type: v, organization_id: "" });
                  setQ("");
                }}
                options={types}
              />
            </Field>
          ) : null}
          <Field id="vip-org" label="Penerima undangan" required error={form.errors.organization_id}>
            <div className="space-y-2">
              <Input type="search" aria-label="Filter kandidat" placeholder="Filter nama usaha atau organisasi" value={q} onChange={(e) => setQ(e.target.value)} />
              <Select
                id="vip-org"
                value={form.data.organization_id}
                onValueChange={(v) => form.setData("organization_id", v)}
                placeholder={list.length ? "Pilih penerima" : "Tidak ada kandidat tersedia"}
                options={list.map((c) => ({
                  value: String(c.id),
                  label: `${c.name}${c.subtitle ? ` (${c.subtitle})` : ""}${c.is_verified ? " · terverifikasi" : ""}`,
                }))}
              />
            </div>
          </Field>
          <Field id="vip-note" label="Pesan undangan" hint="Opsional" error={form.errors.invitation_note}>
            <Textarea
              id="vip-note"
              rows={3}
              maxLength={2000}
              value={form.data.invitation_note}
              onChange={(e) => form.setData("invitation_note", e.target.value)}
            />
          </Field>
          <DialogFooter>
            <Button type="button" variant="outline" onClick={() => onOpenChange(false)} disabled={form.processing}>
              Batal
            </Button>
            <Button type="submit" disabled={form.processing || !form.data.organization_id}>
              Kirim undangan
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  );
}
