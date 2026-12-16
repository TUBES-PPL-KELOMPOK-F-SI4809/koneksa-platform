import { router } from "@inertiajs/react";
/** Bentuk paginator Laravel (`->paginate()`) yang dikirim controller modul Jira. */
export type Paginated<T> = {
  data: T[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number | null;
  to: number | null;
  links: { url: string | null; label: string; active: boolean }[];
};

export const idr = (v: number | string | null | undefined) =>
  new Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", maximumFractionDigits: 0 }).format(
    Number(v ?? 0),
  );

export const num = (v: number | string | null | undefined) => new Intl.NumberFormat("id-ID").format(Number(v ?? 0));

export const dateTime = (v: string | null | undefined) =>
  v
    ? new Intl.DateTimeFormat("id-ID", { dateStyle: "medium", timeStyle: "short", timeZone: "Asia/Jakarta" }).format(
        new Date(v),
      )
    : "-";

export const dateOnly = (v: string | null | undefined) =>
  v ? new Intl.DateTimeFormat("id-ID", { dateStyle: "medium", timeZone: "Asia/Jakarta" }).format(new Date(v)) : "-";

export const variantLabel = (v: { variant_key: string }) =>
  v.variant_key === "default"
    ? "Varian standar"
    : v.variant_key.replace(/[-_]/g, " ").replace(/^./, (l) => l.toUpperCase());

/** Aksi Inertia sebagai Promise; ditolak bila validasi gagal atau server mem-flash error. */
export function visit(method: "post" | "patch" | "put" | "delete", url: string, data: Record<string, unknown> = {}) {
  return new Promise<void>((resolve, reject) => {
    router.visit(url, {
      method,
      data: data as never,
      preserveScroll: true,
      onError: (errs) => reject(new Error(Object.values(errs)[0] ?? "Gagal menyimpan.")),
      onSuccess: (page) => {
        const err = (page.props as { flash?: { error?: string | null } }).flash?.error;
        if (err) reject(new Error(err));
        else resolve();
      },
    });
  });
}
