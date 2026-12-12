<?php

namespace App\Services;

use App\Enums\ClientRating;
use App\Enums\DrawStatus;
use App\Models\Client;
use App\Models\Draw;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\AllowedSort;
use Spatie\QueryBuilder\QueryBuilder;

class ClientService
{
    public function list(Request $request): LengthAwarePaginator
    {
        $query = Client::query();

        $query->byUserBranches();

        return QueryBuilder::for($query, $request)
            ->with(['branch', 'wilaya'])
            ->allowedFilters(
                AllowedFilter::partial('firstname'),
                AllowedFilter::partial('lastname'),
                AllowedFilter::partial('phone'),
                AllowedFilter::partial('nin'),
                AllowedFilter::partial('ccp_number'),
                AllowedFilter::exact('branch_id'),
                AllowedFilter::exact('wilaya_id'),
                AllowedFilter::exact('is_banned'),
                AllowedFilter::callback('rating', function ($query, string $value) {
                    $this->applyRatingFilter($query, $value);
                }),
                AllowedFilter::callback('created_at_from', function ($query, string $value) {
                    $query->whereDate('created_at', '>=', $value);
                }),
                AllowedFilter::callback('created_at_to', function ($query, string $value) {
                    $query->whereDate('created_at', '<=', $value);
                }),
                AllowedFilter::callback('search', function ($query, string $value) {
                    $query->where(function ($q) use ($value) {
                        $q->where('firstname', 'like', "%{$value}%")
                          ->orWhere('lastname', 'like', "%{$value}%")
                          ->orWhere('phone', 'like', "%{$value}%")
                          ->orWhere('nin', 'like', "%{$value}%")
                          ->orWhere('ccp_number', 'like', "%{$value}%");
                    });
                }),
            )
            ->allowedSorts(
                AllowedSort::field('firstname'),
                AllowedSort::field('lastname'),
                AllowedSort::field('phone'),
                AllowedSort::field('created_at'),
            )
            ->defaultSort('-created_at')
            ->paginate($request->integer('per_page', 15))
            ->appends($request->query());
    }

    /**
     * Filter clients by their derived rating.
     *
     * The rating is computed from the share of draws paid on time over the
     * last 12 months, so this filter reproduces that logic in SQL via
     * correlated subqueries.
     */
    private function applyRatingFilter($query, string $value): void
    {
        $since = now()->subMonths(12);

        // Correlated subqueries counting a client's draws in the last 12
        // months, and how many of them were paid on time.
        $onTimeSql = '(
            SELECT COUNT(*)
            FROM draws
            INNER JOIN subscriptions ON subscriptions.id = draws.subscription_id
            INNER JOIN contracts ON contracts.id = subscriptions.contract_id
            WHERE contracts.client_id = clients.id
              AND draws.due_date >= ?
              AND draws.status = ?
        )';

