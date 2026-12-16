<?php

namespace App\Http\Controllers\Koneksa;

use App\Models\Business;
use App\Models\PartnerProfile;
use App\Support\Org;
use Illuminate\Http\Request;

/**
 * Helper bersama controller area aplikasi (alur referensi).
 */
trait Concerns
{
    /**
     * Props `queries` + `queryInputs` yang dibaca hook `useQuery` di frontend.
     *
     * @param  array<string, array{0: array<string, mixed>, 1: mixed}>  $map  endpoint => [input, data]
     * @return array{queries: array<string, mixed>, queryInputs: array<string, mixed>}
     */
    protected function queries(array $map): array
    {
        $queries = [];
        $inputs = [];
        foreach ($map as $endpoint => [$input, $data]) {
            $queries[$endpoint] = $data;
            $inputs[$endpoint] = (object) array_filter($input, fn ($v) => $v !== null && $v !== '' && $v !== false);
        }

        return ['queries' => $queries, 'queryInputs' => $inputs];
    }

    protected function org(Request $request): Business|PartnerProfile
    {
        $org = Org::of($request->user());
        abort_unless($org, 403, 'Lengkapi profil organisasi terlebih dahulu.');

        return $org;
    }

    protected function business(Request $request): Business
    {
        $org = $this->org($request);
        abort_unless($org instanceof Business, 403, 'Fitur ini khusus UMKM.');

        return $org;
    }

    /**
     * @param  array<int, string>  $keys
     * @return array<string, mixed>
     */
    protected function filters(Request $request, array $keys): array
    {
        return collect($request->only($keys))
            ->map(fn ($v) => is_string($v) ? trim($v) : $v)
            ->filter(fn ($v) => $v !== null && $v !== '')
            ->all();
    }
}
