import { Head, Link, usePage } from "@inertiajs/react";
import { Logo } from "@/components/koneksa/Logo";
import { ThemeToggle } from "@/components/koneksa/ThemeToggle";

const TITLES: Record<number, string> = {
  403: "Akses ditolak",
  404: "Halaman tidak ditemukan",
  405: "Aksi tidak diizinkan",
  419: "Sesi berakhir",
  429: "Terlalu banyak permintaan",
  500: "Terjadi kesalahan",
  503: "Sedang pemeliharaan",
};

const DEFAULTS: Record<number, string> = {
  403: "Role Anda tidak memiliki izin untuk mengakses halaman ini.",
  404: "Halaman yang Anda cari tidak ada atau sudah dipindahkan.",
  405: "Halaman ini tidak dapat dibuka dengan cara tersebut. Kembali lalu gunakan tombol di aplikasi.",
  419: "Sesi Anda sudah berakhir. Muat ulang halaman lalu coba lagi.",
  429: "Anda terlalu sering mencoba. Tunggu sebentar lalu coba lagi.",
  500: "Terjadi gangguan di sisi kami. Silakan coba lagi beberapa saat lagi.",
  503: "Layanan sedang dipelihara. Silakan kembali beberapa saat lagi.",
};

type Props = {
  status: number;
  message?: string;
};

export default function ErrorPage({ status, message = "" }: Props) {
  const { auth } = usePage<{ auth?: { me?: { role?: string } | null } }>().props;
  const title = TITLES[status] ?? "Terjadi kesalahan";
  const cleaned = message.replace(/^Akses ditolak:\s*/i, "").trim();
  const description = cleaned
    ? cleaned.charAt(0).toUpperCase() + cleaned.slice(1)
    : (DEFAULTS[status] ?? DEFAULTS[500]);

  const signedIn = Boolean(auth?.me);
  const homeHref = signedIn ? "/dashboard" : "/";
  const homeLabel = signedIn ? "Ke Dashboard" : "Ke Beranda";

  const goBack = () => {
    if (window.history.length > 1) {
      window.history.back();
    } else {
      window.location.href = homeHref;
    }
  };

  return (
    <>
      <Head title={`${status} · ${title}`} />
      <div className="flex min-h-dvh flex-col bg-canvas text-ink">
        <header className="flex items-center justify-between px-4 py-4 sm:px-8">
          <Link href="/" aria-label="KONEKSA beranda">
            <Logo />
          </Link>
          <ThemeToggle />
        </header>

        <main className="flex flex-1 items-center justify-center px-4 pb-16">
          <div className="w-full max-w-md rounded-2xl border border-hairline bg-card p-8 text-center shadow-card">
            <p className="font-mono text-5xl font-bold text-brand-ink tabular-nums">{status}</p>
            <h1 className="mt-3 text-xl font-bold text-ink">{title}</h1>
            <p className="mt-2 text-sm text-ink-muted">{description}</p>

            <div className="mt-6 flex flex-col-reverse justify-center gap-3 sm:flex-row">
              <button
                type="button"
                onClick={goBack}
                className="inline-flex h-11 items-center justify-center rounded-full border border-hairline px-5 text-sm font-semibold text-ink transition hover:bg-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
              >
                Kembali
              </button>
              <a
                href={homeHref}
                className="inline-flex h-11 items-center justify-center rounded-full bg-primary px-5 text-sm font-semibold text-primary-foreground transition hover:bg-primary-emphasis focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
              >
                {homeLabel}
              </a>
            </div>
          </div>
        </main>
      </div>
    </>
  );
}