        $totalSql = '(
            SELECT COUNT(*)
            FROM draws
            INNER JOIN subscriptions ON subscriptions.id = draws.subscription_id
            INNER JOIN contracts ON contracts.id = subscriptions.contract_id
            WHERE contracts.client_id = clients.id
              AND draws.due_date >= ?
        )';

        // Clients with no draws in the last 12 months.
        if ($value === ClientRating::NONE->value) {
            $query->whereRaw("{$totalSql} = 0", [$since]);

            return;
        }

        // Clients with at least one draw in the last 12 months.
        $query->whereRaw("{$totalSql} > 0", [$since]);

        match ($value) {
            ClientRating::LOW->value => $query->whereRaw(
                "({$onTimeSql} * 1.0 / {$totalSql}) * 100 < 50",
                [$since, DrawStatus::PAID_ON_TIME->value, $since],
            ),
            ClientRating::MEDIUM->value => $query->whereRaw(
                "({$onTimeSql} * 1.0 / {$totalSql}) * 100 >= 50
                 AND ({$onTimeSql} * 1.0 / {$totalSql}) * 100 < 80",
                [$since, DrawStatus::PAID_ON_TIME->value, $since, $since, DrawStatus::PAID_ON_TIME->value, $since],
            ),
            ClientRating::HIGH->value => $query->whereRaw(
                "({$onTimeSql} * 1.0 / {$totalSql}) * 100 >= 80",
                [$since, DrawStatus::PAID_ON_TIME->value, $since],
            ),
            default => null,
        };
    }

    /**
     * List delinquent clients — those with postponed or failed draws.
     *
     * A client is considered delinquent for a given month only when an installment
     * has a postponed/failed draw in that month AND that same installment was not
     * settled (paid_on_time or late_payment) in the same month.
     *
     * Optional filters:
     *  - account_id: only consider draws belonging to contracts of this account.
     *  - date: only consider draws whose due_date falls within the given month/year
     *          (format: Y-m, YYYY-MM, or YYYY-MM-DD — only month and year are relevant).
     */
    public function delinquent(Request $request): LengthAwarePaginator
    {
        $query = Client::query();

        $query->byUserBranches();

        $date = $request->input('date') ?? now();
        try {
            $parsed = Carbon::parse($date);
        } catch (Exception) {
            $parsed = now();
        }

        $query->whereHas('installmentContracts.subscriptions.draws', function ($draw) use ($parsed) {
            $draw->whereIn('status', [DrawStatus::POSTPONED, DrawStatus::FAILED])
                ->whereYear('due_date', $parsed->year)
                ->whereMonth('due_date', $parsed->month);

            // Exclude installments that were also settled in the same month.
            $draw->whereDoesntHave('installment.draws', function ($settled) use ($parsed) {
                $settled->whereIn('status', [DrawStatus::PAID_ON_TIME, DrawStatus::LATE_PAYMENT])
                    ->whereYear('due_date', $parsed->year)
                    ->whereMonth('due_date', $parsed->month);
            });
        });

        $accountId = $request->input('account_id');
        if ($accountId !== null) {
            $query->whereHas('installmentContracts', function ($contract) use ($accountId, $parsed) {
                $contract->where('account_id', $accountId)
                    ->whereHas('subscriptions.draws', function ($draw) use ($parsed) {
                        $draw->whereIn('status', [DrawStatus::POSTPONED, DrawStatus::FAILED])
                            ->whereYear('due_date', $parsed->year)
                            ->whereMonth('due_date', $parsed->month);

                        $draw->whereDoesntHave('installment.draws', function ($settled) use ($parsed) {
                            $settled->whereIn('status', [DrawStatus::PAID_ON_TIME, DrawStatus::LATE_PAYMENT])
                                ->whereYear('due_date', $parsed->year)
                                ->whereMonth('due_date', $parsed->month);
                        });
                    });
            });
        }

        $paginator = $query
            ->with(['branch', 'wilaya'])
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 15))
            ->appends($request->query());

        $this->hydrateDelinquentMetrics($paginator->getCollection(), $parsed);

        return $paginator;
    }

    /**
     * Attach per-client delinquent metrics for the given month.
     *
     * `total_paid` and `total_unpaid` are the sums of settled (paid on time
     * or late) and unsettled (postponed or failed) draw amounts whose due_date
     * falls in the month. `draws` holds every draw of the client.
     */
    private function hydrateDelinquentMetrics(Collection $clients, Carbon $month): void
    {
        if ($clients->isEmpty()) {
            return;
        }

        $clientIds = $clients->pluck('id')->map(fn ($id) => (int) $id)->all();

        $drawsByClient = Draw::query()
            ->join('subscriptions', 'subscriptions.id', '=', 'draws.subscription_id')
            ->join('contracts', 'contracts.id', '=', 'subscriptions.contract_id')
            ->whereIn('contracts.client_id', $clientIds)
            ->orderBy('draws.due_date')
            ->get(['draws.*', 'contracts.client_id'])
            ->groupBy(fn (Draw $draw) => (int) $draw->client_id);

        foreach ($clients as $client) {
            $clientDraws = $drawsByClient->get((int) $client->id, collect());

            $paid = 0.0;
            $unpaid = 0.0;

            foreach ($clientDraws as $draw) {
                if ($draw->due_date === null
                    || $draw->due_date->year !== $month->year
                    || $draw->due_date->month !== $month->month) {
                    continue;
                }

                $amount = (float) $draw->amount;

                if (in_array($draw->status?->value, [
                    DrawStatus::PAID_ON_TIME->value,
                    DrawStatus::LATE_PAYMENT->value,
                ], true)) {
                    $paid += $amount;
                } elseif (in_array($draw->status?->value, [
                    DrawStatus::POSTPONED->value,
                    DrawStatus::FAILED->value,
                ], true)) {
                    $unpaid += $amount;
                }
            }

            $client->setAttribute('total_paid', round($paid, 2));
            $client->setAttribute('total_unpaid', round($unpaid, 2));
            $client->setRelation('draws', $clientDraws->values());
        }
    }

    public function find(string $keyword): ?Client
    {
        return Client::query()
            ->where('ccp_number', $keyword)
            ->orWhere('nin', $keyword)
            ->with(['branch', 'wilaya'])
            ->first();
    }

    public function create(array $data, Request $request): Client
    {
        $client = Client::create(collect($data)->except(['image', 'documents'])->toArray());

        if ($request->hasFile('image')) {
            $client->addMediaFromRequest('image')->toMediaCollection('image');
        }

        if ($request->hasFile('documents')) {
            foreach ($request->file('documents') as $document) {
                $client->addMedia($document)->toMediaCollection('documents');
            }
        }

        return $client;
    }

    public function show(Client $client): Client
    {
        return $client->loadMissing(['branch', 'wilaya']);
    }

    public function update(Client $client, array $data, Request $request): Client
    {
        $updates = $request->except('image','is_banned');

        if (array_key_exists('is_banned', $data)) {
                if (auth()->user()->isAdmin() === false) {
                    throw new Exception(__('clients.cannot_update_is_banned'), 403);
                }

                $updates['is_banned'] = $data['is_banned'];
            }

        $client->update($updates);

        if ($request->hasFile('image')) {
            $client->clearMediaCollection('image');
            $client->addMediaFromRequest('image')->toMediaCollection('image');
        }

        return $client->refresh()->loadMissing(['branch', 'wilaya']);
    }

    public function delete(Client $client): void
    {
        $client->delete();
    }

    public function storeDocument(Client $client, Request $request): \Spatie\MediaLibrary\MediaCollections\Models\Media
    {
        return $client->addMediaFromRequest('document')->toMediaCollection('documents');
    }

    public function deleteDocument(Client $client, int $mediaId): void
    {
        $media = $client->media()->where('id', $mediaId)->first();

        if (! $media) {
            throw new Exception(__('clients.document_not_found'), 404);
        }

        $media->delete();
    }
}
