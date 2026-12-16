import { type FormEvent } from "react";
import { useForm } from "@inertiajs/react";
import { Field } from "@/components/koneksa/Field";
import { Button } from "@/components/ui/button";
import { DialogFooter } from "@/components/ui/dialog";
import { Input, Textarea } from "@/components/ui/input";
import { Select } from "@/components/ui/select";
import type { ProgramCard } from "@/lib/programs";

/** ISO → nilai input datetime-local dalam WIB. */
function toWibInput(iso: string | null | undefined) {
  if (!iso) return "";
  const d = new Date(iso);
  if (Number.isNaN(d.getTime())) return "";
  const p = Object.fromEntries(
    new Intl.DateTimeFormat("en-CA", {
      timeZone: "Asia/Jakarta",
      year: "numeric",
      month: "2-digit",
      day: "2-digit",
      hour: "2-digit",
      minute: "2-digit",
      hour12: false,
    })
      .formatToParts(d)
      .map((x) => [x.type, x.value]),
  );
  return `${p.year}-${p.month}-${p.day}T${p.hour === "24" ? "00" : p.hour}:${p.minute}`;
}
const toWibIso = (v: string) => (/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/.test(v) ? `${v}:00+07:00` : v);

export type ProgramFull = ProgramCard & { requirements: string | null; creator_name?: string | null };

/** FR-13: form buat/ubah program Pemda (jadwal dalam WIB). */
export function ProgramForm({
  program,
  categories,
  targetOptions,
  onDone,
}: {
  program: ProgramFull | null;
  categories: string[];
  targetOptions: { value: string; label: string }[];
  onDone: () => void;
}) {
  const choices = program?.category && !categories.includes(program.category) ? [program.category, ...categories] : categories;
  const form = useForm({
    title: program?.title ?? "",
    category: program?.category ?? categories[0] ?? "Pelatihan",
    target_participant: program?.target_participant ?? "umkm",
    quota: String(program?.quota ?? 30),
    location: program?.location ?? "",
    description: program?.description ?? "",
    requirements: program?.requirements ?? "",
    registration_opens_at: toWibInput(program?.registration_opens_at),
    registration_closes_at: toWibInput(program?.registration_closes_at),
    starts_at: toWibInput(program?.starts_at),
    ends_at: toWibInput(program?.ends_at),
    status: program?.status ?? "draft",
  });
  type K = keyof typeof form.data;
  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.transform((d) => ({
      ...d,
      quota: Number(d.quota),
      registration_opens_at: toWibIso(d.registration_opens_at),
      registration_closes_at: toWibIso(d.registration_closes_at),
      starts_at: toWibIso(d.starts_at),
      ends_at: toWibIso(d.ends_at),
    }));
    const opts = { preserveScroll: true, onSuccess: onDone };
    if (program) form.put(`/pemda/programs/${program.id}`, opts);
    else form.post("/pemda/programs", opts);
  };
  const text = (k: K, label: string, props: Record<string, unknown> = {}) => (
    <Field id={`program-${k}`} label={label} required={Boolean(props.required)} error={form.errors[k]}>
      <Input
        id={`program-${k}`}
        value={form.data[k]}
        onChange={(e) => form.setData(k, e.target.value)}
        disabled={form.processing}
        aria-invalid={!!form.errors[k]}
        {...props}
      />
    </Field>
  );

  return (
    <form onSubmit={submit} className="flex flex-col gap-4">
      {text("title", "Judul program / event", { required: true, maxLength: 200, placeholder: "Pelatihan Ekspor & Digital Marketing UMKM" })}
      <div className="grid gap-4 sm:grid-cols-3">
        <Field id="program-category" label="Kategori" required error={form.errors.category}>
          <Select
            id="program-category"
            value={form.data.category}
            onValueChange={(v) => form.setData("category", v)}
            options={choices.map((c) => ({ value: c, label: c }))}
          />
        </Field>
        <Field id="program-target_participant" label="Sasaran peserta" required error={form.errors.target_participant}>
          <Select
            id="program-target_participant"
            value={form.data.target_participant}
            onValueChange={(v) => form.setData("target_participant", v as typeof form.data.target_participant)}
            options={targetOptions}
          />
        </Field>
        {text("quota", "Kuota", { required: true, type: "number", min: Math.max(1, program?.accepted_count ?? 0) })}
      </div>
      {text("location", "Lokasi / media pelaksanaan", { maxLength: 255 })}
      <Field id="program-description" label="Deskripsi" required error={form.errors.description}>
        <Textarea
          id="program-description"
          rows={4}
          required
          maxLength={10000}
          value={form.data.description}
          onChange={(e) => form.setData("description", e.target.value)}
        />
      </Field>
      <Field id="program-requirements" label="Persyaratan peserta" error={form.errors.requirements}>
        <Textarea
          id="program-requirements"
          rows={3}
          maxLength={10000}
          value={form.data.requirements}
          onChange={(e) => form.setData("requirements", e.target.value)}
        />
      </Field>
      <div className="grid gap-4 sm:grid-cols-2">
        {text("registration_opens_at", "Buka pendaftaran (WIB)", { required: true, type: "datetime-local" })}
        {text("registration_closes_at", "Tutup pendaftaran (WIB)", { required: true, type: "datetime-local" })}
        {text("starts_at", "Mulai kegiatan (WIB)", { required: true, type: "datetime-local" })}
        {text("ends_at", "Selesai kegiatan (WIB)", { required: true, type: "datetime-local" })}
      </div>
      <Field id="program-status" label="Status publikasi" error={form.errors.status}>
        <Select
          id="program-status"
          value={form.data.status}
          onValueChange={(v) => form.setData("status", v as typeof form.data.status)}
          options={[
            { value: "draft", label: "Draf" },
            { value: "published", label: "Dipublikasikan" },
            { value: "closed", label: "Ditutup" },
          ]}
        />
      </Field>
      <DialogFooter>
        <Button type="button" variant="outline" onClick={onDone} disabled={form.processing}>
          Batal
        </Button>
        <Button type="submit" disabled={form.processing}>
          {program ? "Simpan perubahan" : "Buat program"}
        </Button>
      </DialogFooter>
    </form>
  );
}
