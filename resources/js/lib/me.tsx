import { useEffect, type ReactNode } from "react";
import { router, usePage } from "@inertiajs/react";
import type { OrgType } from "@/lib/domain";

export type MeData = {
  id: string;
  name: string;
  email: string;
  emailVerified: boolean;
  role: "umkm" | "mitra" | "pemda" | "admin";
  accountStatus: string;
  mustChangePassword: boolean;
  org: { id: string; type: OrgType; name: string; slug: string; status: "draft" | "published" } | null;
};

export type SharedProps = {
  auth: { me: MeData | null };
  flash: { success?: string | null; error?: string | null; status?: string | null };
  unreadNotifications: number;
};

/** Data pengguna login dibagikan Laravel lewat shared props Inertia (`auth.me`). */
export function useMe(): MeData {
  const me = usePage<SharedProps>().props.auth.me;
  if (!me) throw new Error("useMe dipakai di halaman tanpa sesi");
  return me;
}

export function useMaybeMe(): MeData | null {
  return usePage<SharedProps>().props.auth.me;
}

/** Kompatibilitas dengan struktur referensi; data sudah tersedia dari shared props. */
export function MeProvider({ children }: { initial?: MeData; children: ReactNode }) {
  return <>{children}</>;
}

export function useMyOrg() {
  const org = useMe().org;
  if (!org) throw new Error("Organisasi belum dibuat");
  return org;
}

/** Guard tampilan; rute Laravel tetap memeriksa role & kepemilikan di server. */
export function OrgTypeGate({ type, children }: { type: OrgType; children: ReactNode }) {
  const org = useMe().org;
  const allowed = org?.type === type;
  useEffect(() => {
    if (!org) router.visit("/onboarding", { replace: true });
    else if (!allowed) router.visit("/app", { replace: true });
  }, [org, allowed]);
  return allowed ? <>{children}</> : null;
}

/** Tujuan default setelah login sesuai role dan status onboarding. */
export function homeFor(me: MeData): string {
  if (me.role === "pemda" || me.role === "admin") return "/pemda";
  if (!me.org) return "/onboarding";
  return "/app";
}
