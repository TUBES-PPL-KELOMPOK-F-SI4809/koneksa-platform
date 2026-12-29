import type { RouterOutputs } from "@/lib/types-router";
import { useImperativeHandle, useState, type Ref } from "react";
import { usePage } from "@inertiajs/react";
import { useRouter } from "@/lib/navigation";
import { useMutation, useQueryClient } from "@/lib/query";
import { Lock, Save } from "lucide-react";
import { Switch } from "@/components/ui/switch";
import type { PerformanceConfig } from "@/lib/types";
import { toast } from "sonner";
import { Field } from "@/components/koneksa/Field";
import { ImageInput } from "@/modules/media/ImageInput";
import { Button } from "@/components/ui/button";
import { Input, Textarea } from "@/components/ui/input";
import { Select } from "@/components/ui/select";
import {
  COLLAB_TYPES,
  COLLAB_TYPE_LABEL,
  PARTNER_KINDS,
  PARTNER_KIND_LABEL,
  type CollabType,
  type PartnerKind,
} from "@/lib/domain";
import { errorMessage, fieldErrors } from "@/lib/errors";
import { useTRPC } from "@/lib/trpc/client";
import { cn } from "@/lib/utils";

type OrgProfileValues = NonNullable<RouterOutputs["organization"]["mine"]>;

