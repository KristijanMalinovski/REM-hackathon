<?php

namespace App\Filament\Widgets;

use App\Models\Property;
use Filament\Widgets\ChartWidget;

class PropertiesChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Published properties by area';

    protected function getData(): array
    {
        $areas = Property::published()->selectRaw('region, count(*) as total')->groupBy('region')->orderByDesc('total')->pluck('total', 'region');

        return [
            'datasets' => [['label' => 'Properties', 'data' => $areas->values()->all()]],
            'labels' => $areas->keys()->map(fn (string $region) => __('region.'.$region, [], 'en'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return ['scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]], 'plugins' => ['legend' => ['display' => false]]];
    }
}
