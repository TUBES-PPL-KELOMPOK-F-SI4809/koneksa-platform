import { useState } from "react";
import { Link } from "@inertiajs/react";
import { useSearchParams } from "@/lib/navigation";
import { CheckCircle2, MailWarning, RefreshCw } from "lucide-react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { router } from "@inertiajs/react";
import { authClient } from "@/lib/auth/client";
import { useMaybeMe } from "@/lib/me";

/** FR-01.1: status verifikasi + kirim ulang. */
export function VerifyEmailView() {
  // Better Auth menambahkan ?error=... bila tautan rusak atau kedaluwarsa.
  const linkError = useSearchParams().get("error");
  const user = useMaybeMe();
  const [busy, setBusy] = useState(false);
  const [checking, setChecking] = useState(false);

  async function resend() {
    if (!user) return;
    setBusy(true);
    const res = await authClient.sendVerificationEmail({
      email: user.email,
      callbackURL: "/verifikasi-email",
    });
    setBusy(false);
    if (res.error) {
      toast.error(
        res.error.status === 429
          ? "Tunggu sebentar sebelum mengirim ulang."
          : "Email gagal dikirim. Coba lagi beberapa saat lagi."
      );
      return;
    }
    toast.success("Tautan verifikasi baru telah dikirim.");
  }

  /** Tautan bisa dibuka di perangkat lain; cookie cache sesi dilewati agar status terbaru terbaca. */
  async function checkStatus() {
    setChecking(true);
    router.reload({
      onSuccess: (page) => {
        const me = (page.props as { auth?: { me?: { emailVerified?: boolean } } }).auth?.me;
        if (!me?.emailVerified) toast.info("Email belum terverifikasi. Buka tautan di email Anda dahulu.");
      },
      onError: () => toast.error("Gagal memeriksa status. Coba lagi."),
      onFinish: () => setChecking(false),
    });
  }

  if (user?.emailVerified) {
    return (
      <div className="rounded-2xl bg-card p-6 text-center shadow-card sm:p-8 dark:border dark:border-hairline">
        <span className="mx-auto flex size-14 items-center justify-center rounded-full bg-lightsuccess text-success-emphasis">
          <CheckCircle2 className="size-7" aria-hidden="true" />
        </span>
        <h1 className="mt-5 text-2xl font-bold text-ink">Email sudah terverifikasi</h1>
        <Button className="mt-6" asChild>
          <Link href="/app">Lanjut ke dashboard</Link>
        </Button>
      </div>
    );
  }


  return (
    <div className="rounded-2xl bg-card p-6 shadow-card sm:p-8 dark:border dark:border-hairline">
      <span className="flex size-14 items-center justify-center rounded-full bg-lightwarning text-warning-emphasis">
        <MailWarning className="size-7" aria-hidden="true" />
      </span>
      <h1 className="mt-5 text-2xl font-bold text-ink">Verifikasi email Anda</h1>
      <p className="mt-2 text-sm text-ink-muted">
        Kami mengirim tautan verifikasi ke{" "}
        <span className="font-semibold text-ink">{user?.email ?? "email Anda"}</span>. Tautan
        berlaku 24 jam. Jika belum masuk, periksa juga folder Spam.
      </p>
      {linkError ? (
        <p
          role="alert"
          className="mt-4 rounded-xl bg-lighterror px-4 py-3 text-sm font-medium text-error-emphasis"
        >
          {linkError === "TOKEN_EXPIRED"
            ? "Tautan verifikasi sudah kedaluwarsa. Kirim ulang untuk mendapatkan tautan baru."
            : "Tautan verifikasi tidak valid. Kirim ulang untuk mendapatkan tautan baru."}
        </p>
      ) : null}
      <div className="mt-5 flex flex-wrap gap-3">
        <Button onClick={checkStatus} loading={checking} disabled={!user}>
          Saya sudah verifikasi
        </Button>
        <Button variant="outline" onClick={resend} loading={busy} disabled={!user}>
          {!busy ? <RefreshCw /> : null} Kirim ulang tautan
        </Button>
      </div>


      <Link
        href="/app"
        className="mt-6 inline-block text-sm font-medium text-primary hover:underline"
      >
        Nanti saja, ke dashboard
      </Link>
    </div>
  );
}
