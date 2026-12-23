<?php

namespace App\Livewire\Admin;

use App\Actions\PurgeManuscriptAction;
use App\Models\ForensicFinding;
use App\Models\PaymentTransaction;
use App\Models\ReviewSession;
use App\Models\ReviewStageLog;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Pusat Kendali Super Admin | Bestari.ai')]
class AdminDashboard extends Component
{
    public string $period = 'month';

    public string $sessionStatusFilter = 'all';

    public string $actionMessage = '';

    public function setPeriod(string $period): void
    {
        if (in_array($period, ['7d', '30d', 'month', 'all'], true)) {
            $this->period = $period;
        }
    }

    public function setSessionStatusFilter(string $filter): void
    {
        if (in_array($filter, ['all', 'completed', 'processing', 'failed'], true)) {
            $this->sessionStatusFilter = $filter;
        }
    }

    public function runPurgeNow(PurgeManuscriptAction $purgeAction): void
    {
        $sessions = ReviewSession::query()
            ->whereNull('purged_at')
            ->whereNotNull('purge_at')
            ->where('purge_at', '<=', now())
            ->whereIn('status', ['completed', 'failed'])
            ->get();

        $purgedCount = 0;
        foreach ($sessions as $session) {
            $purgeAction->execute($session);
            $purgedCount++;
        }

        $this->actionMessage = $purgedCount > 0
            ? "Zero-Retention selesai: {$purgedCount} naskah kedaluwarsa telah dibersihkan."
            : 'Tidak ada naskah kedaluwarsa yang perlu dibersihkan saat ini.';
    }

    protected function periodStart(): ?Carbon
    {
        return match ($this->period) {
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            'month' => now()->startOfMonth(),
            default => null,
        };
    }

    protected function periodLabel(): string
    {
        return match ($this->period) {
            '7d' => '7 hari terakhir',
            '30d' => '30 hari terakhir',
            'month' => 'bulan ini',
            default => 'seluruh waktu',
        };
    }

    public function avatarColor(?int $userId): string
    {
        $pool = [
            '#E05C5C',
            '#E07A2F',
            '#C9A227',
            '#5BAD6F',
            '#2A9D8F',
            '#3A7DC9',
            '#6A5ACD',
            '#A855A8',
            '#D45E8A',
            '#5C8A6E',
        ];

        return $pool[abs((int) ($userId ?? 0)) % count($pool)];
    }

