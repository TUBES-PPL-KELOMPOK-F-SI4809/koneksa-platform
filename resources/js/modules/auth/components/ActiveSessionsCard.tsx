import { LogOut, Monitor, Smartphone } from "lucide-react";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { formatDateTime } from "@/lib/format";

export type SessionRow = {
  id: string;
  token: string;
  current: boolean;
  userAgent?: string | null;
  ipAddress?: string | null;
  createdAt: string;
  updatedAt: string;
};

const BROWSER_RULES: ReadonlyArray<readonly [RegExp, string]> = [
  [/Edg\//, "Edge"],
  [/Chrome\//, "Chrome"],
  [/Firefox\//, "Firefox"],
  [/Safari\//, "Safari"],
];

const OS_RULES: ReadonlyArray<readonly [RegExp, string]> = [
  [/Windows/, "Windows"],
  [/Android/, "Android"],
  [/iPhone|iPad/, "iOS"],
  [/Mac OS/, "macOS"],
  [/Linux/, "Linux"],
];

function matchAgentLabel(
  ua: string,
  rules: ReadonlyArray<readonly [RegExp, string]>,
  fallback: string,
): string {
  return rules.find(([pattern]) => pattern.test(ua))?.[1] ?? fallback;
}

/** Ringkas string User-Agent menjadi label "Browser · OS" yang mudah dibaca. */
export function summarizeAgent(ua?: string | null): string {
  if (!ua) return "Perangkat tidak dikenal";
  const browser = matchAgentLabel(ua, BROWSER_RULES, "Browser");
  const os = matchAgentLabel(ua, OS_RULES, "");
  return os ? `${browser} · ${os}` : browser;
}

function isMobileAgent(ua?: string | null): boolean {
  return /mobile|android|iphone/i.test(ua ?? "");
}

function SessionDeviceIcon({ userAgent }: { userAgent?: string | null }) {
  const Icon = isMobileAgent(userAgent) ? Smartphone : Monitor;
  return (
    <span className="flex size-10 items-center justify-center rounded-full bg-lightprimary text-primary">
      <Icon className="size-5" aria-hidden="true" />
    </span>
  );
}

function SessionListItem({
  session,
  onRevoke,
}: {
  session: SessionRow;
  onRevoke: (token: string) => void;
}) {
  return (
    <li className="flex items-center gap-3 rounded-xl border border-hairline p-3.5">
      <SessionDeviceIcon userAgent={session.userAgent} />
      <div className="min-w-0 flex-1">
        <p className="truncate text-sm font-semibold text-ink">
          {summarizeAgent(session.userAgent)}
        </p>
        <p className="text-xs text-ink-muted">Aktivitas terakhir {formatDateTime(session.updatedAt)}</p>
      </div>
      {session.current ? (
        <StatusBadge tone="success">Perangkat ini</StatusBadge>
      ) : (
        <Button variant="ghost" size="sm" onClick={() => onRevoke(session.token)}>
          Cabut
        </Button>
      )}
    </li>
  );
}

/** Daftar sesi aktif multi-perangkat dengan aksi pencabutan sesi tunggal atau massal. */
export function ActiveSessionsCard({
  sessions,
  onRevoke,
  onRevokeOthers,
}: {
  sessions: SessionRow[] | null | undefined;
  onRevoke: (token: string) => void;
  onRevokeOthers: () => void;
}) {
  const hasMultipleSessions = (sessions?.length ?? 0) > 1;

  return (
    <Card className="lg:col-span-2">
      <CardHeader>
        <div>
          <CardTitle>Sesi aktif</CardTitle>
          <CardDescription>
            Login di perangkat baru otomatis mengakhiri sesi di perangkat lain.
          </CardDescription>
        </div>
        {hasMultipleSessions ? (
          <Button variant="soft-error" size="sm" onClick={onRevokeOthers}>
            <LogOut /> Cabut sesi lain
          </Button>
        ) : null}
      </CardHeader>
      <CardContent>
        <ul className="flex flex-col gap-3">
          {(sessions ?? []).map((s) => (
            <SessionListItem key={s.id} session={s} onRevoke={onRevoke} />
          ))}
          {sessions === null ? <li className="text-sm text-ink-muted">Memuat sesi…</li> : null}
        </ul>
      </CardContent>
    </Card>
  );
}
