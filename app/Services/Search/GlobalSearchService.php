<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GlobalSearchService
{
    public const MAX_PER_CATEGORY = 5;

    /**
     * @var array<string, array{
     *     label: string,
     *     table: string,
     *     search_columns: list<string>,
     *     title_column: string,
     *     subtitle_column: string|null,
     *     url_prefix: string,
     *     roles: list<string>
     * }>
     */
    private const CATEGORY_CONFIG = [
        'products' => [
            'label' => 'Produk',
            'table' => 'products',
            'search_columns' => ['name', 'sku', 'barcode'],
            'title_column' => 'name',
            'subtitle_column' => 'sku',
            'url_prefix' => '/app/products',
            'roles' => ['owner', 'admin', 'cashier'],
        ],
        'customers' => [
            'label' => 'Pelanggan',
            'table' => 'customers',
            'search_columns' => ['name', 'phone', 'email'],
            'title_column' => 'name',
            'subtitle_column' => 'phone',
            'url_prefix' => '/app/customers',
            'roles' => ['owner', 'admin', 'cashier'],
        ],
        'orders' => [
            'label' => 'Order',
            'table' => 'orders',
            'search_columns' => ['order_number', 'customer_name'],
            'title_column' => 'order_number',
            'subtitle_column' => 'status',
            'url_prefix' => '/app/pos/orders',
            'roles' => ['owner', 'admin', 'cashier'],
        ],
        'purchase_orders' => [
            'label' => 'Purchase Order (PO)',
            'table' => 'purchase_orders',
            'search_columns' => ['po_number', 'notes'],
            'title_column' => 'po_number',
            'subtitle_column' => 'status',
            'url_prefix' => '/app/inventory/purchase-orders',
            'roles' => ['owner', 'admin'],
        ],
        'suppliers' => [
            'label' => 'Supplier',
            'table' => 'suppliers',
            'search_columns' => ['name', 'phone', 'email'],
            'title_column' => 'name',
            'subtitle_column' => 'phone',
            'url_prefix' => '/app/inventory/suppliers',
            'roles' => ['owner', 'admin'],
        ],
    ];

    /**
     * @return list<string>
     */
    public function allowedCategoriesForRole(string $role): array
    {
        $allowed = [];

        foreach (self::CATEGORY_CONFIG as $category => $config) {
            if (in_array($role, $config['roles'], true)) {
                $allowed[] = $category;
            }
        }

        return $allowed;
    }

    /**
     * Search across allowed domain tables scoped to actor's tenant_id and role.
     *
     * @return array{
     *     query: string,
     *     role: string,
     *     allowed_categories: list<string>,
     *     groups: array<string, array{
     *         key: string,
     *         label: string,
     *         items: list<array{id: string|int, title: string, subtitle: string|null, url: string}>
     *     }>,
     *     total_count: int
     * }
     */
    public function search(User $user, string $rawQuery): array
    {
        $query = trim($rawQuery);
        $allowedCategories = $this->allowedCategoriesForRole((string) $user->role);

        if ($query === '' || $user->tenant_id === null) {
            return [
                'query' => $query,
                'role' => (string) $user->role,
                'allowed_categories' => $allowedCategories,
                'groups' => [],
                'total_count' => 0,
            ];
        }

        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query);
        $likePattern = '%'.$escaped.'%';

        $groups = [];
        $totalCount = 0;

        foreach ($allowedCategories as $category) {
            $config = self::CATEGORY_CONFIG[$category];
            $items = $this->queryCategoryTable(
                tenantId: (string) $user->tenant_id,
                table: $config['table'],
                searchColumns: $config['search_columns'],
                titleColumn: $config['title_column'],
                subtitleColumn: $config['subtitle_column'],
                urlPrefix: $config['url_prefix'],
                likePattern: $likePattern,
            );

            $groups[$category] = [
                'key' => $category,
                'label' => $config['label'],
                'items' => $items,
            ];

            $totalCount += count($items);
        }

        return [
            'query' => $query,
            'role' => (string) $user->role,
            'allowed_categories' => $allowedCategories,
            'groups' => $groups,
            'total_count' => $totalCount,
        ];
    }

    /**
     * @param  list<string>  $searchColumns
     * @return list<array{id: string|int, title: string, subtitle: string|null, url: string}>
     */
    private function queryCategoryTable(
        string $tenantId,
        string $table,
        array $searchColumns,
        string $titleColumn,
        ?string $subtitleColumn,
        string $urlPrefix,
        string $likePattern,
    ): array {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'tenant_id')) {
            return [];
        }

        $availableSearchCols = array_values(array_filter(
            $searchColumns,
            static fn (string $column): bool => Schema::hasColumn($table, $column)
        ));

        if ($availableSearchCols === []) {
            return [];
        }

        $builder = DB::table($table)->where('tenant_id', $tenantId);

        if (Schema::hasColumn($table, 'deleted_at')) {
            $builder->whereNull('deleted_at');
        }

        $builder->where(function ($subQuery) use ($availableSearchCols, $likePattern): void {
            foreach ($availableSearchCols as $index => $column) {
                if ($index === 0) {
                    $subQuery->where($column, 'like', $likePattern);
                } else {
                    $subQuery->orWhere($column, 'like', $likePattern);
                }
            }
        });

        $rows = $builder
            ->limit(self::MAX_PER_CATEGORY)
            ->get();

        $results = [];
        foreach ($rows as $row) {
            $id = $row->id ?? '';
            $title = (string) ($row->{$titleColumn} ?? ($row->{$availableSearchCols[0]} ?? 'Tanpa Nama'));
            $subtitle = $subtitleColumn !== null && isset($row->{$subtitleColumn})
                ? (string) $row->{$subtitleColumn}
                : null;

            $results[] = [
                'id' => $id,
                'title' => $title,
                'subtitle' => $subtitle !== '' ? $subtitle : null,
                'url' => rtrim($urlPrefix, '/').'?highlight='.urlencode((string) $id),
            ];
        }

        return $results;
    }
}
