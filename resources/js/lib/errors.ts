/** Pesan error yang aman ditampilkan ke pengguna (Laravel sudah menyaring detail internal). */
export function errorMessage(err: unknown, fallback = "Terjadi kesalahan. Coba lagi."): string {
  if (err && typeof err === "object") {
    if ("message" in err && typeof err.message === "string" && err.message) return err.message;
    const first = Object.values(err as Record<string, unknown>).find((v) => typeof v === "string");
    if (typeof first === "string" && first) return first;
  }
  return fallback;
}

/** Error per-field dari validasi Form Request Laravel (prop `errors` Inertia). */
export function fieldErrors(err: unknown): Record<string, string> {
  if (!err || typeof err !== "object") return {};
  if ("errors" in err && err.errors && typeof err.errors === "object") return fieldErrors(err.errors);
  const out: Record<string, string> = {};
  for (const [k, v] of Object.entries(err as Record<string, unknown>)) {
    if (typeof v === "string") out[k] = v;
    else if (Array.isArray(v) && typeof v[0] === "string") out[k] = v[0];
  }
  return out;
}
