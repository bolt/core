<?php

declare(strict_types=1);

namespace Bolt\Storage\Directive;

use Bolt\Entity\Field\NumberField;
use Bolt\Storage\FieldQueryUtils;
use Bolt\Storage\QueryInterface;
use Bolt\Twig\Notifications;
use Bolt\Utils\ContentHelper;
use Bolt\Utils\LocaleHelper;
use Twig\Environment;

/**
 *  Directive to alter query based on 'order' parameter.
 *
 *  eg: 'pages', ['order'=>'-publishedAt']
 */
class OrderDirective
{
    public const NAME = 'order';

    public function __construct(
        private readonly LocaleHelper $localeHelper,
        private readonly Environment $twig,
        private readonly Notifications $notifications,
        private readonly FieldQueryUtils $utils
    ) {
    }

    public function __invoke(QueryInterface $query, string $order): void
    {
        if ($order === '') {
            return;
        }

        $locale = $this->localeHelper->getCurrentLocale($this->twig)->get('code');

        // remove default order
        $query->getQueryBuilder()->resetDQLPart('orderBy');

        $separatedOrders = $this->getOrderBys($order);

        foreach ($separatedOrders as $order) {
            [$order, $direction] = $this->createSortBy($order);

            if ($order === 'title' && $this->getTitleFormat($query) !== null) {
                $order = ContentHelper::getFieldNames($this->getTitleFormat($query));
            }

            if (is_array($order)) {
                foreach ($order as $orderitem) {
                    $this->setOrderBy($query, $orderitem, $direction, $locale);
                }
            } else {
                $this->setOrderBy($query, $order, $direction, $locale);
            }
        }
    }

    /**
     * Set the query OrderBy directives
     * given an order (e.g. 'heading', 'id') and direction (ASC|DESC)
     */
    private function setOrderBy(QueryInterface $query, string $order, string $direction, string $locale): void
    {
        $field = 'name';
        if (($pos = mb_strpos($order, '.')) !== false) {
            $field = mb_substr($order, $pos + 1);
            $order = mb_substr($order, 0, $pos);
        }
        if (in_array($order, $query->getCoreFields(), true)) {
            $query->getQueryBuilder()->addOrderBy('content.' . $order, $direction);
        } elseif ($order === 'author') {
            $query
                ->getQueryBuilder()
                ->leftJoin('content.author', 'user')
                ->addOrderBy('user.username', $direction);
        } elseif (in_array($order, $query->getTaxonomyFields(), true)) {
            // The part after the dot is concatenated into the ORDER BY clause
            // below, so it has to be a real field of the Taxonomy entity.
            // Anything else would let a visitor inject arbitrary DQL/SQL
            // expressions into the generated query.
            if (! in_array($field, ['id', 'type', 'slug', 'name', 'sortorder'], true)) {
                $this->notifications->warning(
                    'Incorrect OrderBy clause for taxonomy field that does not exist',
                    "A query with ordering on a Taxonomy field (`{$order}.{$field}`) that's not defined, will yield unexpected results. Update your `{% setcontent %}`-statement"
                );

                return;
            }

            $taxonomy = 'taxonomy_' . $query->getIndex();
            $taxonomySlug = 'taxonomy_slug_' . $query->getIndex();
            $query
                ->getQueryBuilder()
                ->leftJoin('content.taxonomies', $taxonomy)
                ->andWhere($taxonomy . '.type = :' . $taxonomySlug)
                ->setParameter($taxonomySlug, $order)
                ->addOrderBy($taxonomy . '.' . $field, $direction);
        } elseif ($this->isActualField($query, $order)) {
            $fieldsAlias = 'fields_order_' . $query->getIndex();
            $fieldAlias = 'order_' . $query->getIndex();
            $translationsAlias = 'translations_order_' . $query->getIndex();

            $query
                ->getQueryBuilder()
                ->leftJoin('content.fields', $fieldsAlias)
                ->leftJoin($fieldsAlias . '.translations', $translationsAlias)
                ->andWhere($fieldsAlias . '.name = :' . $fieldAlias)
                ->setParameter($fieldAlias, $order);

            if ($this->utils->isLocalizedField($query, $order)) {
                // If the field is localized, we limit the query to the
                // value for the current locale only.
                $query
                    ->getQueryBuilder()
                    ->andWhere($translationsAlias . '.locale = :' . $fieldAlias . '_locale')
                    ->setParameter($fieldAlias . '_locale', $locale);
            }

            if ($this->utils->isFieldType($query, $order, NumberField::TYPE)) {
                $this->orderByNumericField($query, $translationsAlias, $direction);
            } else {
                // Note the `lower()` in the `addOrderBy()`. It is essential to sorting the
                // results correctly. See also https://github.com/bolt/core/issues/1190
                // again: lower breaks postgresql jsonb compatibility, first cast as txt
                // cast as TEXT or CHAR, depending on SQL support. See Bolt\Doctrine\Query\Cast.php
                // and https://github.com/bolt/core/issues/2241
                $query
                    ->getQueryBuilder()
                    ->addOrderBy('lower(CAST(' . $translationsAlias . '.value as TEXT))', $direction);
            }
            $query->incrementIndex();
        } else {
            $this->notifications->warning(
                'Incorrect OrderBy clause for field that does not exist',
                "A query with ordering on a Field or Taxonomy (`{$order}`) that's not defined, will yield unexpected results. Update your `{% setcontent %}`-statement"
            );
        }
    }

    /**
     * Cobble together the sorting order, and whether or not it's a column in `content` or `fields`.
     */
    private function createSortBy(string $order): array
    {
        if (mb_strpos($order, '-') === 0) {
            $direction = 'DESC';
            $order = mb_substr($order, 1);
        } elseif (str_contains($order, ' DESC')) {
            $direction = 'DESC';
            $order = str_replace(' DESC', '', $order);
        } else {
            $order = str_replace(' ASC', '', $order);
            $direction = 'ASC';
        }

        return [$order, $direction];
    }

    protected function getOrderBys(string $order): array
    {
        $separatedOrders = [$order];

        if ($this->isMultiOrderQuery($order)) {
            $separatedOrders = array_map(trim(...), explode(',', $order));
        }

        return $separatedOrders;
    }

    protected function isMultiOrderQuery(string $order): bool
    {
        return str_contains($order, ',');
    }

    protected function isActualField(QueryInterface $query, string $name): bool
    {
        $contentType = $query->getConfig()->get('contenttypes/' . $query->getContentType());

        return in_array($name, $contentType->get('fields')->keys()->all(), true);
    }

    private function getTitleFormat(QueryInterface $query): ?string
    {
        $contentType = $query->getConfig()->get('contenttypes/' . $query->getContentType());

        return $contentType->get('title_format', null);
    }

    private function orderByNumericField(QueryInterface $query, string $translationsAlias, string $direction): void
    {
        $qb = $query->getQueryBuilder();

        if (! $this->utils->hasCast()) {
            $qb->addOrderBy($translationsAlias . '.value', $direction);

            return;
        }

        $expression = $this->utils->getNumericCastExpression($translationsAlias . '.value');
        $qb->addOrderBy($expression, $direction);
    }
}