    public function render()
    {
        $since = $this->periodStart();

        // Financial KPIs
        $paidTxQuery = PaymentTransaction::query()->where('status', 'paid');
        if ($since) {
            $paidTxQuery->where('paid_at', '>=', $since);
        }

        $revenuePeriod = (int) (clone $paidTxQuery)->sum('gross_amount');
        $paidCountPeriod = (clone $paidTxQuery)->count();
        $revenueTotalAllTime = (int) PaymentTransaction::where('status', 'paid')->sum('gross_amount');
        $averageOrderValue = $paidCountPeriod > 0 ? (int) round($revenuePeriod / $paidCountPeriod) : 0;

        $txBaseQuery = PaymentTransaction::query();
        if ($since) {
            $txBaseQuery->where('created_at', '>=', $since);
        }

        $totalTxPeriod = (clone $txBaseQuery)->count();
        $pendingCountPeriod = (clone $txBaseQuery)->where('status', 'pending')->count();
        $failedCountPeriod = (clone $txBaseQuery)->whereIn('status', ['expired', 'failed', 'cancelled'])->count();
        $conversionRate = $totalTxPeriod > 0 ? round(($paidCountPeriod / $totalTxPeriod) * 100, 1) : null;

        // User & Credit Liability KPIs
        $totalUsersCount = User::count();
        $activeUsersCount = User::where('is_active', true)->count();
        $newUsersPeriod = $since
            ? User::where('created_at', '>=', $since)->count()
            : $totalUsersCount;
        $outstandingSubscriberCredits = (int) User::where('role', 'subscriber')->sum('review_credits');
        $activeSubscribersWithPlan = User::query()
            ->where('role', 'subscriber')
            ->whereNotNull('subscription_plan_id')
            ->where(function ($q): void {
                $q->whereNull('subscription_expires_at')
                    ->orWhere('subscription_expires_at', '>', now());
            })
            ->count();

        // Forensic Audit Throughput KPIs
        $sessionsBaseQuery = ReviewSession::query();
        if ($since) {
            $sessionsBaseQuery->where('created_at', '>=', $since);
        }

        $totalSessionsPeriod = (clone $sessionsBaseQuery)->count();
        $auditedCountPeriod = (clone $sessionsBaseQuery)->where('status', 'completed')->count();
        $failedSessionsPeriod = (clone $sessionsBaseQuery)->where('status', 'failed')->count();
        $processingCount = ReviewSession::whereIn('status', ['queued', 'parsing', 'auditing'])->count();

        $decidedSessions = $auditedCountPeriod + $failedSessionsPeriod;
        $auditSuccessRate = $decidedSessions > 0 ? round(($auditedCountPeriod / $decidedSessions) * 100, 1) : null;
        $totalFindingsCount = ForensicFinding::count();

        // Operational Health & Alerts
        $queuedJobsCount = DB::table('jobs')->count();
        $failedJobsCount = DB::table('failed_jobs')->count();
        $overduePurgeCount = ReviewSession::query()
            ->whereNull('purged_at')
            ->whereNotNull('purge_at')
            ->where('purge_at', '<=', now())
            ->whereIn('status', ['completed', 'failed'])
            ->count();
        $purgedSessionsCount = ReviewSession::whereNotNull('purged_at')->count();
        $totalCompletedOrFailedCount = ReviewSession::whereIn('status', ['completed', 'failed'])->count();

        $sumopodKey = (string) config('services.sumopod.api_key');
        $sumopodConfigured = filled($sumopodKey) && $sumopodKey !== 'your_sumopod_api_key';

        $midtransKey = (string) config('services.midtrans.server_key');
        $midtransConfigured = filled($midtransKey) && $midtransKey !== 'SB-Mid-server-xxxxx';
        $midtransMode = config('services.midtrans.is_production') ? 'Production' : 'Sandbox';

        $sqliteWalEnabled = false;
        if (config('database.default') === 'sqlite') {
            $modeRow = DB::selectOne('PRAGMA journal_mode;');
            $journalMode = strtolower((string) ($modeRow->journal_mode ?? ''));
            $sqliteWalEnabled = in_array($journalMode, ['wal', 'memory'], true);
        }

        // Token Telemetry & Unit Economics
        $stageLogsQuery = ReviewStageLog::query();
        if ($since) {
            $stageLogsQuery->where('created_at', '>=', $since);
        }

        $totalTokensPeriod = (int) (clone $stageLogsQuery)->sum('total_tokens');
        $totalLlmCostUsdPeriod = (float) (clone $stageLogsQuery)->sum('estimated_cost_usd');
        $usdToIdr = max(1, (int) config('bestari.usd_to_idr', 16000));
        $totalLlmCostIdrPeriod = (int) round($totalLlmCostUsdPeriod * $usdToIdr);
        $grossMarginIdrPeriod = $revenuePeriod - $totalLlmCostIdrPeriod;
        $avgStageDurationMs = (int) round((float) ((clone $stageLogsQuery)->where('status', 'completed')->avg('duration_ms') ?? 0));
        $pipelineMode = (string) config('bestari.pipeline_mode', 'queue');

        // Breakdowns
        $tierCountsRaw = ReviewSession::query()
            ->select('target_tier', DB::raw('COUNT(*) as total'))
            ->groupBy('target_tier')
            ->pluck('total', 'target_tier');

        $tierTotalAll = max(1, (int) $tierCountsRaw->sum());
        $tierLabels = [
            'sinta_1_2' => 'SINTA 1-2',
            'sinta_3_6' => 'SINTA 3-6',
            'scopus_q1_q2' => 'Scopus Q1-Q2',
            'scopus_q3_q4' => 'Scopus Q3-Q4',
        ];

        $tierBreakdown = [];
        foreach ($tierLabels as $key => $label) {
            $count = (int) ($tierCountsRaw[$key] ?? 0);
            $tierBreakdown[] = [
                'key' => $key,
                'label' => $label,
                'count' => $count,
                'percent' => $tierCountsRaw->sum() > 0 ? round(($count / $tierTotalAll) * 100, 1) : 0.0,
            ];
        }

        $recCountsRaw = ReviewSession::query()
            ->where('status', 'completed')
            ->whereNotNull('final_recommendation')
            ->select('final_recommendation', DB::raw('COUNT(*) as total'))
            ->groupBy('final_recommendation')
            ->pluck('total', 'final_recommendation');

        $recommendationBreakdown = [
            ['key' => 'accept', 'label' => 'Accept', 'count' => (int) ($recCountsRaw['accept'] ?? 0)],
            ['key' => 'minor', 'label' => 'Minor Rev.', 'count' => (int) ($recCountsRaw['minor'] ?? 0)],
            ['key' => 'major', 'label' => 'Major Rev.', 'count' => (int) ($recCountsRaw['major'] ?? 0)],
            ['key' => 'reject', 'label' => 'Reject', 'count' => (int) ($recCountsRaw['reject'] ?? 0)],
        ];

        $planPerformance = SubscriptionPlan::query()
            ->ordered()
            ->withCount(['paymentTransactions as paid_count' => fn ($q) => $q->where('status', 'paid')])
            ->withSum(['paymentTransactions as paid_revenue' => fn ($q) => $q->where('status', 'paid')], 'gross_amount')
            ->get()
            ->sortByDesc(fn ($plan): array => [(int) ($plan->paid_revenue ?? 0), (int) $plan->paid_count, -$plan->sort_order])
            ->values();

        // Recent Activity Tables
        $recentTransactions = PaymentTransaction::query()
            ->with(['user', 'subscriptionPlan'])
            ->latest()
            ->take(10)
            ->get();

        $sessionsQuery = ReviewSession::query()
            ->with(['user', 'journalRubric'])
            ->latest();

        if ($this->sessionStatusFilter === 'completed') {
            $sessionsQuery->where('status', 'completed');
        } elseif ($this->sessionStatusFilter === 'processing') {
            $sessionsQuery->whereIn('status', ['queued', 'parsing', 'auditing']);
        } elseif ($this->sessionStatusFilter === 'failed') {
            $sessionsQuery->where('status', 'failed');
        }

        $recentSessions = $sessionsQuery->take(10)->get();

        return view('livewire.admin.admin-dashboard', [
            'periodLabel' => $this->periodLabel(),
            'revenuePeriod' => $revenuePeriod,
            'revenueTotalAllTime' => $revenueTotalAllTime,
            'averageOrderValue' => $averageOrderValue,
            'paidCountPeriod' => $paidCountPeriod,
            'pendingCountPeriod' => $pendingCountPeriod,
            'failedCountPeriod' => $failedCountPeriod,
            'totalTxPeriod' => $totalTxPeriod,
            'conversionRate' => $conversionRate,
            'totalUsersCount' => $totalUsersCount,
            'activeUsersCount' => $activeUsersCount,
            'newUsersPeriod' => $newUsersPeriod,
            'outstandingSubscriberCredits' => $outstandingSubscriberCredits,
            'activeSubscribersWithPlan' => $activeSubscribersWithPlan,
            'totalSessionsPeriod' => $totalSessionsPeriod,
            'auditedCountPeriod' => $auditedCountPeriod,
            'failedSessionsPeriod' => $failedSessionsPeriod,
            'processingCount' => $processingCount,
            'auditSuccessRate' => $auditSuccessRate,
            'totalFindingsCount' => $totalFindingsCount,
            'queuedJobsCount' => $queuedJobsCount,
            'failedJobsCount' => $failedJobsCount,
            'overduePurgeCount' => $overduePurgeCount,
            'purgedSessionsCount' => $purgedSessionsCount,
            'totalCompletedOrFailedCount' => $totalCompletedOrFailedCount,
            'sumopodConfigured' => $sumopodConfigured,
            'midtransConfigured' => $midtransConfigured,
            'midtransMode' => $midtransMode,
            'sqliteWalEnabled' => $sqliteWalEnabled,
            'pipelineMode' => $pipelineMode,
            'totalTokensPeriod' => $totalTokensPeriod,
            'totalLlmCostUsdPeriod' => $totalLlmCostUsdPeriod,
            'totalLlmCostIdrPeriod' => $totalLlmCostIdrPeriod,
            'grossMarginIdrPeriod' => $grossMarginIdrPeriod,
            'avgStageDurationMs' => $avgStageDurationMs,
            'tierBreakdown' => $tierBreakdown,
            'recommendationBreakdown' => $recommendationBreakdown,
            'planPerformance' => $planPerformance,
            'recentTransactions' => $recentTransactions,
            'recentSessions' => $recentSessions,
        ]);
    }
}
