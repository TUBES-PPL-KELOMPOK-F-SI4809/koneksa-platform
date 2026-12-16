/** Tanpa cache client, pencarian entitas di cache selalu kosong; halaman memakai props. */
export function findById<T>(_qc: unknown, _keys: unknown[], _id: string): T | undefined {
  return undefined;
}

/** Prefetch saat hover tidak diperlukan pada Inertia; kembalikan props kosong. */
export function intentProps(_run: () => void) {
  return {};
}
