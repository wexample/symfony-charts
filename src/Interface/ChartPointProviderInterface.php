<?php

namespace Wexample\SymfonyCharts\Interface;

use Wexample\SymfonyApi\Interface\ComputedDataInterface;
use Wexample\SymfonyCharts\Entity\ChartPoint;

/**
 * What an application implements to serve a chart: a name, and the points of
 * that chart — computed data (symfony-api) whose result is points: its
 * parameters read from the request (ChartPointHelper::getRequestParameters
 * reads what a chart is asked: its period, its scope, the locale its
 * categories are worded in), the reader's right to them checked, the points
 * computed from them alone. Kept, computed after the answer, as its class
 * says (#[Computed]). Autoconfigured: implementing it is enough for
 * `GET /_api/chart-point/list?chart=<name>` to answer.
 */
interface ChartPointProviderInterface extends ComputedDataInterface
{
    public const string TAG = 'wexample_symfony_charts.chart_point_provider';

    public static function getChartName(): string;

    /**
     * @return iterable<ChartPoint>
     */
    public function compute(array $parameters): iterable;
}
