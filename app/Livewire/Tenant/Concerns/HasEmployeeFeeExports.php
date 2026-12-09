<?php

namespace App\Livewire\Tenant\Concerns;

use App\Models\Tenant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

trait HasEmployeeFeeExports
{
    public function exportEmployeeFeeExcel()
    {
        $html = view('livewire.tenant.exports.employee-fee-excel', $this->getEmployeeFeeExportViewData())->render();
        $fileName = 'fee-pegawai-'.$this->employeeFeeExportTenantSlug().'-'.now()->format('Ymd-His').'.xls';

        return response()->streamDownload(function () use ($html) {
            echo $html;
        }, $fileName, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    public function exportEmployeeFeePdf(): void
    {
        $html = view('livewire.tenant.exports.employee-fee-pdf', $this->getEmployeeFeeExportViewData())->render();

        $key = Str::random(40);
        Cache::put('tenant-employee-fee-pdf:'.$key, [
            'user_id' => Auth::id(),
            'html' => $html,
        ], now()->addMinutes(5));

        $this->dispatch('open-employee-fee-pdf', url: route('tenant.employee-fee.pdf', $key));
    }

    /**
     * @return array{tenantName: string, periodLabel: string, employeeFilterLabel: string, serviceFilterLabel: string, summary: array<string, mixed>, employeeTotals: array<int, array<string, mixed>>, weeklyRows: array<int, array<string, mixed>>, generatedAt: string}
     */
    private function getEmployeeFeeExportViewData(): array
    {
        $data = $this->getEmployeesAndFeeData();

        $employeeFilterLabel = match ($this->selectedFeeEmployeeId) {
            'all' => 'Semua Pegawai',
            'unassigned' => 'Belum Dipilih Pegawai',
            default => $data['allEmployees']->firstWhere('id', (int) $this->selectedFeeEmployeeId)?->name ?? 'Semua Pegawai',
        };

        $serviceFilterLabel = $this->selectedFeeServiceId === 'all'
            ? 'Semua Jasa Ber-Fee'
            : ($data['serviceOptions']->firstWhere('id', (int) $this->selectedFeeServiceId)?->name ?? 'Semua Jasa Ber-Fee');

        return [
            'tenantName' => Tenant::find($this->tenantId)?->name ?? 'Lokara POS',
            'periodLabel' => $data['periodLabel'],
            'employeeFilterLabel' => $employeeFilterLabel,
            'serviceFilterLabel' => $serviceFilterLabel,
            'summary' => $data['summary'],
            'employeeTotals' => $data['employeeTotals'],
            'weeklyRows' => $data['weeklyRows'],
            'generatedAt' => now()->format('d M Y, H:i').' WIB',
        ];
    }

    private function employeeFeeExportTenantSlug(): string
    {
        return Tenant::find($this->tenantId)?->slug ?? 'tenant';
    }
}
