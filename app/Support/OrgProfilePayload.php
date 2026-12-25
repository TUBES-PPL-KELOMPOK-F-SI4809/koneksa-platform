<?php

namespace App\Support;

/** Payload profil tervalidasi, dinormalisasi untuk masing-masing jenis organisasi. */
final readonly class OrgProfilePayload
{
    public string $category;

    public string $city;

    /** @var array{name: string, city: string, address: ?string, description: string, contact_phone: ?string, logo_path: ?string, production_capacity: ?string, founded_year: int|string|null} */
    public array $businessAttributes;

    /** @var array{organization_name: string, industry: string, city: string, address: ?string, description: string, contact_phone: ?string, logo_path: ?string, partner_kind: ?string, support_offered: ?string} */
    public array $partnerAttributes;

    /** @var array<array-key, string> */
    public array $supportTypes;

    /** @var array{show_performance_stats: bool, show_sales_volume: bool, show_active_products: bool}|null */
    public ?array $performance;

    /**
     * @param  array<string, mixed>  $input
     */
    public function __construct(array $input)
    {
        $this->category = $input['category'];
        $this->city = $input['city'];
        $name = $input['name'];
        $common = [
            'city' => $this->city,
            'address' => $input['address'] ?? null,
            'description' => $input['description'],
            'contact_phone' => $input['contactPhone'] ?? null,
            'logo_path' => $input['logoUrl'] ?? null,
        ];
        $this->businessAttributes = [
            'name' => $name,
            ...$common,
            'production_capacity' => $input['productionCapacity'] ?? null,
            'founded_year' => $input['foundedYear'] ?? null,
        ];
        $this->partnerAttributes = [
            'organization_name' => $name,
            'industry' => $this->category,
            ...$common,
            'partner_kind' => $input['partnerKind'] ?? null,
            'support_offered' => $input['supportOffered'] ?? null,
        ];
        $this->supportTypes = $input['supportTypes'] ?? [];
        $this->performance = $this->normalizePerformance($input['performance'] ?? null);
    }

    /**
     * FR-22: null mempertahankan preferensi lama; array kosong memakai default indikator.
     *
     * @return array{show_performance_stats: bool, show_sales_volume: bool, show_active_products: bool}|null
     */
    private function normalizePerformance(mixed $performance): ?array
    {
        if (! is_array($performance)) {
            return null;
        }

        return [
            'show_performance_stats' => (bool) ($performance['showStats'] ?? true),
            'show_sales_volume' => (bool) ($performance['showSales'] ?? true),
            'show_active_products' => (bool) ($performance['showProducts'] ?? true),
        ];
    }
}
