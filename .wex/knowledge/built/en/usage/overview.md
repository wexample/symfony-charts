## What this package holds

The data side of the charts: a chart is a list of `ChartPoint` entities, served by one endpoint. Drawing them is `symfony-charts-ds`; the demo pages are `symfony-charts-demo`.

`ChartPoint` is an entity with no table — see *Every list is a list of entities* in `symfony-api` (`usage/non-persisted-entities`). A point is computed when it is asked for, from whatever the application stores, and travels the road every list of the stack travels: normalizer, dto, generated `ChartPoint.ts` and `ChartPointRepository.ts`, which the chart component reads.

## A point

| Field | |
|---|---|
| `chart` | the chart it belongs to, as its provider names it |
| `series` | a key: any for a line or a bar; `load` and `capacity` for a capacity chart; `actual`, `forecast`, `low`, `high` for a forecast |
| `seriesLabel` | the series as the legend writes it, already translated |
| `x` | the category, already worded — a month in the request's locale, a group |
| `position` | where the category stands on the axis |
| `y` | the value; null is a gap, not a zero |
| `color` | a category of the design system palette: `mint`, `plum`… |

Its id is `Uuid::v5` of the chart, the series and the category: the same point asked twice is the same entity, which the front reconciles in place.

## Serving a chart

Implement `ChartPointProviderInterface` in the application; it is autoconfigured, nothing to declare. A chart's points are computed data (symfony-api, `usage/computed-data`): what they are of read from the request, the reader's right checked, the points computed from that alone — kept, or computed after the answer, as `#[Computed]` says:

```php
#[Computed(maxAge: 300, stale: 3600, defer: true)]
class LoomLoadChartPointProvider implements ChartPointProviderInterface
{
    public static function getChartName(): string
    {
        return 'loom-load';
    }

    // Its period, its scope, its locale: the key its points are kept under.
    public function getParameters(Request $request): array
    {
        return ChartPointHelper::getRequestParameters($request);
    }

    public function denyUnlessGranted(array $parameters): void
    {
        $this->access->denyUnlessGranted();
    }

    public function compute(array $parameters): iterable
    {
        $groups = $this->groups->names();

        return [
            ...ChartPointHelper::series('loom-load', 'load', $groups, $this->load->byGroup()),
            ...ChartPointHelper::series('loom-load', 'capacity', $groups, $this->capacity->byGroup()),
        ];
    }
}
```

`GET /_api/chart-point/list?chart=loom-load` then answers with the standard entity collection (`data.items` of `{type, entity, metadata, relationships}`). An unknown chart name is a 404. The query holds the chart name, a period and a scope — `symfony-api` refuses an option no attribute declares. The provider reads the request's locale into its parameters to word the categories (`ChartPointHelper::getRequestParameters()` does): `symfony-translations` answers an api call in the language of the page it comes from, and points kept in one language are not served in another.

`ChartPointHelper::series()` builds one series over a whole axis: one point per category, in the axis order, `missing` (null by default) where the values hold nothing. `seriesFromList()` takes the values in the order of the categories.

## Front artifacts

`assets/Entity/ChartPoint.ts`, `assets/Repository/ChartPointRepository.ts` and `assets/Common/generated*.ts` are generated, never edited: after a change to the entity, regenerate them from an app as `symfony-api`'s `usage/entity-export-pipeline` says, pointing the paths at this package, and delete the foreign `.yml` the pseudocode command adds before the json export. An app adds `generatedRepositories` and `generatedEntitySchemas` to its api client.

## A period

`GET /_api/chart-point/list` takes `from` and `to` besides `chart`: ISO dates, `to` excluded, what a chart following the page's period-nav sends (`chart(…, { period: true })` in symfony-charts-ds). The provider reads them into its parameters; one with no period leaves them out, so that every period shares its points.

## A scope

`scope` is what the chart is about when a page draws it for one record among several — a project's activity, an account's spend —, by its id. The provider reads it into its parameters and checks it in `denyUnlessGranted()`, on every request, kept points or not: a scope the user cannot read is a 404 or a 403, never another record's points. `chart(…, { scope: project.id })` in symfony-charts-ds sends it.
