import { useState } from "react";
import { router } from "@inertiajs/react";
import { KeyRound, Save } from "lucide-react";
import { toast } from "sonner";
import { Field } from "@/components/koneksa/Field";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { ActiveSessionsCard, type SessionRow } from "./components/ActiveSessionsCard";
import { PasswordInput } from "./components/PasswordInput";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { authClient } from "@/lib/auth/client";
import { useMe } from "@/lib/me";
import { usePageProps } from "@/lib/types";

/** FR-01.2, FR-02.1, FR-02.2: profil akun, ganti password, dan sesi multi-perangkat. */
export function AccountSettings({ dashboardHref }: { dashboardHref: string }) {
  const user = useMe();
  const { sessions } = usePageProps<{ sessions: SessionRow[] }>();
  const [name, setName] = useState(user.name);
  const [savingName, setSavingName] = useState(false);
  const [pw, setPw] = useState({ current: "", next: "", confirm: "" });
  const [savingPw, setSavingPw] = useState(false);
  const loadSessions = () => router.reload({ only: ["sessions", "auth"] });

  async function saveName(e: React.FormEvent) {
    e.preventDefault();
    if (name.trim().length < 3) return toast.error("Nama minimal 3 karakter.");
    setSavingName(true);
    const res = await authClient.updateUser({ name: name.trim() });
    setSavingName(false);
    if (res.error) return toast.error("Gagal menyimpan nama.");
    toast.success("Nama diperbarui.");
    // Nama di shell & dashboard dibaca dari shared props auth.me; muat ulang props saja.
    loadSessions();
  }

  async function changePassword(e: React.FormEvent) {
    e.preventDefault();
    if (pw.next.length < 8) return toast.error("Password baru minimal 8 karakter.");
    if (pw.next === pw.current) return toast.error("Password baru harus berbeda dari password lama.");
    if (pw.next !== pw.confirm) return toast.error("Konfirmasi password tidak sama.");
    setSavingPw(true);
    const res = await authClient.changePassword({
      currentPassword: pw.current,
      newPassword: pw.next,
    });
    setSavingPw(false);
    if (res.error) return toast.error(res.error.message || "Password lama salah atau password baru tidak valid.");
    toast.success("Password diganti. Sesi di perangkat lain telah dicabut.");
    setPw({ current: "", next: "", confirm: "" });
    loadSessions();
  }

  function revoke(token: string) {
    router.delete(`/akun/sesi/${token}`, {
      preserveScroll: true,
      onSuccess: () => toast.success("Sesi dicabut."),
      onError: () => toast.error("Gagal mencabut sesi."),
    });
  }

  function revokeOthers() {
    router.delete("/akun/sesi", {
      preserveScroll: true,
      onSuccess: () => toast.success("Semua sesi di perangkat lain dicabut."),
      onError: () => toast.error("Gagal mencabut sesi lain."),
    });
  }

  return (
    <>
      <PageHeader
        title="Pengaturan Akun"
        crumbs={[{ label: "Dashboard", href: dashboardHref }, { label: "Pengaturan Akun" }]}
      />
      <div className="grid gap-6 lg:grid-cols-2">
        <Card>
          <CardHeader>
            <div>
              <CardTitle>Profil akun</CardTitle>
              <CardDescription>Role dan status akun tidak dapat diubah dari sini.</CardDescription>
            </div>
          </CardHeader>
          <CardContent>
            <form onSubmit={saveName} className="flex flex-col gap-4">
              <Field id="acc-name" label="Nama">
                <Input
                  id="acc-name"
                  value={name}
                  onChange={(e) => setName(e.target.value)}
                  maxLength={100}
                />
              </Field>
              <Field id="acc-email" label="Email">
                <div className="flex items-center gap-2">
                  <Input id="acc-email" value={user.email} disabled />
                  <StatusBadge tone={user.emailVerified ? "success" : "warning"}>
                    {user.emailVerified ? "Terverifikasi" : "Belum"}
                  </StatusBadge>
                </div>
              </Field>
              <Button type="submit" loading={savingName} className="self-start">
                {!savingName ? <Save /> : null} Simpan
              </Button>
            </form>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <div>
              <CardTitle>Ganti password</CardTitle>
              <CardDescription>
                Butuh password lama. Sesi di perangkat lain akan dicabut.
              </CardDescription>
            </div>
          </CardHeader>
          <CardContent>
            <form onSubmit={changePassword} className="flex flex-col gap-4">
              <Field id="pw-current" label="Password lama" required>
                <PasswordInput
                  id="pw-current"
                  autoComplete="current-password"
                  value={pw.current}
                  onChange={(e) => setPw({ ...pw, current: e.target.value })}
                />
              </Field>
              <div className="grid gap-4 sm:grid-cols-2">
                <Field id="pw-new" label="Password baru" required>
                  <PasswordInput
                    id="pw-new"
                    autoComplete="new-password"
                    value={pw.next}
                    onChange={(e) => setPw({ ...pw, next: e.target.value })}
                  />
                </Field>
                <Field id="pw-confirm" label="Ulangi" required>
                  <PasswordInput
                    id="pw-confirm"
                    autoComplete="new-password"
                    value={pw.confirm}
                    onChange={(e) => setPw({ ...pw, confirm: e.target.value })}
                  />
                </Field>
              </div>
              <Button
                type="submit"
                loading={savingPw}
                disabled={!pw.current || !pw.next}
                className="self-start"
              >
                {!savingPw ? <KeyRound /> : null} Ganti password
              </Button>
            </form>
          </CardContent>
        </Card>

        <ActiveSessionsCard
          sessions={sessions}
          onRevoke={revoke}
          onRevokeOthers={revokeOthers}
        />
      </div>
    </>
  );
}
