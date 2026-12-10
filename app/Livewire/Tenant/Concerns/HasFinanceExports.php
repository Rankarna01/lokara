<?php

namespace App\Livewire\Tenant\Concerns;

use App\Models\Tenant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

trait HasFinanceExports
{
    /** @var list<string> */
    public const FINANCE_EXPORT_SECTIONS = ['summary', 'products', 'services', 'commission', 'opex'];

    public bool $showFinanceExportModal = false;

    public string $financeExportFormat = 'excel';

    /** @var list<string> */
    public array $financeExportSections = self::FINANCE_EXPORT_SECTIONS;

    public function openFinanceExportModal(string $format): void
    {
        $this->financeExportFormat = $format === 'pdf' ? 'pdf' : 'excel';
        $this->financeExportSections = self::FINANCE_EXPORT_SECTIONS;
        $this->showFinanceExportModal = true;
    }

    public function closeFinanceExportModal(): void
    {
        $this->showFinanceExportModal = false;
    }

    public function confirmFinanceExport()
    {
        if (empty($this->resolvedFinanceExportSections())) {
            $this->showToast('Pilih minimal satu komponen untuk dicetak.');

            return null;
        }

        $this->showFinanceExportModal = false;

        return $this->financeExportFormat === 'pdf'
            ? $this->exportFinancePdf()
            : $this->exportFinanceExcel();
    }

    public function exportFinanceExcel()
    {
        $data = $this->getFinanceExportViewData();
        $html = view('livewire.tenant.exports.finance-excel', $data)->render();
        $fileName = 'laba-rugi-'.$this->financeExportTenantSlug().'-'.now()->format('Ymd-His').'.xls';

        return response()->streamDownload(function () use ($html) {
            echo $html;
        }, $fileName, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    public function exportFinancePdf(): void
    {
        $data = $this->getFinanceExportViewData();
        $html = view('livewire.tenant.exports.finance-pdf', $data)->render();

        $key = Str::random(40);
        Cache::put('tenant-finance-pdf:'.$key, [
            'user_id' => Auth::id(),
            'html' => $html,
        ], now()->addMinutes(5));

        $this->dispatch('open-finance-pdf', url: route('tenant.finance.pdf', $key));
    }

    private function getFinanceExportViewData(): array
    {
        $tenant = Tenant::find($this->tenantId);
        $data = $this->getFinanceBreakdownData(forExport: true);
        $data['tenant'] = $tenant;
        $data['tenantName'] = $tenant?->name ?? 'Lokara POS';
        $data['isSalon'] = $tenant?->isSalon() || $tenant?->hasFeature('has_services');
        $data['generatedAt'] = now()->format('d M Y, H:i').' WIB';
        $data['activeSubTab'] = $this->financeSubTab;
        $data['sections'] = $this->resolvedFinanceExportSections();

        return $data;
    }

    /**
     * Section yang dipilih untuk dicetak, sesuai urutan laporan. Nilai tidak dikenal diabaikan.
     *
     * @return list<string>
     */
    private function resolvedFinanceExportSections(): array
    {
        return array_values(array_filter(
            self::FINANCE_EXPORT_SECTIONS,
            fn (string $section) => in_array($section, $this->financeExportSections, true),
        ));
    }

    private function financeExportTenantSlug(): string
    {
        return Tenant::find($this->tenantId)?->slug ?? 'tenant';
    }
}
