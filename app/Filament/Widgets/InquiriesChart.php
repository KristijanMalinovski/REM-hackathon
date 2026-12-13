<?php

namespace App\Filament\Widgets;

use App\Models\Inquiry;
use Filament\Widgets\ChartWidget;

class InquiriesChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Inquiries, last 30 days';

    /**
     * Inquiries per day, oldest first, with empty days as zero. Spam is left out.
     *
     * @return array<string, int>
     */
    public static function perDay(int $days): array
    {
        // Grouped in PHP so it works on any database; the volume is a contact form's.
        $counts = Inquiry::where('status', '!=', 'spam')->where('created_at', '>=', today()->subDays($days - 1))
            ->pluck('created_at')->countBy(fn ($date) => $date->format('d.m'));

        return collect(range($days - 1, 0))->map(fn (int $ago) => today()->subDays($ago)->format('d.m'))
            ->mapWithKeys(fn (string $day) => [$day => $counts->get($day, 0)])->all();
    }

    protected function getData(): array
    {
        $days = self::perDay(30);

        return ['datasets' => [['label' => 'Inquiries', 'data' => array_values($days), 'fill' => true, 'tension' => 0.3]], 'labels' => array_keys($days)];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return ['scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]], 'plugins' => ['legend' => ['display' => false]]];
    }
}