/** Form profil organisasi (FR-04.1 UMKM, FR-16.1/16.2 Mitra). */
export function OrgProfileForm({
  ref,
  type,
  initial,
  redirectTo,
  submitLabel = "Simpan profil",
}: {
  ref?: Ref<{ saveWithPublication: (published: boolean) => Promise<unknown> }>;
  type: "umkm" | "mitra";
  initial?: Partial<OrgProfileValues> | null;
  redirectTo?: string;
  submitLabel?: string;
}) {
  const trpc = useTRPC();
  const qc = useQueryClient();
  const router = useRouter();
  const { categories, currentYear } = usePage<{ categories: string[]; currentYear: number }>().props;
  const [v, setV] = useState({
    name: initial?.name ?? "",
    category: initial?.category ?? (type === "mitra" ? "Lainnya" : ""),
    city: initial?.city ?? "",
    address: initial?.address ?? "",
    description: initial?.description ?? "",
    contactPhone: initial?.contactPhone ?? "",
    logoUrl: initial?.logoUrl ?? "",
    productionCapacity: initial?.productionCapacity ?? "",
    foundedYear: initial?.foundedYear ? String(initial.foundedYear) : "",
    partnerKind: initial?.partnerKind ?? "",
    supportTypes: initial?.supportTypes ?? ([] as CollabType[]),
    supportOffered: initial?.supportOffered ?? "",
  });
  const [perf, setPerf] = useState<PerformanceConfig>(
    initial?.performance ?? { showStats: true, showSales: true, showProducts: true }
  );
  const locked = Boolean(initial?.identityLocked);
  // Sertakan sektor lama agar nilai tersimpan tetap terlihat, termasuk saat terkunci.
  const categoryOptions = [...new Set([...categories, ...(initial?.category ? [initial.category] : [])])];
  const [errors, setErrors] = useState<Record<string, string>>({});
  const set =
    (k: keyof typeof v) =>
    (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>) =>
      setV((s) => ({ ...s, [k]: e.target.value }));

  const save = useMutation(
    trpc.organization.upsertProfile.mutationOptions({
      onSuccess: () => {
        toast.success("Profil tersimpan.");
        qc.invalidateQueries({ queryKey: trpc.organization.pathKey() });
        // Onboarding pindah ke area /app yang layout-nya perlu sesi terbaru dari server;
        // di halaman profil cukup invalidasi cache tanpa merender ulang seluruh halaman.
        if (redirectTo) {
          router.replace(redirectTo);
          router.refresh();
        }
      },
      onError: (err) => {
        setErrors(fieldErrors(err));
        toast.error(errorMessage(err));
      },
    })
  );

  useImperativeHandle(ref, () => ({ saveWithPublication: (published) => persist(published) }));

  function onSubmit(e: React.FormEvent) {
    e.preventDefault();
    void persist().catch(() => {});
  }

  function persist(published?: boolean) {
    setErrors({});
    return save.mutateAsync({
      ...(published === undefined ? {} : { published }),
      name: v.name,
      category: v.category,
      city: v.city,
      address: v.address || null,
      description: v.description,
      contactPhone: v.contactPhone || null,
      logoUrl: v.logoUrl || null,
      productionCapacity: type === "umkm" ? v.productionCapacity || null : null,
      foundedYear: type === "umkm" && v.foundedYear ? Number(v.foundedYear) : null,
      partnerKind: type === "mitra" ? ((v.partnerKind || null) as PartnerKind | null) : null,
      supportTypes: type === "mitra" ? v.supportTypes : [],
      supportOffered: type === "mitra" ? v.supportOffered || null : null,
      ...(type === "umkm" ? { performance: perf } : {}),
    });
  }

  const toggleSupport = (t: CollabType) =>
    setV((s) => ({
      ...s,
      supportTypes: s.supportTypes.includes(t)
        ? s.supportTypes.filter((x) => x !== t)
        : [...s.supportTypes, t],
    }));

  return (
    <form onSubmit={onSubmit} className="grid gap-5 md:grid-cols-2" noValidate>
      {locked ? (
        <p className="flex items-start gap-2 rounded-lg bg-lightprimary p-3 text-sm text-ink md:col-span-2">
          <Lock className="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
          Nama, kategori, dan alamat yang telah disetujui Pemda tetap terkunci. Hubungi Pemda untuk
          peninjauan perubahan identitas.
        </p>
      ) : null}
      <Field
        id="org-name"
        label={type === "umkm" ? "Nama usaha" : "Nama organisasi"}
        required
        error={errors.name}
        className="md:col-span-2"
      >
        <Input
          id="org-name"
          value={v.name}
          onChange={set("name")}
          disabled={locked}
          maxLength={100}
          aria-invalid={!!errors.name}
        />
      </Field>
      {type === "mitra" ? (
        <Field id="org-kind" label="Jenis organisasi" required error={errors.partnerKind}>
          <Select
            id="org-kind"
            value={v.partnerKind}
            onValueChange={(k) => setV((s) => ({ ...s, partnerKind: k }))}
            placeholder="Pilih jenis"
            aria-invalid={!!errors.partnerKind}
            options={PARTNER_KINDS.map((k) => ({ value: k, label: PARTNER_KIND_LABEL[k] }))}
          />
        </Field>
      ) : null}
      <Field
        id="org-category"
        label={type === "umkm" ? "Kategori usaha" : "Sektor"}
        required
        error={errors.category}
      >
        <Select
          id="org-category"
          value={v.category}
          onValueChange={(c) => setV((s) => ({ ...s, category: c }))}
          disabled={locked}
          placeholder="Pilih kategori"
          aria-invalid={!!errors.category}
          options={categoryOptions.map((c) => ({ value: c, label: c }))}
        />
      </Field>
      <Field id="org-city" label="Kota / kabupaten" required error={errors.city}>
        <Input
          id="org-city"
          value={v.city}
          onChange={set("city")}
          placeholder="Contoh: Kota Bandung"
          aria-invalid={!!errors.city}
        />
      </Field>
      {type === "umkm" ? (
        <>
          <Field
            id="org-capacity"
            label="Kapasitas produksi"
            hint="Contoh: 1.200 bungkus / minggu"
            error={errors.productionCapacity}
          >
            <Input
              id="org-capacity"
              value={v.productionCapacity}
              onChange={set("productionCapacity")}
            />
          </Field>
          <Field
            id="org-year"
            label="Tahun berdiri"
            hint={`1950–${currentYear}. Tidak boleh di masa depan.`}
            error={errors.foundedYear}
          >
            <Input
              id="org-year"
              type="number"
              inputMode="numeric"
              min={1950}
              max={currentYear}
              value={v.foundedYear}
              onChange={set("foundedYear")}
              aria-invalid={!!errors.foundedYear}
              aria-describedby={errors.foundedYear ? "org-year-error" : undefined}
            />
          </Field>
        </>
      ) : null}
      <Field
        id="org-desc"
        label="Deskripsi"
        required
        error={errors.description}
        hint="Minimal 20 karakter. Tampil di profil publik."
        className="md:col-span-2"
      >
        <Textarea
          id="org-desc"
          rows={4}
          value={v.description}
          onChange={set("description")}
          maxLength={1500}
          aria-invalid={!!errors.description}
        />
      </Field>
      {type === "mitra" ? (
        <>
          <fieldset className="md:col-span-2">
            <legend className="mb-2 text-sm font-semibold text-ink">
              Jenis dukungan yang ditawarkan
            </legend>
            <div className="flex flex-wrap gap-2">
              {COLLAB_TYPES.map((t) => {
                const on = v.supportTypes.includes(t);
                return (
                  <button
                    key={t}
                    type="button"
                    aria-pressed={on}
                    onClick={() => toggleSupport(t)}
                    className={cn(
                      "rounded-full border px-4 py-2 text-sm font-medium transition",
                      on
                        ? "border-primary bg-primary text-white"
                        : "border-hairline text-ink-muted hover:border-primary hover:text-primary"
                    )}
                  >
                    {COLLAB_TYPE_LABEL[t]}
                  </button>
                );
              })}
            </div>
          </fieldset>
          <Field
            id="org-support"
            label="Rincian dukungan"
            className="md:col-span-2"
            error={errors.supportOffered}
          >
            <Textarea
              id="org-support"
              rows={3}
              value={v.supportOffered}
              onChange={set("supportOffered")}
              maxLength={600}
            />
          </Field>
        </>
      ) : null}
      <Field
        id="org-phone"
        label="Telepon kontak"
        hint="8–20 digit angka, boleh diawali +. Tidak ditampilkan di direktori publik."
        error={errors.contactPhone}
      >
        <Input
          id="org-phone"
          type="tel"
          inputMode="tel"
          value={v.contactPhone}
          onChange={set("contactPhone")}
          maxLength={21}
          aria-invalid={!!errors.contactPhone}
          aria-describedby={errors.contactPhone ? "org-phone-error" : undefined}
        />
      </Field>
      <Field
        id="org-logo"
        label="Logo / foto usaha"
        hint="Opsional. Tempel URL https:// atau unggah file."
        error={errors.logoUrl}
      >
        <ImageInput
          id="org-logo"
          value={v.logoUrl}
          onChange={(x) => setV((p) => ({ ...p, logoUrl: x }))}
          maxSide={800}
          invalid={!!errors.logoUrl}
        />
      </Field>
      <Field
        id="org-address"
        label="Alamat"
        hint="Tidak ditampilkan di direktori publik."
        className="md:col-span-2"
        error={errors.address}
      >
        <Input id="org-address" value={v.address} onChange={set("address")} disabled={locked} />
      </Field>
      {type === "umkm" ? (
        <fieldset className="flex flex-col gap-3 rounded-xl border border-hairline p-4 md:col-span-2">
          <legend className="px-1 text-sm font-semibold text-ink">Indikator performa publik</legend>
          <p className="text-sm text-ink-muted">
            Pilih indikator yang boleh dilihat Mitra Industri dan pengunjung direktori. Data keuangan
            rinci tidak pernah ditampilkan.
          </p>
          {(
            [
              ["showStats", "Tampilkan ringkasan performa"],
              ["showProducts", "Jumlah produk aktif"],
              ["showSales", "Jumlah transaksi penjualan tercatat"],
            ] as const
          ).map(([k, label]) => (
            <label key={k} className="flex items-center justify-between gap-4 text-sm">
              <span className={k !== "showStats" && !perf.showStats ? "text-ink-subtle" : "text-ink"}>{label}</span>
              <Switch
                checked={perf[k]}
                disabled={k !== "showStats" && !perf.showStats}
                onCheckedChange={(c) => setPerf((p) => ({ ...p, [k]: c }))}
                aria-label={label}
              />
            </label>
          ))}
        </fieldset>
      ) : null}
      <div className="flex justify-end md:col-span-2">
        <Button type="submit" size="lg" loading={save.isPending} className="w-full sm:w-auto">
          {!save.isPending ? <Save /> : null} {submitLabel}
        </Button>
      </div>
    </form>
  );
}
